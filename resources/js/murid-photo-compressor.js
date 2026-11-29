import imageCompression from 'browser-image-compression';

/**
 * Kompresor foto murid (khusus form Tambah/Edit Foto Murid).
 *
 * Semua pemrosesan terjadi di browser. Tidak ada foto yang dikirim ke layanan
 * eksternal: Web Worker dimatikan karena library default-nya mengimpor script
 * dari CDN saat memakai worker.
 */
const MAX_BYTES = 2 * 1024 * 1024; // 2 MB
const MAX_DIMENSION = 2560;

const FORMAT_LABELS = {
    'image/jpeg': 'JPG',
    'image/jpg': 'JPG',
    'image/png': 'PNG',
    'image/webp': 'WebP',
    'image/gif': 'GIF',
    'image/bmp': 'BMP',
};

function formatSize(bytes) {
    const value = Number(bytes) || 0;

    if (value <= 0) {
        return '0 KB';
    }

    if (value < 1024 * 1024) {
        return (value / 1024).toFixed(0) + ' KB';
    }

    return (value / 1024 / 1024).toFixed(2) + ' MB';
}

function formatLabel(file) {
    const type = (file.type || '').toLowerCase();

    if (FORMAT_LABELS[type]) {
        return FORMAT_LABELS[type];
    }

    const match = /\.([a-z0-9]+)$/i.exec(file.name || '');

    return match ? match[1].toUpperCase() : 'Gambar';
}

function withWebpName(file) {
    const base = (file.name || 'foto-murid').replace(/\.[^.]+$/, '') || 'foto-murid';

    return base + '.webp';
}

/**
 * Siapkan file untuk diunggah.
 *
 * - <= 2 MB: file asli dipakai apa adanya (tanpa kompresi).
 * - > 2 MB: dikompres ke WebP, maksimal 2 MB, rasio aspek & orientasi dijaga.
 *
 * @returns {Promise<{file: File, compressed: boolean, originalSize: number, finalSize: number, formatLabel: string}>}
 */
async function prepare(file, onProgress) {
    if (!file || !(file instanceof Blob)) {
        throw new Error('File gambar tidak valid.');
    }

    if (!file.type || !file.type.startsWith('image/')) {
        throw new Error('File harus berupa gambar.');
    }

    const originalSize = file.size;

    if (originalSize <= MAX_BYTES) {
        return {
            file,
            compressed: false,
            originalSize,
            finalSize: originalSize,
            formatLabel: formatLabel(file),
        };
    }

    const compressed = await imageCompression(file, {
        maxSizeMB: 2,
        maxWidthOrHeight: MAX_DIMENSION,
        fileType: 'image/webp',
        initialQuality: 0.92,
        useWebWorker: false, // tetap lokal, tanpa fetch CDN
        preserveExif: true, // orientasi & metadata kamera tetap terjaga
        maxIteration: 10,
        onProgress: typeof onProgress === 'function' ? onProgress : undefined,
    });

    const output = new File([compressed], withWebpName(file), {
        type: 'image/webp',
        lastModified: Date.now(),
    });

    if (output.size > MAX_BYTES) {
        throw new Error('Hasil kompresi masih melebihi 2 MB. Coba gunakan gambar lain.');
    }

    return {
        file: output,
        compressed: true,
        originalSize,
        finalSize: output.size,
        formatLabel: 'WebP',
    };
}

if (typeof window !== 'undefined') {
    window.MuridPhotoCompressor = {
        MAX_BYTES,
        MAX_DIMENSION,
        formatSize,
        prepare,
    };
}

export { MAX_BYTES, formatSize, prepare, withWebpName };
