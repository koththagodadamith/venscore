# Database

Tables: `users`, `suppliers`, `quotation_rounds`, `scoring_profiles`, `profile_criteria`, `quality_levels`, `offers`, `evidence_documents`, `evaluation_runs`, `evaluation_scores`, and `decisions`, plus Laravel sessions/cache/jobs tables. Foreign keys restrict deletion of referenced history. Unique keys protect supplier codes, round codes, profile versions, offer revisions, request keys, score rows and decision revisions.

The migrations use Laravel types that map cleanly to MySQL and PostgreSQL, with decimal columns for financial and scoring values and JSON snapshots for immutable historical context. The current local environment uses MySQL through pdo_mysql; migrations and seeders have been executed successfully. Configure the selected deployment database, encrypted credentials and a private storage disk in deployment. No destructive reset or existing-data deletion is part of the verification workflow.
