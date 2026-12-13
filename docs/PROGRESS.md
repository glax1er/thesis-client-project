# SPMS Progress

_Last updated: 2026-12-13 — Phase 1a (Students) implemented and committed (see git log for hash).
Next: Phase 1b — remaining admin master data CRUD. STOP here until "continue"._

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
- [ ] Phase 2 — Admin rule settings + idempotent seeders (default K-12 + college example)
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
