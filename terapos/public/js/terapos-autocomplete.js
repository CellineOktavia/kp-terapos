(function () {
    'use strict';

    function normalize(value) {
        return String(value || '').toLocaleLowerCase('id-ID').trim();
    }

    function rank(item, term, fields) {
        const values = fields.map(function (field) { return normalize(item[field]); });
        if (values.some(function (value) { return value === term; })) return 0;
        if (values.some(function (value) { return value.startsWith(term); })) return 1;
        if (values.some(function (value) { return value.includes(term); })) return 2;
        return 99;
    }

    function initAutocomplete(input) {
        if (input.dataset.autocompleteReady) return;
        input.dataset.autocompleteReady = 'true';
        let items = [];
        try { items = JSON.parse(input.dataset.autocompleteItems || '[]'); } catch (_) { items = []; }
        const fields = (input.dataset.autocompleteFields || 'code,name').split(',');
        const labelField = input.dataset.autocompleteLabel || 'name';
        const valueField = input.dataset.autocompleteValue || 'id';
        const asyncUrl = input.dataset.autocompleteUrl || '';
        let debounceTimer = null;
        let requestSequence = 0;
        let matches = [];
        let activeIndex = -1;

        const dropdown = document.createElement('div');
        dropdown.className = 'terapos-autocomplete dropdown-menu show';
        dropdown.id = 'autocomplete-' + Math.random().toString(36).slice(2);
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', dropdown.id);
        input.setAttribute('aria-expanded', 'false');
        dropdown.setAttribute('role', 'listbox');
        dropdown.style.display = 'none';
        dropdown.style.maxHeight = '280px';
        dropdown.style.overflowY = 'auto';
        dropdown.style.zIndex = '1080';
        document.body.appendChild(dropdown);

        function position() {
            const rect = input.getBoundingClientRect();
            dropdown.style.left = rect.left + 'px';
            dropdown.style.top = (rect.bottom + 4) + 'px';
            dropdown.style.width = rect.width + 'px';
            dropdown.style.minWidth = rect.width + 'px';
            dropdown.style.maxHeight = Math.max(80, Math.min(280, window.innerHeight - rect.bottom - 12)) + 'px';
        }
        function open() {
            position();
            dropdown.style.display = 'block';
            input.setAttribute('aria-expanded', 'true');
        }
        function close() {
            ++requestSequence;
            window.clearTimeout(debounceTimer);
            dropdown.style.display = 'none';
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            activeIndex = -1;
            matches = [];
        }
        window.addEventListener('resize', position);
        window.addEventListener('scroll', function(event) {
            if (!dropdown.contains(event.target)) position();
        }, true);
        input.addEventListener('blur', function() { window.setTimeout(close, 150); });

        function render() {
            const term = normalize(input.value);
            matches = [];
            if (asyncUrl) {
                window.clearTimeout(debounceTimer);
                const sequence = ++requestSequence;
                dropdown.replaceChildren();
                const loading = document.createElement('button');
                loading.type = 'button';
                loading.className = 'dropdown-item text-muted disabled';
                loading.textContent = term ? 'Memuat rekomendasi...' : 'Memuat rekomendasi awal...';
                dropdown.appendChild(loading);
                open();
                debounceTimer = window.setTimeout(function () {
                    const url = new URL(asyncUrl, window.location.origin);
                    url.searchParams.set('q', term);
                    if (input.name === 'search' && input.form) {
                        ['category_id', 'merk', 'status', 'type'].forEach(function(key) {
                            const field = input.form.elements.namedItem(key);
                            if (field && field.value) url.searchParams.set(key, field.value);
                        });
                    }
                    if (input.dataset.autocompleteIncludeInactive) url.searchParams.set('include_inactive', input.dataset.autocompleteIncludeInactive);
                    fetch(url.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function (response) { if (!response.ok) throw new Error('Autocomplete request failed'); return response.json(); })
                        .then(function (serverItems) {
                            if (sequence !== requestSequence) return;
                            items = serverItems;
                            renderServerMatches(term);
                        })
                        .catch(function () {
                            if (sequence !== requestSequence) return;
                            matches = [];
                            renderEmpty('Gagal memuat rekomendasi');
                        });
                }, 120);
                return;
            }
            matches = items
                .map(function (item) { return { item: item, rank: rank(item, term, fields) }; })
                .filter(function (entry) { return !term || entry.rank < 99; })
                .sort(function (a, b) { return a.rank - b.rank || String(a.item[labelField]).localeCompare(String(b.item[labelField]), 'id'); })
                .slice(0, 10)
                .map(function (entry) { return entry.item; });
            renderMatches();
        }

        function renderServerMatches(term) {
            matches = items
                .map(function (item) { return { item: item, rank: rank(item, term, fields) }; })
                .sort(function (a, b) { return a.rank - b.rank || String(a.item[labelField]).localeCompare(String(b.item[labelField]), 'id'); })
                .slice(0, 10)
                .map(function (entry) { return entry.item; });
            renderMatches();
        }

        function renderEmpty(message) {
            dropdown.replaceChildren();
            const empty = document.createElement('button');
            empty.type = 'button';
            empty.className = 'dropdown-item text-muted disabled';
            empty.textContent = message;
            dropdown.appendChild(empty);
            open();
        }

        function renderMatches() {
            dropdown.replaceChildren();
            activeIndex = -1;
            if (!matches.length) {
                const empty = document.createElement('button');
                empty.type = 'button';
                empty.className = 'dropdown-item text-muted disabled';
                empty.textContent = 'Tidak ditemukan barang yang sesuai dengan pencarian Anda.';
                dropdown.appendChild(empty);
            } else {
                matches.forEach(function (item, index) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'dropdown-item py-2 text-wrap';
                    button.setAttribute('role', 'option');
                    button.dataset.index = String(index);
                    button.id = dropdown.id + '-' + index;
                    const title = document.createElement('span');
                    title.textContent = (item.code ? item.code + ' — ' : '') + String(item[labelField] || '');
                    button.appendChild(title);
                    if (item.extra) {
                        const extra = document.createElement('small');
                        extra.className = 'text-muted d-block';
                        extra.textContent = item.extra;
                        button.appendChild(extra);
                    }
                    dropdown.appendChild(button);
                });
            }
            open();
        }

        function select(index) {
            const item = matches[index];
            if (!item) return;
            if (input.dataset.autocompleteTarget) {
                const target = document.querySelector(input.dataset.autocompleteTarget);
                if (target) target.value = item[valueField];
            }
            input.value = (input.name === 'search' ? item.code : '') || item[input.dataset.autocompleteInputValue || labelField] || item.code || '';
            input.dispatchEvent(new CustomEvent('teraposautocomplete:select', { detail: item }));
            close();
        }

        input.addEventListener('focus', render);
        input.addEventListener('click', render);
        input.addEventListener('input', function () {
            if (input.dataset.autocompleteTarget) {
                const target = document.querySelector(input.dataset.autocompleteTarget);
                if (target) target.value = '';
            }
            render();
        });
        input.addEventListener('keydown', function (event) {
            const buttons = Array.from(dropdown.querySelectorAll('[role="option"]'));
            if (dropdown.style.display === 'none' && event.key !== 'Escape') return;
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                activeIndex = Math.min(activeIndex + 1, buttons.length - 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
            } else if (event.key === 'Enter' && dropdown.style.display !== 'none' && matches.length) {
                event.preventDefault();
                event.stopImmediatePropagation();
                select(activeIndex >= 0 ? activeIndex : 0);
                return;
            } else if (event.key === 'Escape') {
                close();
                return;
            } else {
                return;
            }
            buttons.forEach(function (button, index) {
                button.classList.toggle('active', index === activeIndex);
                button.setAttribute('aria-selected', String(index === activeIndex));
            });
            if (buttons[activeIndex]) {
                input.setAttribute('aria-activedescendant', buttons[activeIndex].id);
                buttons[activeIndex].scrollIntoView({block: 'nearest'});
            }
        });
        dropdown.addEventListener('mousedown', function (event) {
            const button = event.target.closest('[role="option"]');
            if (button) {
                event.preventDefault();
                select(Number(button.dataset.index));
            }
        });
        document.addEventListener('mousedown', function (event) {
            if (event.target !== input && !dropdown.contains(event.target)) close();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-terapos-autocomplete]').forEach(initAutocomplete);
    });

    window.TeraposAutocomplete = { init: initAutocomplete };
})();
