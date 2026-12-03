/**
 * login-clear.js — keep the log-in form empty on page load.
 * Browsers may autofill saved credentials even with autocomplete="off";
 * this clears the fields right after load, unless the server re-filled
 * the username after a failed attempt (a deliberate retry convenience).
 */
(function () {
    'use strict';
    function clearAutoFill() {
        var pairs = [
            ['username', 'password'],
            ['home_username', 'home_password'],
        ];
        pairs.forEach(function (pair) {
            var user = document.getElementById(pair[0]);
            var pass = document.getElementById(pair[1]);
            // The server only re-fills the username after a failed POST;
            // a browser autofill has no matching server intent, so clear it.
            if (user && user.value !== '' && !user.dataset.serverFilled) {
                user.value = '';
            }
            if (pass && pass.value !== '') {
                pass.value = '';
            }
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', clearAutoFill);
    } else {
        clearAutoFill();
    }
    // Some browsers autofill a moment after load; sweep once more.
    window.setTimeout(clearAutoFill, 250);
})();
