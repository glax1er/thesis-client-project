# Open questions

Questions the client has not answered yet. Every guess in code gets an
`ASSUMPTION:` comment plus a line here.

Format per question:

## <Question>
- **Why it matters:**
- **Assumed for now:**
- **Decided:** (date + answer, once the client responds)

---

## Enrollment statuses beyond `enrolled`?
- **Why it matters:** `EnrollmentStatus` currently has only `Enrolled` (migration default and the only value referenced in code). Phase 1 enrollment screens need to know if dropped/transferred/completed are real states.
- **Assumed for now:** Only `enrolled` exists; no other statuses invented. Code comment: `ASSUMPTION:` in `app/Enums/EnrollmentStatus.php`.
- **Decided:**

## SMS provider and credentials (Phase 5)?
- **Why it matters:** Notification deliveries need a real gateway later; for now the design uses an SMS gateway interface with a log driver and no real credentials.
- **Assumed for now:** Log driver only; provider chosen before Phase 5 implementation.
- **Decided:**

## Can an admin reset the password of a deactivated student?
- **Why it matters:** A deactivated student's login is disabled (decision 3), so a reset has no effect until reactivation; it may be friendlier to allow it so reactivation is one click.
- **Assumed for now:** Allowed (policy checks role admin only, not `is_active`). Code: `app/Policies/StudentPolicy.php::resetPassword`.
- **Decided:**

## Is the student number editable after creation?
- **Why it matters:** The student number is the login username (decision 2); editing it changes how the student logs in.
- **Assumed for now:** Editable by an admin on the edit page; username is kept in sync (lowercase student number) in the same transaction. `contact_no` is free-form (no format validation). No separate student "show" page — the edit page is the detail screen.
- **Decided:**

## _(more questions as they surface during phases)_
