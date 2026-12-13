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

## Teacher login username: employee number?
- **Why it matters:** Teachers need a login username (decision 2), and `teachers.employee_no` is nullable with no separate username field. If some teachers have no employee number, the username cannot simply be derived from it.
- **Assumed for now:** The employee number is required on the admin create/edit forms and the username is its lowercase form, mirroring students. Uniqueness is checked against both `teachers.employee_no` and `users.username`. Code: `app/Concerns/TeacherValidationRules.php`, `app/Http/Controllers/Admin/TeacherController.php`.
- **Decided:**

## Guardian login username: what should it be?
- **Why it matters:** Guardians need a login username, but the `guardians` table has no ID-number column to derive one from (unlike students/teachers), and a guardian may have several children or share a child with another guardian, so a child's student number cannot be the username.
- **Assumed for now:** The admin types the guardian's username on the create/edit forms; it is stored lowercase and must be unique across all users. Code: `app/Concerns/GuardianValidationRules.php`, `app/Http/Controllers/Admin/GuardianController.php`.
- **Decided:**

## Guardian–student linking details?
- **Why it matters:** The pivot's `relationship` column is nullable free text with no specified values, and no rule says which students may be linked (e.g. only active ones) or where linking happens.
- **Assumed for now:** Relationship is optional free text (e.g. "Mother", "Father", "Aunt"). Any existing student can be linked, active or not. Linking/unlinking happens on the guardian edit page; linking an already-linked student is a validation error. Unlinking removes only the pivot row. Code: `app/Http/Controllers/Admin/GuardianController.php`, `app/Http/Requests/Admin/LinkGuardianStudentRequest.php`.
- **Decided:**

## _(more questions as they surface during phases)_
