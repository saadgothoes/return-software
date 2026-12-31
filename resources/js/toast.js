/**
 * Flash messages appear as toasts: tap × to close; success toasts fade after a few seconds.
 */
const close = (toast) => {
    toast.style.transition = 'opacity .25s, transform .25s';
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(-8px)';
    setTimeout(() => toast.remove(), 250);
};

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-dismiss]');

    if (button) {
        close(button.closest('[data-toast]'));
    }
});

document.querySelectorAll('[data-toast][data-autoclose]').forEach((toast) => {
    setTimeout(() => toast.isConnected && close(toast), 6000);
});
