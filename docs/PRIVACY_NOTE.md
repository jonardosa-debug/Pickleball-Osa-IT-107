# Privacy Note — RA 10173 (Data Privacy Act of 2012)

The **Pickleball Court Booking System** collects personal information, so Republic Act No. 10173 applies.
This note classifies every field the system collects, states why it is needed, and documents the consent
that registration requires. The same text is published to users on the **Privacy Notice** page
(`public/privacy.php`), linked from the registration form.

## 1. Consent

* The registration form contains an **unchecked** checkbox: *“I have read the Privacy Notice and agree to
  the collection and processing of my personal data in accordance with the Data Privacy Act of 2012
  (RA 10173).”*
* Registration is refused if it is not ticked — server-side, message
  *“You must agree to the Privacy Notice to register.”*
* The **date and time of consent** is stored in `users.consent_at` and shown to the member on the Profile
  page, so consent is provable later.

## 2. Classification of each field

Under RA 10173 §3(l) *personal information* identifies or can identify a person; §3(g) *sensitive personal
information* includes health, disability and similar data, which receives a higher standard of protection.

| Field | Classification | Why it is collected | How it is protected |
|---|---|---|---|
| ID Number | Personal information | Primary key of the account; identifies the member in the club's records | Not displayed publicly; never used for login |
| First / Middle / Family Name, Name Extension | Personal information | To address the member and to match bookings to a real person | Stored as typed (title case enforced); escaped on output |
| Birthdate, Age | Personal information | Legal requirement: members must be 18+; also used for age-group sessions | Age is **re-calculated on the server**; birthdate not shown on any public page |
| Address (Purok/Street, Barangay, Municipality, Province, Country, ZIP) | Personal information | So the club can locate members for league events and emergency contact at the venue | Escaped output; not shown to other members |
| E-mail address | Personal information | Required channel for the verification/log-in/reset OTPs and security alerts | Stored lowercase; masked on screens (`j***@example.com`); never used to tell an attacker whether an account exists |
| Username | Pseudonymous information | Login identifier | Same generic error as a wrong password (no enumeration) |
| Password | Credential | Authentication | **Hashed only** (Argon2id), never stored or e-mailed in clear text |
| Three security answers | Personal information (knowledge factor) | Password recovery when the mailbox is unavailable | **Hashed only**, lower-cased before hashing |
| Emergency Contact Number | Personal information | Safety: if a player is injured on court, someone must be called | Validated as `09…`, shown only to the account owner |
| Skill Level, Years Playing, Preferred Court | Personal information (preferences) | To pair players fairly and pre-select a court | Ordinary account data; escaped on output |
| **Medical Notes / Allergies** | **Sensitive personal information** (health) — §3(g) | Optional safety information that may matter if a member has an allergic reaction or collapse during play | **AES-256 encrypted at rest** with a random IV; decrypted only to show it to its own owner; optional field — leaving it blank costs nothing |
| Booking records | Personal information | The service the system exists for | Visible only to the owner and the administrator |
| Activity log (time, IP, user agent, event) | Personal information (behavioural/security data) | Security monitoring required by the handout (section 13) | Append-only; shown only to the admin; every value escaped; retained for the 24-hour monitoring window plus the log's own retention |

**No field is collected “just in case”.** Each of the five system fields is justified in
`docs/SYSTEM_PROPOSAL.md`; the health field is optional, encrypted, and the only sensitive personal
information the system holds.

## 3. Purpose, sharing and retention

| | |
|---|---|
| **Purpose** | Account registration, court booking, security verification (OTP), fraud/abuse detection and alerting. No marketing, no profiling, no sale of data. |
| **Who can see it** | The member (own data), the administrator (account + security log). No third-party sharing; e-mails go only to the member's own address. |
| **How long** | Account and booking data for the life of the membership (deleted on request). OTP rows expire in 4 minutes and are purged. Activity-log rows are read for the last 24 hours by the monitoring script and kept for audit until an administrator archives them — and can never be edited or deleted by the application. |
| **How it is protected** | Hashing for credentials, AES-256 for health data, prepared statements, CSRF tokens, server-side CAPTCHA, session hardening, IP blocking, security headers, secrets outside the web root. |
| **Your rights** | Access, correction, objection and erasure under RA 10173 §§16–18. Requests go to the system owner below. |
| **Contact** | System owner: **Jonard P. Osa** — `admin@example.com` (test inbox for this build). |

## 4. Data-subject rights in the running system

* **Access / copy** — the Profile page shows the member's own stored data, including the decrypted health
  note and the recorded consent timestamp.
* **Correction** — address and profile fields are editable by the member; the ID Number (primary key) is not.
* **Erasure** — handled by the administrator; deleting an account removes personal rows while the
  append-only security log keeps only the event metadata required for audit (no passwords, answers, OTPs or
  health data are ever written to the log).
