/* global window, document */
/**
 * Registration wizard: shows one section (page) of the registration form
 * at a time. Without JavaScript every section stays visible and the normal
 * "Create account" button submits the whole form as before.
 */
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
        var form = document.getElementById('register-form');
        if (!form) { return; }

        var steps = Array.prototype.slice.call(form.querySelectorAll('fieldset[data-step]'));
        if (steps.length < 2) { return; }

        var progress = document.getElementById('register-wizard-progress');
        var fill = document.getElementById('register-wizard-fill');
        var bar = document.getElementById('register-wizard-bar');
        var count = document.getElementById('register-wizard-count');
        var title = document.getElementById('register-wizard-title');
        var nav = document.getElementById('register-wizard-nav');
        var back = document.getElementById('register-back');
        var next = document.getElementById('register-next');
        var submit = document.getElementById('register-submit');
        var current = 0;

        form.classList.add('wizard-ready');

        function fieldsOf(step) {
            return Array.prototype.map.call(
                step.querySelectorAll('input[name], select[name], textarea[name]'),
                function (el) { return el.name; }
            );
        }

        function stepIndexOf(el) {
            var step = el.closest ? el.closest('fieldset[data-step]') : null;
            return step ? steps.indexOf(step) : -1;
        }

        function paint() {
            var step = steps[current];
            var number = current + 1;
            var total = steps.length;

            steps.forEach(function (s, i) { s.hidden = i !== current; });
            if (progress) { progress.hidden = false; }
            if (nav) { nav.hidden = false; }
            if (back) { back.hidden = current === 0; }
            if (next) { next.hidden = current === total - 1; }
            if (submit) { submit.hidden = current !== total - 1; }
            if (count) { count.textContent = 'Step ' + number + ' of ' + total; }
            if (title) { title.textContent = step.getAttribute('data-step-title') || ''; }
            if (fill) { fill.style.width = ((number / total) * 100) + '%'; }
            if (bar) {
                bar.setAttribute('aria-valuemax', String(total));
                bar.setAttribute('aria-valuenow', String(number));
            }
        }

        function show(index) {
            current = Math.max(0, Math.min(steps.length - 1, index));
            paint();
            if (current > 0 && progress && window.scrollY > 80) {
                progress.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function stepWithError() {
            var marked = form.querySelector('[aria-invalid="true"]');
            if (marked) {
                var idx = stepIndexOf(marked);
                if (idx !== -1) { return idx; }
            }
            var boxes = form.querySelectorAll('.field-error');
            for (var i = 0; i < boxes.length; i++) {
                if (boxes[i].textContent.trim() !== '') {
                    var j = stepIndexOf(boxes[i]);
                    if (j !== -1) { return j; }
                }
            }
            return -1;
        }

        if (next) {
            next.addEventListener('click', function () {
                var names = fieldsOf(steps[current]);
                var valid = window.PBRegister
                    ? window.PBRegister.validateFields(names)
                    : true;
                if (!valid) { return; }
                show(current + 1);
            });
        }

        if (back) {
            back.addEventListener('click', function () { show(current - 1); });
        }

        /* Enter moves to the next page instead of submitting early. */
        form.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' || current === steps.length - 1) { return; }
            var tag = (event.target.tagName || '').toLowerCase();
            if (tag === 'textarea' || tag === 'button' || tag === 'a') { return; }
            event.preventDefault();
            if (next) { next.click(); }
        });

        /* After validation (client or server), open the page that holds the first error. */
        form.addEventListener('submit', function () {
            var idx = stepWithError();
            if (idx !== -1 && idx !== current) {
                show(idx);
                var marked = form.querySelector('[aria-invalid="true"]');
                if (marked) { marked.focus({ preventScroll: true }); }
            }
        });

        var errorStep = stepWithError();
        var alert = document.querySelector('.alert-error:not([hidden])');
        show(errorStep !== -1 ? errorStep : (alert ? steps.length - 1 : 0));
    });
}());
