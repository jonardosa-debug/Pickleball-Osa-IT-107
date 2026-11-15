# System Proposal (Appendix A)

**Checkpoint 1 form — submitted for approval before registration coding began.**

| | |
|---|---|
| **System name** | Pickleball Court Booking System |
| **Who uses it** | Members of a barangay / campus pickleball club who reserve courts online, and one administrator who watches the security of the system. |
| **What it stores** | Players' names, addresses, contact numbers, age, e-mail, login credentials (hashed), three security answers (hashed), court bookings, and a small amount of health information used only for safety during play. |
| **Why accounts need protecting** | The system holds **personal information** and **sensitive personal information** (health/medical notes) under RA 10173, plus a booked resource that an attacker could take over. A stolen account reveals the owner's identity, contact details and medical notes, and lets an attacker cancel or occupy the owner's court reservations. |
| **Sensitive field to encrypt (protection 13)** | **Medical Notes / Allergies** — stored AES-256 (`openssl_encrypt`, random IV) in `users.medical_notes_enc`; decrypted only to show it to its owner on the Profile page. |
| **Prospect-name status** | Name is unique in class (first come, first served) — *Pickleball Court Booking System*. |

## System fields (at least four, at least three different kinds)

| Field name | Kind | Required? | Rule | Error message |
|---|---|---|---|---|
| Emergency Contact Number | formatted number | Required | 11 digits, starts with `09` (`^09\d{9}$`) | `Contact number must be 11 digits and start with 09.` |
| Skill Level | dropdown | Required | Server checks the value against `Beginner, Intermediate, Advanced, Pro` — anything else is rejected | `Please select a valid skill level.` |
| Years Playing | number | Required | Whole number, 0–60 (1–2 digits) | `Years playing must be a whole number between 0 and 60.` |
| Preferred Court | dropdown | Required | Server checks the value against `Court 1 … Court 4` | `Please select a valid court.` |
| Medical Notes / Allergies | free text (optional) | Optional | Letters, numbers, commas, periods, hyphens and spaces; ≤ 500 characters; encrypted at rest | `Medical notes may contain letters, numbers, commas, periods, hyphens and spaces only.` |

Kinds covered: **formatted number, dropdown (×2), number, free text** — five fields, four kinds, satisfying
the “at least four fields of at least three different kinds” rule.

Every one of these has its own server-side rule in `src/validation.php → validate_system_fields()`, its own
message under its own field on the form, and the same rule re-checked when JavaScript is switched off
(protection S3). Full list: `docs/ERROR_MESSAGE_MAPPING.md`.

## Why each field is needed (privacy justification)

| Field | Justification |
|---|---|
| Emergency Contact Number | Safety requirement for an online sport booking: an injured player on court must be reachable. |
| Skill Level | Lets the club pair players of similar ability in a session; also shown when the court is booked. |
| Years Playing | Same purpose as skill level — a quick sanity check of experience used for grouping. |
| Preferred Court | Personalisation: the booking form pre-selects the court the member plays at most. |
| Medical Notes / Allergies | Optional health information that may need to be known if a player collapses or has an allergic reaction during play. Because it is health data it is classified as sensitive personal information and is encrypted at rest. |

See `docs/PRIVACY_NOTE.md` for the full RA 10173 classification.

---

**Instructor's decision:** ☐ Approved &nbsp;&nbsp; ☐ Revise and resubmit
**Signature and date:** ____________________
