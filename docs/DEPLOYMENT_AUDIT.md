# Venscora LK — Deployment Compatibility Audit

**Project directory:** `/home/gayanga/project/venscore`  
**Audit date:** 2026-12-22  
**Target architecture evaluated:** GitHub (single repository) + Vercel (frontend) + Render (Laravel backend) + Supabase (PostgreSQL & private Storage), all on **free tiers**.  
**Baseline comparison:** Deploying the existing Laravel monolith directly on Render Free + Supabase Free.

> **Audit scope:** Read-only assessment. No application files were modified, relocated, deleted, or deployed during this audit.

---

## Executive Summary

| Deployment Option | Verdict | Why |
| --- | --- | --- |
| **Separate Frontend (Vercel) + Backend API (Render) + Supabase** | **Not compatible as-is (Major rewrite required)** | Venscora LK is a **100% server-rendered Laravel Blade monolith** with **no REST API (`routes/api.php`)**, **no SPA/JS framework (`resources/js/app.js` is 1 line: `//`)**, **no token auth (Sanctum)**, and **no CORS config**. Vercel cannot run PHP/Blade templates natively without unofficial runtimes or rewriting the entire UI into a client-side SPA. |
| **Existing Laravel Monolith on Render Free (Docker) + Supabase Free** | **Ready with minimal configuration (Recommended)** | Preserves 100% of existing Blade views, CSS, forms, routes, CSRF/session auth, RBAC, scoring logic, and business rules. Dockerfile, Apache vhost, Supabase PostgreSQL Session Pooler config, and private S3 evidence disk are already prepared in the repository. |

---

## 1. Existing Architecture Analysis

### 1.1 Frontend Architecture & Technologies
- **Rendering model:** Pure server-side rendered (SSR) **Laravel Blade** templates.
- **Asset bundler:** **Vite 8** (`vite.config.js`) with `laravel-vite-plugin` (`^3.1`) and `@tailwindcss/vite` (`^4.0.0`).
- **Fonts:** `Instrument Sans` (400, 500, 600) bundled at build time via `laravel-vite-plugin/fonts` (`bunny(...)`).
- **JavaScript:** `resources/js/app.js` is literally empty (`//`, 1 line). There is **zero** React, Vue, Svelte, Alpine, HTMX, `fetch()`, `axios`, `XMLHttpRequest`, or inline `<script>` usage anywhere in `resources/views/`.
- **Styling:** `resources/css/app.css` (2,061 lines) combining Tailwind CSS v4 (`@import 'tailwindcss'`) with custom CSS design-system variables and components.
- **Templates:** **20 Blade files** totaling **1,119 lines**:
  - Layout/components: `layouts/app.blade.php` (84 lines), `components/application-logo.blade.php` (13 lines)
  - Auth & entry: `auth/login.blade.php` (24 lines), `welcome.blade.php` (17 lines), `dashboard.blade.php` (113 lines)
  - Workspace: `suppliers/index.blade.php` (57), `suppliers/form.blade.php` (37), `rounds/index.blade.php` (44), `rounds/form.blade.php` (39), `rounds/show.blade.php` (120), `offers/form.blade.php` (62), `profiles/show.blade.php` (199), `evaluations/show.blade.php` (119), `reports/show.blade.php` (66), `admin/users.blade.php` (44)
  - Error pages: `errors/403.blade.php` (17), `404.blade.php` (16), `419.blade.php` (16), `422.blade.php` (16), `500.blade.php` (16)

### 1.2 Can Blade Templates Run Independently on Vercel?
**No.** Every template directly depends on Laravel's server-side runtime:
- Blade directives: `@extends`, `@section`, `@yield`, `@auth`, `@if`, `@foreach`, `@csrf`, `@method('PUT')`, `@vite(...)`
- Server helpers: `route(...)`, `asset(...)`, `auth()->user()`, `request()->routeIs(...)`, `session('success')`, `$errors->any()`
- Eloquent models & pagination objects passed straight from controllers to views.

Compiling with `npm run build` outputs **only** static CSS, font files, `manifest.json`, and an empty `app-*.js` into `public/build/`. There is **no `index.html`**, no client-side router, and no HTML pages to deploy to Vercel.

### 1.3 Controllers, Routes, Middleware & API Coverage
- **Routes:** Only `routes/web.php` (27 routes total) and `routes/console.php` exist. There is **no `routes/api.php`**.
- **Controllers:**
  - `AuthController` (`create`, `store`, `destroy`) — cookie/session login & logout with `throttle:5,1`
  - `WorkspaceController` (23 actions) — dashboard, suppliers CRUD, rounds CRUD, offers creation + evidence upload, protected evidence download, scoring profiles draft/approve/return, evaluation run trigger/view, reviewer decision recording, evaluation report view, admin user management
- **Services:** `DeliveredCostCalculator`, `ScoringService`, `EvaluationService` (using `Brick\Math\BigDecimal` for exact decimal arithmetic and `DB::transaction()` + `lockForUpdate()` for idempotent, race-safe evaluation runs).
- **Middleware:**
  - Built-in `web` middleware stack (sessions, cookies, CSRF verification)
  - `guest`, `auth`, `throttle:5,1`
  - Custom alias `active` (`App\Http\Middleware\EnsureActiveUser`)
  - `$middleware->trustProxies(at: '*')` configured in `bootstrap/app.php`
- **API endpoints:** **0 REST endpoints.** The only JSON routes are `/health` (`{"status":"ok","app":"Venscora LK"}`) and Laravel's built-in `/up`. All application routes return Blade HTML, HTTP redirects with session flash messages, or a streamed file download (`/evidence/{evidence}`).

### 1.4 Authentication, Authorization & Session Management
- Standard Laravel session-based authentication (`Auth::attempt`, `$request->session()->regenerate()`, `Auth::logout()`, `$request->session()->invalidate()`).
- Role-based authorization enforced via `$this->role($r, ...$roles)` in `WorkspaceController` (`admin`, `buyer`, `reviewer`) and `User::hasRole()` / `User::isActive()`.
- Database-backed sessions (`SESSION_DRIVER=database`, `sessions` table in `0001_01_01_000000_create_users_table.php`).
- CSRF protection enabled via `@csrf` on all 10+ POST/PUT forms.
- **No** `laravel/sanctum`, **no** `laravel/passport`, **no** JWT package, and **no** `config/cors.php` exist.

### 1.5 Database & Storage Implementation
- **Database migrations (4 files):**
  - `0001_01_01_000000_create_users_table.php` (`users`, `password_reset_tokens`, `sessions`)
  - `0001_01_01_000001_create_cache_table.php` (`cache`, `cache_locks`)
  - `0001_01_01_000002_create_jobs_table.php` (`jobs`, `job_batches`, `failed_jobs`)
  - `2026_12_20_000001_create_venscora_tables.php` (`suppliers`, `quotation_rounds`, `scoring_profiles`, `profile_criteria`, `quality_levels`, `offers`, `evidence_documents`, `evaluation_runs`, `evaluation_scores`, `decisions`)
- **Database drivers:** Supports `sqlite`, `mysql`, `mariadb`, `pgsql`, `sqlsrv` (`config/database.php`). `pgsql` is configured with `DB_SCHEMA` (`search_path`) and `DB_SSLMODE` (`sslmode`).
- **Storage:** `config/filesystems.php` defines `local_private` (local dev default) and `supabase` (S3-compatible private bucket via `league/flysystem-aws-s3-v3`). `WorkspaceController::offerStore()` uses `config('filesystems.evidence_disk', 'local_private')`, and `evidence()` streams downloads securely behind `role('buyer', 'reviewer')`.

---

## 2. Proposed Architecture vs. Baseline Monolith

### Proposed Separate Architecture (Vercel + Render + Supabase)
```text
Browser
  ├── Static SPA / Frontend ──► Vercel (requires new frontend app + API client)
  └── REST API (JSON + Auth) ──► Render Free (Laravel 13 API, CORS, Sanctum/tokens)
                                   ├── PostgreSQL (Supabase Session Pooler, SSL)
                                   └── Private Evidence (Supabase Storage S3 API)
```

### Baseline Monolith Architecture (Render + Supabase)
```text
Browser (HTTPS)
  └── Render Free Web Service (Docker: PHP 8.3 + Apache + compiled Vite assets)
        ├── Server-rendered Blade UI + Session/CSRF auth + RBAC
        ├── PostgreSQL (Supabase Session Pooler, SSL, sessions & cache)
        └── Private Evidence (Supabase Storage S3 API, streamed via Laravel)
```

### Side-by-Side Comparison

| Criterion | Separate (Vercel + Render + Supabase) | Monolith (Render + Supabase) |
| --- | --- | --- |
| **Code changes required** | **Large:** build full JSON REST API (26 endpoints), add CORS & Sanctum/token auth, rebuild all 20 Blade views as a client-side SPA (with router, state, forms, file uploads, error handling) | **Minimal:** already complete (`Dockerfile`, `docker/`, `config/filesystems.php`, `config/database.php`, `config/demo.php`, `docs/DEPLOYMENT_GUIDE.md`) |
| **Visual/UI fidelity risk** | Medium–high (every view, form, validation message, error page, and table must be recreated and re-tested) | Zero (uses the exact existing Blade views and CSS) |
| **Cross-origin auth complexity** | High (third-party cookie blocking in modern browsers unless using Bearer tokens or custom shared domain) | None (same-origin `HttpOnly; Secure; SameSite=Lax` cookies) |
| **Cold-start experience** | Worse (Vercel loads fast, then hangs waiting for Render Free backend to wake up on first API call, requiring loading/retry UX) | Simple (initial page request wakes Render once; no split failure state) |
| **CSRF & CORS attack surface** | Larger (must configure `ALLOWED_ORIGINS`, preflight handling, credentials, token storage/expiry) | Minimal (standard Laravel same-origin CSRF + session) |
| **Maintenance burden** | Two deployment pipelines, two build configs, duplicated validation/UI types, API contract drift | Single Docker build, single service, single test suite |
| **Local development** | Must run two servers (Vite/SPA + Laravel API) and configure local CORS/proxy | Single Laravel server (`php artisan dev` / `serve`), Docker-free |
| **Free-tier cost** | \$0 (within limits) | \$0 (within limits) |
| **Recommendation** | Only if you specifically need a separate mobile app or third-party API consumers later | **Strongly recommended** for Venscora LK |

---

## 3. Compatibility Status by Hosting Platform

| Platform | Role in Proposed Stack | Status | Notes |
| --- | --- | --- | --- |
| **GitHub** | Single source repo | **Compatible** | Monorepo works for both approaches; `.gitignore` already excludes `.env*`, dumps, SQLite DBs, and private uploads. |
| **Vercel** | Frontend hosting | **Incompatible as-is** | Cannot execute PHP/Blade templates natively. `npm run build` produces no `index.html` or standalone app. Requires rebuilding the frontend as a static SPA (or using an unofficial PHP runtime, which is fragile and not recommended for Laravel monoliths with private file uploads). |
| **Render** | Laravel backend hosting | **Compatible** | Docker runtime with PHP 8.3 + Apache, `PORT` env support, and `/health` endpoint already exist. For API-only mode, `routes/api.php`, Sanctum, CORS, and JSON controllers still need to be built. |
| **Supabase** | PostgreSQL + private Storage | **Compatible** | All 4 migrations use standard Blueprint types; `pgsql` connection supports SSL (`DB_SSLMODE=require`) and Session Pooler (`5432`); `supabase` S3 disk uses `league/flysystem-aws-s3-v3`. Local `pdo_pgsql` is not installed on this dev machine, so live PG migration testing must be run in Docker or on a PG-enabled host. |

---

## 4. Missing or Incompatible Implementations (for Vercel + Render Split)

To actually deploy the frontend separately on Vercel and the backend as an API on Render, all of the following are currently **missing**:

1. **No `routes/api.php` or API controllers:** All 26 application endpoints return Blade views or redirects with session flash messages.
2. **No JSON validation/resource serialization:** Controllers return `back()->withErrors(...)` and `redirect()->route(...)->with('success', ...)`, not structured JSON `422`/`200`/`201` payloads with Laravel API Resources.
3. **No API authentication mechanism:** `AuthController` relies on stateful web sessions and redirects. For cross-origin Vercel → Render calls, you need **Laravel Sanctum** (`personal_access_tokens` migration + Bearer tokens) or a shared root domain with Sanctum SPA cookies (note: `*.vercel.app` and `*.onrender.com` are on **different public suffixes**, so browsers treat cookies between them as third-party and often block them!).
4. **No CORS configuration:** `config/cors.php` is missing and no CORS origins are configured.
5. **No standalone frontend application:** `resources/js/app.js` is empty; there is no `index.html`, no SPA router, no auth state manager, no multipart upload client, and no authenticated Blob download helper for `/evidence/{evidence}`.
6. **No frontend pagination/error views:** Currently handled server-side by Laravel's Blade pagination views and `resources/views/errors/*.blade.php`.
7. **No automated API feature tests:** Existing `RoleAccessTest.php` tests Blade view rendering and web redirects.

---

## 5. Supabase Compatibility Verification

| Area | Status | Audit Finding |
| --- | --- | --- |
| **Migrations** | **Compatible** | All 15 tables across 4 migrations use standard Laravel Blueprint columns (`id`, `string`, `boolean`, `decimal`, `unsignedInteger`, `unsignedSmallInteger`, `unsignedBigInteger`, `json`, `text`, `timestamp`, `foreignId()->constrained()->restrictOnDelete()`, `unique`, `index`). No MySQL-only `enum()` or `UNSIGNED` raw SQL. |
| **Models & relationships** | **Compatible** | Standard Eloquent `belongsTo`, `hasMany`, `hasOne()->latestOfMany('revision')`. Note: `casts` use `decimal:N`, `array`, `datetime`. |
| **Queries & transactions** | **Compatible** | `WorkspaceController::suppliers()` already uses `LOWER(...) LIKE ?` for cross-DB case-insensitive search. `EvaluationService::evaluate()` uses `DB::transaction()` + `lockForUpdate()` — requires **Session Pooler (port `5432`)**, *not* Transaction Pooler (`6543`). |
| **Data types & constraints** | **Compatible** | High-precision `decimal(20, 6)` and `decimal(10, 4)` map cleanly to PostgreSQL `numeric`. `json` columns work on PostgreSQL. |
| **Safe migrations** | **Compatible** | `docker/entrypoint.sh` supports opt-in `RUN_MIGRATIONS=true` running idempotent `php artisan migrate --force --no-interaction`. Never uses `migrate:fresh` or `migrate:reset`. |
| **Private evidence storage** | **Compatible** | `config/filesystems.php` defines `supabase` (`s3` driver, `visibility => private`, `use_path_style_endpoint => true`, `throw => true`). Bucket stays private; files are streamed through Laravel auth (`buyer`/`reviewer` only). |
| **Persistence after restart** | **Compatible** | Both database records (PostgreSQL) and evidence documents (Supabase Storage) persist independently of Render's ephemeral filesystem. |
| **Local MySQL preservation** | **Compatible** | `config/database.php` leaves `mysql` untouched and `EVIDENCE_DISK` defaults to `local_private`. Zero changes required to existing local MySQL records. |
| **Gap to verify** | **Action needed** | Local PHP 8.3 CLI lacks `pdo_pgsql` (only `pdo_mysql` is installed). Verify `php artisan migrate --force` and full CRUD against the actual Supabase PostgreSQL instance after first deploy (or via a local PG/Docker container). |

---

## 6. Recommended Repository Structure

### If Staying on the Monolith (Recommended — Zero Restructuring)
Keep the existing root layout as-is:
```text
/
├── app/
├── bootstrap/
├── config/
├── database/
├── docker/
│   ├── apache-vhost.conf
│   └── entrypoint.sh
├── docs/
├── public/
├── resources/
├── routes/
├── storage/
├── tests/
├── Dockerfile
├── .dockerignore
├── .env.example
├── .gitignore
├── composer.json
├── package.json
└── vite.config.js
```

### If Splitting into Vercel + Render (Monorepo)
Only if a future requirement justifies a separate SPA:
```text
/
├── frontend/                  # Vercel Root Directory (Build: npm run build, Output: dist)
│   ├── index.html
│   ├── package.json
│   ├── vercel.json            # SPA rewrite rules (/* -> /index.html)
│   └── src/                   # Recreated views, router, API client, app.css copy
├── backend/                   # Render Root Directory (Runtime: Docker, ./Dockerfile)
│   ├── app/ (incl. Http/Controllers/Api/)
│   ├── routes/api.php
│   ├── config/cors.php
│   ├── config/sanctum.php
│   ├── Dockerfile
│   └── ...
├── docs/
└── .gitignore
```

**Note on secrets in Git:** `.gitignore` already excludes `.env`, `.env.*` (except `.env.example`), `*.sql`, `*.sql.gz`, `*.dump`, `*.bak`, `/database/*.sqlite*`, `/storage/app/private/*`, `/storage/app/public/*`, `/vendor`, `/node_modules`, and `/public/build`.

---

## 7. Environment Variable Requirements

### Backend (Render Free Web Service)
| Variable | Monolith | Split API | Purpose |
| --- | :---: | :---: | --- |
| `APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL` | Required | Required | Core Laravel runtime |
| `LOG_CHANNEL=stderr`, `LOG_LEVEL=warning` | Required | Required | Container log output |
| `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE=postgres`, `DB_USERNAME=postgres.<ref>`, `DB_PASSWORD`, `DB_SCHEMA=public`, `DB_SSLMODE=require` | Required | Required | Supabase Session Pooler with SSL |
| `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax` | Required | Optional | Stateful session storage |
| `CACHE_STORE=database`, `QUEUE_CONNECTION=sync` | Required | Required | Free-tier safe cache & queue |
| `EVIDENCE_DISK=supabase`, `SUPABASE_S3_ACCESS_KEY_ID`, `SUPABASE_S3_SECRET_ACCESS_KEY`, `SUPABASE_S3_REGION`, `SUPABASE_S3_BUCKET`, `SUPABASE_S3_ENDPOINT`, `SUPABASE_S3_USE_PATH_STYLE_ENDPOINT=true` | Required | Required | Private Supabase Storage |
| `RUN_MIGRATIONS=true` (initial deploy) | Recommended | Recommended | Safe idempotent migration on boot |
| `DEMO_ADMIN_PASSWORD`, `DEMO_BUYER_PASSWORD`, `DEMO_REVIEWER_PASSWORD` | Seeding only | Seeding only | Secure non-hardcoded demo seeding |
| `CORS_ALLOWED_ORIGINS` (e.g. `https://<app>.vercel.app`) | Not needed | Required | Cross-origin requests from Vercel |
| `SANCTUM_STATEFUL_DOMAINS` (only if sharing a root domain) | Not needed | Optional | Cookie-based SPA auth |

### Frontend (Vercel — Split Architecture Only)
| Variable | Purpose |
| --- | --- |
| `VITE_API_BASE_URL` | Public URL of Render API (`https://<service>.onrender.com/api`) |

---

## 8. Free-Tier Limitations & Operational Risks

| Platform | Free-Tier Constraint | Impact & Mitigation |
| --- | --- | --- |
| **Render Free** | Spins down after **15 minutes** of inactivity; cold start takes ~30–60s. | Expected for demo/academic use. Do **not** add artificial keep-alive pingers that violate provider rules. In a split Vercel+Render setup, show a clear loading state on first API call. |
| **Render Free** | **512 MB RAM**, **0.1 CPU**, ephemeral filesystem, **no Pre-Deploy Commands**. | `Dockerfile` tunes PHP (`memory_limit=256M`, OPcache 128 MB) and stores evidence on Supabase. Use opt-in `RUN_MIGRATIONS=true` in `entrypoint.sh`. |
| **Vercel Hobby** | **100 GB bandwidth/month**, **4.5 MB** serverless body limit (for API routes, not relevant if uploading directly to Render), non-commercial/personal use policy. | Fine for static SPA assets, but file uploads up to `5 MB` (configured in `offerStore`) must go straight to Render, never proxied through Vercel functions. |
| **Supabase Free** | **500 MB** PostgreSQL database, **1 GB** Storage, **pauses after 7 days** of inactivity, connection limits on pooler. | Well above Venscora LK's demo/evaluation volume. Resume the project in the Supabase dashboard before demos if idle >7 days. Always use **Session Pooler (port `5432`)**. |
| **Cross-Origin Auth** *(Split only)* | `*.vercel.app` and `*.onrender.com` are different public suffixes. | Browsers block third-party session/CSRF cookies by default. Use **Sanctum Bearer tokens** (with careful XSS hygiene) rather than cross-site cookies unless both apps share a custom root domain. |
| **Composer advisory** | 1 advisory reported during `league/flysystem-aws-s3-v3` install. | Run `composer audit` before production release to inspect and patch if applicable. |

---

## 9. Estimated Implementation Effort

| Approach | Estimated Effort | Breakdown |
| --- | --- | --- |
| **Monolith on Render + Supabase** *(Recommended)* | **0.5 – 1.5 hours** | Repo push, Supabase bucket/DB setup, Render env vars, first deploy, live PostgreSQL verification, optional demo seed. |
| **Split Vercel + Render + Supabase** *(Minimum viable SPA rewrite)* | **3 – 6 days** | Day 1: Sanctum, CORS, `routes/api.php`, API controllers & JSON resources.<br>Day 2–4: Port 20 Blade views + 2,061-line CSS into a lightweight Vite SPA (auth, dashboard, suppliers, rounds, offers + file upload, profiles, evaluations, reports, admin users, error states).<br>Day 5: Protected Blob downloads, validation parity, cold-start UX, regression tests.<br>Day 6: Vercel + Render + Supabase end-to-end deployment & QA. |

---

## 10. Step-by-Step Implementation & Deployment Plans

### Plan A — Recommended (Laravel Monolith on Render + Supabase)
Follow the existing [docs/DEPLOYMENT_GUIDE.md](file:///home/gayanga/project/venscore/docs/DEPLOYMENT_GUIDE.md):
1. Create Supabase Free project → copy Session Pooler (`5432`, `sslmode=require`) credentials.
2. Create private Supabase Storage bucket + S3 access keys.
3. Generate `APP_KEY` locally (`php artisan key:generate --show`).
4. Commit and push the repository to GitHub (verify `.gitignore` blocks `.env`, dumps, SQLite, private uploads).
5. Create Render Free Web Service (Docker runtime, `./Dockerfile`, Health Check `/health`).
6. Add all Render environment variables with `RUN_MIGRATIONS=true` and deploy.
7. Optionally run `php artisan db:seed --force` once with strong `DEMO_*_PASSWORD` env vars from a PG-enabled machine.
8. Verify login, role isolation, supplier search, private evidence upload/download, evaluation scoring, and decision recording on live PostgreSQL.

### Plan B — Only If Separate Vercel Frontend Is Strictly Required
1. **Backend preparation (no restructuring yet):**
   - Install `laravel/sanctum`, publish `config/sanctum.php` and `config/cors.php`, add `personal_access_tokens` migration.
   - Add `routes/api.php` and thin `Api\*Controller` classes calling the **existing** `DeliveredCostCalculator`, `ScoringService`, `EvaluationService`, and validation rules verbatim.
   - Support Bearer-token auth for API routes (`auth:sanctum`, `active`) and stream `/api/evidence/{evidence}` as a private download response.
   - Configure `CORS_ALLOWED_ORIGINS` strictly to the Vercel domain.
   - Add PHPUnit API feature tests covering auth, RBAC, CRUD, file uploads/downloads, and evaluation runs.
2. **Frontend creation:**
   - Restructure into `backend/` and `frontend/` monorepo directories.
   - Initialize a minimal Vite SPA in `frontend/` reusing `resources/css/app.css`, branding assets, and `Instrument Sans` font so every layout, color, badge, table, and responsive breakpoint stays identical.
   - Implement routes, forms, validation error rendering, flash notifications, multipart evidence upload, and authenticated Blob downloads.
   - Add `frontend/vercel.json` with SPA fallback rewrite (`/* → /index.html`).
3. **Deployment:**
   - Deploy `backend/` to Render Free (Docker, `Dockerfile`) connected to Supabase Free (PostgreSQL + private Storage).
   - Deploy `frontend/` to Vercel Hobby (`VITE_API_BASE_URL` pointing to Render).
   - Set `CORS_ALLOWED_ORIGINS` on Render to the exact Vercel URL and run end-to-end verification across all three roles (`admin`, `buyer`, `reviewer`).

