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

/**
 * Stock correction: − / + buttons, and a line saying what saving will change.
 */
document.querySelectorAll('[data-step]').forEach((button) => {
    const input = document.getElementById(button.dataset.step);

    button.addEventListener('click', () => {
        input.value = Math.max(0, (Number.parseInt(input.value, 10) || 0) + Number(button.dataset.by));
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });
});

document.querySelectorAll('[data-difference]').forEach((line) => {
    const input = document.getElementById(line.dataset.difference);

    const describe = () => {
        const change = input.value === '' ? 0 : Number(input.value) - Number(line.dataset.from);

        line.textContent = change === 0 ? '' : `${Math.abs(change).toLocaleString()} will be ${change < 0 ? 'removed from' : 'added to'} stock`;
    };

    input.addEventListener('input', describe);
    describe();
});
