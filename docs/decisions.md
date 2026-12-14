# Decisions

Plain-English record of decisions already made for SPMS, each with its reason.
Client/developer decisions — changing one means editing this file first, then the code.

1. **Roles are the `UserRole` enum: admin, teacher, student, guardian. `label()` is for display only.**
   Because routing and permissions must key off stable values; display labels ("Faculty", "Parent / Guardian") can change without touching logic.

2. **Students and parents have no email. Username login (student ID number, lowercase). The admin creates accounts and resets passwords. No registration, no email verification.**
   Because school-issued IDs are the identifier students and parents actually have; an admin-managed account list avoids fake/self registrations and dead email flows.

3. **Deactivate, never delete. `users.is_active` controls login. A profile's `is_active` means currently enrolled or employed. Deactivating a profile also deactivates its user, in one transaction.**
   Because grade/enrollment history must stay intact and attributable; deactivation ends access immediately without erasing records, and the profile/user pair can never disagree.

4. **History tables use `restrictOnDelete`. Cascade only for children owned by the parent.**
   Because silently cascading would erase grade and audit history; a restrict error forces an explicit deactivate/void decision instead.

5. **Grading rules are data: schemes, self-referencing periods, components, weight profiles, grade scale (lower bound only), status rules, intervention types and suggestions. Status rules can be overridden per class (whole set or nothing). Weights resolve class, then subject, then error.**
   Because schools change grading schemes; editable rows let the admin adjust rules without a code deploy. Whole-set overrides prevent a partial color scale, and a defined resolution order makes "which weights apply?" unambiguous.

6. **Grades use decimal columns and bcmath, rounded once at the end. Status color comes from the rounded total.**
   Because binary float drift must never flip a passing/failing boundary; one rounding point means displayed grade and assigned status always agree.

7. **Score states: blank (pending), missing (counts as zero), zero.**
   Because "not entered yet", "absent", and "scored nothing" are different facts; only missing and zero count against the student immediately, blank blocks completion.

8. **Drafts are recomputed. Posted results are frozen. Calculation is lenient, posting is strict and all-or-nothing.**
   Because teachers iterate on drafts freely, but a posted grade is an official record — posting either succeeds for every student or fails and lists who is incomplete.

9. **Things the database cannot enforce are validated in PHP: score ≤ max, enrollment belongs to the class, period belongs to the class's scheme, weights total 100, nothing editable after approval.**
   Because cross-table coherence cannot be expressed as a simple FK/unique; validating in the service layer (in one transaction, before writing) keeps the same guarantees where the database cannot.

10. **Grading rule records are never deleted from the admin UI, and rule sets are saved complete: at most one default grading scheme; a weight profile's items always total 100.**
    Because grading history must stay interpretable — a past grade's scheme and weights must still resolve — so correcting a rule means editing or unlinking it, never removing it (mirrors decision 3 for people). A single default makes "which scheme applies?" unambiguous when a class names none, and saving a profile's items as one complete set (decision 9) keeps its weights coherent at every moment instead of half-edited.
