# Security Settings — Pickleball Court Booking System

**Student:** Jonard P. Osa

The updated handout no longer derives a personal seed from the student number. Every student uses the
same fixed security settings; the exact values below are the ones implemented in this system. They are
defined once in `seed_params()` (`src/seed.php`) and read everywhere else, so no page invents its own
numbers.

| Parameter | Fixed value | Where it is used |
|---|---|---|
| Min username length | **6 characters** | `validate_username()` |
| Max username length | **20 characters** | `validate_username()` |
| Min password length | **8 characters** | `validate_password()`, `validate_new_password()` |
| Max password length | **64 characters** | `validate_password()`, `validate_new_password()` |
| Max length of each name field | **50 characters** | `validate_name()` for First/Middle/Family Name |
| Failed log-ins before “Forgot Password?” appears | **2 consecutive failures** | `public/login.php` (`$showForgot`), `src/lockout.php` |
| Lockout tier 1 (3 failed log-ins) | **10 seconds (demo; standard 15s)** | `record_login_failure()` |
| Lockout tier 2 (3 more) | **30 seconds** | `record_login_failure()` |
| Lockout tier 3 (3 more) | **60 seconds** | `record_login_failure()` |
| OTP expiry | **5 minutes** | `otp_create()`, the OTP e-mails |
| Idle session timeout | **10 minutes** | `idle_deadline()`, `src/layout.php` |
| IP block threshold (failures in 10 min, any account) | **10 failures** | `maybe_block_ip()`, dashboard, `monitor.php` |
| Authentication questions | **user picks any 3 different questions from the bank** | `public/register.php`, `src/validation.php` |

## Authentication questions (section 5)

The bank has eight questions (Q1–Q8). Registration shows the whole bank in three drop-downs; the player
must choose three **different** questions. A question already chosen in one list disappears from the other
two lists, and the server re-checks that the three codes are valid and distinct. The chosen codes are
stored in `auth_answers` and are the only questions `forgot_password.php` later offers.

## Fixed rules that are not in the settings table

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
php scripts/selftest.php      → checks every value above against seed_params(), the database and the UI
```

The lockout countdown shown while locked reads exactly **15 s**, then **30 s**, then **60 s** — no
rounding, no client-side invention: the seconds come from the database (`users.locked_until`).
