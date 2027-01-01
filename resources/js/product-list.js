/**
 * Dashboard product list: instant search, a low-stock toggle, and a short first
 * view that expands. Without JavaScript the full list simply stays visible.
 */
const SHORT = 12;
const root = document.querySelector('[data-product-list]');
const search = root?.querySelector('[data-product-search]');

if (search) {
    const rows = [...root.querySelectorAll('[data-product]')];
    const low = root.querySelector('[data-product-low]');
    const more = root.querySelector('[data-product-more]');
    const none = root.querySelector('[data-product-none]');
    let expanded = rows.length <= SHORT;

    const render = () => {
        const term = search.value.trim().toLowerCase();
        const lowOnly = low?.getAttribute('aria-pressed') === 'true';
        const matches = rows.filter((row) => row.dataset.product.includes(term) && (!lowOnly || 'low' in row.dataset));
        const isShort = !expanded && term === '' && !lowOnly;
        const visible = new Set(isShort ? matches.slice(0, SHORT) : matches);

        rows.forEach((row) => {
            row.hidden = !visible.has(row);
        });
        more.hidden = !isShort;
        none.hidden = matches.length > 0;
    };

    search.addEventListener('input', render);
    low?.addEventListener('click', () => {
        low.setAttribute('aria-pressed', String(low.getAttribute('aria-pressed') !== 'true'));
        render();
    });
    more.addEventListener('click', () => {
        expanded = true;
        render();
    });

    render();
}
