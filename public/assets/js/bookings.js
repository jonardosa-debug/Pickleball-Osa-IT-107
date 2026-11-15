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
        var form = document.getElementById('booking-form');
        if (!form) { return; }
        var court = document.getElementById('court_id');
        var start = document.getElementById('start_hour');
        var hours = document.getElementById('hours');
        var quote = document.getElementById('quote');
        var peakFrom = parseInt(form.getAttribute('data-peak-from') || '17', 10);

        function updateQuote() {
            if (!court || !start || !hours || !quote) { return; }
            var option = court.options[court.selectedIndex];
            if (!option || !option.value) {
                quote.textContent = 'Select a court and time';
                return;
            }
            var hourly = parseInt(option.getAttribute('data-hourly') || '0', 10);
            var peak = parseInt(option.getAttribute('data-peak') || '0', 10);
            var startHour = parseInt(start.value, 10);
            var count = parseInt(hours.value, 10);
            var total = 0;
            for (var h = startHour; h < startHour + count; h++) {
                total += h >= peakFrom ? peak : hourly;
            }
            quote.textContent = '₱' + total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        [court, start, hours].forEach(function (el) {
            if (el) { el.addEventListener('change', updateQuote); }
        });
        updateQuote();
    });
}());
