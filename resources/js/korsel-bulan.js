// Korsel kartu kehadiran di halaman Riwayat (HP): satu kartu per bulan, kartu aktif di depan
// dan bulan di sekitarnya bertumpuk di belakangnya. Menggeser kartu mengganti bulan halaman.
const DURASI = 450;
const batasi = (nilai, min, maks) => Math.min(maks, Math.max(min, nilai));
const urut = (bulan) => Number(bulan.slice(0, 4)) * 12 + Number(bulan.slice(5, 7));

/** Nilai di antara titik-titik tabel; indeksnya jarak dari kartu aktif. */
const antara = (tabel, jarak) => {
    const i = Math.min(Math.floor(jarak), tabel.length - 2);
    return tabel[i] + (tabel[i + 1] - tabel[i]) * Math.min(jarak - i, 1);
};

export default () => ({
    posisi: 0, // bulan yang sedang di tengah, pecahan selama digeser
    tujuan: 0,
    geser: null,
    baruDigeser: false,
    bingkai: 0,
    kirim: null, // pengiriman bulan yang menunggu animasi selesai
    pengamat: null,

    init() {
        this.posisi = this.tujuan = urut(this.$root.dataset.bulan);
        this.atur();

        // Livewire menambah dan membuang kartu di ujung setelah bulan berganti.
        this.pengamat = new MutationObserver(() => {
            const { bulan } = this.$root.dataset;
            const didahului = this.kirim || this.geser?.aktif || this.$wire.bulan !== bulan;
            // Bulan jauh dari popup. Jawaban server yang sudah didahului geseran baru diabaikan.
            if (urut(bulan) !== this.tujuan && !didahului) {
                cancelAnimationFrame(this.bingkai);
                this.posisi = this.tujuan = urut(bulan);
            }
            this.atur();
        });
        this.pengamat.observe(this.$root, { attributes: true, attributeFilter: ['data-bulan'] });
        this.pengamat.observe(this.$refs.daftar, { childList: true });

        this.$watch('$wire.bulan', (bulan) => {
            this.batalKirim();
            if (bulan && this.kartu(urut(bulan))) this.menuju(urut(bulan));
        });
    },

    destroy() {
        this.pengamat?.disconnect();
        this.batalKirim();
        cancelAnimationFrame(this.bingkai);
    },

    batalKirim() {
        clearTimeout(this.kirim);
        this.kirim = null;
    },

    daftar() {
        return [...this.$refs.daftar.children];
    },

    kartu(nomor) {
        return this.daftar().find((el) => urut(el.dataset.nilai) === nomor);
    },

    ujung() {
        const nomor = this.daftar().map((el) => urut(el.dataset.nilai));
        return [Math.min(...nomor), Math.max(...nomor)];
    },

    atur() {
        // Lapisan sendiri hanya selama bergerak: gerakannya ringan, dan teks kembali tajam setelah berhenti.
        const lapisan = this.posisi !== this.tujuan || this.geser?.aktif ? 'transform' : '';

        for (const el of this.daftar()) {
            const nomor = urut(el.dataset.nilai);
            const selisih = nomor - this.posisi;
            const jarak = Math.abs(selisih);
            const [kartu, titik] = el.children;
            // Di tengah perpindahan kedua kartu saling menjauh dulu, jadi pertukaran depan-belakang tidak terlihat.
            const x = antara([0, 14, 25, 25], jarak) + (jarak < 1 ? 42 * Math.sin(Math.PI * jarak) : 0);

            el.inert = nomor !== this.tujuan;
            kartu.style.transform = `translateX(${Math.sign(selisih) * x}%) scale(${antara([1, 0.86, 0.72, 0.6], jarak)})`;
            kartu.style.zIndex = 20 - Math.round(jarak * 4);
            kartu.style.opacity = batasi(3 - jarak, 0, 1);
            kartu.style.contentVisibility = jarak < 3 ? '' : 'hidden'; // belum terlihat: isinya tidak perlu ditata
            kartu.style.willChange = jarak < 3 ? lapisan : '';
            kartu.lastElementChild.style.opacity = antara([0, 0.45, 0.7, 0.7], jarak);
            titik.style.transform = `translateX(${selisih * 14}px) scale(${antara([1.25, 0.9, 0.65, 0.4], jarak)})`;
            titik.style.opacity = antara([1, 0.6, 0.45, 0.3], jarak);
        }
    },

    menuju(nomor) {
        this.tujuan = nomor;
        cancelAnimationFrame(this.bingkai);

        const asal = this.posisi;
        if (asal === nomor || matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.posisi = nomor;
            return this.atur();
        }

        let mulai = null;
        const langkah = (waktu) => {
            mulai ??= waktu;
            const t = Math.min((waktu - mulai) / DURASI, 1);
            this.posisi = t === 1 ? nomor : asal + (nomor - asal) * (1 - (1 - t) ** 3);
            this.atur();
            if (t < 1) this.bingkai = requestAnimationFrame(langkah);
        };
        this.bingkai = requestAnimationFrame(langkah);
    },

    pilih(nomor) {
        const [awal, akhir] = this.ujung();
        this.menuju(batasi(nomor, awal, akhir));

        const { nilai } = this.kartu(this.tujuan).dataset;
        this.batalKirim();
        if (nilai === (this.$wire.bulan || this.$root.dataset.bulan)) return;

        // Isi halaman diganti setelah kartu berhenti supaya gerakannya tidak tersendat.
        this.kirim = setTimeout(() => {
            this.kirim = null;
            this.$wire.set('bulan', nilai);
        }, this.posisi === this.tujuan ? 0 : DURASI + 30);
    },

    tekan(e) {
        this.baruDigeser = false;
        if (!e.isPrimary || e.button !== 0) return;
        this.geser = { id: e.pointerId, x: e.clientX, y: e.clientY, aktif: false, jejak: [] };
    },

    gerak(e) {
        const g = this.geser;
        if (!g || e.pointerId !== g.id) return;

        if (!g.aktif) {
            const dx = Math.abs(e.clientX - g.x);
            if (dx < 8 || dx < Math.abs(e.clientY - g.y)) return;
            cancelAnimationFrame(this.bingkai);
            this.batalKirim();
            Object.assign(g, { aktif: true, x: e.clientX, posisi: this.posisi, asal: this.tujuan });
            g.lebar = this.kartu(this.tujuan).firstElementChild.offsetWidth * 1.2;
            this.$root.setPointerCapture(e.pointerId);
        }

        g.jejak = [...g.jejak.filter((j) => e.timeStamp - j.t < 100), { x: e.clientX, t: e.timeStamp }];

        const [awal, akhir] = this.ujung();
        const mentah = g.posisi - (e.clientX - g.x) / g.lebar;
        const batas = batasi(mentah, Math.max(awal, g.asal - 1), Math.min(akhir, g.asal + 1));
        // Melewati ujung terasa berat, lalu kartu kembali sendiri.
        this.posisi = batas + batasi((mentah - batas) * 0.2, -0.12, 0.12);
        this.atur();
    },

    lepas(e) {
        const g = this.geser;
        if (!g || e.pointerId !== g.id) return;
        this.geser = null;

        if (!g.aktif) {
            if (e.type === 'pointerup') this.ketuk(e);
            return;
        }

        this.baruDigeser = true;
        const awal = g.jejak[0];
        const jeda = e.timeStamp - awal.t;
        const laju = e.type === 'pointerup' && jeda > 0 ? (e.clientX - awal.x) / jeda : 0;
        const pindah = this.posisi - g.asal;

        if (Math.abs(laju) > 0.3) this.pilih(g.asal - Math.sign(laju));
        else this.pilih(g.asal + (Math.abs(pindah) > 0.25 ? Math.sign(pindah) : 0));
    },

    /** Ketukan pada kartu yang mengintip di samping. */
    ketuk(e) {
        const { left, right } = this.kartu(this.tujuan).firstElementChild.getBoundingClientRect();
        if (e.clientX < left) this.pilih(this.tujuan - 1);
        else if (e.clientX > right) this.pilih(this.tujuan + 1);
    },

    /** Geseran yang berakhir di atas tautan bukan ketukan. */
    saring(e) {
        if (!this.baruDigeser) return;
        this.baruDigeser = false;
        e.preventDefault();
        e.stopPropagation();
    },
});
