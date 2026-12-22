# Venscora LK Deployment Guide (GitHub + Render Free + Supabase Free)

This guide covers deploying the monolithic **Venscora LK** Laravel 13 application to:

- **GitHub** (source repository)
- **Render Free Web Service** (Docker runtime, PHP 8.3 + Apache, compiled Vite assets)
- **Supabase Free PostgreSQL** (via Session Pooler with SSL)
- **Supabase Free Storage** (private S3-compatible bucket for quotation evidence)

Local development remains **Docker-free** and supports MySQL, SQLite, or PostgreSQL using `local_private` disk storage.

---

## 1. Architecture Summary

```text
Browser (HTTPS)
   │
   ▼
Render Load Balancer (TLS termination, X-Forwarded-Proto: https)
   │
   ▼
Render Free Web Service (Docker: PHP 8.3 + Apache, DocumentRoot: /var/www/html/public)
   ├── Laravel 13 Monolith (Blade + compiled Vite/Tailwind v4 assets)
   ├── Sessions & Cache ──► Supabase PostgreSQL (Session Pooler, port 5432, SSL)
   └── Private Evidence ──► Supabase Storage (S3 API, private bucket, streamed via Laravel auth)
```

> **Important:** Render Free Web Services use an **ephemeral filesystem**. Uploaded evidence files are persisted in Supabase Storage (`EVIDENCE_DISK=supabase`) and streamed only through the authenticated `GET /evidence/{evidence}` route (`buyer` and `reviewer` roles). The Supabase bucket must remain **private**.

---

## 2. Supabase Setup (Free Tier)

### 2.1 Create the project
1. Sign in to Supabase and create a new project on the **Free** plan.
2. Choose a region geographically close to your Render region (for example, Singapore or Frankfurt).
3. Save the database password in a password manager (never commit it to GitHub).

### 2.2 Copy Session Pooler PostgreSQL credentials
1. Open **Connect** → **Session pooler** in the Supabase dashboard.
2. Use the **Session pooler** (port `5432`), **not** the Transaction pooler (port `6543`), because Laravel uses prepared statements and `EvaluationService` uses `lockForUpdate()` inside database transactions.
3. Record:
   - `DB_HOST`: `aws-0-<region>.pooler.supabase.com`
   - `DB_PORT`: `5432`
   - `DB_DATABASE`: `postgres`
   - `DB_USERNAME`: `postgres.<project-ref>`
   - `DB_PASSWORD`: your Supabase database password
   - `DB_SCHEMA`: `venscora` *(dedicated non-exposed schema so Supabase PostgREST Data API does not expose Laravel tables)*
   - `DB_SSLMODE`: `require`

> **Schema security:** By default, Supabase exposes the `public` schema via its Data API. Using `DB_SCHEMA=venscora` keeps all application tables outside `public`. `docker/entrypoint.sh` safely creates the schema (`CREATE SCHEMA IF NOT EXISTS "venscora"`) before running migrations when `RUN_MIGRATIONS=true`. You can also pre-create it manually in Supabase SQL Editor:
> ```sql
> CREATE SCHEMA IF NOT EXISTS venscora;
> ```

### 2.3 Create a private Storage bucket and S3 credentials
1. Open **Storage** → **New bucket**.
2. Name it e.g. `venscora-evidence`.
3. Leave **Public bucket** **OFF** (private only).
4. Open **Storage** → **Settings** (or **Project Settings** → **Storage**) → **S3 Connection** / **S3 Access Keys**:
   - Create an S3 access key pair and store both values securely.
   - Note the S3 endpoint URL:
     `https://<project-ref>.storage.supabase.co/storage/v1/s3`
     (or `https://<project-ref>.supabase.co/storage/v1/s3` as shown in your project's Storage Settings — copy the exact endpoint displayed by Supabase).
   - Note the region (e.g. `ap-southeast-1` or `eu-central-1`).
5. Record:
   - `EVIDENCE_DISK`: `supabase`
   - `SUPABASE_S3_ACCESS_KEY_ID`: S3 Access Key ID
   - `SUPABASE_S3_SECRET_ACCESS_KEY`: S3 Secret Access Key
   - `SUPABASE_S3_REGION`: project region
   - `SUPABASE_S3_BUCKET`: `venscora-evidence`
   - `SUPABASE_S3_ENDPOINT`: exact S3 endpoint from Supabase
   - `SUPABASE_S3_USE_PATH_STYLE_ENDPOINT`: `true`

---

## 3. Generate Application Key Locally

Before configuring Render, generate a stable `APP_KEY` locally:

```bash
php artisan key:generate --show
```

Copy the full `base64:...` value into Render's `APP_KEY` environment variable. Do **not** commit it to GitHub.

---

## 4. Push to GitHub Safely

Verify `.gitignore` excludes secrets, local databases, dumps, and private uploads before committing:

- `.env`, `.env.*` (except `.env.example`)
- `*.sql`, `*.sql.gz`, `*.dump`
- `/database/*.sqlite*`
- `/storage/app/private/*`
- `/vendor`, `/node_modules`, `/public/build`

```bash
git init
git add .
git status   # Confirm no .env, private files, sqlite DBs, or dumps are staged
git commit -m "Prepare Venscora LK for Render and Supabase deployment"
git remote add origin https://github.com/<your-username>/<your-repo>.git
git branch -M main
git push -u origin main
```

---

## 5. Render Free Web Service Settings

1. In Render, click **New +** → **Web Service**.
2. Connect your GitHub repository.
3. Configure:

| Setting | Value |
| --- | --- |
| **Name** | `venscora-lk` (or your preferred name) |
| **Region** | Same/closest region to your Supabase project |
| **Branch** | `main` |
| **Runtime** | **Docker** |
| **Dockerfile Path** | `./Dockerfile` |
| **Docker Context** | `.` |
| **Instance Type** | **Free** |
| **Health Check Path** | `/health` |

> Render injects `PORT` automatically (default `10000`). `docker/entrypoint.sh` updates Apache to listen on `$PORT` and serves Laravel's `public/` directory.

---

## 6. Render Environment Variables

Add these variables in Render → **Environment**:

### Core Application
| Key | Value |
| --- | --- |
| `APP_NAME` | `Venscora LK` |
| `APP_ENV` | `production` |
| `APP_KEY` | `base64:<generated-key>` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://<your-service>.onrender.com` |
| `LOG_CHANNEL` | `stderr` |
| `LOG_LEVEL` | `warning` |

### Database (Supabase PostgreSQL Session Pooler)
| Key | Value |
| --- | --- |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | `aws-0-<region>.pooler.supabase.com` |
| `DB_PORT` | `5432` |
| `DB_DATABASE` | `postgres` |
| `DB_USERNAME` | `postgres.<project-ref>` |
| `DB_PASSWORD` | `<supabase-db-password>` |
| `DB_SCHEMA` | `venscora` |
| `DB_SSLMODE` | `require` |

### Sessions, Cache & Queue
| Key | Value |
| --- | --- |
| `SESSION_DRIVER` | `database` |
| `SESSION_LIFETIME` | `120` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_SAME_SITE` | `lax` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `sync` *(or `database` if a worker is added later)* |

### Private Evidence Storage (Supabase S3)
| Key | Value |
| --- | --- |
| `FILESYSTEM_DISK` | `local` |
| `EVIDENCE_DISK` | `supabase` |
| `SUPABASE_S3_ACCESS_KEY_ID` | `<s3-access-key-id>` |
| `SUPABASE_S3_SECRET_ACCESS_KEY` | `<s3-secret-access-key>` |
| `SUPABASE_S3_REGION` | `<supabase-region>` |
| `SUPABASE_S3_BUCKET` | `venscora-evidence` |
| `SUPABASE_S3_ENDPOINT` | `<supabase-s3-endpoint>` |
| `SUPABASE_S3_USE_PATH_STYLE_ENDPOINT` | `true` |

### Safe Migrations (Render Free)
| Key | Value |
| --- | --- |
| `RUN_MIGRATIONS` | `true` for initial deploy / schema updates (then optionally set back to `false`) |

> **Why `RUN_MIGRATIONS`?** Render's **Free** plan does not include Pre-Deploy Commands. Setting `RUN_MIGRATIONS=true` makes `docker/entrypoint.sh` run the safe, idempotent command `php artisan migrate --force --no-interaction` before starting Apache. It **never** runs `migrate:fresh` or `migrate:reset`.

---

## 7. First Deployment & Verification

1. Trigger the deploy on Render.
2. Monitor the **Build Logs** and **Deploy Logs**:
   - Confirm `npm run build` completes in Stage 1.
   - Confirm `composer install --no-dev` completes in Stage 2.
   - Confirm `Running safe database migrations...` succeeds without errors.
   - Confirm Apache starts on `$PORT`.
3. Verify the health endpoint:
   ```text
   https://<your-service>.onrender.com/health
   ```
   Expected response:
   ```json
   {"status":"ok","app":"Venscora LK"}
   ```
4. Verify Laravel login page loads over HTTPS with styled Vite/Tailwind assets.

---

## 8. Secure Demo-Account Provisioning (Optional)

`DatabaseSeeder` no longer contains any hardcoded public password. It requires explicit environment variables and never prints plaintext passwords to logs.

To provision the demo accounts (`admin@venscora.test`, `buyer@venscora.test`, `reviewer@venscora.test`) and the illustrative `QR-DEMO-001` round against Supabase PostgreSQL, run **once** from a trusted machine with `pdo_pgsql` installed (or via a one-off command if your plan supports Shell):

```bash
export DB_CONNECTION=pgsql
export DB_HOST="aws-0-<region>.pooler.supabase.com"
export DB_PORT=5432
export DB_DATABASE=postgres
export DB_USERNAME="postgres.<project-ref>"
export DB_PASSWORD="<supabase-db-password>"
export DB_SCHEMA=venscora
export DB_SSLMODE=require

export DEMO_ADMIN_PASSWORD="<strong-unique-password-1>"
export DEMO_BUYER_PASSWORD="<strong-unique-password-2>"
export DEMO_REVIEWER_PASSWORD="<strong-unique-password-3>"

php artisan db:seed --force
```

Then unset the password variables from your shell. To rotate existing demo user passwords later, additionally set `DEMO_RESET_PASSWORDS=true` for that single run.

---

## 9. Post-Deployment Checklist

- [ ] `/health` returns `{"status":"ok","app":"Venscora LK"}`.
- [ ] HTTPS redirect / asset URLs have no mixed-content errors.
- [ ] Login works and sessions persist across page reloads (`sessions` table populated in Supabase).
- [ ] Role isolation works: `admin` accesses `/admin/users` only; `buyer` and `reviewer` cannot access `/admin/users`.
- [ ] Supplier search works case-insensitively on PostgreSQL.
- [ ] Uploading quotation evidence stores the file in the private Supabase bucket (not public URL).
- [ ] Downloading evidence via `/evidence/{id}` succeeds for `buyer`/`reviewer` and returns `403` for `admin` or redirects unauthenticated users to `/login`.
- [ ] Evaluation run and reviewer decision persist in Supabase PostgreSQL.
- [ ] Set `RUN_MIGRATIONS=false` after initial migration if desired.

---

## 10. Troubleshooting

| Issue | Likely Cause & Fix |
| --- | --- |
| `ERROR: APP_KEY is not set` on boot | Add `APP_KEY` from `php artisan key:generate --show` in Render Environment Variables. |
| `SQLSTATE[08006]` / SSL error | Ensure `DB_SSLMODE=require`, `DB_HOST` is the **Session pooler** host, `DB_PORT=5432`, and `DB_USERNAME` includes `.<project-ref>`. |
| `419 Page Expired` on login | Ensure `APP_URL` uses `https://`, `SESSION_SECURE_COOKIE=true`, and `sessions` table exists. |
| Evidence upload fails with 403/SignatureDoesNotMatch | Verify `SUPABASE_S3_ACCESS_KEY_ID`, `SUPABASE_S3_SECRET_ACCESS_KEY`, `SUPABASE_S3_REGION`, `SUPABASE_S3_BUCKET`, and exact `SUPABASE_S3_ENDPOINT`. Keep `SUPABASE_S3_USE_PATH_STYLE_ENDPOINT=true`. |
| Slow first load after idle | Expected on Render Free Web Services (cold spin-down after 15 minutes of inactivity). |

