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

## SMS provider, costs, and credentials (Phase 5)?

- **Why it matters:** Notification deliveries need a real gateway and budget later; for now the design uses an SMS gateway interface with a log driver and no real credentials.
- **Assumed for now:** Log driver only; provider chosen before Phase 5 implementation.
- **Decided:**

## Should students also receive SMS notifications?

- **Why it matters:** Students have account notifications and may have phone numbers, while guardian contact details are also available.
- **Assumed for now:** Phase 5a sends in-app notifications to both students and active linked guardians. SMS recipients are the student and active linked guardians when a valid phone number is available, per the Phase 5a task.
- **Decided:**

## Should guardians receive one SMS per subject or a daily digest?

- **Why it matters:** A student may have several class terms posted close together, which can create multiple messages to the same guardian.
- **Assumed for now:** Send one SMS per recipient and posted term result. No digest aggregation is implemented in Phase 5a.
- **Decided:**

## What language should notification messages use?

- **Why it matters:** Students and guardians need messages they can understand, and the current user profiles do not store a language preference.
- **Assumed for now:** Seeded default templates use English. No per-user language selection is implemented in Phase 5a.
- **Decided:**

## What privacy consent is required for SMS notifications?

- **Why it matters:** SMS includes student grade and status information sent to phone numbers stored on student and guardian profiles.
- **Assumed for now:** Phase 5a sends only to active linked student and guardian profiles with a valid stored phone number. Explicit consent tracking is not implemented until the school defines its consent policy.
- **Decided:**

## How should the week-5 grade warning be calculated?

- **Why it matters:** The early warning threshold determines which students and families receive an alert before the first term is complete.
- **Assumed for now:** Starting 28 days after the current semester begins, check the first grading period. Warn when at least two assessment items have counted scores and the untransmuted initial percentage is below 75. Send one warning per student, subject, and term to the student and active linked guardians. The daily command catches up if it was not run exactly on day 28.
- **Decided:**

## Should attendance be recorded per subject or by homeroom?

- **Why it matters:** Per-subject marking can produce several marks per student per day, while homeroom marking has one daily record.
- **Assumed for now:** Per class offering and subject, according to decision 27.
- **Decided:**

## How should late and excused attendance affect the monthly rate?

- **Why it matters:** Schools may count late and excused days differently when reporting attendance.
- **Assumed for now:** Late counts as present; excused is excluded from both numerator and denominator, according to decision 28.
- **Decided:**

## Should an absence send an immediate guardian alert?

- **Why it matters:** An alert changes the timing and volume of guardian messages and could require notification preferences.
- **Assumed for now:** No immediate alert. Monthly summary only.
- **Decided:**

## Are weekends or holidays blocked for attendance entry?

- **Why it matters:** The current school calendar has no holiday or class-day model.
- **Assumed for now:** No weekends or holidays are blocked.
- **Decided:**

## Should attendance records become locked after a time limit?

- **Why it matters:** Corrections may be needed later, but unrestricted edits weaken auditability.
- **Assumed for now:** No attendance lock until a school policy is supplied, according to decision 29.
- **Decided:**

## Should monthly attendance summaries be added to term notification text?

- **Why it matters:** Combining attendance and grades changes notification content and may expose more student information in SMS.
- **Assumed for now:** Keep monthly attendance summaries separate from term notifications.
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

## "Current" flags on school years and semesters?

- **Why it matters:** Both tables have `is_current`, but nothing specifies whether marking one current should clear the others, over what scope (globally or per school year), or whether there must always be exactly one current.
- **Assumed for now:** At most one current school year overall; at most one current semester _per school year_. Marking one current (create or edit checkbox) clears the flag on the others in the same transaction. Having none current is allowed. School years, semesters and sections have no delete action (their FKs restrict deletion); a year/semester is retired by unmarking it current. Code: `app/Http/Controllers/Admin/SchoolYearController.php`, `app/Http/Controllers/Admin/SemesterController.php`, traits in `app/Concerns/*ValidationRules.php`.
- **Decided:**

## Section year level and adviser rules?

- **Why it matters:** `sections.year_level` is a nullable string and `adviser_id` a nullable teacher FK, with no specified set of year levels or adviser eligibility.
- **Assumed for now:** The adviser may be any existing teacher, active or not, or nobody (unchanged). Code: `app/Concerns/SectionValidationRules.php`.
- **Decided:** 2026-12-14 (Step B) — Year level is Grade 11 or Grade 12 only (`YearLevel` enum, decision 11), required on create/edit; a legacy pre-constraint value may stay unchanged on edit but cannot be switched to another non-SHS level. `strand` is nullable free text. Adviser eligibility assumption above stands unanswered.

## Subject weight profile and deactivation effect?

- **Why it matters:** `subjects.weight_profile_id` exists but grading rules (Phase 2 seeders/UI) do not exist yet, so there is nothing to pick from; and it is unspecified whether deactivating a subject should block its existing class offerings.
- **Assumed for now:** Deactivating a subject only flips `is_active`; existing class offerings/history are untouched. Code: `app/Concerns/SubjectValidationRules.php`.
- **Decided:** 2026-12-14 (Phase 2a) — `weight_profile_id` is an optional select on the subject create/edit forms (blank = none). Deactivation effect unchanged: only flips `is_active`.

## Class offering teacher/subject eligibility and grading links?

- **Why it matters:** `class_offerings.teacher_id` is nullable and `grading_scheme_id`/`weight_profile_id` exist but Phase 2 grading rules do not exist yet; subjects can be deactivated after an offering is created.
- **Assumed for now:** The teacher may be any existing teacher (active or not) or nobody yet. The create form offers only active subjects, but validation accepts any existing subject and the edit form keeps a deactivated current subject selectable, so existing offerings stay editable. Code: `app/Concerns/ClassOfferingValidationRules.php`, `app/Concerns/MasterDataOptions.php`.
- **Decided:** 2026-12-14 (Phase 2a) — `grading_scheme_id` (blank = use the default scheme) and `weight_profile_id` (blank = use the subject's profile) are optional selects on the offering forms. A chosen profile must belong to the effective scheme (chosen scheme, else the default); when neither resolves (no scheme chosen and no default exists), the profile is allowed through and re-checked at grade time (`ClassOffering::effectiveWeightProfile()`).

## Must sibling period final weights total 100?

- **Why it matters:** `grading_periods.final_weight` will presumably weight child period grades into their parent (and top-level periods into the final grade). Periods are created one at a time, so enforcing "siblings total 100" on every save would block intermediate states; not enforcing it risks weights that silently do not add up when Phase 3 aggregation lands.
- **Assumed for now:** Only the 0–100 range is validated; no sum rule yet. Revisit when Phase 3 defines period aggregation. Code: `app/Concerns/GradingPeriodValidationRules.php`.
- **Decided:**

## Passing grade units and decimal-places range?

- **Why it matters:** `grading_schemes.passing_grade` (decimal 5,2) has no inherent unit in the schema; the validation caps chosen decide what an admin can enter.
- **Assumed for now:** Passing grade is a percentage (same units as the computed total grade), so 0–100; `decimal_places` limited to 0–4. Code: `app/Concerns/GradingSchemeValidationRules.php`.
- **Decided:**

## Can grading rule records be deleted?

- **Why it matters:** Schemes, periods, components and weight profiles have no `is_active` flag, so "retiring" one needs a rule; Phase 1 master data has no delete actions either.
- **Assumed for now:** No delete actions in the admin UI (decision 10). A component leaves a profile by clearing its weight in the profile form; a scheme stops being default by marking another (or unmarking). Unused records simply stay. Code: Phase 2a routes in `routes/web.php`.
- **Decided:**

## Enrollment corrections: edit-only, status fixed?

- **Why it matters:** Enrollments carry scores/period grades (restrictOnDelete) and `EnrollmentStatus` has only `enrolled`, so there is no specified way to remove, transfer or close an enrollment.
- **Assumed for now:** No delete and no status field on the forms — status is always `enrolled` (a submitted status is ignored). Mistakes are corrected by editing the enrollment to another section/semester (still at most one enrollment per student per semester). The student dropdown includes inactive students, labelled as such. Code: `app/Concerns/EnrollmentValidationRules.php`, `app/Http/Controllers/Admin/EnrollmentController.php`.
- **Decided:**

## College vs K-12 curriculum?

- **Why it matters:** Earlier phase notes assumed a "default K-12 + college example" seeder; the target school levels decide what seed data and wording the system needs.
- **Assumed for now:** n/a — answered before any college seed data was built.
- **Decided:** 2026-12-14 — Senior High School only, under DO 015 s. 2026 (decision 11). No college anywhere.

## Which grade levels does the school serve?

- **Why it matters:** Section year levels, seed data and wizard defaults all depend on the served levels.
- **Assumed for now:** n/a — answered before sections were constrained to fixed year levels.
- **Decided:** 2026-12-14 — Grades 11 and 12 (Senior High School) only (decision 11). Sections use "Grade 11" / "Grade 12" year levels (Step B).

## Are SHS subjects year-long across three terms, or semester-based?

- **Why it matters:** This decides whether a class offering belongs to a school year or a semester (`class_offerings.semester_id`, `enrollments.semester_id`). The DO 015 three-term calendar (decision 12) suggests subjects may run year-long across Terms 1–3, which the current semester model does not express.
- **Assumed for now:** Keep the existing semester model; do NOT build class-period/worksheet screens around it yet (Phase 3 design waits for the answer). Code: `class_offerings`/`enrollments` migrations, Phase 1b-iii screens.
- **Decided:**

## Descriptor labels for SHS under DO 015?

- **Why it matters:** Descriptor rows map a transmuted term grade to a label (e.g. "Proficient"). One secondary source lists Advancing, Benchmarking, Connecting, Developing, Emerging — unclear whether these apply to SHS.
- **Assumed for now:** Descriptors left blank — no descriptor rows seeded; the calculator returns a null descriptor until confirmed. Code: `GradeCalculator` descriptor lookup (Step D).
- **Decided:**

## Grade 12 not yet on Strengthened SHS: confirm the exact DO 8 (2015) SHS weights?

- **Why it matters:** Reports say learners not yet on Strengthened SHS keep DO 8 weights with the adjusted transmutation table. The seeded fallback profile ("Grade 12 not yet on Strengthened SHS (DO 8 2015) core", WW/PT/EX 25/50/25) rests on secondary summaries.
- **Assumed for now:** 25/50/25, flagged `ASSUMPTION:` in the seeder. Also verify all DO 015 weights against Table 10. Code: `database/seeders/SchemeSeeder.php` (Step D).
- **Decided:**

## Verify the full adjusted transmutation table against DO 015 Annex D?

- **Why it matters:** The seeded transmutation bands are generated from a formula derived from published sample rows (Step D), and the sources available are secondary summaries. Known discrepancy: one source prints "0 – 4.67 → 60" while the pattern puts Term Grade 61 at 4.67 (TG 60 starts at 0.00); the pattern is kept and the first band boundary needs checking against Annex D.
- **Assumed for now:** Bands generated by the derived rule (TG 75–100: 70 + 1.18k; TG 60–74: ceil(j·14/3, 2dp)); every band to be verified against the official Annex D before production use. Code: `SchemeSeeder` transmutation generation (Step D).
- **Decided:**

## Green/Yellow/Red status color cut-offs?

- **Why it matters:** Status rules need a minimum score per color; the cut-offs are school-visible labels on every grade report.
- **Assumed for now:** Red from 0, Yellow from 75, Green from 85 (seeded, admin-editable rows). Code: `SchemeSeeder` status rules (Step D).
- **Decided:**

## Rounding of the zero-based term grade (from SY 2027-28, no transmutation)?

- **Why it matters:** Without transmutation, how the initial percentage becomes the term grade (whole number? decimals?) is unspecified in the sources read so far.
- **Assumed for now:** Nearest whole number, half up (bcmath). If transmutation is on but a scheme has no transmutation rows, the calculator falls back to the same zero-based rounding instead of failing the computation. Code: `GradeCalculator::termGrade()` (Step D).
- **Decided:**

## Locked weight profile: may it still be renamed?

- **Why it matters:** Decision 13 freezes a profile once posted grades use it and D6 makes its weights read-only; whether the name (a label, not a rule) may still change is unspecified.
- **Assumed for now:** Yes — scheme and weights are frozen, the name stays editable; everything else about a locked profile is rejected in the Form Request, not just hidden in the UI. Code: `app/Concerns/WeightProfileValidationRules.php`.
- **Decided:**

## Is the final grade (average of the three term grades) shown to parents?

- **Why it matters:** Parent-facing screens (Phase 6 demo web view, later the Android app) need to know whether to display a final grade, term grades only, or both.
- **Assumed for now:** The teacher class summary displays the calculated final grade. The Phase 6 demo portal shows approved term grades only and omits final and provisional averages until parent visibility is decided. Submitted but unapproved grades are hidden.
- **Decided:**

## After a term is posted, how does a teacher correct a grade?

- **Why it matters:** Posted grades are frozen (decisions 8 and 17). Real classes need corrections (a mis-encoded score).
- **Assumed for now:** No correction flow. Teachers cannot edit after Submitted; an admin workaround is out of scope.
- **Decided:**

## How should the provisional final grade be calculated before all three terms are posted?

- **Why it matters:** The class summary can show incomplete year results, but the final grade is defined as the average of all three term grades.
- **Assumed for now:** Average only the posted term grades, rounded to the nearest whole number with half up. Show no number before the first term is posted and label every result Provisional until all three terms are posted. Code comment: `ASSUMPTION:` in `ClassFinalGradeService`.
- **Decided:**

## Does a class offering run all three terms? (decision 18)

- **Why it matters:** If SHS subjects are semestral, a class offering would use only some terms.
- **Assumed for now:** Every class offering uses all top-level periods of its scheme. ASSUMPTION; no semester-specific logic.
- **Decided:**

## What should the admin notification menu be called?

- **Why it matters:** Admins have both a personal inbox and a management group.
- **Assumed for now:** The inbox entry reads "My Notifications" for admins and "Notifications" for other roles; the management group is "Notifications".
- **Decided:**

## Which placeholders may each template event use?

- **Why it matters:** A placeholder without a value would be sent to families as raw text.
- **Assumed for now:** term_posted and week_warning both allow all seven placeholders.
- **Decided:**

## How long may in-app templates be?

- **Why it matters:** Long text does not fit the inbox or the title column.
- **Assumed for now:** Title is required, at most 150 characters; body at most 1000. SMS body is at most 320 before placeholders are filled in, so the sent text can be longer.
- **Decided:**

## What should happen when a template is switched off?

- **Why it matters:** Switching off the term_posted in-app template stops all term notifications, SMS included. A switched-off SMS template records the delivery as skipped with a misleading "no valid mobile number" reason, and makes queued SMS fail.
- **Assumed for now:** Allowed, with the existing sending behaviour unchanged.
- **Decided:**

## Which actions belong in the audit log?

- **Why it matters:** Unlogged actions cannot be investigated later.
- **Assumed for now:** Actions by signed-in users only; seeders, commands and jobs are skipped. Sign-ins, notification reads and SMS retries are not logged. When one record is marked current or default, clearing the flag on the others is not logged.
- **Decided:**

## How long should audit entries be kept?

- **Why it matters:** The table grows with every score and attendance change, and holds personal data.
- **Assumed for now:** Kept indefinitely; no pruning.
- **Decided:**

## What request rate should be allowed?

- **Why it matters:** A limit that is too low would interrupt grade entry.
- **Assumed for now:** 120 state-changing requests per minute per user. Page views are not limited by this rule.
- **Decided:**

## _(more questions as they surface during phases)_
