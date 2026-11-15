# Seed Table — Pickleball Court Booking System

**Student:** Jonard P. Osa · **Student No.:** 2023-0147 · **D1 = 4, D2 = 7**
*(last two digits: D2 = last digit, D1 = second-to-last digit — `2023-0147` → 4 / 7)*

This table is derived from the student number and must appear on the first page of the documentation.
All values are implemented once, in `config.php → seed`, and read everywhere else through
`seed_params()` (`src/seed.php`). The handout example and my values coincide because my last two digits
are the same as the example; the formulas are still applied, not hard-coded.

| Parameter | Formula | Handout example | **Mine (D1=4, D2=7)** | Where it is used |
|---|---|---|---|---|
| Min username length | `6 + (D1 mod 3)` | 7 | **7** | `validate_username()` |
| Max username length | `16 + (D2 mod 5)` | 18 | **18** | `validate_username()` |
| Min password length | `8 + (D2 mod 4)` | 11 | **11** | `validate_password()`, `validate_new_password()` |
| Max length of each name field | `20 + D2` | 27 | **27** | `validate_name()` for First/Middle/Family Name |
| Failed log-ins before “Forgot Password?” appears | `2 + (D1 mod 2)` | 2 | **2** | `public/login.php` (`$showForgot`), `src/lockout.php` |
| Lockout tier 1 (seconds) | `15 + D1` | 19 | **19** | `record_login_failure()` |
| Lockout tier 2 (seconds) | `30 + (2 × D1)` | 38 | **38** | `record_login_failure()` |
| Lockout tier 3 (seconds) | `60 + (4 × D1)` | 76 | **76** | `record_login_failure()` |
| OTP expiry (minutes) | `3 + (D2 mod 3)` | 4 | **4** | `otp_create()`, the OTP e-mails |
| Idle session timeout (minutes) | `5 + (D1 mod 5)` | 9 | **9** | `idle_deadline()`, `src/layout.php` |
| IP block threshold (failures in 10 min, any account) | `8 + D2` | 15 | **15** | `maybe_block_ip()`, dashboard, `monitor.php` |
| Auth question A | `Q[(D2 mod 8) + 1]` | Q8 | **Q8** — *What dish did you cook for the first time?* | registration + forgot password |
| Auth question B | `Q[((D2 + 3) mod 8) + 1]` | Q3 | **Q3** — *Who was your favorite teacher in high school?* | registration + forgot password |
| Auth question C | `Q[((D2 + 5) mod 8) + 1]` | Q5 | **Q5** — *What street did you live on in Grade 1?* | registration + forgot password |

## Derived (not seeded) values

| Item | Value | Reason |
|---|---|---|
| OTP resend cooldown | 60 seconds, visible countdown | section 6.2 fixed rule |
| OTP resend limit | 3 resends per 15 minutes | section 6.2 fixed rule |
| OTP wrong-entry limit | 3 attempts, then the code is cancelled | section 6.2 fixed rule |
| Password history | last **3** hashes | protection 7 fixed rule |
| Account IP block duration | 10 minutes | protection 5 fixed rule |
| Age limit | 18 years old | section 4.6 fixed rule |
| CAPTCHA | 6 random characters, server-side, one-time | section 7 (5–8 characters allowed) |

## Verification

```
php scripts/selftest.php      → includes a check that every seeded value above matches the database/UI
```

The countdown shown while locked reads exactly **19 s**, then **38 s**, then **76 s** — no rounding, no
client-side invention: the seconds come from the database (`users.locked_until`) and the seed table.
