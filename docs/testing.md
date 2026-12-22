# Testing and verification

Executed:

- PHP lint across app, database and routes — passed.
- php artisan route:list --except-vendor — 27 routes discovered.
- php artisan view:cache — passed.
- npm install && npm run build — passed; Vite production assets emitted.
- php artisan test — passed 17 tests / 44 assertions, including baseline and sensitivity scoring, profile validation, cost treatment, ranking and role authorization.
- php scripts/verify-milestone.php — passed 12 local MySQL checks for inactive accounts, supplier CRUD/uniqueness, private evidence, invalid decisions, idempotency, rollback and a 30-offer performance target.
- Local MySQL migration and repeatable seeding — passed; see TESTING_REPORT.md.

Not claimed: Appendix C T01-T14 and spreadsheet S1-S6 execution because their source files are absent; isolated concurrent database verification, revision-after-run history, formal keyboard/WCAG scan, isolated backup restoration and external hosting deployment. These require additional staging/test infrastructure or source documents.
