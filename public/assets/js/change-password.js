/* global window, document */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    ready(function () {
        var password = document.getElementById('password');
        var fill = document.getElementById('strength-fill');
        var label = document.getElementById('strength-label');
        if (!password || !fill || !label) { return; }

        var form = password.closest('form');
        var min = form ? parseInt(form.getAttribute('data-password-min') || '11', 10) : 11;

        function strength(value) {
            var classes = 0;
            if (/[a-z]/.test(value)) { classes++; }
            if (/[A-Z]/.test(value)) { classes++; }
            if (/\d/.test(value)) { classes++; }
            if (/[^A-Za-z0-9]/.test(value)) { classes++; }
            var common = ['password', 'password1', 'password123', '12345678', 'qwerty123', 'letmein', 'pickleball', 'pickleball123'];
            if (value.length < min || classes <= 1 || common.indexOf(value.toLowerCase()) !== -1) { return 'Weak'; }
            if (classes >= 4 && value.length >= min + 4) { return 'Strong'; }
            return classes >= 2 ? 'Medium' : 'Weak';
        }

        function paint() {
            var value = password.value;
            var result = strength(value);
            fill.className = 'strength-fill' + (result === 'Strong' ? ' strong' : (result === 'Medium' ? ' medium' : ''));
            fill.style.width = value ? (result === 'Strong' ? '100%' : (result === 'Medium' ? '62%' : '28%')) : '0';
            label.textContent = value ? result : 'Strength: —';
        }

        password.addEventListener('input', paint);
        paint();
    });
}());
