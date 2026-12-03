# Error Message Mapping (P6)

**Every validation rule — core fields and system fields — paired with its exact message.**
All of them are produced on the **server** in `src/validation.php` (plus `src/otp.php`,
`public/login.php`, `public/forgot_password.php`, `public/change_password.php`), rendered directly under
the offending field. “Invalid input” is never used.

Legend: **R** = required · **O** = optional · `$n` = fixed value (username min 6 / max 20,
password min 8 / max 64, name max 50).

---

## A. ID Number

| # | Rule | Message shown |
|---|---|---|
| A1 | Not empty (R) | `ID Number is required.` |
| A2 | `^\d{4}-\d{4}$` | `ID Number must follow the format xxxx-xxxx.` |
| A3 | Unique primary key | `This ID Number is already registered.` |

## B. Name fields (First Name, Middle Name, Family Name)

All rules below apply to each of the three fields; the message names the field where the handout requires it.

| # | Rule | Message shown |
|---|---|---|
| B1 | Not empty — First/Family (R), Middle (O) | `First Name is required.` / `Family Name is required.` (Middle Name: no message, empty is legal) |
| B2 | ≥ 2 characters | `First Name must be at least 2 characters.` |
| B3 | ≤ 50 characters (fixed) | `First Name must be at most 50 characters.` |
| B4 | Letters only — no digits | `Numbers are not allowed in First Name.` |
| B5 | Letters and spaces only — no symbols | `Special characters are not allowed in First Name.` |
| B6 | No double space | `Double space is not allowed.` |
| B7 | Not all capital letters | `Do not use all capital letters.` |
| B8 | No three identical letters in a row (any case) | `Three consecutive identical letters are not allowed.` |
| B9 | First letter of every word capital (`juan` → fail) | `First letter of your name must be capital.` |
| B10 | Rest of every word lower case (`JUAN`, `JUAn` → fail) | `Each word must start with a capital letter and the rest small.` |

Handout examples verified: `juan` → B9 · `JUAN` → B7 · `Ju4n` → B4 · `Juan!` → B5 · `Juan  Carlo` → B6 ·
`Juaaan` → B8 · `Juan Carlo` → accepted.

## C. Name Extension (optional dropdown: Jr. / Sr. / Other)

| # | Rule | Message shown |
|---|---|---|
| C1 | Empty is allowed | *(none)* |
| C2 | Value must be `Jr.`, `Sr.` or `Other` | `Please select a valid name extension.` |
| C3 | `Other` requires a typed value | `Please type your name extension.` |
| C4 | Typed value must be `I, II, III, IV, IX, X` (saved exactly as typed, never added to the list) | `Name extension must be one of I, II, III, IV, IX or X.` |

## D. Birthdate and Age

| # | Rule | Message shown |
|---|---|---|
| D1 | Not empty (R) | `Birthdate is required.` |
| D2 | Real date, `Y-m-d` | `Please enter a valid birthdate.` |
| D3 | Not in the future | `Birthdate cannot be in the future.` |
| D4 | Server-recalculated age ≥ 18 (the posted Age value is ignored) | `You must be at least 18 years old to register.` |
| D5 | Age ≤ 120 (implausible date) | `Please enter a valid birthdate.` |

## E. Address (six fields)

| # | Field | Rule | Message shown |
|---|---|---|---|
| E1 | Purok / Street | Not empty (R) | `Purok / Street is required.` |
| E2 | Purok / Street | 3–50 characters | `Purok / Street must be 3–50 characters.` |
| E3 | Purok / Street | Letters, digits, spaces only | `Purok / Street may contain letters, digits and spaces only.` |
| E4 | Purok / Street | No double space | `Double space is not allowed.` |
| E5 | Barangay | Not empty (R) | `Barangay is required.` |
| E6 | Barangay | 2–50 characters | `Barangay must be 2–50 characters.` |
| E7 | Barangay | Letters and spaces only | `Barangay may contain letters and spaces only.` |
| E8 | Barangay | No double space | `Double space is not allowed.` |
| E9 | Barangay | Title case, every word | `Each word in Barangay must start with a capital letter and the rest small.` |
| E10–E15 | Municipality / City | same five rules as Barangay | `Municipality / City is required.` · `Municipality / City must be 2–50 characters.` · `Municipality / City may contain letters and spaces only.` · `Double space is not allowed.` · `Each word in Municipality / City must start with a capital letter and the rest small.` |
| E16–E20 | Province | same five rules | `Province is required.` · `Province must be 2–50 characters.` · `Province may contain letters and spaces only.` · `Double space is not allowed.` · `Each word in Province must start with a capital letter and the rest small.` |
| E21–E25 | Country | same five rules | `Country is required.` · `Country must be 2–50 characters.` · `Country may contain letters and spaces only.` · `Double space is not allowed.` · `Each word in Country must start with a capital letter and the rest small.` |
| E26 | ZIP Code | Not empty (R) | `ZIP Code is required.` |
| E27 | ZIP Code | Exactly 4 digits | `ZIP Code must be exactly 4 digits.` |

## F. E-mail

| # | Rule | Message shown |
|---|---|---|
| F1 | Not empty (R) | `Email is required.` |
| F2 | No whitespace | `Email must not contain spaces.` |
| F3 | ≤ 100 characters | `Email must be at most 100 characters.` |
| F4 | Valid format (`juan@` → fail) | `Please enter a valid email address.` |
| F5 | Unique (stored lowercase) | `This email is already registered.` |

## G. Username

| # | Rule | Message shown |
|---|---|---|
| G1 | Not empty (R) | `Username is required.` |
| G2 | Starts with a letter | `Username must start with a letter.` |
| G3 | Letters and digits only | `Username may contain letters and digits only.` |
| G4 | ≥ 6 characters (fixed) | `Username must be at least 6 characters.` |
| G5 | ≤ 20 characters (fixed) | `Username must be at most 20 characters.` |
| G6 | Unique (live availability check under the field + server check) | `This username is already taken.` |

## H. Password (registration) and Re-enter Password

| # | Rule | Message shown |
|---|---|---|
| H1 | Not empty (R) | `Password is required.` |
| H2 | ≥ 8 characters (fixed) | `Password must be at least 8 characters.` |
| H3 | ≤ 64 characters | `Password must be at most 64 characters.` |
| H4 | Not Weak (definition in `docs/DESIGN_DECISIONS.md` §1) | `Password is too weak. Mix uppercase letters, lowercase letters, numbers and symbols.` |
| H5 | Re-enter matches | `Passwords do not match.` |

## I. Three authentication questions

Registration lists the whole question bank (Q1–Q8) in three drop-downs, and the player must pick three
different questions — nothing is pre-selected. A question already chosen in one list is removed from the
other two lists (client-side); the server re-checks the submitted codes.

| # | Rule | Message shown |
|---|---|---|
| I0 | Each question chosen | `Question A is required.` (also `…question B…`, `…question C…`) |
| I0b | Question code is Q1–Q8 | `Question A must be one of the listed security questions.` |
| I0c | Three different questions (R) | `Question B must be different from question A.` |
| I1 | Each answer not empty (R) | `Answer to question A is required.` (also `…question B…`, `…question C…`) |
| I2 | 2–50 characters | `Answer to question A must be 2–50 characters.` |
| I3 | Letters and spaces only | `Answer to question A may contain letters and spaces only.` |
| I4 | No double space | `Double space is not allowed.` |

## J. Your system fields

| # | Field | Rule | Message shown |
|---|---|---|---|
| J1 | Emergency Contact Number | Not empty (R) | `Emergency Contact Number is required.` |
| J2 | Emergency Contact Number | `^09\d{9}$` | `Contact number must be 11 digits and start with 09.` |
| J3 | Skill Level | Not empty (R) | `Skill Level is required.` |
| J4 | Skill Level | Value ∈ {Beginner, Intermediate, Advanced, Pro} — **server-side list check** | `Please select a valid skill level.` |
| J5 | Years Playing | Not empty (R) | `Years Playing is required.` |
| J6 | Years Playing | Whole number 0–60 | `Years playing must be a whole number between 0 and 60.` |
| J7 | Preferred Court | Not empty (R) | `Preferred Court is required.` |
| J8 | Preferred Court | Value ∈ {Court 1 … Court 4} — **server-side list check** | `Please select a valid court.` |
| J9 | Medical Notes / Allergies (O) | ≤ 500 characters | `Medical notes must be at most 500 characters.` |
| J10 | Medical Notes / Allergies (O) | Letters, numbers, commas, periods, hyphens, spaces only | `Medical notes may contain letters, numbers, commas, periods, hyphens and spaces only.` |
| J11 | Medical Notes / Allergies (O) | No double space | `Double space is not allowed.` |

## K. Privacy consent

| # | Rule | Message shown |
|---|---|---|
| K1 | Checkbox ticked (R, unchecked by default) | `You must agree to the Privacy Notice to register.` |

## L. CAPTCHA, CSRF and silent refusals (all three forms)

| # | Rule | Message shown |
|---|---|---|
| L1 | CAPTCHA correct (server-side, case-insensitive) | `Please solve the CAPTCHA.` (event `CAPTCHA_FAILED`; **not** counted as a failed log-in) |
| L2 | CSRF token present and matching | `403 — Invalid request.` page (event `CSRF_REJECTED`) |
| L3 | Honeypot field empty | **Silent refusal** — fake success, no row written (event `HONEYPOT_TRIGGERED`) |
| L4 | IP blocked (10 failures / 10 min) | `Too many failed attempts from this network. Try again later.` on submit, and a countdown banner `Too many failures from this network.` on reload (event `IP_BLOCKED`) |

## M. Log-in

| # | Rule | Message shown |
|---|---|---|
| M1 | Username + password correct — **identical message for a wrong username and a wrong password** | `Invalid username or password.` |
| M2 | Account locked (3 / 6 / 9 failures → 15 / 30 / 60 s) | `Account temporarily locked.` + `Try again in Ns` live countdown; the Log-in button and the “Please register here” link are rendered disabled **by the server** (`disabled aria-disabled="true"`, non-link) |
| M3 | Forgot-password link appears | `Forgot Password? Reset Here` after 2 consecutive failures (fixed) |

## N. One-time codes (registration, log-in, reset)

| # | Rule | Message shown |
|---|---|---|
| N1 | Code entered | `Enter the 6-digit code.` |
| N2 | No code outstanding | `No active code. Request a new code.` |
| N3 | Three wrong entries (code cancelled, correct one also fails) | `Too many incorrect codes. Request a new code.` |
| N4 | Within 5 minutes (fixed) else expired | `This code has expired. Request a new code.` |
| N5 | Wrong code, attempts left | `The code is incorrect. 2 attempt(s) left.` |
| N6 | Resend within the 60-second cooldown | `Please wait N seconds before requesting another code.` |
| N7 | More than 3 resends in 15 minutes | `Too many codes requested. Try again in 15 minutes.` |

## O. Forgot Password and Change Password

| # | Rule | Message shown |
|---|---|---|
| O1 | Step 1 username not empty | `Username is required.` |
| O2 | Question must be one of the account's three registered questions | `Please choose one of your registered questions.` |
| O3 | Answer and re-enter both filled | `Your Answer and Re-enter Answer are both required.` |
| O4 | The two answers must match before anything is checked | `Answers do not match.` |
| O5 | Answer correct (hash compare; wrong answer counts toward the **same** lockout as log-in) | `Incorrect answer.` — the same message whether or not the username exists, never “no such user” |
| O6 | Recovery session older than its window | `The recovery session expired. Please start again.` |
| O7 | Reset reached but the URL token is missing/wrong/expired (instructor typing the URL) | `403 — The Change Password page can only be opened after the security question and the reset OTP have both been verified. Start the Forgot Password flow again.` |
| O8 | New password reuses any of the last 3 | `You cannot reuse a recent password.` |
| O9 | Re-enter mismatch | `Mismatch Password.` |
| O10 | Success | `Successfully Change Password. You can now log in with your new password.` (+ “Your password was changed” e-mail) |

## P. Booking module (protected area)

| # | Rule | Message shown |
|---|---|---|
| P1 | Court must exist | `Please select a valid court.` |
| P2 | Date within the next 7 days (fixed rule) | `Choose a date within the next 7 days.` |
| P3 | Start hour between opening and closing | `Choose a start time between 6:00 and 21:00.` |
| P4 | 1–3 hours (fixed rule) | `Book between 1 and 3 hours.` |
| P5 | Booking must end before closing | `The booking ends after closing time.` |
| P6 | 2–4 players | `Players must be between 2 and 4.` |
| P7 | Slot not already taken (database unique key on court+date+hour) | `Someone just booked that time. Choose another slot.` |
