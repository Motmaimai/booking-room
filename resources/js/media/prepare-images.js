const TIMEOUT_PER_FILE = 12000;

/**
 * Shrinks photos in a worker before upload. Files that cannot be processed are returned unchanged.
 */
export function prepareImages(files, options, signal) {
    if (!globalThis.Worker || signal?.aborted || !files.some(file => file.type.startsWith('image/'))) {
        return Promise.resolve(files);
    }

    return new Promise(resolve => {
        let worker;
        try {
            worker = new Worker(new URL('./prepare-images.worker.js', import.meta.url), { type: 'module' });
        } catch {
            resolve(files);
            return;
        }

        const prepared = [...files];
        let remaining = files.length;
        let timeout;
        const finish = () => {
            clearTimeout(timeout);
            signal?.removeEventListener('abort', finish);
            worker.terminate();
            resolve(prepared);
        };
        const restartTimeout = () => {
            clearTimeout(timeout);
            timeout = setTimeout(finish, TIMEOUT_PER_FILE);
        };
        worker.onmessage = ({ data }) => {
            prepared[data.index] = data.file;
            remaining -= 1;
            remaining ? restartTimeout() : finish();
        };
        worker.onerror = finish;
        signal?.addEventListener('abort', finish, { once: true });
        restartTimeout();
        worker.postMessage({ files, options });
    });
}

/**
 * Handles every <input type="file" data-image-edge>: holds back the change event, swaps in the
 * prepared files, then replays the event so Livewire, Alpine and inline handlers see only those.
 */
export function prepareImageInputs() {
    const replayed = new WeakSet();
    const busy = new Set();

    document.addEventListener('change', async event => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || !input.dataset.imageEdge || !input.files.length || replayed.has(event)) {
            return;
        }
        event.stopImmediatePropagation();

        const container = input.closest('form, [role="dialog"]') ?? input.closest('label') ?? input;
        busy.add(container);
        container.setAttribute('data-preparing-images', '');
        try {
            const files = await prepareImages(Array.from(input.files), {
                edge: Number(input.dataset.imageEdge),
                maxBytes: Number(input.dataset.imageMax),
            });
            const transfer = new DataTransfer();
            files.forEach(file => transfer.items.add(file));
            input.files = transfer.files;
        } catch {
            // Keep the original selection.
        } finally {
            busy.delete(container);
            container.removeAttribute('data-preparing-images');
        }

        const replay = new Event('change', { bubbles: true });
        replayed.add(replay);
        input.dispatchEvent(replay);
    }, true);

    // Saving now would submit the form without the photos that are still being prepared.
    for (const type of ['click', 'submit']) {
        document.addEventListener(type, event => {
            if ([...busy].some(container => container.contains(event.target))) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);
    }
}
