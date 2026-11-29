import { test } from 'node:test';
import assert from 'node:assert/strict';
import { MAX_BYTES, formatSize, prepare, withWebpName } from '../../resources/js/murid-photo-compressor.js';

function makeFile(name, type, size) {
    return new File([new Uint8Array(size)], name, { type });
}

test('formatSize menampilkan KB dan MB', () => {
    assert.equal(formatSize(0), '0 KB');
    assert.equal(formatSize(512 * 1024), '512 KB');
    assert.equal(formatSize(2 * 1024 * 1024), '2.00 MB');
});

test('foto 2 MB atau kurang tidak dikompresi', async () => {
    const file = makeFile('murid.jpg', 'image/jpeg', MAX_BYTES);

    const result = await prepare(file);

    assert.equal(result.compressed, false);
    assert.equal(result.file, file);
    assert.equal(result.originalSize, MAX_BYTES);
    assert.equal(result.finalSize, MAX_BYTES);
    assert.equal(result.formatLabel, 'JPG');
});

test('foto di bawah 2 MB tetap mempertahankan format aslinya', async () => {
    const file = makeFile('murid.png', 'image/png', 300 * 1024);

    const result = await prepare(file);

    assert.equal(result.compressed, false);
    assert.equal(result.formatLabel, 'PNG');
    assert.equal(result.file.name, 'murid.png');
});

test('menolak file yang bukan gambar', async () => {
    const file = makeFile('dokumen.pdf', 'application/pdf', 1024);

    await assert.rejects(() => prepare(file), /harus berupa gambar/);
});

test('nama hasil kompresi memakai ekstensi webp', () => {
    assert.equal(withWebpName(new File([], 'foto murid.png', { type: 'image/png' })), 'foto murid.webp');
    assert.equal(withWebpName(new File([], 'tanpa-ekstensi', { type: 'image/jpeg' })), 'tanpa-ekstensi.webp');
});
