(function () {
    function initAdminSidebarToggle() {
        const toggle = document.querySelector('[data-admin-sidebar-toggle]');
        const sidebar = document.querySelector('.admin-sidebar');
        if (!(toggle instanceof HTMLButtonElement) || !(sidebar instanceof HTMLElement)) {
            return;
        }

        toggle.addEventListener('click', function () {
            const isOpen = sidebar.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 1024) {
                sidebar.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function normalize(value) {
        return (value || '').toString().trim().toLowerCase();
    }

    function initTableSearchAndFilters() {
        const tables = document.querySelectorAll('[data-table-id]');
        tables.forEach(function (table) {
            if (!(table instanceof HTMLTableElement)) {
                return;
            }

            const tableId = table.dataset.tableId || '';
            if (tableId === '') {
                return;
            }

            const controls = document.querySelector('[data-table-controls="' + tableId + '"]');
            if (!(controls instanceof HTMLElement)) {
                return;
            }

            const searchInput = controls.querySelector('[data-table-search]');
            const filterInputs = controls.querySelectorAll('[data-table-filter]');
            const rows = table.querySelectorAll('tbody tr');

            const apply = function () {
                const term = searchInput instanceof HTMLInputElement ? normalize(searchInput.value) : '';
                const activeFilters = {};

                filterInputs.forEach(function (filterInput) {
                    if (!(filterInput instanceof HTMLSelectElement)) {
                        return;
                    }

                    const key = (filterInput.dataset.tableFilter || '').trim();
                    if (key === '') {
                        return;
                    }

                    const value = normalize(filterInput.value);
                    if (value !== '') {
                        activeFilters[key] = value;
                    }
                });

                rows.forEach(function (row) {
                    if (!(row instanceof HTMLTableRowElement)) {
                        return;
                    }

                    const text = normalize(row.textContent || '');
                    const matchesSearch = term === '' || text.indexOf(term) !== -1;

                    let matchesFilters = true;
                    Object.keys(activeFilters).forEach(function (key) {
                        const required = activeFilters[key];
                        const actual = normalize(row.dataset[key] || '');
                        if (required !== '' && actual !== required) {
                            matchesFilters = false;
                        }
                    });

                    row.style.display = matchesSearch && matchesFilters ? '' : 'none';
                });
            };

            if (searchInput instanceof HTMLInputElement) {
                searchInput.addEventListener('input', apply);
                searchInput.addEventListener('keyup', apply);
                searchInput.addEventListener('search', apply);
            }

            filterInputs.forEach(function (filterInput) {
                filterInput.addEventListener('change', apply);
            });

            apply();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initAdminSidebarToggle();
            initTableSearchAndFilters();
        });
    } else {
        initAdminSidebarToggle();
        initTableSearchAndFilters();
    }
})();
