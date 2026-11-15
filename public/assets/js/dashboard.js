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
        var canvas = document.getElementById('failed-chart');
        if (!canvas) { return; }
        var ctx = canvas.getContext('2d');
        var endpoint = canvas.getAttribute('data-endpoint') || '';
        var hourly = [];
        try {
            hourly = JSON.parse(canvas.getAttribute('data-chart') || '[]');
        } catch (e) {
            hourly = [];
        }

        function drawChart(rows) {
            if (!ctx) { return; }
            var width = canvas.width;
            var height = canvas.height;
            ctx.clearRect(0, 0, width, height);

            var padding = { top: 18, right: 12, bottom: 38, left: 38 };
            var chartW = width - padding.left - padding.right;
            var chartH = height - padding.top - padding.bottom;
            var max = 1;
            rows.forEach(function (row) { max = Math.max(max, row.count); });
            max = Math.ceil(max / 5) * 5 || 5;

            ctx.font = '11px Segoe UI, Tahoma, sans-serif';
            ctx.strokeStyle = '#dfe8e1';
            ctx.fillStyle = '#5b6b60';
            ctx.lineWidth = 1;

            var steps = 4;
            for (var s = 0; s <= steps; s++) {
                var y = padding.top + chartH - (chartH * s / steps);
                ctx.beginPath();
                ctx.moveTo(padding.left, y);
                ctx.lineTo(width - padding.right, y);
                ctx.stroke();
                ctx.textAlign = 'right';
                ctx.fillText(String(Math.round(max * s / steps)), padding.left - 7, y + 4);
            }

            if (!rows.length) {
                ctx.textAlign = 'center';
                ctx.fillStyle = '#5b6b60';
                ctx.fillText('No data yet', width / 2, height / 2);
                return;
            }

            var barW = chartW / rows.length;
            rows.forEach(function (row, index) {
                var barH = (row.count / max) * chartH;
                var x = padding.left + index * barW + Math.max(1, barW * 0.16);
                var w = Math.max(2, barW * 0.68);
                var y = padding.top + chartH - barH;
                ctx.fillStyle = row.count > 0 ? '#1b6b3a' : '#dfe8e1';
                ctx.fillRect(x, y, w, barH);
                if (row.count > 0) {
                    ctx.fillStyle = '#0f3d24';
                    ctx.textAlign = 'center';
                    ctx.fillText(String(row.count), x + w / 2, y - 4);
                }
                if (index % 3 === 0) {
                    ctx.save();
                    ctx.translate(x + w / 2, height - 20);
                    ctx.rotate(-0.55);
                    ctx.fillStyle = '#5b6b60';
                    ctx.textAlign = 'right';
                    ctx.fillText(row.label, 0, 0);
                    ctx.restore();
                }
            });

            ctx.strokeStyle = '#9ab5a2';
            ctx.beginPath();
            ctx.moveTo(padding.left, padding.top + chartH);
            ctx.lineTo(width - padding.right, padding.top + chartH);
            ctx.stroke();
        }

        drawChart(hourly);

        var resizeTimer = null;
        window.addEventListener('resize', function () {
            if (resizeTimer) { window.clearTimeout(resizeTimer); }
            resizeTimer = window.setTimeout(function () { drawChart(hourly); }, 200);
        });

        function cell(text) {
            var td = document.createElement('td');
            td.textContent = text === null || text === undefined ? '—' : String(text);
            return td;
        }

        function emptyRow(colspan, text) {
            var tr = document.createElement('tr');
            var td = document.createElement('td');
            td.colSpan = colspan;
            td.className = 'muted';
            td.textContent = text;
            tr.appendChild(td);
            return tr;
        }

        function badge(text, cls) {
            var span = document.createElement('span');
            span.className = 'badge ' + cls;
            span.textContent = text;
            return span;
        }

        function updateSummary(summary) {
            var map = {
                'sum-logins-ok': summary.logins_ok,
                'sum-logins-failed': summary.logins_failed,
                'sum-accounts-locked': summary.accounts_locked,
                'sum-ips-blocked': summary.ips_blocked,
                'sum-otp-sent': summary.otp_sent,
                'sum-otp-failed': summary.otp_failed,
                'sum-alerts': summary.alerts
            };
            Object.keys(map).forEach(function (id) {
                var el = document.getElementById(id);
                if (el) { el.textContent = String(map[id]); }
            });
        }

        function updateTopIps(rows) {
            var body = document.getElementById('top-ips-body');
            if (!body) { return; }
            body.textContent = '';
            if (!rows || !rows.length) {
                body.appendChild(emptyRow(3, 'No failures in the last 24 hours.'));
                return;
            }
            rows.forEach(function (row) {
                var tr = document.createElement('tr');
                tr.appendChild(cell(row.ip_address));
                tr.appendChild(cell(row.failures));
                var td = document.createElement('td');
                td.appendChild(row.blocked ? badge('Blocked', 'high') : badge('Not blocked', 'neutral'));
                tr.appendChild(td);
                body.appendChild(tr);
            });
        }

        function updateFlags(rows) {
            var body = document.getElementById('flags-body');
            if (!body) { return; }
            body.textContent = '';
            if (!rows || !rows.length) {
                body.appendChild(emptyRow(5, 'No flags yet. Run the monitoring script.'));
                return;
            }
            rows.forEach(function (flag) {
                var tr = document.createElement('tr');
                var td = document.createElement('td');
                td.appendChild(badge(flag.severity, String(flag.severity).toLowerCase()));
                tr.appendChild(td);
                tr.appendChild(cell(flag.pattern));
                tr.appendChild(cell(flag.target));
                tr.appendChild(cell(flag.details));
                tr.appendChild(cell(flag.flag_date));
                body.appendChild(tr);
            });
        }

        function updateEvents(rows) {
            var body = document.getElementById('events-body');
            if (!body) { return; }
            body.textContent = '';
            if (!rows || !rows.length) {
                body.appendChild(emptyRow(6, 'No events match the filters.'));
                return;
            }
            rows.forEach(function (event) {
                var tr = document.createElement('tr');
                tr.appendChild(cell(event.created_at));
                var td = document.createElement('td');
                td.appendChild(badge(event.event_type, 'neutral'));
                tr.appendChild(td);
                tr.appendChild(cell(event.username_typed));
                tr.appendChild(cell(event.user_id));
                tr.appendChild(cell(event.ip_address));
                tr.appendChild(cell(event.details));
                body.appendChild(tr);
            });
        }

        var refreshing = false;
        function refresh() {
            if (refreshing || !endpoint) { return; }
            refreshing = true;
            fetch(endpoint, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } })
                .then(function (response) {
                    if (response.status === 401 || response.status === 403) {
                        throw new Error('Session expired');
                    }
                    return response.json();
                })
                .then(function (data) {
                    hourly = data.hourly || [];
                    drawChart(hourly);
                    updateSummary(data.summary || {});
                    updateTopIps(data.top_ips);
                    updateFlags(data.flags);
                    updateEvents(data.events);
                    var updated = document.getElementById('last-updated');
                    if (updated && data.generated_at) { updated.textContent = data.generated_at; }
                })
                .catch(function () {
                    var updated = document.getElementById('last-updated');
                    if (updated) { updated.textContent = 'refresh failed — log in again if this continues'; }
                })
                .finally(function () { refreshing = false; });
        }

        window.setInterval(refresh, 60000);
    });
}());
