/**
 * Replaces the look of every `select[data-dropdown]` with a tappable list.
 * The real select stays in the form, so submitting and validation do not change.
 */
const SEARCH_FROM = 8;

const make = (tag, className, text = '') => {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = text;

    return element;
};

const describe = (option) => ({
    label: option.dataset.label ?? option.textContent.trim(),
    hint: option.dataset.hint ?? '',
});

const enhance = (select) => {
    const wrapper = make('div', 'relative');
    const toggle = make('button', 'flex w-full items-center gap-3 rounded-2xl border bg-white px-4 py-3 text-left shadow-sm transition hover:border-indigo-300 focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/15 aria-expanded:border-indigo-500 aria-expanded:ring-4 aria-expanded:ring-indigo-500/15');
    const current = make('span', 'min-w-0 grow truncate font-semibold');
    const currentHint = make('span', 'shrink-0 rounded-lg bg-indigo-50 px-2 py-0.5 text-xs font-bold text-indigo-700');
    const chevron = make('span', 'mr-1 size-2.5 shrink-0 rotate-45 border-r-2 border-b-2 border-indigo-500 transition');
    const panel = make('div', 'mt-2 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10');
    const search = make('input', 'block w-full border-b border-slate-100 px-4 py-3 focus:outline-none');
    const list = make('ul', 'max-h-72 space-y-1 overflow-y-auto overscroll-contain p-1.5');

    toggle.type = 'button';
    toggle.setAttribute('aria-haspopup', 'listbox');
    toggle.classList.add(select.getAttribute('aria-invalid') ? 'border-rose-400' : 'border-slate-200');
    toggle.append(current, currentHint, chevron);
    search.type = 'search';
    search.placeholder = 'Search...';
    search.setAttribute('aria-label', 'Search options');
    list.setAttribute('role', 'listbox');

    /* A required list has no use for its "Select..." placeholder as a choice. */
    const choices = [...select.options].filter((option) => !(select.required && option.value === ''));

    const items = choices.map((option) => {
        const { label, hint } = describe(option);
        const item = make('li', '');
        const button = make('button', 'flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left font-medium text-slate-700 hover:bg-indigo-50 focus:bg-indigo-50 focus:outline-none disabled:pointer-events-none disabled:opacity-40 aria-selected:bg-indigo-600 aria-selected:text-white');

        button.type = 'button';
        button.disabled = option.disabled;
        button.setAttribute('role', 'option');
        button.append(make('span', 'min-w-0 grow break-words', label));

        if (hint) {
            button.append(make('span', 'shrink-0 text-xs font-bold opacity-70', hint));
        }

        button.addEventListener('click', () => {
            select.value = option.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            close();
            toggle.focus();
        });

        item.append(button);
        list.append(item);

        return { item, button, option, text: `${label} ${hint}`.toLowerCase() };
    });

    const render = () => {
        const selected = select.options[select.selectedIndex];
        const { label, hint } = describe(selected);

        current.textContent = label;
        current.classList.toggle('text-slate-400', selected.value === '');
        current.classList.toggle('text-slate-900', selected.value !== '');
        currentHint.textContent = hint;
        currentHint.hidden = hint === '';
        items.forEach(({ button, option }) => button.setAttribute('aria-selected', String(option === selected)));
    };

    const filter = () => {
        const term = search.value.trim().toLowerCase();
        items.forEach(({ item, text }) => {
            item.hidden = !text.includes(term);
        });
    };

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        chevron.classList.toggle('rotate-45', !open);
        chevron.classList.toggle('-rotate-135', open);
    };

    function close() {
        setOpen(false);
        search.value = '';
        filter();
    }

    toggle.addEventListener('click', () => (panel.hidden ? setOpen(true) : close()));
    search.addEventListener('input', filter);
    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });

    wrapper.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
            toggle.focus();
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            setOpen(true);

            const usable = items.filter(({ item, button }) => !item.hidden && !button.disabled).map(({ button }) => button);
            const step = event.key === 'ArrowDown' ? 1 : -1;
            const at = usable.indexOf(document.activeElement);

            usable.at(at === -1 ? 0 : (at + step) % usable.length)?.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (!wrapper.contains(event.target)) {
            close();
        }
    });

    select.before(wrapper);
    panel.append(...(items.length > SEARCH_FROM ? [search, list] : [list]));
    wrapper.append(toggle, select, panel);
    select.className = 'pointer-events-none absolute top-10 left-1/2 h-px w-px opacity-0';
    select.tabIndex = -1;
    select.addEventListener('focus', () => toggle.focus());
    select.addEventListener('change', render);

    render();
    close();
};

document.querySelectorAll('select[data-dropdown]').forEach(enhance);
