# Venscora LK system audit report

## Executive summary

The audit compared the application with the available proposal-derived documentation, the five wireframes and the system-design diagrams in the visual reference pack. The core quotation workflow, four-criterion weighted evaluation, role separation, revision model, snapshot history and print report are implemented. The most important corrections in this pass hardened direct requests and historical rendering: locked rounds can no longer accept new offer/profile writes, confirmed tax/freight must contain values, inactive suppliers cannot receive new offers, concurrent evaluation retries re-check idempotency under a round lock, tax-basis treatment is applied, and reports read saved evaluation snapshots.

## Sources reviewed

- references/Venscora_LK_Codex_Visual_Reference.pdf — all 11 pages rendered and inspected.
- README.md, AGENTS.md, CLAUDE.md and all existing docs.
- Application routes, controllers, middleware, models, services, migrations, seeders, Blade views, CSS, configuration and tests.
- The editable Figma URL is recorded in the reference pack, but a live Figma inspection was not available in this local session.
- Standalone proposal, First Milestone Report, Appendix A, Appendix C, data dictionary, original spreadsheet and original test-scenario files were not present under references/; no requirements were invented for those missing files.

## Existing implementation assessment

The application is a Laravel 13 / PHP 8.3 Blade application with a PostgreSQL-compatible migration design and a working local MySQL runtime. The core tables are present: users, suppliers, quotation rounds, offers, evidence documents, scoring profiles, profile criteria, quality levels, evaluation runs, evaluation scores and decisions. The current seeded database contains 3 users, 5 suppliers, 1 round, 5 offers, 1 profile, 4 criteria, 5 quality levels, 1 evaluation run, 5 score rows and 1 decision.

## Corrective actions completed

### P0 / critical

- Rechecked the scoring formula against the documented benefit and cost formulas.
- Preserved six-decimal score totals and rank calculations.
- Kept evaluation persistence transactional and added a round-lock recheck before the idempotency lookup to prevent concurrent duplicate runs.
- Made reports and comparison values read the saved evaluation snapshot rather than relying on mutable live presentation data.
- Kept evidence private and restricted downloads to configured private disks.

### P1 / high

- Confirmed Admin is account-management-only per the requirements; unauthorized supplier/round links are hidden and direct access remains forbidden.
- Enforced locked-round boundaries on offer and profile writes.
- Required a value whenever tax or freight is marked confirmed.
- Restricted new offers to active suppliers.
- Added self-lockout protection for the current administrator account.
- Added branded 404, 419 and 500 views in addition to the existing 403 page.

### P2 / medium

- Corrected zero-value presentation so confirmed 0 is not displayed as unknown.
- Applied the approved navy/teal tinted surface system across the existing screens.
- Added saved eligibility and contribution detail to comparison reports.
- Added regression tests for exact profile criteria, score clamping and tax/delivered-cost treatment.

### P3 / low

- Added the required audit, traceability, Figma compliance, role matrix, testing and milestone documents.
- Updated setup and deployment documentation to distinguish local MySQL verification from the PostgreSQL-compatible hosting target.

## Security findings

- Passwords use Laravel's hashed password cast.
- Authentication, active-account middleware, CSRF, validation and controller authorization are in place.
- Evidence is stored on private local storage and is downloaded through an authenticated controller route.
- Direct role-protected URLs return 403 rather than depending on navigation visibility.
- Production deployment must set APP_DEBUG=false, use HTTPS, keep evidence storage private and provide a supported PHP database extension.

## Database findings

The live MySQL schema matches the migrations for the inspected core entities. profile_criteria contains lower_bound and upper_bound; no lower or upper application field is used. Unique constraints protect supplier codes, round codes, profile versions, offer revisions, evaluation request keys, score rows and decision revisions. Foreign keys use restrictive deletion behavior for historical records.

No migration was required in this pass, so no existing data was deleted or reset. The idempotent seeder was executed twice; counts remained stable.

## Remaining limitations

- The standalone original proposal, milestone report, data dictionary and test-scenario files were not available in this checkout.
- Live Figma API inspection and a full browser-driven file-upload/concurrency run were not available as automated test fixtures.
- The local database is MySQL, while the documented low-cost hosting target remains PostgreSQL/Supabase-compatible; deployment must validate the selected host's PHP 8.3 and database extensions.
- The repository has no Git metadata in this workspace, so a Git diff/status baseline could not be captured.

## Verification outcome

php artisan migrate --seed, a second php artisan db:seed, php artisan view:cache, npm run build, php artisan test and scripts/verify-milestone.php completed successfully in the current environment. The original FR/NFR/T/S source gap and every remaining unverified item are recorded in docs/APPENDIX_VERIFICATION.md and docs/TESTING_REPORT.md.
