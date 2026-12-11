async function prepare(file, edge) {
    if (file.type !== 'image/jpeg' || file.size < 2 * 1024 * 1024 || file.size > 12 * 1024 * 1024) {
        return file;
    }
    if (!self.OffscreenCanvas || !self.createImageBitmap) {
        return file;
    }

    const header = new TextDecoder().decode(await file.slice(0, 65536).arrayBuffer());
    if (header.includes('ICC_PROFILE') || header.includes('hdrgm:') || header.includes('MPF\u0000')) {
        return file;
    }

    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    try {
        const scale = edge / Math.max(bitmap.width, bitmap.height);
        if (scale >= 1) {
            return file;
        }
        const canvas = new OffscreenCanvas(Math.max(1, Math.round(bitmap.width * scale)), Math.max(1, Math.round(bitmap.height * scale)));
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const result = await canvas.convertToBlob({ type: 'image/webp', quality: 0.90 });
        return result.type === 'image/webp' && result.size < file.size
            ? new File([result], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: result.type })
            : file;
    } finally {
        bitmap.close();
    }
}

self.onmessage = async ({ data: { files, edge } }) => {
    const processed = [];
    for (const file of files) {
        try {
            processed.push(await prepare(file, edge));
        } catch {
            processed.push(file);
        }
    }
    self.postMessage(processed);
};
