const QUALITIES = [0.82, 0.7, 0.55];
const TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];
const SMALL_ENOUGH = 500 * 1024;

async function encode(canvas, type, maxBytes) {
    let result;
    for (const quality of QUALITIES) {
        result = await canvas.convertToBlob({ type, quality });
        if (result.type !== type || result.size <= maxBytes) {
            break;
        }
    }
    return result.type === type ? result : null;
}

async function prepare(file, { edge, maxBytes }) {
    if (!TYPES.includes(file.type) || !self.OffscreenCanvas || !self.createImageBitmap) {
        return file;
    }
    const opaque = file.type === 'image/jpeg' || file.type.startsWith('image/hei');
    if (!opaque) {
        const header = new TextDecoder('latin1').decode(await file.slice(0, 65536).arrayBuffer());
        if (header.includes('acTL') || header.includes('ANIM')) {
            return file; // Drawing on a canvas would keep only the first frame.
        }
    }

    // Decoding applies EXIF orientation, and drawing converts wide-gamut colors to sRGB.
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    try {
        const scale = Math.min(1, edge / Math.max(bitmap.width, bitmap.height));
        if (scale === 1 && file.size <= Math.min(SMALL_ENOUGH, maxBytes) && !file.type.startsWith('image/hei')) {
            return file;
        }
        const canvas = new OffscreenCanvas(Math.max(1, Math.round(bitmap.width * scale)), Math.max(1, Math.round(bitmap.height * scale)));
        const context = canvas.getContext('2d');
        context.imageSmoothingQuality = 'high';
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

        // Safari cannot encode WebP and silently returns PNG, JPEG is the fallback for photos without transparency.
        const result = await encode(canvas, 'image/webp', maxBytes)
            ?? (opaque ? await encode(canvas, 'image/jpeg', maxBytes) : null);
        if (!result || (result.size >= file.size && !file.type.startsWith('image/hei'))) {
            return file;
        }
        const extension = result.type === 'image/webp' ? '.webp' : '.jpg';
        return new File([result], file.name.replace(/\.[^.]+$/, '') + extension, { type: result.type });
    } finally {
        bitmap.close();
    }
}

self.onmessage = async ({ data: { files, options } }) => {
    for (const [index, file] of files.entries()) {
        let result = file;
        try {
            result = await prepare(file, options);
        } catch {
            // The server validates and processes the original.
        }
        self.postMessage({ index, file: result });
    }
};
