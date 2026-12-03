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
        /* ---------------- Show / hide password ---------------- */
        document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.getAttribute('data-toggle-password'));
                if (!input) { return; }
                var showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                button.textContent = showing ? 'Show' : 'Hide';
                button.setAttribute('aria-pressed', showing ? 'false' : 'true');
            });
        });

        /* ---------------- Lockout countdowns ---------------- */
        document.querySelectorAll('[data-countdown-until]').forEach(function (el) {
            var until = parseInt(el.getAttribute('data-countdown-until'), 10) * 1000;
            var label = el.getAttribute('data-label') || 'Try again in';
            var disableSelector = el.getAttribute('data-disable-selector') || '';
            var reloadOnZero = el.getAttribute('data-reload-on-zero') === '1';

            function disableTargets(disabled) {
                if (!disableSelector) { return; }
                document.querySelectorAll(disableSelector).forEach(function (target) {
                    if (target.tagName === 'A') {
                        if (disabled) {
                            target.setAttribute('data-href', target.getAttribute('href') || '');
                            target.removeAttribute('href');
                            target.setAttribute('aria-disabled', 'true');
                            target.classList.add('disabled-link');
                        } else {
                            var href = target.getAttribute('data-href');
                            if (href) { target.setAttribute('href', href); }
                            target.removeAttribute('aria-disabled');
                            target.classList.remove('disabled-link');
                        }
                    } else {
                        target.disabled = disabled;
                    }
                });
            }

            function tick() {
                var remaining = Math.max(0, Math.ceil((until - Date.now()) / 1000));
                el.textContent = label + ' ' + remaining + 's';
                el.classList.toggle('danger', remaining <= 10);
                disableTargets(remaining > 0);
                if (remaining <= 0) {
                    window.clearInterval(timer);
                    if (reloadOnZero) {
                        window.setTimeout(function () { window.location.reload(); }, 600);
                    }
                }
            }
            disableTargets(true);
            tick();
            var timer = window.setInterval(tick, 1000);
        });

        /* ---------------- Resend OTP cooldown ---------------- */
        document.querySelectorAll('[data-cooldown]').forEach(function (button) {
            var until = parseInt(button.getAttribute('data-cooldown'), 10) * 1000;
            var original = button.getAttribute('data-original-text') || button.textContent;
            button.setAttribute('data-original-text', original);
            button.disabled = true;

            function tick() {
                var remaining = Math.max(0, Math.ceil((until - Date.now()) / 1000));
                if (remaining <= 0) {
                    button.disabled = false;
                    button.textContent = original;
                    window.clearInterval(timer);
                    return;
                }
                button.textContent = 'Resend in ' + remaining + 's';
            }
            tick();
            var timer = window.setInterval(tick, 1000);
        });

        /* ---------------- CAPTCHA refresh ---------------- */
        document.querySelectorAll('[data-captcha-refresh]').forEach(function (button) {
            button.addEventListener('click', function () {
                var img = document.getElementById(button.getAttribute('data-captcha-refresh'));
                if (!img) { return; }
                var base = img.getAttribute('data-src') || img.src.split('?')[0];
                img.src = base + '?t=' + Date.now();
            });
        });

        /* ---------------- Confirmation prompts ---------------- */
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.getAttribute('data-confirm'))) {
                    event.preventDefault();
                }
            });
        });

        /* ---------------- Session end warning ---------------- */
        var body = document.body;
        // warnAfter: seconds counted from page load (or from the last
        // "Stay logged in" click) before the warning appears. Touching,
        // clicking or scrolling the page does NOT stop the countdown —
        // only "Stay logged in" restarts it.
        // warnFor: the countdown length once the warning is showing.
        // While the warning is visible, activity can no longer cancel it —
        // the logout proceeds even if the user starts moving again.
        var warnAfter = parseInt(body.getAttribute('data-warn-after') || '0', 10);
        var warnFor = parseInt(body.getAttribute('data-warn-for') || '0', 10);
        if (warnAfter > 0 && warnFor > 0) {
            var warningTimer = null;
            var countdownTimer = null;
            var modal = document.getElementById('idle-modal');
            var countEl = document.getElementById('idle-count');
            var stayBtn = document.getElementById('idle-stay');
            var pingUrl = body.getAttribute('data-ping-url') || '';
            var loginUrl = body.getAttribute('data-login-url') || 'login.php';
            // When the countdown reaches zero, log the user out for real:
            // logout.php destroys the server session, then the login page
            // loads with the "session ended" message.
            var logoutUrl = body.getAttribute('data-logout-url') || '';

            function hideModal() {
                if (modal) { modal.hidden = true; }
            }

            function runCountdown(seconds) {
                if (!modal || !countEl) { return; }
                modal.hidden = false;
                var deadline = Date.now() + Math.max(0, seconds) * 1000;
                countEl.textContent = String(Math.max(0, Math.round((deadline - Date.now()) / 1000)));
                if (countdownTimer) { window.clearInterval(countdownTimer); }
                countdownTimer = window.setInterval(function () {
                    var left = Math.round((deadline - Date.now()) / 1000);
                    countEl.textContent = String(Math.max(0, left));
                    if (left <= 0) {
                        window.clearInterval(countdownTimer);
                        window.location.href = logoutUrl || loginUrl;
                    }
                }, 1000);
            }

            function showWarning() {
                // Once shown, the countdown is final: activity is ignored
                // (see the listeners below) and the logout proceeds.
                runCountdown(warnFor);
            }

            function resetIdle() {
                hideModal();
                if (warningTimer) { window.clearTimeout(warningTimer); }
                if (countdownTimer) { window.clearInterval(countdownTimer); }
                warningTimer = window.setTimeout(showWarning, warnAfter * 1000);
            }

            // Movement does not restart the countdown; only the
            // "Stay logged in" button (a server ping) does.

            if (stayBtn) {
                stayBtn.addEventListener('click', function () {
                    if (pingUrl) {
                        fetch(pingUrl, { credentials: 'same-origin', cache: 'no-store' })
                            .then(function (response) {
                                if (response.status === 401) {
                                    window.location.href = loginUrl;
                                    return;
                                }
                                resetIdle();
                            })
                            .catch(function () { resetIdle(); });
                    } else {
                        resetIdle();
                    }
                });
            }

            resetIdle();
        }
    });
}());
