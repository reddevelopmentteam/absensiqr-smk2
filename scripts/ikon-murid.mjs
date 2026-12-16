// Membuat public/assets/js/ikon-murid.js: Iconify beserta data ikon halaman murid, supaya HP murid
// tidak perlu mengunduh ikon dari server lain. Jalankan `npm run ikon:murid` setelah menambah ikon.
// Ikon yang belum ada di berkas ini tetap muncul, hanya diunduh dulu dari Iconify.
import { readdir, readFile, writeFile } from 'node:fs/promises';

const VERSI = '2.1.0';
const sumber = [
    'app/Support/MenuMurid.php',
    'app/Support/StatusAbsenMurid.php',
    'resources/views/layouts/murid.blade.php',
    'resources/views/components/app-sidebar.blade.php',
    ...['beranda', 'kalender', 'riwayat', 'profil'].map((nama) => `resources/views/livewire/murid/${nama}.blade.php`),
    ...(await readdir('resources/views/components/murid')).map((nama) => `resources/views/components/murid/${nama}`),
];
const isi = (await Promise.all(sumber.map((berkas) => readFile(berkas, 'utf8')))).join('\n');

const perPrefiks = {};
for (const [, prefiks, nama] of isi.matchAll(/["'](mdi|solar|lineicons|lucide):([a-z0-9-]+)["']/g)) {
    (perPrefiks[prefiks] ??= new Set()).add(nama);
}

const ambil = async (url) => {
    const jawaban = await fetch(url);
    if (!jawaban.ok) throw new Error(`${url}: ${jawaban.status}`);
    return jawaban;
};

const data = await Promise.all(Object.entries(perPrefiks).map(async ([prefiks, nama]) => {
    const paket = await (await ambil(`https://api.iconify.design/${prefiks}.json?icons=${[...nama].sort().join(',')}`)).json();
    if (paket.not_found?.length) throw new Error(`Ikon ${prefiks} tidak ditemukan: ${paket.not_found.join(', ')}`);
    return paket;
}));
const pustaka = await (await ambil(`https://code.iconify.design/iconify-icon/${VERSI}/iconify-icon.min.js`)).text();

await writeFile('public/assets/js/ikon-murid.js', `window.IconifyPreload=${JSON.stringify(data)};\n${pustaka}`);
console.log(`${data.reduce((jumlah, paket) => jumlah + Object.keys(paket.icons).length, 0)} ikon disimpan.`);
