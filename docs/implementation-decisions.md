# Implementation decisions

- Laravel 13 / PHP 8.3 is used with Blade, Vite and a small custom CSS layer. The reference architecture names Bootstrap/MySQL; custom CSS and PostgreSQL-compatible migrations keep the wireframe styling while following the supplied implementation brief.
- A round locks when its first profile is approved. Any later requirement change must be a new round; approved profiles and evaluated records are never edited in place.
- Evidence uses Laravel's private local disk by default. The disk can be replaced with a private Supabase disk in deployment; no public object URL is emitted.
- Record visibility is deliberately small: Buyers manage suppliers, rounds, offers, profiles and evaluations; Reviewers view quotation context, approve profiles and save decisions; Admins manage accounts only and are redirected to user administration.
- A missing required value/evidence is `pending`; a confirmed specification failure or below-minimum confirmed warranty is `excluded`; a confirmed zero tax/freight/warranty is distinct from unknown.
- The calculator uses Brick Math decimal arithmetic, rounds final totals to six decimals, displays two decimals, and ranks on six-decimal totals.
- No CSV/PDF generator was added. The supplied reference explicitly calls for print/save PDF, so the report uses the browser's print-to-PDF path.
- PostgreSQL remains a supported deployment target. Local verification uses MySQL through `pdo_mysql`; PostgreSQL-specific deployment and concurrency checks still require a PostgreSQL-enabled staging runtime.
