# Demo guide

Run `php artisan migrate --seed` in a PostgreSQL-enabled local environment. The seeder creates:

- `admin@venscora.test`, `buyer@venscora.test`, `reviewer@venscora.test`
- Password for all demo accounts: `password` (local demo only)
- QR-DEMO-001 with the A/B/C baseline, one pending offer, one excluded offer, an approved v1 profile, an evaluation run and a reviewer decision.

Buyer flow: sign in → Quotation rounds → QR-DEMO-001 → add offer revision / scoring profile. Reviewer flow: sign in → round → scoring profile → approve → open the saved evaluation → record select/defer/reject → print report. Admin flow: sign in → manage users and roles.
