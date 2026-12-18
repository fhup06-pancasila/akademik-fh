const root = document.documentElement;
const sidebar = document.querySelector('#neo-sidebar');
const toggle = document.querySelector('#neo-toggle');
const main = document.querySelector('.neo-main');
const mobile = window.matchMedia('(max-width: 991.98px)');

function syncSidebar() {
    const drawer = mobile.matches && root.hasAttribute('data-neo-drawer');
    const expanded = mobile.matches ? drawer : root.dataset.neoSidebar !== 'collapsed';

    toggle.setAttribute('aria-expanded', String(expanded));
    toggle.setAttribute('aria-label', expanded ? 'Tutup sidebar' : 'Buka sidebar');
    main.inert = drawer;
    sidebar.inert = mobile.matches && !drawer;

    if (drawer) {
        sidebar.setAttribute('role', 'dialog');
        sidebar.setAttribute('aria-modal', 'true');
    } else {
        sidebar.removeAttribute('role');
        sidebar.removeAttribute('aria-modal');
    }
}

function setDrawer(open) {
    root.toggleAttribute('data-neo-drawer', open);
    syncSidebar();
    (open ? sidebar.querySelector('#neo-close') : toggle).focus();
}

function setDesktopSidebar(expanded) {
    root.dataset.neoSidebar = expanded ? 'expanded' : 'collapsed';
    try {
        localStorage.setItem('neo-transcript-sidebar', root.dataset.neoSidebar);
    } catch {
        // The sidebar still works when storage is unavailable.
    }
    syncSidebar();
}

toggle.addEventListener('click', () => {
    if (mobile.matches) {
        setDrawer(!root.hasAttribute('data-neo-drawer'));
    } else {
        setDesktopSidebar(root.dataset.neoSidebar === 'collapsed');
    }
});

sidebar.querySelector('#neo-close').addEventListener('click', () => setDrawer(false));
document.querySelector('.neo-overlay').addEventListener('click', () => setDrawer(false));
sidebar.addEventListener('click', (event) => {
    const branch = event.target.closest('.neo-nav-group > summary')?.parentElement;
    if (!branch) return;
    if (!mobile.matches && root.dataset.neoSidebar === 'collapsed') {
        event.preventDefault();
        setDesktopSidebar(true);
        branch.open = true;
    }
});

mobile.addEventListener('change', () => {
    const focusWasInSidebar = sidebar.contains(document.activeElement);
    root.removeAttribute('data-neo-drawer');
    syncSidebar();
    if (mobile.matches && focusWasInSidebar) {
        toggle.focus();
    }
});

document.addEventListener('keydown', (event) => {
    if (!mobile.matches || !root.hasAttribute('data-neo-drawer')) {
        return;
    }
    if (event.key === 'Escape') {
        event.preventDefault();
        setDrawer(false);
    } else if (event.key === 'Tab') {
        const items = [...sidebar.querySelectorAll('a[href], button, summary')].filter(item => item.getClientRects().length);
        const first = items[0];
        const last = items.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    }
});

syncSidebar();

// Use the table headings as labels on small screens.
for (const table of main.querySelectorAll('.table-responsive table')) {
    const headings = Array.from(table.tHead?.rows[0]?.cells ?? [], cell => cell.textContent.trim());
    if (!headings.length) continue;
    for (const row of table.tBodies[0]?.rows ?? []) {
        if (row.cells.length !== headings.length) continue;
        Array.from(row.cells).forEach((cell, index) => {
            cell.dataset.label = headings[index];
        });
    }
    table.classList.add('mobile-records');
}
