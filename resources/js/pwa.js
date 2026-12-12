/**
 * Registers the service worker and wires the "Install app" buttons.
 */
if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
const isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent);

let installPrompt = null;

const toggle = (selector, visible) => {
    document.querySelectorAll(selector).forEach((element) => element.classList.toggle('hidden', !visible));
};

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;
    toggle('[data-install]', true);
});

window.addEventListener('appinstalled', () => {
    installPrompt = null;
    toggle('[data-install]', false);
});

document.addEventListener('click', async (event) => {
    if (!event.target.closest('[data-install]') || !installPrompt) {
        return;
    }

    installPrompt.prompt();
    await installPrompt.userChoice;
    installPrompt = null;
    toggle('[data-install]', false);
});

if (isIos && !isStandalone) {
    toggle('[data-install-ios]', true);
}
