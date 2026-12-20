# Demo accounts (development only)

Created by `php artisan db:seed`. The seeder refuses to run outside the `local` and `testing` environments. Never use these on a real server.

Password for every account: `demo-password-1`

| Role | Username | Notes |
|---|---|---|
| Teacher | teacher1 | Teaches "Core demo subject" and "Work Immersion demo" to STEM 11A |
| Teacher | teacher2 | Teaches "Core demo subject 2" to STEM 11A (use it to check teacher1 cannot open it) |
| Guardian | demoparent1 | Linked to students demo-2026-001 and demo-2026-002 |
| Guardian | demoparent2 | Linked to student demo-2026-003 |
| Students | demo-2026-001 to demo-2026-008 | All enrolled in STEM 11A |

Admin: use your own admin account.