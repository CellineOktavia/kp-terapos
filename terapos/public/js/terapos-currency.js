(function () {
    'use strict';
    const selector = '[data-currency]';
    function raw(value) {
        const text = String(value ?? '').trim();
        if (!text) return '';
        return text.replace(/\./g, '').replace(',', '.');
    }
    function number(value) { return Number(raw(value) || 0); }
    function format(value) {
        if (value === '' || value == null) return '';
        return Number(value).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }
    function edit(input) {
        const before = input.value;
        const caret = input.selectionStart ?? before.length;
        const significant = before.slice(0, caret).replace(/[^\d,]/g, '').length;
        const parts = before.replace(/[^\d,]/g, '').split(',');
        const integer = parts[0].replace(/^0+(?=\d)/, '');
        input.value = integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.') +
            (parts.length > 1 ? ',' + parts[1].slice(0, Number(input.dataset.currency || 2)) : '');
        let position = 0, count = 0;
        while (position < input.value.length && count < significant) {
            if (/[\d,]/.test(input.value[position])) count++;
            position++;
        }
        input.setSelectionRange(position, position);
    }
    document.addEventListener('input', function (event) {
        if (event.target.matches(selector)) edit(event.target);
    }, true);
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll(selector).forEach(function (input) {
            input.type = 'text';
            input.inputMode = 'decimal';
            // Blade values use Indonesian decimal commas; preserve their precision.
            edit(input);
        });
    });
    document.addEventListener('submit', function (event) {
        if (event.defaultPrevented) return;
        event.target.querySelectorAll(selector).forEach(function (input) {
            const name = input.name;
            if (!name || input.disabled) return;
            const hidden = document.createElement('input');
            hidden.type = 'hidden'; hidden.name = name; hidden.value = raw(input.value);
            input.removeAttribute('name');
            event.target.appendChild(hidden);
            // Restore if another listener cancels submission or browser stays on page.
            setTimeout(function () { input.name = name; hidden.remove(); }, 0);
        });
    });
    window.TeraposCurrency = { number: number, format: format, raw: raw };
})();
