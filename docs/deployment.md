# Deployment

Target: native PHP hosting with a configurable document root, PHP 8.3+, Composer and PostgreSQL/Supabase connectivity. The web root must be Laravel's `public/` directory. Build assets before deployment with `npm install && npm run build` or commit the generated `public/build` assets as part of the release.

Set `APP_ENV=production`, `APP_DEBUG=false`, a stable `APP_KEY`, encrypted PostgreSQL connection settings, `SESSION_DRIVER=database`, and a private evidence disk. Run `php artisan migrate --force`; never use `migrate:fresh` on a hosted database. Supabase Storage must remain private and any privileged credentials must stay server-side.

Local compatibility checks passed for PHP 8.3, Vite, pdo_mysql and the persistent local_private disk. No external provider was selected or provisioned in this session. Before selecting a free or low-cost host, verify PHP 8.3, the chosen database extension and TLS connectivity, document-root configuration, Composer/build access, scheduled-worker needs, quota, and persistent private file storage. A host that provides only ephemeral filesystem storage is not compatible with the current evidence workflow unless the private disk is changed to a durable object-storage adapter.

Backup verification is recorded in docs/APPENDIX_VERIFICATION.md: mysqldump succeeded, but restoration into an isolated database was blocked by the local application's lack of CREATE DATABASE privilege.
