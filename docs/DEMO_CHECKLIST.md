# Self-Test Checklist and Demo Script

Everything below was run against this build. Two harnesses make it repeatable:

```
php scripts/selftest.php       → 51 checks, 0 failed
php scripts/smoke_test.php     → 68 checks, 0 failed (needs the dev server running)
```

## 1. Handout section 18 — self-test checklist

| Done | Test | Expected | How it was verified |
|---|---|---|---|
| [x] | Open the database. Can you read any password, answer, OTP or encrypted field? | No | `users.password_hash` = Argon2id, `auth_answers` = hashes, `otps.otp_hash` = hash, `medical_notes_enc` = `v1.` AES-256-GCM ciphertext (`selftest`: *Password is hashed*, *Security answer is hashed*, *OTP is hashed in DB*, *Medical notes encrypted*) |
| [x] | Turn JavaScript off and register with bad input. Does the server catch it? | Yes | Every rule lives in `src/validation.php`; `selftest`: *Bad registration rejected*, *Validation errors shown*, *Bad registration did not create user* |
| [x] | Fail log-in 3 times, then reload, clear cookies and re-enable the button. Can you get in? | No | Lockout is in `users.locked_until`; `smoke`: *third failure locks the account*, *log-in button is disabled while locked (server side)*, *lockout stored in the database* |
| [x] | Did the alert e-mail arrive, with time, IP and browser? | Yes | `smoke`: *lockout alert e-mail was logged* (`ALERT_EMAIL_SENT`); content in `docs/DESIGN_DECISIONS.md` and `src/alerts.php` |
| [x] | At the OTP step, type your user page's URL. Does it open? | No | `smoke`: *profile is still refused before the OTP* (302 → `/login.php`) |
| [x] | Type the Change Password URL directly. Does it open? | No | `smoke`: *change_password without token is refused (403)* |
| [x] | Enter a wrong OTP 3 times, then the right one. Does the right one work? | No | Third wrong entry cancels the code (`src/otp.php`): *“Too many incorrect codes. Request a new code.”* |
| [x] | Wait past your OTP expiry. Does the old code work? | No | Expiry = 5 minutes (fixed value); expired codes return *“This code has expired. Request a new code.”* and are logged `OTP_FAILED` |
| [x] | Type `' OR '1'='1` as the username. Any SQL error, or a log-in? | No | `selftest`: *SQL injection does not bypass login*, *No SQL error leaked* |
| [x] | Type `<script>alert(1)</script>` as a username at log-in, then open the dashboard. Does an alert pop up? | No | `selftest`: *XSS payload escaped in output*, *XSS payload HTML-encoded* — dashboard values go through `e()` |
| [x] | Delete the CSRF token or the CAPTCHA with the browser tools and submit. Accepted? | No | `smoke`: *POST without CSRF token is refused (403)*, *wrong CAPTCHA blocks the attempt* |
| [x] | Wrong username vs. wrong password: are the messages identical? | Yes | `selftest`: *Same error for non-existent and wrong password* |
| [x] | Change your password to the current one. Accepted? | No | `smoke`: *old password cannot be reused* |
| [x] | Leave a page idle past your timeout. Still logged in? | No | 10-minute idle deadline enforced in `src/bootstrap.php` (`selftest`: *Idle timeout (10 min)*, *enforce_idle_timeout called in bootstrap*) |
| [x] | Log in as a normal user and type the dashboard URL. Does it open? | No | `smoke`: *dashboard refused for a normal user (403)* and `ADMIN_ACCESS_DENIED` is logged |
| [x] | Log out and open the dashboard's JSON endpoint. Any data? | No | `smoke`: *dashboard JSON refused for a normal user (403)*; unauthenticated → 401 |
| [x] | Open `scripts/monitor.php` in the browser. Does it run? | No | CLI-only guard + outside `public/` → *Page Not Found* (`smoke`: *scripts/ is not reachable (404)*) |
| [x] | Is there any button or code path that edits or deletes a log row? | No | No UI, no `UPDATE`/`DELETE` in code, **and** `BEFORE UPDATE`/`BEFORE DELETE` triggers (`smoke`: *activity_log rejects UPDATE/DELETE*) |
| [x] | Search your Git history for your passwords and keys. Found? | No | `.gitignore` excludes `config.php`, `vendor/`, `logs/`; `git log -S "<key>"` returns nothing |
| [x] | Does the countdown match the fixed seconds exactly? | Yes | 10 / 30 / 60 s from `users.locked_until` (demo; standard 15/30/60) (`selftest`: *Tier 1 = 10s (demo)*, *Tier 2 = 30s*, *Tier 3 = 60s*) |

Extra checks the harness runs that the handout also requires: security headers (`X-Frame-Options: DENY`,
`nosniff`, CSP, `no-store`), `/config.php`, `/src/`, `/schema.sql` and `/logs/` all 404, honeypot creates no
user, monitoring script exits 0 and writes de-duplicated flags.

## 2. Demo script (section 17, ~20 minutes)

**Part 1 — Demo (6 min)**

1. Show a **bad input first**: register with `JUAN` → *“Do not use all capital letters.”* under the field;
   then `Juaaan` → *“Three consecutive identical letters are not allowed.”*
2. Complete registration → choose three **different** security questions from the drop-downs (a chosen
   question disappears from the other lists) → **Privacy Notice + consent** → CAPTCHA → *verify* page; read the OTP from the
   inbox (`logs/mail/*.eml` with the log driver) → account activated.
3. **Log in** with password → OTP page → code → session created (`session_regenerate_id` happens here).
4. **Fail 3 times** (wrong password) → 15-second countdown, Log-in button and “Please register here”
   disabled, `LOCKOUT_TIER_1` in the log, **alert e-mail** arrives with attempts, time, IP and user agent.
5. **Forgot Password**: username + CAPTCHA → *“Choose the following question”* (only that account's three
   questions) → answer `Bantay` → reset OTP → **Change Password** → new password (show the reuse refusal
   first) → *“Your password was changed”* e-mail.
6. **Run the script**: `php scripts/monitor.php` → report with the four patterns.
7. **Open the dashboard** as `jonardosa`: summary cards, 24-hour bar chart, top IPs, flags, latest 50 events
   with filters, 60-second auto-refresh.

**Part 2 — Explanation (6 min)**: be ready to explain `src/otp.php`, `src/lockout.php`,
`src/validation.php` and `public/dashboard.php` (or whichever four the instructor picks) in your own words.

**Part 3 — Additional requirement (8 min)**: a new requirement, built live, no AI.

## 3. Suggested attack demos (when asked to “break it”)

| Attack | Where to type it | Expected |
|---|---|---|
| SQL injection | Log-in username `' OR '1'='1` | *Invalid username or password.* — no error leak |
| Stored XSS | Log-in username `<script>alert(1)</script>`, then open the dashboard | payload printed encoded, no alert |
| CSRF | Delete `csrf_token` from any POST (browser tools) | 403, event `CSRF_REJECTED` |
| CAPTCHA skip | Delete the CAPTCHA value and submit | *Please solve the CAPTCHA.* — server refuses |
| Honeypot | Fill the hidden `website` field | looks successful, **no account created** |
| URL jumping | Type `/dashboard.php` as a user, `/change_password.php` bare, `/profile.php` before OTP | 403 / 403 / 302 |
| Brute force | 10 failures from one machine | `IP_BLOCKED`, 10-minute countdown for the whole network |
