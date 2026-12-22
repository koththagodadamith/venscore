# Venscora LK

Venscora LK is a role-based supplier quotation evaluation and decision-support
system. It captures quotation rounds and offer revisions, screens supplier
offers for eligibility, applies an approved weighted scoring profile, records
reviewer decisions, and produces historical comparison reports.

The official product name is **Venscora LK**. The local directory is named
venscore, but that directory name is not the product name.

## Product workflow

The application follows the five workflow structures in the supplied visual
reference:

1. **Round setup** — a Buyer defines the item, quantity, unit, currency,
   taxation basis, warranty minimum and required evidence.
2. **Offer capture** — a Buyer records supplier quotations, revisions,
   delivered-cost inputs, quality, lead time, warranty, compliance and private
   evidence.
3. **Profile approval** — a Buyer creates four weighted criteria and five
   item-specific quality anchors; a Reviewer returns or approves the profile.
4. **Comparison and decision** — the system screens offers, calculates saved
   scores and ranks eligible offers; a Reviewer selects, defers or rejects
   with a retained rationale.
5. **Historical report** — users with workspace access can inspect the saved
   evaluation snapshot and print the comparison report.

The approved profile uses these criteria:

- Delivered cost
- Quality
- Promised lead time
- Warranty

Weights must total exactly 100. Criterion bounds use lower_bound and
upper_bound. Five non-empty item-specific quality anchors are required.

## Roles and permissions

| Role | Access |
|---|---|
| Admin | Account management only; cannot open supplier, round, evaluation or report workspaces |
| Buyer | Supplier management, quotation rounds, offer capture, profile drafts and evaluation |
| Reviewer | Supplier/round/evaluation review, profile approval or return, reviewer decisions and reports |

Authorization is enforced server-side. Navigation visibility is not the
security boundary; direct unauthorized requests return the branded 403 page.
Inactive accounts are rejected by active-account middleware.

## Requirements and design references

The application was implemented against:

- references/Venscora_LK_Codex_Visual_Reference.pdf
- the existing Laravel application and database migrations
- the supplied Venscora LK implementation prompts

The standalone First Milestone Report, Appendix A, Appendix C and original
S1-S6 spreadsheet are not present in this checkout. Their identifiers are
preserved as blocked source-dependent items rather than being reconstructed or
marked as passed. See docs/APPENDIX_VERIFICATION.md.

## Prerequisites

- PHP 8.3 or newer
- Composer 2 or newer
- PHP extensions: pdo_mysql or pdo_pgsql, mbstring, fileinfo and OpenSSL
- MySQL 8 or newer for the verified local setup
- PostgreSQL 15 or newer is supported by the migration design but was not the
  local runtime used for this verification
- Node.js 20 or newer and npm

## Local installation

From the project directory:

~~~bash
cd /home/gayanga/project/venscore
composer install
cp .env.example .env
php artisan key:generate
~~~

Configure the database connection in .env. The verified local runtime uses:

~~~dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=venscore
DB_USERNAME=venscore_app
DB_PASSWORD=your-local-password
~~~

Create the database and application user using a database administrator or
your local MySQL management tool. Do not commit database passwords.

Run the migrations and safe demo seed:

~~~bash
php artisan optimize:clear
php artisan migrate --seed
npm install
npm run build
~~~

The DatabaseSeeder uses update-or-create behavior for demo records and is safe
to rerun without duplicating the standard demonstration data.

## Running the application

Ports 8000 and 8001 may already be occupied in the development environment.
Use port 8002 or another available port:

~~~bash
php artisan serve --host=127.0.0.1 --port=8002
~~~

Open:

~~~text
http://127.0.0.1:8002/login
~~~

For frontend development with Vite:

~~~bash
npm run dev
~~~

For a production-style local build, run npm run build and serve the Laravel
application without the Vite development server.

## Evaluation rules

Delivered cost is:

~~~text
unit price × quantity + confirmed tax + confirmed freight
~~~

Unknown values remain unknown. A confirmed zero is a real zero and is not
treated as missing. If the round marks tax as included in the unit price, tax
is not added a second time.

For benefit criteria:

~~~text
(value - lower_bound) / (upper_bound - lower_bound)
~~~

For cost criteria:

~~~text
(upper_bound - value) / (upper_bound - lower_bound)
~~~

Normalized values are clamped to 0–1. Each normalized value is multiplied by
its percentage-point weight and the total is saved to six decimal places.

- Zero eligible offers receive no score or recommendation.
- One eligible offer receives a score but no rank.
- Two or more eligible offers are ranked.
- Equal six-decimal scores share a competition rank.
- Pending and excluded offers retain an eligibility reason.

Evaluation is transactional and idempotent by quotation round and request key.
The approved profile, offer revision, supplier label, raw values, normalized
values, contributions, eligibility and rank are saved in the evaluation
snapshot for historical reporting.

## Evidence and storage

Quotation evidence is uploaded to the private local_private disk and is
downloaded through an authenticated controller route. Do not expose the
storage directory as a public web root.

For production, use durable private storage. A host with an ephemeral
filesystem is not compatible unless the private disk is changed to a durable
object-storage adapter.

## Branding and UI

Approved Venscora LK branding is stored locally:

- public/images/branding/logo.png
- public/images/branding/logo-icon.png
- public/favicon.ico
- public/favicon-16x16.png
- public/favicon-32x32.png
- public/apple-touch-icon.png

The reusable Blade component is:

- resources/views/components/application-logo.blade.php

Branding documentation is in docs/BRANDING.md. The design system, Figma
compliance review and responsive notes are in docs/UI_DESIGN_SYSTEM.md and
docs/FIGMA_COMPLIANCE_AUDIT.md.

## Verification commands

Run the standard checks:

~~~bash
php artisan optimize:clear
php artisan migrate --seed
php artisan db:seed --class=Database\\Seeders\\DatabaseSeeder
php artisan test
php artisan view:cache
npm run build
php artisan route:list
~~~

Run the local database verification harness:

~~~bash
php scripts/verify-milestone.php
~~~

The harness uses temporary records inside a rollback-only transaction and
removes its private evidence fixture. It verifies inactive accounts, supplier
CRUD and uniqueness, multipart evidence upload/download, invalid reviewer
selection, idempotency, rollback and the 30-offer performance target.

Latest verified results:

- 17 automated tests
- 44 automated assertions
- 12 local MySQL verification checks
- 30 complete temporary offers evaluated in 0.0646 seconds in the latest run
- npm run build passed
- php artisan view:cache passed
- PHP lint passed
- demo seed rerun without duplicate records
- health endpoint returned Venscora LK on port 8002

The complete evidence record is in docs/TESTING_REPORT.md.

## Database and migrations

Core tables include:

- users
- suppliers
- quotation_rounds
- offers
- evidence_documents
- scoring_profiles
- profile_criteria
- quality_levels
- evaluation_runs
- evaluation_scores
- decisions

Historical records are protected with foreign keys and unique constraints.
The inspected schema uses profile_criteria.lower_bound and
profile_criteria.upper_bound; no lower or upper scoring columns are expected.

Never use migrate:fresh against a database containing real records. For
production deployments use:

~~~bash
php artisan migrate --force
~~~

## Deployment checklist

Before deployment:

1. Set APP_ENV=production and APP_DEBUG=false.
2. Set a stable APP_KEY and HTTPS APP_URL.
3. Use a supported PHP database extension and TLS database connection.
4. Point the web server document root to public/.
5. Build and deploy public/build assets.
6. Keep private evidence storage outside the public web root.
7. Configure persistent private file storage and backups.
8. Use production session, cache and queue infrastructure appropriate to the
   selected host.
9. Run migrations with php artisan migrate --force.
10. Do not run demo seeders or use demonstration passwords in production.

Local mysqldump backup creation was verified. Restoration into an isolated
database remains pending because the local application user lacks CREATE
DATABASE permission. See docs/deployment.md and
docs/APPENDIX_VERIFICATION.md.

## Documentation index

- docs/APPENDIX_VERIFICATION.md — original identifier, test and scenario status
- docs/TESTING_REPORT.md — executed commands, functional evidence and limits
- docs/SYSTEM_AUDIT_REPORT.md — system audit and corrective actions
- docs/REQUIREMENTS_TRACEABILITY_MATRIX.md — requirements matrix
- docs/ROLE_PERMISSION_MATRIX.md — role access matrix
- docs/algorithms.md — scoring and evaluation rules
- docs/database.md — schema and historical data notes
- docs/demo-guide.md — demonstration workflow
- docs/deployment.md — deployment requirements and storage constraints
- docs/BRANDING.md — logo assets and usage
- docs/UI_DESIGN_SYSTEM.md — UI tokens and responsive implementation
- docs/FIGMA_COMPLIANCE_AUDIT.md — workflow structure comparison
- docs/implementation-decisions.md — implementation decisions and environment notes

## Current limitations

The following are not falsely marked as complete:

- T01-T14 cannot be executed until Appendix C is supplied.
- S1-S6 cannot be executed until the original spreadsheet is supplied.
- Isolated backup restoration requires a database administrator or staging
  database with CREATE DATABASE permission.
- Concurrent duplicate evaluation testing requires an isolated database.
- Historical reporting after a real quotation/profile revision requires a
  dedicated staging fixture.
- Formal keyboard walkthrough, WCAG scanner and external hosting deployment
  remain pending.
