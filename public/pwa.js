(() => {
    if (!window.isSecureContext || !('serviceWorker' in navigator)) return;

    const worker = new URL('service-worker.js', document.currentScript.src);
    navigator.serviceWorker.register(worker, { updateViaCache: 'none' })
        .catch(error => console.warn('Timefold offline page unavailable', error));

    const button = document.getElementById('install-app');
    if (!button || matchMedia('(display-mode: standalone)').matches) return;

    window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault();
        button.hidden = false;
        button.onclick = async () => {
            button.hidden = true;
            button.onclick = null;
            await event.prompt();
        };
    });

    window.addEventListener('appinstalled', () => {
        button.hidden = true;
        button.onclick = null;
    });
})();
