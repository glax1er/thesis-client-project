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

## _(more questions as they surface during phases)_
