/**
 * A thin bar while the next page loads, so a tap always gets an answer on a slow
 * connection, and menus that close on an outside tap.
 */
const loading = (isLoading) => document.documentElement.toggleAttribute('data-loading', isLoading);

document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-menu][open]').forEach((menu) => {
        if (!menu.contains(event.target)) {
            menu.open = false;
        }
    });

    const link = event.target.closest('a[href]');
    const opensElsewhere = event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey;

    if (!link || opensElsewhere || link.target || 'noProgress' in link.dataset || link.origin !== location.origin || link.getAttribute('href').startsWith('#')) {
        return;
    }

    loading(true);
});

document.addEventListener('submit', (event) => {
    if (!event.defaultPrevented) {
        loading(true);
    }
});

window.addEventListener('pageshow', () => loading(false));
