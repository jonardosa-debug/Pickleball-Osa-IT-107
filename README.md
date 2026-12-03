# Pickleball Court Booking System

Final laboratory project for **IT 107 — Information Assurance and Security 1** (Caraga State University,
1st Semester A.Y. 2026–2027). The booking system itself is deliberately simple; what must be complete and
secure is how people get into it: registration, e-mail verification, log-in with OTP, lockout, alert e-mails,
password recovery, the thirteen required protections, and the security monitoring dashboard.

* System name (prospect name): **Pickleball Court Booking System**
* Stack: **PHP 8.2, JavaScript, HTML, CSS, MySQL (MariaDB)** — no framework
* Mailer: **PHPMailer 6.9** (vendored in `vendor/`)
* One-time codes: `random_int()` · Sensitive field: **AES-256** via `openssl_encrypt()`

---

## 1. Requirements

| Item | Minimum |
|---|---|
| PHP | 8.1+ (developed on 8.2.12) with `pdo_mysql`, `gd`, `openssl`, `mbstring`, `curl` |
| MySQL / MariaDB | 10.4+ (developed on MariaDB 10.4.32, port 3306) |
| Web server | Apache with `.htaccess`, **or** the PHP built-in server (used for development) |

XAMPP satisfies all of the above.

## 2. Install (fresh machine, ~2 minutes)

```bat
:: 1. Put the folder in the web root
C:\xampp\htdocs\pickleball-system

:: 2. Create your own secrets from the sample (never commit the copy)
copy config.sample.php config.php

:: 3. Create the database, seed the courts and the demo accounts
C:\xampp\php\php.exe scripts\install.php --fresh
C:\xampp\php\php.exe scripts\seed_demo.php

:: 4. Send yourself a test e-mail (Checkpoint 1)
C:\xampp\php\php.exe scripts\send_test_email.php you@example.com

:: 5. Run the self-tests
C:\xampp\php\php.exe scripts\selftest.php
C:\xampp\php\php.exe scripts\smoke_test.php

:: 6. Start the development server
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public router.php
```

Open <http://127.0.0.1:8080>. With Apache (the default XAMPP setup) simply open
<http://localhost/pickleball-system/> — the root `.htaccess` serves `public/index.php` and denies
`config.php`, `src/`, `scripts/` and the other server-side files. The equivalent direct URL is
<http://localhost/pickleball-system/public/index.php>.

> The two test harnesses (`selftest.php`, `smoke_test.php`) expect the built-in server on
> `http://127.0.0.1:8080`; start it with the command above before running them.

> **Note for the built-in server:** the `-t public` flag is required. Without it every `.php` page 404s,
> because `router.php` only exposes the `public/` folder.

## 3. Where things live

```
pickleball-system/
├── config.php            ← real secrets (DB, encryption key, SMTP) — git-ignored
├── config.sample.php     ← same file with fake values — committed
├── router.php            ← built-in-server router: only public/ is reachable
├── database/
│   ├── schema.sql        ← full schema + append-only triggers
│   └── dump.sql          ← submission SQL dump (all tables, test records)
├── docs/                 ← every documentation deliverable (see §5)
├── logs/                 ← error log and mail log — outside the web root, git-ignored
├── public/               ← THE ONLY web-accessible folder
│   ├── assets/css/  assets/js/     ← all styles and scripts (no inline CSS/JS anywhere)
│   ├── api/                       ← JSON endpoints (admin-only for dashboard data)
│   └── *.php                      ← register, login, verify, bookings, dashboard, …
├── scripts/              ← CLI only, never reachable from the browser
│   ├── install.php  seed_demo.php  create_admin.php
│   ├── monitor.php         ← the monitoring script (four attack patterns)
│   ├── send_test_email.php
│   ├── selftest.php        ← 51 checks against a running server
│   └── smoke_test.php      ← 68-check end-to-end flow test
├── src/                  ← bootstrap, validation, OTP, lockout, alerts, mailer, layout
└── vendor/PHPMailer/      ← vendored so a fresh clone works without Composer
```

## 4. Day-to-day commands

| Task | Command |
|---|---|
| Start the dev server | `php -S 127.0.0.1:8080 -t public router.php` |
| Run the monitoring scan | `php scripts/monitor.php` (by hand during the demo; every 15 min in production) |
| Create the admin account | `php scripts/create_admin.php` (the admin can never self-register) |
| Test e-mail | `php scripts/send_test_email.php you@example.com` |
| Full self-test | `php scripts/selftest.php` **and** `php scripts/smoke_test.php` |
| Lint everything | `php -l` on each `.php` file |

OTP e-mails are written to `logs/mail/*.eml` while `mail.driver = 'log'`; switch to `'smtp'` in `config.php`
(Gmail App Password or Mailpit) to send real mail.

## 5. Documentation deliverables

| Deliverable | File |
|---|---|
| System Proposal (Appendix A) | `docs/SYSTEM_PROPOSAL.md` |
| Security settings (fixed handout values) | `docs/SECURITY_SETTINGS.md` |
| Threat Model (Appendix B) | `docs/THREAT_MODEL.md` |
| Design Decisions (every “Your call”) | `docs/DESIGN_DECISIONS.md` |
| Privacy note (RA 10173) | `docs/PRIVACY_NOTE.md` |
| Error Message Mapping | `docs/ERROR_MESSAGE_MAPPING.md` |
| Development Journal (Appendix C) | `docs/DEVELOPMENT_JOURNAL.md` |
| Test accounts | `docs/TEST_ACCOUNTS.md` |
| Self-test checklist + demo script | `docs/DEMO_CHECKLIST.md` |

## 6. Test accounts

| Role | Username | Password | Inbox |
|---|---|---|---|
| Admin | `jonardosa` | `Admin#Pickleball2026` | `jonard.osa@csucc.edu.ph` |
| User | `jdelacruz` | `Player#Pickleball1` | `jdelacruz@example.com` |
| User | `mreyes` | `Player#Pickleball2` | `mreyes@example.com` |

Security answers for all three: **Bantay / Maria / Rizal**. Details in `docs/TEST_ACCOUNTS.md`.

## 7. Git and secrets

`.gitignore` excludes `config.php`, `logs/`, and the local Node prototype. PHPMailer is vendored so the
project runs on a fresh clone without Composer. **No password, App
Password, encryption key or database credential has ever been committed** — the only committed configuration
is `config.sample.php` with placeholder values. Search the history with `git log -p -S "Pickleball"` if you
want to verify it yourself.
