/**
 * Stops a form from being submitted twice (double tap on a slow connection),
 * which would otherwise add stock twice.
 */
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();

        return;
    }

    form.dataset.submitting = 'true';

    const { submitter } = event;

    if (submitter && submitter.name) {
        const carrier = document.createElement('input');
        carrier.type = 'hidden';
        carrier.name = submitter.name;
        carrier.value = submitter.value;
        form.appendChild(carrier);
    }

    setTimeout(() => {
        form.querySelectorAll('[type="submit"]').forEach((button) => {
            button.disabled = true;
        });
    }, 0);
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    document.querySelectorAll('form[data-submitting]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('[type="submit"]').forEach((button) => {
            button.disabled = false;
        });
    });
});
