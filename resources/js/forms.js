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

/**
 * Quick-pick buttons: `data-fill` names the input, `data-value` is what goes in it.
 */
const markPicked = (input) => {
    document.querySelectorAll(`[data-fill="${input.id}"]`).forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.value === input.value));
    });
};

document.querySelectorAll('[data-fill]').forEach((button) => {
    const input = document.getElementById(button.dataset.fill);

    button.addEventListener('click', () => {
        input.value = button.dataset.value;
        markPicked(input);
    });

    input.addEventListener('input', () => markPicked(input));
});
