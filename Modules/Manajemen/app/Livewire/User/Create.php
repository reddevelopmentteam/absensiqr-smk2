<?php

namespace Modules\Manajemen\Livewire\User;

use App\Actions\Fortify\CreateNewUser;
use App\Helpers\ToastMagic;
use App\Helpers\ValidateMagic;
use App\Models\Admin;
use App\Models\Guru\Guru;
use App\Models\Role;
use App\Models\User;
use App\Services\Guru\AkunGuruService;
use Livewire\Component;

class Create extends Component
{

    public $name = '';
    public $email = '';
    public $password = '';
    public $password_confirmation = '';
    public array $roleIds = [];
    public $guruId = null;

    public function getRoles()
    {
        return Role::select('id', 'name')->distinct()->get();
    }

    public function getGuru()
    {
        return Guru::select('id', 'nama')->whereNull('user_id')->distinct()->get();
    }

    /** Isi nama dan email dari data guru bila masih kosong. */
    public function updatedGuruId(): void
    {
        $guru = Guru::find($this->guruId);

        $this->name = $this->name ?: ($guru?->nama ?? '');
        $this->email = $this->email ?: ($guru?->email ?? '');
    }

    public function create(AkunGuruService $akunGuru)
    {
        // Password kosong untuk akun guru berarti memakai tanggal lahirnya.
        $passwordBawaan = $akunGuru->passwordBawaan($this->guruId ? Guru::find($this->guruId) : null);

        if (blank($this->password) && $passwordBawaan) {
            $this->password = $this->password_confirmation = $passwordBawaan;
        }

        $validated = ValidateMagic::run([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'password_confirmation' => 'required|string|same:password',
            'roleIds' => ['required', 'array', 'min:1'],
            'roleIds.*' => ['integer', 'exists:role,id'],
            'guruId' => 'nullable|exists:guru,id',
        ],
        [
            'name.required' => 'Nama wajib diisi.',
            'name.string' => 'Nama harus berupa teks.',
            'name.max' => 'Nama tidak boleh lebih dari 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Email harus berupa alamat email yang valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => $this->guruId ? 'Tanggal lahir guru ini belum diisi, jadi password wajib diisi.' : 'Password wajib diisi.',
            'password.string' => 'Password harus berupa teks.',
            'password.min' => 'Password minimal 8 karakter.',
            'roleIds.required' => 'Minimal satu role wajib dipilih.',
            'roleIds.min' => 'Minimal satu role wajib dipilih.',
            'roleIds.*.exists' => 'Role yang dipilih tidak valid.',
            'guruId.exists' => 'Guru yang dipilih tidak valid.',
            'password_confirmation.required' => 'Konfirmasi password wajib diisi.',
            'password_confirmation.same' => 'Konfirmasi password harus sama dengan password.',
        ]);

        if(!$validated) return;

        $user = app(CreateNewUser::class)->create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
            'role_id' => $this->roleIds[0],
            'is_active' => true,
        ]);

        $user->roles()->sync($this->roleIds);

        if($this->guruId) {
            Guru::find($this->guruId)->update([
                'user_id' => $user->id,
            ]);
        } else {
            Admin::create([
                'name' => $this->name,
                'email' => $this->email,
                'user_id' => $user->id,
            ]);
        }

        ToastMagic::success('Success', 'User berhasil dibuat.');

        $this->reset(['name', 'email', 'password', 'password_confirmation', 'roleIds', 'guruId']);
    }


    public function render()
    {
        return view('manajemen::livewire.user.create', [
            'roles' => $this->getRoles(),
            'guru' => $this->getGuru(),
        ]);
    }
}
