// Browsers show <input type="date"> in their own language format. This always shows dd/mm/yyyy.
(function () {
    'use strict';

    var valueProperty = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');

    function label(iso) {
        var parts = /^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}:\d{2}))?/.exec(iso || '');
        if (!parts) { return 'dd/mm/yyyy'; }
        return parts[3] + '/' + parts[2] + '/' + parts[1] + (parts[4] ? ' ' + parts[4] : '');
    }

    function attach(input) {
        if (input.dataset.dateField || input.classList.contains('transfer-date-overlay')) { return; }
        input.dataset.dateField = '1';

        var box = document.createElement('span');
        box.className = 'date-field-box';
        box.style.cssText = 'position:relative;display:block;flex:1 1 auto;min-width:0;';
        input.parentNode.insertBefore(box, input);
        box.appendChild(input);

        var style = getComputedStyle(input);
        var text = document.createElement('span');
        text.setAttribute('aria-hidden', 'true');
        text.style.cssText = 'position:absolute;left:1px;top:1px;bottom:1px;right:40px;display:flex;align-items:center;'
            + 'pointer-events:none;overflow:hidden;white-space:nowrap;border-radius:inherit;';
        text.style.paddingLeft = style.paddingLeft;
        text.style.font = style.font;
        text.style.color = style.color;
        text.style.background = style.backgroundColor === 'rgba(0, 0, 0, 0)' ? '#fff' : style.backgroundColor;
        box.appendChild(text);

        function refresh() { text.textContent = label(valueProperty.get.call(input)); }

        // Scripts on the page also set the value directly, which fires no event.
        Object.defineProperty(input, 'value', {
            configurable: true,
            get: function () { return valueProperty.get.call(input); },
            set: function (value) { valueProperty.set.call(input, value); refresh(); }
        });

        input.addEventListener('input', refresh);
        input.addEventListener('change', refresh);
        input.addEventListener('keydown', function (event) { if (event.key !== 'Tab') { text.style.visibility = 'hidden'; } });
        input.addEventListener('blur', function () { text.style.visibility = ''; refresh(); });
        input.addEventListener('click', function () { if (input.showPicker) { try { input.showPicker(); } catch (e) { /* already open */ } } });
        if (input.form) { input.form.addEventListener('reset', function () { setTimeout(refresh); }); }
        refresh();
    }

    function attachAll() { document.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(attach); }

    // The message is no longer next to the input, so Bootstrap's own rule does not show it.
    var rule = document.createElement('style');
    rule.textContent = '.date-field-box:has(.is-invalid) ~ .invalid-feedback { display: block; }';
    document.head.appendChild(rule);

    document.addEventListener('DOMContentLoaded', function () {
        attachAll();
        new MutationObserver(attachAll).observe(document.body, { childList: true, subtree: true });
    });
})();
