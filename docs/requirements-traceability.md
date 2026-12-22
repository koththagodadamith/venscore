# Requirements traceability (summary)

The complete matrix is maintained in REQUIREMENTS_TRACEABILITY_MATRIX.md. Original FR01-FR08, NFR01-NFR04, T01-T14 and S1-S6 source-dependent status is maintained in APPENDIX_VERIFICATION.md. This legacy summary remains as a short implementation index.

| Requirement | Implementation | Acceptance / verification |
|---|---|---|
| Roles and protected actions | `EnsureActiveUser`, role checks in `WorkspaceController`, auth routes, role-aware navigation and `errors/403.blade.php` | `RoleAccessTest` verifies Admin account-only access, Buyer/Reviewer workspace access, forbidden responses and navigation visibility; live demo route checks pass |
| Supplier management | `Supplier` model, supplier routes/views, unique code migration | Controller create/update and duplicate-code fixture passed |
| Round setup and lock | `QuotationRound`, round form/show, `locked_at` | Profile approval locks round in transaction |
| Offer revisions/evidence | `Offer`, `EvidenceDocument`, private local storage, upload validation | Multipart upload and protected download fixture passed |
| Four-criterion profile | `ScoringProfile`, `ProfileCriterion`, `QualityLevel`, `ScoringService` | Unit validation test; approval is Reviewer-only |
| Eligibility and scoring | `ScoringService`, `EvaluationService` | Baseline, sensitivity, boundary and ranking tests plus local DB fixture pass |
| Atomic/idempotent evaluation | `EvaluationService::evaluate` | Transaction, `lockForUpdate`, unique request key and existing-run return are implemented |
| Decision history | `Decision`, reviewer decision route/view | Revision and supersedes links implemented |
| Historical report | evaluation snapshot and report view | Report reads saved run rows; print path works in browser |
| Responsive reference UI | Blade views + `resources/css/app.css` | Production Vite build and existing Chrome/CDP width checks pass |
| Documentation/demo | README and `docs/*`, `DatabaseSeeder` | Files present; MySQL migrations and repeatable seeding pass |
