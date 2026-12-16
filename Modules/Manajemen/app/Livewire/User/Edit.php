<?php

namespace Modules\Manajemen\Livewire\User;

use App\Helpers\ToastMagic;
use App\Helpers\ValidateMagic;
use App\Models\Admin;
use App\Models\Guru\Guru;
use App\Models\Role;
use App\Models\User;
use App\Services\Guru\AkunGuruService;
use Livewire\Component;

class Edit extends Component
{
    public User $user;
    public string $name = "";
    public string $email = "";
    public ?string $password = '';
    public ?string $password_confirmation = '';

    public array $roleIds = [];
    public ?int $guruId = null;

    public function mount(int $userId)
    {
        $this->user = User::with('roles')->findOrFail($userId);
        $selectedGuru = Guru::query()->where('user_id', $this->user->id)->first();

        $this->fill([
            'name' => $this->user->name,
            'email' => $this->user->email,
            'roleIds' => $this->user->assignedRoles()->pluck('id')->all(),
            'guruId' => $selectedGuru?->id,
        ]);
    }

    public function getRoles()
    {
        return Role::select('id', 'name')->distinct()->get();
    }

    public function getGuru()
    {
        return Guru::select('id', 'nama', 'user_id')
            ->whereNull('user_id')
            ->orWhere('user_id', $this->user->id)
            ->distinct()
            ->get();
    }

    public function update()
    {
        $validated = ValidateMagic::run([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $this->user->id,
            'password' => 'nullable|string|min:8',
            'password_confirmation' => 'required_with:password|string|same:password',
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
            'password.min' => 'Password minimal 8 karakter.',
            'password_confirmation.required_with' => 'Konfirmasi password wajib diisi jika password diisi.',
            'password_confirmation.same' => 'Konfirmasi password harus sama dengan password.',
            'roleIds.required' => 'Minimal satu role wajib dipilih.',
            'roleIds.min' => 'Minimal satu role wajib dipilih.',
            'roleIds.*.exists' => 'Role yang dipilih tidak valid.',
            'guruId.exists' => 'Guru yang dipilih tidak valid.',
        ]);

        if (!$validated) {
            return;
        }

        $payload = [
            'name' => $this->name,
            'email' => $this->email,
            'role_id' => $this->roleIds[0],
        ];

        if ($this->password) {
            $payload['password'] = $this->password;
        }

        $this->user->update($payload);
        $this->user->roles()->sync($this->roleIds);

        $currentGuru = Guru::query()->where('user_id', $this->user->id)->first();

        if ($this->guruId) {
            if ($currentGuru && $currentGuru->id !== $this->guruId) {
                $currentGuru->update(['user_id' => null]);
            }

            Guru::find($this->guruId)?->update([
                'user_id' => $this->user->id,
            ]);

            Admin::query()->where('user_id', $this->user->id)->delete();
        } else {
            if ($currentGuru) {
                $currentGuru->update(['user_id' => null]);
            }

            Admin::query()->updateOrCreate(
                ['user_id' => $this->user->id],
                ['name' => $this->name, 'email' => $this->email],
            );
        }

        ToastMagic::success('Success', 'User berhasil diperbarui.');
    }


    public function resetPasswordGuru(AkunGuruService $akunGuru): void
    {
        $password = $akunGuru->passwordBawaan($akunGuru->guruDari($this->user));

        if (! $password) {
            ToastMagic::warning('Tanggal lahir guru kosong', 'Isi tanggal lahir di data guru terlebih dahulu.');

            return;
        }

        $this->user->update(['password' => $password]);
        $this->reset(['password', 'password_confirmation']);

        ToastMagic::success('Password direset', 'Password kembali ke tanggal lahir guru.');
    }

    public function render()
    {
        $selectedGuru = Guru::select('id', 'nama')->find($this->guruId);

        return view('manajemen::livewire.user.edit', [
            'roles' => $this->getRoles(),
            'guru' => $this->getGuru(),
            'selectedGuru' => $selectedGuru,
            'akunGuru' => app(AkunGuruService::class)->guruDari($this->user) !== null,
        ]);
    }
}
