# First Milestone appendix verification

## Source status

The checkout contains references/Venscora_LK_Codex_Visual_Reference.pdf,
which was inspected page-by-page, plus the implementation prompts and
application documentation. It does not contain the standalone First Milestone
Report, Appendix A, Appendix C, or the spreadsheet containing scenarios S1-S6.
A filesystem search also found no copy of those source artifacts under the
project or Codex attachments.

Because the definitions and acceptance criteria are absent, the original
identifiers cannot be safely reconstructed from their names. The tables below
therefore preserve every requested identifier, map the current implementation
evidence without inventing requirement wording, and explicitly mark the
source-dependent items as blocked. A blocked item is not a pass.

## Appendix A identifier crosswalk

| Original ID | Original requirement text | Current implementation area that can be evidenced | Status |
|---|---|---|---|
| FR01 | Not available: Appendix A was not supplied | Auth, active-account middleware, role-aware workspaces, quotation workflow and reports are implemented in the local application | Blocked pending source text |
| FR02 | Not available: Appendix A was not supplied | Supplier and quotation-round management, including validation and unique codes | Blocked pending source text |
| FR03 | Not available: Appendix A was not supplied | Offer revisions, confirmed/unknown cost semantics and private evidence | Blocked pending source text |
| FR04 | Not available: Appendix A was not supplied | Four weighted criteria, lower_bound/upper_bound validation and five quality anchors | Blocked pending source text |
| FR05 | Not available: Appendix A was not supplied | Eligibility screening, weighted scoring, clamping and rank rules | Blocked pending source text |
| FR06 | Not available: Appendix A was not supplied | Evaluation transaction, round lock, idempotency and saved snapshots | Blocked pending source text |
| FR07 | Not available: Appendix A was not supplied | Reviewer decisions, invalid-selection protection and decision history | Blocked pending source text |
| FR08 | Not available: Appendix A was not supplied | Historical comparison report and print-oriented presentation | Blocked pending source text |
| NFR01 | Not available: Appendix A was not supplied | Preserved Figma workflow structures and role-based navigation | Blocked pending source text |
| NFR02 | Not available: Appendix A was not supplied | Responsive visual system, branded errors and local assets | Blocked pending source text |
| NFR03 | Not available: Appendix A was not supplied | Authorization, CSRF, validation, private storage and transaction boundaries | Blocked pending source text |
| NFR04 | Not available: Appendix A was not supplied | Performance, deployment and documentation controls | Blocked pending source text |

The implementation-specific traceability matrix remains in
docs/REQUIREMENTS_TRACEABILITY_MATRIX.md. Its internal rows are not
substitutes for the missing FR/NFR definitions.

## Appendix C test cases

| Original test | Acceptance criterion | Execution result |
|---|---|---|
| T01 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T02 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T03 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T04 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T05 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T06 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T07 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T08 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T09 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T10 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T11 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T12 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T13 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |
| T14 | Not available: Appendix C was not supplied | Blocked; cannot execute without the original steps and expected result |

The following executed checks are supporting evidence only; they are not
renamed T01-T14 tests:

- php artisan test: 17 tests and 44 assertions passed.
- php scripts/verify-milestone.php: 12 checks passed against local MySQL.
- php artisan migrate --seed followed by a second db:seed: stable counts,
  with no duplicate demo rows.
- npm run build, php artisan view:cache, route discovery and PHP lint passed.

## Spreadsheet scenarios S1-S6

| Scenario | Source/result status |
|---|---|
| S1 | Blocked: original spreadsheet was not supplied; no result claimed |
| S2 | Blocked: original spreadsheet was not supplied; no result claimed |
| S3 | Blocked: original spreadsheet was not supplied; no result claimed |
| S4 | Blocked: original spreadsheet was not supplied; no result claimed |
| S5 | Blocked: original spreadsheet was not supplied; no result claimed |
| S6 | Blocked: original spreadsheet was not supplied; no result claimed |

The scoring engine has independent unit coverage for the documented baseline,
the approved sensitivity case, boundary clamping, equal-score competition
ranks, and zero/one eligible ranking behavior. Those results do not certify
S1-S6 without the actual spreadsheet inputs.

## Executed functional evidence

scripts/verify-milestone.php runs all temporary database mutations inside a
rollback-only transaction and removes its private file fixture. It verified:

- inactive accounts are redirected by EnsureActiveUser;
- supplier creation and update work through controllers and duplicate codes
  are rejected by the database constraint;
- multipart evidence upload stores a file on local_private and a reviewer
  can download it through the protected route;
- an excluded offer cannot be selected by a reviewer;
- an idempotent request reuses the saved evaluation;
- a forced evaluation rollback leaves no run behind;
- 30 complete offers (35 scores including the five existing offers) evaluated
  in 0.0646 seconds in the latest run, below the two-second target.

The exact elapsed time is machine-dependent and must not be treated as a
production capacity guarantee.

## Sensitivity scenario

The approved four-criterion profile was evaluated with weights 55, 15, 20 and
10. The unit test returned:

| Supplier | Expected and actual |
|---|---:|
| Supplier A | 67.500000 |
| Supplier B | 71.333333 |
| Supplier C | 72.750000 |

The seeded baseline evaluation remains unchanged at 60.000000, 77.333333 and
72.000000. The sensitivity calculation is an isolated in-memory fixture; it
does not overwrite the approved database run.

## Backup and restoration

mysqldump --single-transaction --no-tablespaces successfully produced a
36,667-byte local backup. Restoration into an isolated database could not be
performed because venscore_app has no CREATE DATABASE privilege and root
access is unavailable in this environment. No existing database was dropped,
reset or overwritten. A staging/database-admin credential is required to
complete and record the restoration half of this verification.

## Accessibility, browser and hosting status

The existing Chrome/CDP responsive pass covered 320, 375, 390, 768, 1024,
1440 and 1920px with no document/body horizontal overflow on the inspected
core pages. Labels, focus styling, semantic controls and reduced-motion CSS
were inspected. A formal keyboard script, WCAG scanner and external hosting
deployment were not executed, so those remain unverified.

Local compatibility is verified for PHP 8.3, Laravel, Vite, MySQL/pdo_mysql,
local build assets and persistent private local storage. No specific free or
low-cost host was selected or provisioned; provider limits for PHP extensions,
database connectivity, web-root configuration and persistent private storage
remain unverified.
