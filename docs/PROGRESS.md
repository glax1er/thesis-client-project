# SPMS Progress

_Last updated: 2026-12-14 — Scope revised by client: SHS only, DO 015 s. 2026 grading basis (decisions 11–14). Steps A–B done.
Next: Step C — Admin navigation consolidation (5 sidebar entries + reusable tab layout)._

## Revision (2026-12-14): Steps A–D — SHS rulebook

The client revised the scope (decisions 11–14): Senior High only, DepEd Order 015 s. 2026. The old Phase 2b plan below is superseded by Step D. Work proceeds in four committed steps:

- [x] Step A — Docs: decisions 11–14 recorded (decision 6 superseded in part by 12); "college vs K-12" and "grade level" marked answered (SHS only); seven new open questions (year-long vs semester subjects, SHS descriptors, DO 8 fallback weights, Annex D verification, color cut-offs, zero-based rounding, final grade visibility).
- [x] Step B — Sections (2026-12-14): new migration adds nullable `sections.strand` (free text); `year_level` must be Grade 11 or Grade 12 on create/edit (`YearLevel` enum is the single source of truth; deliberately not cast on the model so legacy rows stay readable); a section with a pre-constraint level may keep it unchanged on edit but cannot switch to another non-SHS level. Code/name stay free text and distinguish classes regardless of level/strand. Form (select + strand input, legacy value kept selectable on edit), list (Strand column) and search (strand included) updated. Verified: `php artisan test` 269 passed; `npm run types:check` clean; `npm run build` OK; Pint + vp clean on changed files. (Dev `spms` DB not migrated — standing rule; migration runs against `spms_test` in tests.)
- [ ] Step C — Admin navigation: sidebar consolidated to Dashboard / People / School Setup / Classes / Grading Rules with a reusable tab layout; all existing routes kept.
- [ ] Step D — Grading rulebook: transmutation/descriptor scale rows, `uses_transmutation`, `period_grades.initial_grade`, calculator rewrite (transmuted term grade), SHS seeder + generated adjusted transmutation table, Grade Scale / Status Colors / Interventions screens, weight-profile lock (decision 13).

## Where we are

Exists: full DB schema + 23 models, grading services, username login with role redirects, role-middleware groups with placeholder role homes, starter-kit UI/tests.
Missing: all domain controllers/pages (admin CRUD, faculty worksheets, portals, notifications, attendance, audit), policies, factories (except User), seeders/demo data, API layer (intentional, later).

## Phase checklist

- [x] Phase 0 — Cleanup and docs (done 2026-12-13)
    - New migration `2026_12_13_131910_phase0_cleanup`: unique `(grading_scheme_id, min_score)` + `(class_offering_id, min_score)`; `restrictOnDelete` on `posted_by`/`approved_by`/`recorded_by`; `guardians.is_active`.
    - `ClassOffering::effectiveWeightProfile()` scheme-match guard; `EnrollmentStatus` enum + cast (single case `enrolled` — ASSUMPTION, see open-questions); Guardian `is_active` fillable+cast.
    - Dead auth pages were already gone; dead tests (`RegistrationTest`, `PasswordResetTest`, `EmailVerificationTest`, `VerificationNotificationTest`) deleted 2026-12-13 (commit `deleted test files`).
    - `docs/decisions.md` (9 decisions) + `docs/open-questions.md` created. Stale starter tests fixed to username/role-home behavior (`AuthenticationTest`, `TwoFactorChallengeTest`, `DashboardTest`, `ProfileUpdateTest`).
    - Verified: `php artisan test` 47 passed / 16 skipped (the dead tests above); `npm run types:check` clean. New `Phase0CleanupTest` 12 tests.
    - Reviewer notes for later: (a) before applying the migration to the real `spms` DB, read-only check for duplicate `min_score`s and non-`enrolled` enrollment statuses (MySQL DDL implicit-commits; enum cast throws on stray values) — needs approval to touch `spms`; (b) Phase 1 guardian CRUD must validate `is_active` explicitly (admin-only), not rely on `$fillable`.
    - 2026-12-13 (Phase 1a approval): read-only checks on `spms` were clean (no duplicate `min_score`s; enrollments only `enrolled`), and `php artisan migrate` on `spms` was a no-op — Phase 0 migration was already applied there (batch 8).
- [ ] Phase 1 — Admin master data CRUD (+ admin sidebar)
    - [x] Phase 1a — Students (done 2026-12-13): admin list/create/edit, deactivate/reactivate (student + user `is_active` in one transaction), admin password reset. `StudentPolicy` + Form Requests, routes under `role:admin`, `students/create` before `students/{student}/*`. Creating a student also creates the student login (username = lowercase student number, decision 2). Student factory added.
    - [x] Account deletion removed from settings (route, controller method, `ProfileDeleteRequest`, delete button/component, old tests replaced with a 405 regression test) — accounts are deactivated, never deleted.
    - Verified: `php artisan test` 62 passed (16 new Student tests); `npm run types:check` clean; Pint + vp fmt/lint clean on changed files.
    - [x] Lists get search + pagination (2026-12-14): students/teachers/guardians index pages search by ID number or name (LIKE wildcards escaped; students also match full name "first last" / "last, first"), 15 per page, search kept in page links (`withQueryString`). Shared `ListSearch` trait + `list-search.tsx`/`pagination-links.tsx` components. List props are now paginators (`students.data` etc.) + `filters.search`.
    - [x] Phase 1b-i — Teachers (2026-12-14): same pattern as students (list/create/edit, deactivate/reactivate profile+user in one transaction, admin password reset), plus `employee_no`. ASSUMPTION: `employee_no` is required on the forms and its lowercase form is the username (see open-questions). `TeacherPolicy` + Form Requests, routes under `role:admin`, sidebar entry. Teacher factory added.
    - [x] Phase 1b-i — Guardians (2026-12-14): same pattern, plus linking/unlinking students with an optional free-text `relationship` on the edit page (already-linked = validation error; unlink removes only the pivot row, 404 if not linked). ASSUMPTIONS: admin-entered username stored lowercase (no ID column to derive from); any existing student may be linked; `is_active` is never accepted from the profile form — only the deactivate/reactivate actions flip it (Phase 0 reviewer note b). `GuardianPolicy` + Form Requests (+ `LinkGuardianStudentRequest`), routes under `role:admin`, sidebar entry. Guardian factory added. No new migration needed (tables + `guardians.is_active` already exist).
    - Verified: `php artisan test` 107 passed (45 net new tests: student search/pagination + teacher + guardian management incl. role datasets); `npm run types:check` clean; `npm run build` OK; Pint + vp fmt/lint clean on changed files.
    - [x] Phase 1b-ii — School Years, Semesters, Sections, Subjects (2026-12-14): structural master data, same pattern (admin-only policies + Form Requests, search by name/code/title/year level/adviser/school-year, 15/page, `create` before `{param}` routes, sidebar entries, factories for all four). School years: unique name, single global `is_current` (marking current clears the others in one transaction). Semesters: belong to a school year, name unique within the year, optional dates (end ≥ start), `is_current` scoped per school year. Sections: unique code, free-text `year_level`, optional adviser teacher. Subjects: unique code/title, `is_active` via dedicated deactivate/reactivate only (never from the profile form). No delete actions anywhere here (FKs restrict; years/semesters are retired by unmarking current). ASSUMPTIONS in `docs/open-questions.md` (current-flag scope, section adviser/year-level, subject weight profile deferred to Phase 2). Class offerings + enrollments are next (1b-iii) since they depend on all of the above.
    - Verified: `php artisan test` 161 passed (54 new tests); `npm run types:check` clean; `npm run build` OK; Pint + vp fmt/lint clean on changed files.
    - [x] Phase 1b-iii — Class Offerings + Enrollments (2026-12-14): same pattern (admin-only policies + Form Requests, search + 15/page, `create` before `{param}` routes, sidebar entries, factories for both, shared `MasterDataOptions` trait for dropdown lists). Offerings: semester+section+subject unique (validated in PHP with the DB constraint), optional teacher/room; create form offers active subjects only while edit keeps a deactivated current subject selectable; grading_scheme_id/weight_profile_id deferred to Phase 2. Enrollments: student+semester unique (any section), status always `enrolled` and never accepted from the form, corrections by editing to another section/semester. No deletes on either (history FKs restrict). ASSUMPTIONS in `docs/open-questions.md`. **Phase 1 complete.**
    - Verified: `php artisan test` 187 passed (26 new tests); `npm run types:check` clean; `npm run build` OK; Pint + vp fmt/lint clean on changed files.
- [ ] Phase 2 — Admin rule settings + idempotent seeders (default K-12 + college example)
    - [x] Phase 2a — Grading schemes, nested periods, grade components, weight profiles (2026-12-14): same pattern (admin-only policies + Form Requests, search + 15/page, `create` before `{param}` routes, sidebar entries, factories for all four). Schemes: unique name, passing grade 0–100, decimal places 0–4, single `is_default` (marking default clears the others in one transaction; having none is allowed, mirroring school years). Periods: optional parent in the same scheme; self/descendant parents rejected (no cycles); `final_weight` optional 0–100 with NO sibling-total rule yet (ASSUMPTION — revisit at Phase 3 aggregation); index indents children by depth. Components: code unique within scheme, max 10 chars. Weight profiles: items saved as a complete set — blank rows excluded, components must belong to the profile's scheme, no duplicate components, weights > 0 with at most 2 decimals totaling exactly 100.00 (bcmath); the form shows a live running total and disables submit until it hits 100. Links: optional `weight_profile_id` on the subject forms; optional `grading_scheme_id` + `weight_profile_id` on class-offering forms (blank scheme = default scheme, blank profile = subject's profile), validated so a chosen profile belongs to the effective scheme (allowed when no scheme resolves — ASSUMPTION). No delete actions on any rule record (decision 10). ASSUMPTIONS in `docs/open-questions.md`.
    - Verified: `php artisan test` 265 passed; `npm run types:check` clean; `npm run build` OK; Pint + vp fmt clean on changed files.
    - [ ] ~~Phase 2b — Grade scale rows, status rules (+ actions), intervention types; idempotent seeders (default K-12 + college example)~~ — superseded 2026-12-14 by the Steps A–D rulebook above (decisions 11–12); executed as Step D.
- [ ] Phase 3 — Faculty class record / period worksheet / POST / print summary
- [ ] Phase 4 — Intervention column + per-class status overrides
- [ ] Phase 5 — Notifications (in-app + SMS log driver, templates, week-5 check)
- [ ] Phase 6 — Student/guardian read-only portals
- [ ] Phase 7 — Attendance
- [ ] Phase 8 — Audit log + hardening (middleware/policy review, rate limit, N+1)
- [ ] Phase 9 — DemoSeeder, docs/system-flow.md, deployment README, final full test run

## Standing rules

- One phase at a time; plan → approval → Pest test-first → `php artisan test` + `npm run types:check` → php/security/react reviewers → conventional commit → update this file → STOP.
- Never edit a migration that already ran; add a new one. Tests use `spms_test` only. Never touch `spms` DB / `migrate:fresh` without asking.
- Business logic in services (reusable by a future `/api` + Sanctum layer). Web app only for now.
- Every route: auth + role middleware. Every controller: a policy (teacher own classes, guardian linked children, student self).
- Every guess: `ASSUMPTION:` comment in code + a line in `docs/open-questions.md`.
- Decisions (9, given by client/developer) are written into `docs/decisions.md` during Phase 0.
