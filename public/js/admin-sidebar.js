(() => {
    const sidebar = document.querySelector('.admin-sidebar');
    if (!sidebar) return;

    const menuButton = document.querySelector('[data-admin-menu-toggle]');
    const toggles = [...document.querySelectorAll('[data-sidebar-toggle]')];
    const isMobile = () => window.matchMedia('(max-width: 760px)').matches;
    const setMenuExpanded = (expanded) => menuButton?.setAttribute('aria-expanded', String(expanded));

    if (menuButton) {
        menuButton.addEventListener('click', () => {
            if (isMobile()) {
                sidebar.classList.remove('sidebar-collapsed');
                document.body.classList.remove('admin-sidebar-collapsed');
                const expanded = !sidebar.classList.contains('sidebar-expanded');
                sidebar.classList.toggle('sidebar-expanded', expanded);
                setMenuExpanded(expanded);
                return;
            }
            const collapsed = !sidebar.classList.contains('sidebar-collapsed');
            sidebar.classList.toggle('sidebar-collapsed', collapsed);
            document.body.classList.toggle('admin-sidebar-collapsed', collapsed);
            setMenuExpanded(!collapsed);
        });
    }

    const storageKey = 'serenovia-admin-sidebar-group';
    let savedGroup = '';
    try { savedGroup = localStorage.getItem(storageKey) || ''; } catch (_) {}

    function setOpen(toggle, open, persist = false) {
        const group = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!group) return;
        toggle.setAttribute('aria-expanded', String(open));
        group.classList.toggle('is-open', open);
        group.setAttribute('aria-hidden', String(!open));
        if (persist) {
            try { localStorage.setItem(storageKey, open ? toggle.dataset.sidebarToggle : ''); } catch (_) {}
        }
    }

    const activeToggle = toggles.find(toggle => toggle.dataset.active === 'true');
    toggles.forEach(toggle => {
        const shouldOpen = activeToggle ? toggle === activeToggle : toggle.dataset.sidebarToggle === savedGroup;
        setOpen(toggle, shouldOpen);
        toggle.addEventListener('click', () => {
            const open = toggle.getAttribute('aria-expanded') !== 'true';
            toggles.forEach(other => setOpen(other, false));
            if (open) setOpen(toggle, true);
            setOpen(toggle, open, true);
            if (isMobile()) {
                sidebar.classList.toggle('sidebar-expanded', open);
                setMenuExpanded(open);
            } else if (open && sidebar.classList.contains('sidebar-collapsed')) {
                sidebar.classList.remove('sidebar-collapsed');
                document.body.classList.remove('admin-sidebar-collapsed');
                setMenuExpanded(true);
            }
        });
    });

    if (isMobile() && toggles.some(toggle => toggle.getAttribute('aria-expanded') === 'true')) {
        sidebar.classList.add('sidebar-expanded');
        setMenuExpanded(true);
    }
})();