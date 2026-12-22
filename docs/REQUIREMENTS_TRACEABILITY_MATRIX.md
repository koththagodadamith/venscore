# Venscora LK requirements traceability matrix

Status is evidence-based. The original First Milestone Report and its
Appendices A/C are not present in this checkout. The complete identifier
crosswalk and the blocked T01-T14/S1-S6 register are in
docs/APPENDIX_VERIFICATION.md; no original requirement wording has been
invented here.

## Original identifiers

| Identifier range | Traceability status |
|---|---|
| FR01-FR08 | All eight identifiers preserved; exact source text unavailable, so mapping is blocked pending Appendix A |
| NFR01-NFR04 | All four identifiers preserved; exact source text unavailable, so mapping is blocked pending Appendix A |
| T01-T14 | All fourteen identifiers preserved; exact steps and expected results unavailable, so execution is blocked pending Appendix C |
| S1-S6 | All six identifiers preserved; original spreadsheet unavailable, so no result is claimed |

## Current implementation traceability

| ID / area | Requirement | Source | Implementation | Status | Evidence |
|---|---|---|---|---|---|
| AUTH-01 | Authenticate supported users | Auth scope | AuthController, User, login view | Verified | Live demo login smoke checks |
| AUTH-02 | Reject inactive accounts | System scope | EnsureActiveUser | Verified | Local middleware fixture in verify-milestone.php |
| ROLE-01 | Enforce Admin/Buyer/Reviewer permissions | Use-case diagram | Controller role checks and role-aware layout | Verified | RoleAccessTest and live route checks |
| ROLE-02 | Admin manages accounts only | Use-case diagram | admin.users and role-aware navigation | Verified | Admin redirect and direct 403 checks |
| SUP-01 | Create, update and uniquely identify suppliers | Workflow/schema | Supplier controller/model and unique index | Verified | Controller create/update and duplicate-code fixture |
| SUP-02 | Preserve historical supplier labels | ERD/history | supplier_label and evaluation snapshot | Verified | Saved report values |
| ROUND-01 | Create round with comparison terms | WF01 | rounds.store and QuotationRound | Verified | Validation and seeded route |
| ROUND-02 | Lock approved round terms | Sequence diagram | locked_at and write guards | Verified | Server-side lock checks |
| OFFER-01 | Capture quotation revisions | WF02 | offers.store and Offer | Verified | Validation and seeded records |
| OFFER-02 | Distinguish unknown from confirmed zero | WF02/activity | Nullable fields and cost calculator | Verified | Unit tests and required-if validation |
| OFFER-03 | Upload and protect evidence | WF02/security | EvidenceDocument and local_private disk | Partially verified | Multipart upload and protected download fixture; external browser journey remains |
| PROFILE-01 | Four criteria, weights, bounds and anchors | WF03 | ScoringService and profile criteria | Verified | Unit tests and live schema |
| PROFILE-02 | Reviewer approval/return and lock | WF03 | Profile routes and round lock | Verified | Seeded approved profile and guards |
| ELIG-01 | Pending/excluded/eligible screening | Activity diagram | EvaluationService | Verified | Seeded mixed outcomes |
| SCORE-01 | Weighted normalization, precision and boundaries | Algorithms/activity | ScoringService | Verified | Baseline, sensitivity and clamping tests |
| SCORE-02 | Zero/one/multiple and equal-score ranking | Algorithms | EvaluationService::rankEligibleResults | Verified | Ranking unit tests |
| EVAL-01 | Evaluate only with approved profile | Sequence diagram | EvaluationService | Verified | Service guard |
| EVAL-02 | Transaction, lock, idempotency and rollback | Sequence diagram | EvaluationService and unique key | Partially verified | Local rollback/idempotency fixture; isolated concurrency remains |
| DEC-01 | Reviewer decisions and rationale | WF04 | Decision controller/model/view | Verified | Invalid-selection fixture and seeded decision |
| DEC-02 | Preserve decision revisions | ERD/WF04 | revision and supersedes_id | Verified | Schema/controller inspection |
| REPORT-01 | Historical comparison report | WF05 | Snapshot and report view | Partially verified | Saved snapshot live report; revision-after-run fixture remains |
| UI-01 | Preserve five Figma workflow structures | Visual reference PDF | Five workflow views | Verified | FIGMA_COMPLIANCE_AUDIT.md |
| UI-02 | Consistent enterprise visual system | Master prompt | app.css and shared layout | Verified | Build and browser checks |
| RESP-01 | Responsive 320-1920 widths | Master prompt | CSS media rules and table wrappers | Verified locally | Existing Chrome/CDP width pass; artifact not committed |
| A11Y-01 | Labels, focus, semantic controls and reduced motion | Master prompt | Blade semantics and CSS | Partially verified | Source inspection; keyboard/WCAG scanner remains |
| SEC-01 | Input validation and backend authorization | Master prompt | Controllers, CSRF, middleware, private storage | Verified locally | Automated role checks and live 403 checks |
| PERF-01 | 30 complete offers under two seconds | Milestone request | EvaluationService and database fixture | Verified locally | 0.0646 seconds latest run |
| HOST-01 | Free/low-cost hosting compatibility | Deployment requirement | Laravel/Vite/local fonts/private disk | Unverified externally | Local compatibility only; host not selected |
| DOC-01 | Accurate audit and test documentation | Delivery requirement | docs, README and verification harness | Verified | Current docs distinguish pass, partial and blocked |

## Status rules

- Verified means an automated, local database, live-route or browser check
  actually ran.
- Partially verified means a meaningful local check ran but a required
  external, isolated or state-transition fixture remains.
- Unverified means no execution evidence is claimed.
- Blocked means the required original source artifact or environment was not
  available.
