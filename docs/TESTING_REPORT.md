# Venscora LK testing report

## Executed commands

| Command | Result |
|---|---|
| php artisan migrate --seed | Pass; no pending migrations and seeding completed |
| php artisan db:seed --class=Database\\Seeders\\DatabaseSeeder | Pass; second run completed without duplicate demo rows |
| php artisan test | Pass; 17 tests, 44 assertions |
| php scripts/verify-milestone.php | Pass; 12 local MySQL checks |
| php artisan view:cache | Pass |
| npm run build | Pass; Vite production assets emitted |
| PHP lint across app, database, routes, tests and verification script | Pass |
| php artisan route:list --except-vendor | Pass; 27 routes discovered |

## Automated and local functional evidence

The verification script uses temporary records inside a transaction and
rolls the outer transaction back. It also removes the private uploaded file.
The post-run database counts remained 3 users, 5 suppliers, 1 round, 5
offers, 0 evidence documents, 1 profile, 4 criteria, 5 quality levels, 1
evaluation run, 5 scores and 1 decision.

| Scenario | Actual result | Status |
|---|---|---|
| Inactive user account | EnsureActiveUser returned the login redirect and inactive error path | Pass |
| Supplier create/update | Controller create and update persisted in the transaction fixture | Pass |
| Supplier unique code | Duplicate code raised the database uniqueness error | Pass |
| Private evidence upload | Multipart PDF stored on local_private | Pass |
| Protected evidence download | Authenticated reviewer route returned 200 | Pass |
| Zero/one/multiple eligible ranking | Unit tests cover no rank for zero/one and competition ranking for multiple | Pass |
| Equal-score ranking | Equal six-decimal totals share rank 1 and the next score receives rank 3 | Pass |
| Boundary handling | Unit test confirms normalization clamps to 0 and 1 | Pass |
| Reviewer invalid selection | Excluded offer selection returned HTTP 422 | Pass |
| Five quality anchors | Exactly five required; blank or sixth anchor rejected | Pass |
| Evaluation idempotency | Existing request key reused the saved run | Pass |
| Transaction rollback | Temporary evaluation disappeared after rollback | Pass |
| 30 complete offers | 35 scores, including five existing offers, evaluated in 0.0646 seconds in the latest run | Pass for local target |
| Historical report | Saved snapshot report rendered in live browser checks | Pass |
| Historical report after revision | Revision-after-run scenario was not executed because the seeded round is intentionally locked | Unverified |

## Sensitivity verification

Weights 55, 15, 20 and 10 returned the approved expected values:

| Supplier | Actual |
|---|---:|
| Supplier A | 67.500000 |
| Supplier B | 71.333333 |
| Supplier C | 72.750000 |

The original seeded evaluation remained unchanged at 60.000000, 77.333333
and 72.000000.

## Role and browser verification

Admin, Buyer and Reviewer live route smoke checks returned the intended
dashboard/navigation/403 behavior. Login, dashboard, profile, round,
evaluation and report pages were inspected at 320, 375, 390, 768, 1024,
1440 and 1920px; no document/body horizontal overflow was reported.
Branding assets returned HTTP 200 and the branded error pages rendered.

Keyboard focus styling, labels, semantic controls and reduced-motion CSS were
inspected. A formal keyboard walkthrough and automated WCAG 2.2 AA scanner
were not run, so accessibility remains partially verified rather than claimed
as a complete conformance result.

## Original milestone tests and spreadsheet scenarios

T01-T14 and S1-S6 are listed in docs/APPENDIX_VERIFICATION.md. Their original
steps, inputs and expected results are absent from this checkout, so they are
explicitly marked blocked and no supporting check has been relabeled as an
original test.

## Backup and hosting

A local mysqldump was successfully generated at 36,667 bytes. Restoration
could not be verified because the configured application user cannot create
an isolated database and root access is unavailable. Local PHP 8.3,
pdo_mysql, Laravel, Vite and persistent private local storage compatibility
are verified. No specific free/low-cost provider was provisioned; provider
extension, database, web-root and persistent-storage compatibility remain
unverified.

## Remaining unverified items

- Actual T01-T14 execution until Appendix C is supplied.
- Actual S1-S6 spreadsheet comparison until the spreadsheet is supplied.
- Restoration into a separate database.
- Concurrent duplicate requests against a separate isolated database.
- Historical report after a real quotation/profile revision.
- Formal keyboard walkthrough and WCAG scanner.
- Deployment to a selected host with persistent private evidence storage.
