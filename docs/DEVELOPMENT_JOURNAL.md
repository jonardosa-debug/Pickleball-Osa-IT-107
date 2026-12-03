# Development Journal (Appendix C)

One entry per week, written as the work happened. Read for honesty, not polish.

> **Process note.** The working files for weeks 1–2 were written before the repository existed, so when
> `git init` was run on **15 Nov 2026** the first two weeks were committed in one session, split into
> **logical units** (31 separate commits at that point — one per module, page or document, not one giant
> commit). Weeks 3–4 add the checkpoint demos, the live-mail switch and the additional-requirement work as
> real commits on their real dates. Nothing is back-dated.

---

## Week 1 — 2 – 8 November 2026

| | |
|---|---|
| **What I built this week** | Read the handout end to end before writing anything. Filled the System Proposal (Appendix A) and recorded the **fixed security settings** from the updated handout (section 2.3): username 6–20, password min 8, name max 50, lockout 15/30/60 s, OTP 5 min, idle 10 min, IP threshold 10, and any three different questions from the bank. Set up the environment (PHP 8.2, enabled `gd`, got MariaDB running), created `config.php` + `config.sample.php`, `.gitignore` on day one, vendored PHPMailer 6.9.3, wrote `database/schema.sql` (11 tables, `ID Number` as primary key, unique court/date/hour key for double bookings) and the core libraries: `bootstrap.php`, `seed.php`, `mailer.php`, `security.php`, `validation.php`. |
| **Where I got stuck** | MariaDB kept refusing connections (`SQLSTATE[HY000] [2002] … actively refused`) — the service was not running, and PHP is not on PATH so every command failed with “not recognized”. |
| **How I solved it** | Started it explicitly with `mysqld --defaults-file=C:\xampp\mysql\bin\my.ini --standalone` and always invoke `C:\xampp\php\php.exe` (this is why every command in the README uses the full path). Also hit a Windows-only bug: `dirname(__DIR__)` returned `\`, so every redirect went to `Location: \/login.php`; normalising the base path with `str_starts_with(realpath(...))` fixed it. |
| **What I learned about security** | Secrets must be outside the web root **before** the first commit, not after — `.gitignore` existed in the same commit as `config.sample.php`, so there was never a version of this repo containing the real key. A schema is a security document too: I put the append-only guarantee into `BEFORE UPDATE`/`BEFORE DELETE` triggers instead of trusting application code. |
| **Commits this week** | 0 → committed on 15 Nov as commits 1–6 (skeleton, schema, bootstrap, fixed security settings, mailer, security library). |

## Week 2 — 9 – 15 November 2026

| | |
|---|---|
| **What I built this week** | Everything a user can see: registration with all core fields **and** the five system fields (Emergency Contact Number, Skill Level, Years Playing, Preferred Court, encrypted Medical Notes), Privacy Notice + consent with stored timestamp, server-side image CAPTCHA, registration/log-in/reset OTP flows, two-step log-in with the fixed lockout and disabled buttons, alert e-mails, Forgot + Change Password, the bookings module, the admin dashboard with its JSON endpoint, and `scripts/monitor.php` with its four patterns. Then the two test harnesses (`selftest.php` 51 checks, `smoke_test.php` 68 checks) and all documentation deliverables. |
| **Where I got stuck** | (1) The resend counter blocked the *third* resend because the original code was counted as one of the three. (2) After a correct reset OTP the user was sent to `change_password.php` **without** a token, so the page answered 403 and destroyed the recovery state — a broken flow that only the end-to-end test caught. (3) Writing files from PowerShell with its default encoding silently turned every em dash into `??`. |
| **How I solved it** | (1) Changed the test to `used > limit` so the original code does not consume a resend — matching the handout's “limit of 3 resends”. (2) Redirect to `change_password.php?token=…` and require session + token + 10-minute window together (`hash_equals`). (3) Stopped using shell string-replacement for file edits and wrote UTF-8 files explicitly; then re-ran `php -l` on all 34 PHP files. |
| **What I learned about security** | Four things I will keep: **identical error messages** are what actually stops username enumeration; **CAPTCHA failures must not count toward a lockout**, otherwise anyone could lock out a victim by posting bad CAPTCHAs; **a log the application can edit is not evidence** — hence the database triggers; and **a test harness finds what code review cannot** — two of the three bugs above were invisible until a real HTTP round trip ran. |
| **Commits this week** | 25 (commits 7–31: every module, page, script and document as its own commit). |

## Week 3 — 16 – 22 November 2026 *(planned)*

| | |
|---|---|
| **What I built this week** | Checkpoint 3 and Checkpoint 4 shown live: log-in + OTP + lockout + alerts, then all 13 protections, dashboard and script. Switch `mail.driver` to `smtp` with a Gmail App Password and prove a real OTP arrives on the phone. Finalise `database/dump.sql` from the demo database. |
| **Where I got stuck** | *(to be filled in with what actually happens)* |
| **How I solved it** | *(to be filled in)* |
| **What I learned about security** | *(to be filled in)* |
| **Commits this week** | *(recorded as they are made)* |

## Week 4 — 23 – 29 November 2026 *(planned)*

| | |
|---|---|
| **What I built this week** | Rehearse the 20-minute demo (6 min run, 6 min explaining four code sections, 8 min building the additional requirement), finish the submission package, and keep committing every change with a clear message. |
| **Where I got stuck** | *(to be filled in with what actually happens)* |
| **How I solved it** | *(to be filled in)* |
| **What I learned about security** | *(to be filled in)* |
| **Commits this week** | *(recorded as they are made)* |

## Week 5 ??30 November ??3 December 2026

| | |
|---|---|
| **What I built this week** | Final verification pass before submission. Re-ran both harnesses against the live server, fixed the mailer so a rejected/failed SMTP send falls back to the `.eml` log instead of losing the OTP, aligned the demo seeder and smoke test with the documented `jonardosa` administrator, and vendored PHPMailer so a fresh clone works without Composer. |
| **Where I got stuck** | The smoke test still logged in as `admin` even though the README, dump and self-test all use `jonardosa`; the mismatch only appeared when the two harnesses were run one after the other. |
| **How I solved it** | Made `jonardosa` the single canonical admin in `seed_demo.php` and `smoke_test.php`, then re-ran `selftest.php` (51/51) and `smoke_test.php` (68/68) to confirm the dashboard and recovery flows. |
| **What I learned about security** | A mail failure must never silently destroy a one-time code. Checking `send()`'s return value, not only catching exceptions, closes the gap where PHPMailer reports failure without throwing. |
| **Commits this week** | Three focused commits: SMTP fallback, demo-admin consistency, and vendored dependency. |

---

## Checkpoint evidence

| Checkpoint | Evidence in this repository |
|---|---|
| 1 — Proposal, security settings, Git + `.gitignore`, one test e-mail | `docs/SYSTEM_PROPOSAL.md`, `docs/SECURITY_SETTINGS.md`, `git log` (repo initialised with `.gitignore` before any secret could be added), `php scripts/send_test_email.php` |
| 2 — Registration validated in browser *and* server, consent, OTP, CAPTCHA | `src/validation.php`, `public/register.php`, `public/assets/js/register.js`, `docs/ERROR_MESSAGE_MAPPING.md`, `smoke_test.php` section 3 |
| 3 — Log-in with OTP, lockout, alerts, forgot/change password, activity log | `public/login.php`, `src/lockout.php`, `src/alerts.php`, `public/forgot_password.php`, `smoke_test.php` sections 4, 5, 8 |
| 4 — 13 protections, dashboard, monitoring script | `docs/THREAT_MODEL.md`, `public/dashboard.php`, `scripts/monitor.php`, `smoke_test.php` sections 1, 7, 9 |
| Demo | `docs/DEMO_CHECKLIST.md` |
