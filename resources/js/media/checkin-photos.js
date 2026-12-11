export function prepareCheckinPhotos(files, edge, signal) {
    if (!globalThis.Worker || signal.aborted || !files.some(file => file.type === 'image/jpeg' && file.size >= 2 * 1024 * 1024)) {
        return Promise.resolve(files);
    }

    return new Promise(resolve => {
        let worker;
        try {
            worker = new Worker(new URL('./checkin-photos.worker.js', import.meta.url), { type: 'module' });
        } catch {
            resolve(files);
            return;
        }

        let timeout;
        const finish = result => {
            clearTimeout(timeout);
            signal.removeEventListener('abort', fallback);
            worker.terminate();
            resolve(result);
        };
        const fallback = () => finish(files);
        worker.onmessage = ({ data }) => finish(data);
        worker.onerror = fallback;
        signal.addEventListener('abort', fallback, { once: true });
        timeout = setTimeout(fallback, 12000);
        worker.postMessage({ files, edge });
    });
}
