# Design reference map

Inspected source: `Venscora_LK_Codex_Visual_Reference.pdf`, all 11 pages, rendered individually on 20 December 2026. The editable Figma URL printed in the pack is `https://www.figma.com/design/XaPBYFOVVV3auQGTZldpGy`; no live Figma inspection was available in this local implementation session, so the PDF exports are the visual authority used here.

| Reference | Implemented screen |
|---|---|
| WF01 Round setup | `rounds/form.blade.php` / `rounds.create` |
| WF02 Offer capture | `offers/form.blade.php` / `offers.create` |
| WF03 Profile approval | `profiles/show.blade.php` / `profiles.show` |
| WF04 Comparison and decision | `evaluations/show.blade.php` / `evaluations.show` |
| WF05 Comparison report | `reports/show.blade.php` / `reports.show` |
| Use cases | role checks in `WorkspaceController`, server routes and role-aware navigation |
| Architecture | Laravel routes → controllers → services → Eloquent/PostgreSQL-compatible migrations |
| ERD | `2026_12_20_000001_create_venscora_tables.php` |
| Activity / sequence | `EvaluationService` transaction, round lock, request-key idempotency and post-lock retry recheck |

The implementation preserves the original visual conventions: white workspace, dark navy headings, muted blue metadata, thin bordered cards and tables, compact top navigation, split form sections, and print-oriented report. Lists add responsive horizontal scrolling for wide comparison tables; forms collapse to one column below 760px.
