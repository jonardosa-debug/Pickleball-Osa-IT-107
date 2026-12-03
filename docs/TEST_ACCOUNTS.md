# Test Accounts

Three accounts are created by `php scripts/seed_demo.php` (safe to run repeatedly — existing accounts are
skipped). The administrator is **never** created through the registration form; it is made with
`php scripts/create_admin.php`, which refuses to run from the browser.

| Role | Username | ID Number | Password | Inbox | E-mail verified |
|---|---|---|---|---|---|
| **Administrator** | `jonardosa` | `0000-0001` | `Admin#Pickleball2026` | `jonard.osa@csucc.edu.ph` | yes |
| **User** | `jdelacruz` | `2023-0147` | `Player#Pickleball1` | `jdelacruz@example.com` | yes |
| **User** | `mreyes` | `2023-0148` | `Player#Pickleball2` | `mreyes@example.com` | yes |

**Security answers (all three accounts):** `Bantay` · `Maria` · `Rizal`
*(Q8 — What dish did you cook for the first time? · Q3 — Who was your favorite teacher in high school? ·
Q5 — What street did you live on in Grade 1?)* — these are the demo accounts' registered questions;
new registrations pick their own three from the bank.

Passwords are case-sensitive and meet the fixed rules (≥ 8 characters, four character classes → **Strong**).

## Using them on demo day

* **`jonardosa`** — log-in with password **and** OTP, then open *Security Monitoring Dashboard*. Also the
  account for `api/dashboard_data.php` (auto-refresh every 60 s).
* **`jdelacruz`** — has one sample booking (a confirmed reservation shown in *My Bookings*) and can be used
  to show the normal-user view, the Profile page with the decrypted medical note, and the 403 a normal user
  gets on the dashboard URL.
* **`mreyes`** — the “attacked” account in the demo data: the monitoring script's *Account targeted*
  and *OTP guessing* flags are written for this username, and its off-hours log-in produces the
  *Off-hours log-in* flag.

## E-mail on demo day

With `mail.driver = 'log'` (the shipped default) OTP and alert e-mails are written to `logs/mail/*.eml` and
summarised in `logs/mail.log` — open the newest `.eml` in a text editor or mail client to read the six-digit
code. To receive real mail during the demo, set in `config.php`:

```php
'driver' => 'smtp',
'smtp' => ['host' => 'smtp.gmail.com', 'port' => 587, 'username' => 'you@gmail.com',
           'password' => 'xxxx xxxx xxxx xxxx', 'secure' => 'tls'],
```

The Gmail App Password goes only in `config.php`, which is git-ignored — never in Git, never in JavaScript.

## Extra accounts

`php scripts/smoke_test.php` registers throw-away accounts named `smoke……` while it runs. They exist only
to prove the flows work end to end; they are not used for the demo and can be deleted freely.
