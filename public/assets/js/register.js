/* global window, document, fetch */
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

        var s = window.PB_SEED || {};
        var nameMax = parseInt(form.getAttribute('data-name-max') || '50', 10);
        var usernameMin = parseInt(form.getAttribute('data-username-min') || '6', 10);
        var usernameMax = parseInt(form.getAttribute('data-username-max') || '20', 10);
        var passwordMin = parseInt(form.getAttribute('data-password-min') || '8', 10);

        /* Middle name character counter, so the maximum is always visible. */
        var middleEl = document.getElementById('middle_name');
        var middleCount = document.getElementById('middle_name-count');
        if (middleEl && middleCount) {
            var paintMiddleCount = function () {
                var len = Array.from(middleEl.value).length;
                middleCount.textContent = len + '/' + nameMax;
                middleCount.className = 'char-count' +
                    (len > nameMax ? ' over' : (len >= nameMax - 3 ? ' near' : ''));
            };
            middleEl.addEventListener('input', paintMiddleCount);
            paintMiddleCount();
        }

        /* ID Number accepts digits only and formats itself as xxxx-xxxx. */
        var idInput = document.getElementById('id_number');
        if (idInput) {
            idInput.addEventListener('input', function () {
                var digits = idInput.value.replace(/\D/g, '').slice(0, 8);
                idInput.value = digits.length > 4
                    ? digits.slice(0, 4) + '-' + digits.slice(4)
                    : digits;
            });
        }

        var fields = [
            'id_number', 'first_name', 'middle_name', 'family_name', 'extension', 'birthdate',
            'purok_street', 'barangay', 'municipality', 'province', 'country', 'zip_code',
            'email', 'username', 'password', 'password_confirm',
            'auth_question_1', 'auth_question_2', 'auth_question_3',
            'auth_answer_1', 'auth_answer_2', 'auth_answer_3',
            'emergency_contact', 'skill_level', 'years_playing', 'preferred_court',
            'medical_notes', 'consent', 'captcha'
        ];

        function errorBox(name) {
            return document.getElementById(name + '-error');
        }

        function setError(name, message) {
            var box = errorBox(name);
            var input = document.getElementById(name);
            if (box) { box.textContent = message || ''; }
            if (input) {
                if (message) {
                    input.setAttribute('aria-invalid', 'true');
                } else {
                    input.removeAttribute('aria-invalid');
                }
            }
        }

        var summary = document.getElementById('client-error-summary');

        function clearAll() {
            fields.forEach(function (name) { setError(name, ''); });
            if (summary) { summary.hidden = true; }
        }

        function value(name) {
            var el = document.getElementById(name);
            return el ? String(el.value || '') : '';
        }

        function validateName(name, label, required) {
            var v = value(name).trim();
            if (v === '') {
                return required ? label + ' is required.' : '';
            }
            if (v.length < 2) { return label + ' must be at least 2 characters.'; }
            if (v.length > nameMax) { return label + ' must be at most ' + nameMax + ' characters.'; }
            if (/\d/.test(v)) { return 'Numbers are not allowed in ' + label + '.'; }
            if (/[^\p{L} ]/u.test(v)) { return 'Special characters are not allowed in ' + label + '.'; }
            if (v.indexOf('  ') !== -1) { return 'Double space is not allowed.'; }
            if (v.toLocaleUpperCase() === v && /\p{L}/u.test(v)) { return 'Do not use all capital letters.'; }
            if (/(\p{L})\1{2}/iu.test(v)) { return 'Three consecutive identical letters are not allowed.'; }
            var words = v.split(/\s+/);
            for (var i = 0; i < words.length; i++) {
                if (!words[i]) { continue; }
                var first = words[i].charAt(0);
                var rest = words[i].slice(1);
                if (first !== first.toLocaleUpperCase()) {
                    return 'First letter of your name must be capital.';
                }
                if (rest !== rest.toLocaleLowerCase()) {
                    return 'Each word must start with a capital letter and the rest small.';
                }
            }
            return '';
        }

        function ageFromBirthdate(birthdate) {
            if (!birthdate) { return null; }
            var b = new Date(birthdate + 'T00:00:00');
            if (isNaN(b.getTime())) { return null; }
            var today = new Date();
            var age = today.getFullYear() - b.getFullYear();
            var m = today.getMonth() - b.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < b.getDate())) { age--; }
            return age;
        }

        function strength(password) {
            var classes = 0;
            if (/[a-z]/.test(password)) { classes++; }
            if (/[A-Z]/.test(password)) { classes++; }
            if (/\d/.test(password)) { classes++; }
            if (/[^A-Za-z0-9]/.test(password)) { classes++; }
            var common = ['password', 'password1', 'password123', '12345678', 'qwerty123', 'letmein', 'pickleball', 'pickleball123'];
            if (password.length < passwordMin || classes <= 1 || common.indexOf(password.toLowerCase()) !== -1) {
                return 'Weak';
            }
            if (classes >= 4 && password.length >= passwordMin + 4) { return 'Strong'; }
            return classes >= 2 ? 'Medium' : 'Weak';
        }

        function paintStrength() {
            var password = value('password');
            var label = strength(password);
            var fill = document.getElementById('strength-fill');
            var text = document.getElementById('strength-label');
            if (!fill || !text) { return; }
            fill.className = 'strength-fill' + (label === 'Strong' ? ' strong' : (label === 'Medium' ? ' medium' : ''));
            fill.style.width = password ? (label === 'Strong' ? '100%' : (label === 'Medium' ? '62%' : '28%')) : '0';
            text.textContent = password ? label : 'Strength: —';
            text.className = 'strength-label';
        }

        function validateAll(scope) {
            clearAll();
            var firstInvalid = null;
            function fail(name, message) {
                if (!message) { return; }
                if (scope && scope.indexOf(name) === -1) { return; }
                setError(name, message);
                if (!firstInvalid) { firstInvalid = document.getElementById(name); }
            }

            var id = value('id_number').trim();
            if (!id) { fail('id_number', 'ID Number is required.'); }
            else if (!/^\d{4}-\d{4}$/.test(id)) { fail('id_number', 'ID Number must follow the format xxxx-xxxx.'); }

            fail('first_name', validateName('first_name', 'First Name', true));
            fail('middle_name', validateName('middle_name', 'Middle Name', false));
            fail('family_name', validateName('family_name', 'Family Name', true));

            var ext = value('extension');
            if (ext === 'Other') {
                var other = value('extension_other').trim();
                if (!other) { fail('extension', 'Please type your name extension.'); }
                else if (['I', 'II', 'III', 'IV', 'IX', 'X'].indexOf(other) === -1) {
                    fail('extension', 'Name extension must be one of I, II, III, IV, IX or X.');
                }
            }

            var birth = value('birthdate');
            if (!birth) { fail('birthdate', 'Birthdate is required.'); }
            else {
                var age = ageFromBirthdate(birth);
                if (age === null) { fail('birthdate', 'Please enter a valid birthdate.'); }
                else if (new Date(birth + 'T00:00:00') > new Date()) { fail('birthdate', 'Birthdate cannot be in the future.'); }
                else if (age < 18) { fail('birthdate', 'You must be at least 18 years old to register.'); }
                else if (age > 120) { fail('birthdate', 'Please enter a valid birthdate.'); }
            }

            var street = value('purok_street').trim();
            if (!street) { fail('purok_street', 'Purok / Street is required.'); }
            else if (street.length < 3 || street.length > 50) { fail('purok_street', 'Purok / Street must be 3–50 characters.'); }
            else if (!/^[A-Za-z0-9 ]+$/.test(street)) { fail('purok_street', 'Purok / Street may contain letters, digits and spaces only.'); }
            else if (street.indexOf('  ') !== -1) { fail('purok_street', 'Double space is not allowed.'); }

            ['barangay', 'municipality', 'province', 'country'].forEach(function (name) {
                var label = name === 'municipality' ? 'Municipality / City' : (name.charAt(0).toUpperCase() + name.slice(1));
                var v = value(name).trim();
                if (!v) { fail(name, label + ' is required.'); }
                else if (v.length < 2 || v.length > 50) { fail(name, label + ' must be 2–50 characters.'); }
                else if (!/^[\p{L} ]+$/u.test(v)) { fail(name, label + ' may contain letters and spaces only.'); }
                else if (v.indexOf('  ') !== -1) { fail(name, 'Double space is not allowed.'); }
                else {
                    var words = v.split(/\s+/);
                    for (var i = 0; i < words.length; i++) {
                        if (!words[i]) { continue; }
                        if (words[i].charAt(0) !== words[i].charAt(0).toLocaleUpperCase() ||
                            words[i].slice(1) !== words[i].slice(1).toLocaleLowerCase()) {
                            fail(name, 'Each word in ' + label + ' must start with a capital letter and the rest small.');
                            break;
                        }
                    }
                }
            });

            var zip = value('zip_code').trim();
            if (!zip) { fail('zip_code', 'ZIP Code is required.'); }
            else if (!/^\d{4}$/.test(zip)) { fail('zip_code', 'ZIP Code must be exactly 4 digits.'); }

            var email = value('email').trim();
            if (!email) { fail('email', 'Email is required.'); }
            else if (/\s/.test(email)) { fail('email', 'Email must not contain spaces.'); }
            else if (email.length > 100) { fail('email', 'Email must be at most 100 characters.'); }
            else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { fail('email', 'Please enter a valid email address.'); }

            var username = value('username').trim();
            if (!username) { fail('username', 'Username is required.'); }
            else if (!/^[A-Za-z]/.test(username)) { fail('username', 'Username must start with a letter.'); }
            else if (!/^[A-Za-z][A-Za-z0-9]*$/.test(username)) { fail('username', 'Username may contain letters and digits only.'); }
            else if (username.length < usernameMin) { fail('username', 'Username must be at least ' + usernameMin + ' characters.'); }
            else if (username.length > usernameMax) { fail('username', 'Username must be at most ' + usernameMax + ' characters.'); }
            else if (window.PB_USERNAME_TAKEN) { fail('username', 'This username is already taken.'); }

            var password = value('password');
            if (!password) { fail('password', 'Password is required.'); }
            else if (password.length < passwordMin) { fail('password', 'Password must be at least ' + passwordMin + ' characters.'); }
            else if (password.length > 64) { fail('password', 'Password must be at most 64 characters.'); }
            else if (strength(password) === 'Weak') { fail('password', 'Password is too weak. Mix uppercase letters, lowercase letters, numbers and symbols.'); }
            if (password !== value('password_confirm')) { fail('password_confirm', 'Passwords do not match.'); }

            var chosenQuestions = {};
            [1, 2, 3].forEach(function (i) {
                var name = 'auth_question_' + i;
                var label = ['A', 'B', 'C'][i - 1];
                var v = value(name).trim();
                if (!v) {
                    fail(name, 'Question ' + label + ' is required.');
                } else if (chosenQuestions[v]) {
                    fail(name, 'Question ' + label + ' must be different from question ' +
                        ['A', 'B', 'C'][chosenQuestions[v] - 1] + '.');
                } else {
                    chosenQuestions[v] = i;
                }
            });

            [1, 2, 3].forEach(function (i) {
                var name = 'auth_answer_' + i;
                var v = value(name).trim();
                if (!v) { fail(name, 'Answer to question ' + ['A', 'B', 'C'][i - 1] + ' is required.'); }
                else if (v.length < 2 || v.length > 50) { fail(name, 'Answer to question ' + ['A', 'B', 'C'][i - 1] + ' must be 2–50 characters.'); }
                else if (!/^[\p{L} ]+$/u.test(v)) { fail(name, 'Answer to question ' + ['A', 'B', 'C'][i - 1] + ' may contain letters and spaces only.'); }
                else if (v.indexOf('  ') !== -1) { fail(name, 'Double space is not allowed.'); }
            });

            var contact = value('emergency_contact').trim();
            if (!contact) { fail('emergency_contact', 'Emergency Contact Number is required.'); }
            else if (!/^09\d{9}$/.test(contact)) { fail('emergency_contact', 'Contact number must be 11 digits and start with 09.'); }

            if (!value('skill_level')) { fail('skill_level', 'Skill Level is required.'); }

            var years = value('years_playing').trim();
            if (years === '') { fail('years_playing', 'Years Playing is required.'); }
            else if (!/^\d{1,2}$/.test(years) || parseInt(years, 10) > 60) { fail('years_playing', 'Years playing must be a whole number between 0 and 60.'); }

            if (!value('preferred_court')) { fail('preferred_court', 'Preferred Court is required.'); }

            var notes = value('medical_notes').trim();
            if (notes.length > 500) { fail('medical_notes', 'Medical notes must be at most 500 characters.'); }
            else if (notes && !/^[\p{L}0-9 ,.\-]+$/u.test(notes)) { fail('medical_notes', 'Medical notes may contain letters, numbers, commas, periods, hyphens and spaces only.'); }
            else if (notes.indexOf('  ') !== -1) { fail('medical_notes', 'Double space is not allowed.'); }

            if (!document.getElementById('consent').checked) { fail('consent', 'You must agree to the Privacy Notice to register.'); }

            if (!value('captcha').trim()) { fail('captcha', 'Please solve the CAPTCHA.'); }

            if (firstInvalid) {
                if (summary) { summary.hidden = false; }
                firstInvalid.focus({ preventScroll: false });
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
            return true;
        }

        form.addEventListener('submit', function (event) {
            if (!validateAll()) { event.preventDefault(); }
        });

        /* The registration wizard validates one page at a time. */
        window.PBRegister = {
            validateFields: function (names) { return validateAll(names); },
            validateAll: function () { return validateAll(); }
        };

        /* Live validation after the first attempt. */
        fields.forEach(function (name) {
            var el = document.getElementById(name);
            if (!el) { return; }
            el.addEventListener('blur', function () {
                if (form.getAttribute('data-submitted') === '1') { validateAll(); }
            });
        });
        form.addEventListener('submit', function () { form.setAttribute('data-submitted', '1'); });

        /* Immediate feedback on the fields students test first. */
        [
            ['first_name', 'First Name', true],
            ['middle_name', 'Middle Name', false],
            ['family_name', 'Family Name', true]
        ].forEach(function (spec) {
            var el = document.getElementById(spec[0]);
            if (!el) { return; }
            function checkName() {
                var v = el.value.trim();
                if (v === '' && !spec[2]) { setError(spec[0], ''); return; }
                setError(spec[0], validateName(spec[0], spec[1], spec[2]));
            }
            el.addEventListener('input', function () {
                if (el.value.trim() !== '' || form.getAttribute('data-submitted') === '1') { checkName(); }
            });
            el.addEventListener('blur', checkName);
        });

        if (idInput) {
            function checkId() {
                var v = idInput.value.trim();
                if (v === '') { setError('id_number', ''); return; }
                setError('id_number', /^\d{4}-\d{4}$/.test(v) ? '' : 'ID Number must follow the format xxxx-xxxx.');
            }
            idInput.addEventListener('input', function () {
                if (idInput.value.length === 9) { checkId(); }
            });
            idInput.addEventListener('blur', checkId);
        }

        /* Password strength */
        var passwordEl = document.getElementById('password');
        if (passwordEl) { passwordEl.addEventListener('input', paintStrength); }
        paintStrength();

        /* Age is read-only and recalculated by the browser; the server recalculates too. */
        var birthEl = document.getElementById('birthdate');
        var ageEl = document.getElementById('age_display');
        if (birthEl && ageEl) {
            birthEl.addEventListener('change', function () {
                var age = ageFromBirthdate(birthEl.value);
                ageEl.value = age === null || age < 0 ? '' : String(age);
            });
        }

        /* Security questions: a chosen question disappears from the other lists. */
        var questionSelects = [1, 2, 3].map(function (i) {
            return document.getElementById('auth_question_' + i);
        }).filter(Boolean);
        if (questionSelects.length) {
            var syncQuestions = function () {
                var chosen = {};
                questionSelects.forEach(function (select) {
                    if (select.value) { chosen[select.value] = true; }
                });
                questionSelects.forEach(function (select) {
                    Array.prototype.forEach.call(select.options, function (option) {
                        if (!option.value) { return; }
                        var takenElsewhere = chosen[option.value] && option.value !== select.value;
                        option.hidden = takenElsewhere;
                        option.disabled = takenElsewhere;
                    });
                });
            };
            questionSelects.forEach(function (select) {
                select.addEventListener('change', function () {
                    syncQuestions();
                    if (form.getAttribute('data-submitted') === '1') { validateAll(); }
                });
            });
            syncQuestions();
        }

        /* Name extension Other toggle */
        var extEl = document.getElementById('extension');
        var otherWrap = document.getElementById('extension-other-wrap');
        if (extEl && otherWrap) {
            function toggleOther() {
                var show = extEl.value === 'Other';
                otherWrap.hidden = !show;
                if (!show) {
                    var other = document.getElementById('extension_other');
                    if (other) { other.value = ''; }
                }
            }
            extEl.addEventListener('change', toggleOther);
            toggleOther();
        }

        /* Live username availability. Server still checks on submit. */
        var usernameEl = document.getElementById('username');
        var usernameTimer = null;
        if (usernameEl) {
            usernameEl.addEventListener('input', function () {
                window.PB_USERNAME_TAKEN = false;
                var username = usernameEl.value.trim();
                if (username.length < usernameMin || username.length > usernameMax || !/^[A-Za-z][A-Za-z0-9]*$/.test(username)) {
                    setError('username', '');
                    return;
                }
                if (usernameTimer) { window.clearTimeout(usernameTimer); }
                usernameTimer = window.setTimeout(function () {
                    fetch('api/check_username.php?username=' + encodeURIComponent(username), {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    })
                        .then(function (response) { return response.json(); })
                        .then(function (data) {
                            if (data.available) {
                                window.PB_USERNAME_TAKEN = false;
                                setError('username', '');
                            } else {
                                window.PB_USERNAME_TAKEN = true;
                                setError('username', data.message || 'This username is already taken.');
                            }
                        })
                        .catch(function () { /* server-side check still protects the form */ });
                }, 450);
            });
        }
    });
}());
