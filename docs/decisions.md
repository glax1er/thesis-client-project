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
   _Superseded in part on 2026-12-14 by decision 12: status color and pass/fail are decided on the transmuted term grade, and rounding is two-stage (initial grade rounded to 2 decimals, then transmuted to a whole number). The bcmath/decimal-columns part stands._

7. **Score states: blank (pending), missing (counts as zero), zero.**
   Because "not entered yet", "absent", and "scored nothing" are different facts; only missing and zero count against the student immediately, blank blocks completion.

8. **Drafts are recomputed. Posted results are frozen. Calculation is lenient, posting is strict and all-or-nothing.**
   Because teachers iterate on drafts freely, but a posted grade is an official record — posting either succeeds for every student or fails and lists who is incomplete.

9. **Things the database cannot enforce are validated in PHP: score ≤ max, enrollment belongs to the class, period belongs to the class's scheme, weights total 100, nothing editable after approval.**
   Because cross-table coherence cannot be expressed as a simple FK/unique; validating in the service layer (in one transaction, before writing) keeps the same guarantees where the database cannot.

10. **Grading rule records are never deleted from the admin UI, and rule sets are saved complete: at most one default grading scheme; a weight profile's items always total 100.**
    Because grading history must stay interpretable — a past grade's scheme and weights must still resolve — so correcting a rule means editing or unlinking it, never removing it (mirrors decision 3 for people). A single default makes "which scheme applies?" unambiguous when a class names none, and saving a profile's items as one complete set (decision 9) keeps its weights coherent at every moment instead of half-edited.

11. **Scope: Senior High School only (Grades 11–12). No college.**
    Because the client school serves SHS only. Any college wording, examples or plans from earlier phase notes are dropped.

12. **Grading basis: DepEd Order No. 015, s. 2026 for SY 2026-27 (supersedes DO 8, s. 2015). Passing grade 75. Three-term school calendar (Term 1–3); final grade = average of the three term grades, rounded to the nearest whole number. Components: Written Works (WW), Performance Tasks (PT), Examinations (EX). A term's initial grade is the weighted sum of component percentages; for SY 2026-27 it is converted with an ADJUSTED TRANSMUTATION TABLE (initial 70.00 → 75). From SY 2027-28 there is NO transmutation (zero-based). Pass/fail and status colors are decided on the TRANSMUTED term grade, not the initial grade.**
    Because DO 015 is the basis the school must follow from SY 2026-27; the adjusted table exists so an initial grade of 70 still transmutes to a passing 75. Note: the sources available during development are secondary summaries — the transmutation table, component weights and descriptors must be verified against the official DO 015 s. 2026 Annex D / Table 10 before production use.

13. **A weight profile that has any posted grade using it can no longer be edited. The admin copies it into a new profile and relinks. Profiles with no posted grades stay editable.**
    Because posted grades are frozen records (decision 8) that must stay interpretable; changing the weights behind them would silently rewrite what those grades mean. Copy-and-relink keeps history intact while still letting the rules evolve for new classes.

14. **The student/guardian web pages are a small read-only TEST/DEMO web view. The Android app (later) is the real parent/student channel.**
    Because parents and students will actually use the Android app; the web pages exist so the system can be demonstrated and tested in a browser, without building the mobile feature set twice.

15. **Grade math lives only on the server (GradeCalculator and PeriodGradeService). The browser never computes grades; it shows the results returned after each save.**
    Because two places computing grades would eventually disagree, and what the teacher sees must be exactly what gets posted.

16. **A teacher can only open class offerings assigned to their own teacher profile.**
    Because grades are personal records: a teacher sees and edits only their own classes. Students, guardians and admins have no access to the teacher worksheet.

17. **Scores are editable only while a class period is Not Started or Draft.**
    Because once a term is submitted or approved its grades are official records; changing them silently would break decision 8.

18. **A class offering uses all top-level grading periods (Term 1-3) of its effective scheme.**
    Because the client has not yet said whether SHS subjects run year-long or per semester (see open questions). ASSUMPTION; nothing semester-specific is built around it.

19. **A worksheet shows only the components of the class's effective weight profile. A class with no usable profile cannot open its worksheet.**
    Because a profile may omit a component (Work Immersion has no exam), and grading with a missing or mismatched profile would give wrong grades; the teacher is told to ask the admin.

20. **The teacher worksheet score grid shows server-returned draft results, tracks changed score cells, and marks missing work separately from blank scores. Enter moves focus to the next student in the same assessment column.**
    Because teachers need to encode a class efficiently while preserving the scoring states and server-authoritative grade calculations already defined in decisions 7 and 15.

21. **Teachers submit a term only when every enrolled student has a complete result. Submission posts all results and marks the class period Submitted in one transaction. Admins approve submitted periods, recording who approved and when; approval locks the period.**
    Because a term must not become official for only some students, and approval creates the read-only boundary required by decision 8.

22. **Teachers can select active status-suggested intervention types and record remarks per student and action. Intervention choices remain editable after submission until the class period is approved.**
    Because an intervention is a support plan attached to a student's result, and teachers need to refine that plan until approval makes the period read-only.

23. **Notifications use project-owned `user_notifications`, `notification_deliveries`, and `message_templates` tables.**
    Because each channel needs its own status, retry history, and deduplication behavior.

24. **Term notifications are created only after `PeriodGradeService::submit()` commits. Notification failures never undo or fail a submission.**
    Because a successful grade submission must remain committed even when a delivery channel is unavailable.

25. **SMS delivery uses the `SmsGateway` contract, with the `log` driver as the default, no real credentials in the repository, and queued delivery configured for three tries.**
    Because the project can exercise its delivery workflow without selecting or exposing a production SMS provider.

26. **Message templates are admin-editable database rows with an explicit allowlist of placeholders and seeded defaults.**
    Because school wording can change while rendering remains constrained to the supported notification data.

27. **Attendance is recorded per class offering and date, with one student mark per date. Statuses are Present, Absent, Late, and Excused.**
    Because attendance belongs to a student's subject class on a particular day, and each mark needs one clear state.

28. **Monthly attendance rate is (Present + Late) / (Present + Late + Absent), as a percentage rounded to one decimal place. Excused days count in neither part, and no rate is shown when there are no counted days.**
    Because the rate should reflect days when a student was expected to attend and use consistent decimal rounding.

29. **A teacher may record or edit attendance for any date that is not in the future, only for their own classes. There is no lock yet.**
    Because teachers need to correct same-day and historical marks while future attendance has not occurred.

30. **Students and linked guardians can read attendance summaries for their own records only.**
    Because attendance is personal student information and portal access must follow the existing self and linked-child boundaries.

31. **Guardians see every linked child, including inactive ones; an inactive child shows empty attendance and no grades beyond what was already approved.**
    Because the grade portal already lists linked children the same way and hiding a child would confuse a guardian.

32. **An append-only audit log records changes to grades, scores, attendance, accounts, grading rules and school setup. Only admins can read it, and passwords are never stored in it.**
    Because disputes about grades and records need a trail of who changed what and when.

33. **The application runs on Asia/Manila time.**
    Because attendance dates, scheduled checks and audit times must match the school's day.
