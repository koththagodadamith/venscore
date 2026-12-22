# Venscora LK — User Guide

Venscora LK is a role-based supplier quotation evaluation and decision-support web application built with Laravel. It enables purchasing teams to define common quotation round terms, capture supplier offer revisions with supporting evidence, approve weighted scoring profiles, calculate transparent multi-criteria rankings, record reviewer decisions, and produce printable historical comparison reports.

> **Product note:** The official application name is **Venscora LK**. The local project folder may be named `venscore`, which is simply the repository directory.

---

## Table of Contents

1. [Roles and Permissions Overview](#1-roles-and-permissions-overview)
2. [Initial System Setup](#2-initial-system-setup)
3. [Demo Account Creation and Switching Roles](#3-demo-account-creation-and-switching-roles)
4. [Admin Workspace](#4-admin-workspace)
5. [Buyer Workspace](#5-buyer-workspace)
6. [Reviewer Profile Approval](#6-reviewer-profile-approval)
7. [Running an Evaluation](#7-running-an-evaluation)
8. [Reviewer Decision](#8-reviewer-decision)
9. [Reports and History](#9-reports-and-history)
10. [Complete Practical Demonstration (Synthetic Data)](#10-complete-practical-demonstration-synthetic-data)
11. [Supervisor Demonstration Guide (10–15 Minutes)](#11-supervisor-demonstration-guide-1015-minutes)
12. [Common Errors and Troubleshooting](#12-common-errors-and-troubleshooting)

---

## 1. Roles and Permissions Overview

Venscora LK enforces strict separation of duties across three user roles. Permissions are enforced server-side in `WorkspaceController` and middleware (`auth` and `EnsureActiveUser`), not merely by hiding navigation links.

| Capability | Admin | Buyer | Reviewer |
| --- | :---: | :---: | :---: |
| Sign in and sign out | Yes | Yes | Yes |
| Open account administration (`/admin/users`) | Yes | No | No |
| Update user roles and active status | Yes | No | No |
| View Buyer/Reviewer dashboard (`/`) | No | Yes | Yes |
| View supplier directory (`/suppliers`) | No | Yes | Yes |
| Create or edit suppliers (`/suppliers/create`, `/suppliers/{supplier}/edit`) | No | Yes | No |
| View quotation rounds (`/rounds`, `/rounds/{round}`) | No | Yes | Yes |
| Create quotation rounds (`/rounds/create`) | No | Yes | No |
| Capture offer revisions (`/rounds/{round}/offers/create`) | No | Yes (until round locks) | No |
| Download private evidence (`/evidence/{evidence}`) | No | Yes | Yes |
| Create scoring-profile drafts (`/rounds/{round}/profile`) | No | Yes (until round locks) | No |
| Approve or return scoring profiles | No | No | Yes |
| Run weighted evaluation | No | Yes | No |
| View evaluations and comparison reports | No | Yes | Yes |
| Record or revise reviewer decisions | No | No | Yes |

> **Important:** An Admin account cannot open supplier, quotation-round, evaluation, or report pages (`403 Forbidden`). Conversely, Buyers and Reviewers cannot open `/admin/users` (`403 Forbidden`).

---

## 2. Initial System Setup

### Prerequisites

Before running Venscora LK locally, ensure the following are installed:

- **PHP** `8.3` or newer with `pdo_mysql` (or `pdo_pgsql`), `mbstring`, `fileinfo`, and `OpenSSL` extensions
- **Composer** `2` or newer
- **Database server**: MySQL `8+` (verified local runtime) or PostgreSQL `15+`
- **Node.js** `20+` and **npm**

### A. First-Time Installation

Follow these steps when setting up the project on a new machine:

1. **Navigate to the project directory:**
   ```bash
   cd /home/gayanga/project/venscore
   ```

2. **Install PHP dependencies:**
   ```bash
   composer install
   ```

3. **Create the environment file and application key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure your local database in `.env`:**
   Open `.env` and update the database connection values to match your local database server (do not commit passwords to version control). For a local MySQL setup:
   ```dotenv
   APP_NAME="Venscora LK"
   APP_URL=http://127.0.0.1:8002

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=venscore
   DB_USERNAME=venscore_app
   DB_PASSWORD=your-local-password
   ```
   *(If using PostgreSQL instead of MySQL, keep `DB_CONNECTION=pgsql`, `DB_PORT=5432`, and set your PostgreSQL database, username, and password.)*

   Ensure the empty target database (for example `venscore`) already exists in your MySQL or PostgreSQL instance.

5. **Clear configuration caches, run migrations, and seed demonstration data:**
   ```bash
   php artisan optimize:clear
   php artisan migrate --seed
   ```
   > **Warning:** Never run `php artisan migrate:fresh` against a database containing records you want to keep—it drops all tables and deletes historical quotations, evaluations, and decisions. Always use `php artisan migrate` (or `php artisan migrate --force` in production).

6. **Install frontend dependencies and compile Vite assets:**
   ```bash
   npm install
   npm run build
   ```

7. **Start the local web server:**
   Ports `8000` and `8001` may already be in use in development environments, so port `8002` is recommended:
   ```bash
   php artisan serve --host=127.0.0.1 --port=8002
   ```

8. **Open the application in your browser:**
   - Login page: `http://127.0.0.1:8002/login`
   - Health check endpoint (returns `{"status":"ok","app":"Venscora LK"}`): `http://127.0.0.1:8002/health`

---

### B. Starting an Already Configured Application

If dependencies are already installed, `.env` is configured, migrations have already run, and `public/build` is already compiled:

1. Navigate to the project root:
   ```bash
   cd /home/gayanga/project/venscore
   ```
2. *(Optional)* Verify database and assets are current without resetting data:
   ```bash
   php artisan migrate
   npm run build
   ```
3. Start the server:
   ```bash
   php artisan serve --host=127.0.0.1 --port=8002
   ```
4. Open `http://127.0.0.1:8002/login` in a web browser.

---

## 3. Demo Account Creation and Switching Roles

### How Demonstration Accounts Are Created

Venscora LK creates demonstration users and sample baseline records through `database/seeders/DatabaseSeeder.php`.

- During first-time setup, `php artisan migrate --seed` executes `DatabaseSeeder`.
- To re-create or refresh demonstration records safely without affecting tables or duplicating standard demo rows, run:
  ```bash
  php artisan db:seed --class=Database\\Seeders\\DatabaseSeeder
  ```
- `DatabaseSeeder` uses `firstOrCreate` and `updateOrCreate` inside a database transaction, so rerunning it resets the three demo users to active status and restores the seeded `QR-DEMO-001` example without creating duplicates.

### Demonstration Accounts Table

> **Security notice:** The password `password` is strictly for **local demonstration and testing only**. Never run demo seeders or retain demonstration passwords in a production environment.

| Role | Demo Email Address | Demo Password (Local Only) | Main Responsibilities | Landing Page After Login |
| --- | --- | --- | --- | --- |
| **Admin** | `admin@venscora.test` | `password` | View user accounts, assign roles (`Buyer`, `Reviewer`, `Admin`), activate or deactivate user accounts | `/admin/users` (Manage users and roles) |
| **Buyer** | `buyer@venscora.test` | `password` | Manage suppliers, create quotation rounds, capture offer revisions and evidence, draft scoring profiles, run evaluations, view reports | `/` (Buyer workspace dashboard) |
| **Reviewer** | `reviewer@venscora.test` | `password` | View suppliers and rounds, approve or return scoring profiles, review saved evaluations, record/revise purchasing decisions, view/print reports | `/` (Reviewer workspace dashboard) |

### Logging In, Signing Out, and Switching Accounts

1. Open `http://127.0.0.1:8002/login`.
2. Enter **Email** and **Password** for the role you want to use.
3. *(Optional)* Check **Keep me signed in** to persist the session cookie.
4. Click **Sign in**.
   - **Expected result:** You are redirected to the role's landing page, and the top-right header displays your user name and role badge (for example `Demo Buyer` · `BUYER`).
5. To switch accounts, click the **Sign out** button in the top-right header.
   - **Expected result:** Your session is invalidated and you return to `/login`.
6. Sign in with the next demonstration account.

> **Note on login limits:** Login submissions are rate-limited to 5 attempts per minute (`throttle:5,1`). Wait one minute if you exceed 5 failed attempts.

---

## 4. Admin Workspace

Administrators manage user access only. They cannot inspect commercial quotations, suppliers, scoring profiles, evaluations, or reports.

### Permitted Actions and Restrictions

- **Permitted:** Open `/admin/users`, change a user's role (`Buyer`, `Reviewer`, `Admin`), toggle a user's `Active` checkbox, and save changes.
- **Restricted:** Opening `/`, `/suppliers`, `/rounds`, `/evaluations/{id}`, or `/evaluations/{id}/report` returns `403 Forbidden` (visiting `/` automatically redirects Admin to `/admin/users`).
- **Self-protection rule:** You cannot deactivate your own Admin account or change your own role away from `Admin` while logged in (the server rejects this with a `422` error).
- **Provisioning new user accounts:** There is **no "Add User" button** in the Admin web interface. New user accounts are created via `DatabaseSeeder` (for demonstration setups) or via Laravel Tinker / database seeding by an administrator:
  ```bash
  php artisan tinker --execute="App\Models\User::create(['name' => 'New Buyer', 'email' => 'newbuyer@venscora.test', 'password' => bcrypt('StrongLocalPass123!'), 'role' => 'buyer', 'is_active' => true]);"
  ```
  Once created, the account appears in `/admin/users` and its role and active status can be managed from the UI.

### Step-by-Step Admin Tasks

1. **Sign in as Admin** using `admin@venscora.test` / `password`.
   - **Expected result:** You land on **Manage users and roles** (`/admin/users`), with only **Users** visible in the main navigation bar.
2. **View user accounts:**
   - The **Accounts** table lists each user's name, `Account #{id}`, email address, current role dropdown, `Active` checkbox, and **Save changes** button.
   - If there are more than 12 accounts, pagination links appear below the table.
3. **Change a user's role:**
   - In the target user's row, open the role dropdown (`Buyer`, `Reviewer`, or `Admin`) and choose the desired role.
4. **Activate or deactivate an account:**
   - Check **Active** to permit login, or uncheck **Active** to block login and invalidate access through `EnsureActiveUser`.
5. **Save changes:**
   - Click **Save changes** in that user's row.
   - **Expected result:** A green confirmation banner displays `Account updated.`
6. **Sign out:**
   - Click **Sign out** in the top-right header when finished.

---

## 5. Buyer Workspace

The Buyer is responsible for maintaining suppliers, creating quotation rounds, capturing supplier quotations and revisions, drafting scoring profiles, and triggering evaluations.

### A. Buyer Dashboard

1. Sign in as Buyer (`buyer@venscora.test` / `password`).
   - **Expected result:** You land on **Quotation evaluation workspace** (`/`).
2. Review the **Workspace summary** cards at the top:
   - **Open quotation rounds** — total quotation rounds in the system
   - **Recent evaluation runs** — count of the most recent evaluation runs shown (up to 5)
   - **Current access** — confirms your active role (`Buyer`)
3. Review the two panels below:
   - **Quotation rounds** — recent rounds with code, currency, quantity, unit, item specification summary, status badge, offer count, evaluation count, and **Open** button (plus **View all rounds** to open `/rounds`).
   - **Recent evaluations** — latest saved runs (`RUN-{id}`) with round code, saved timestamp, decision status badge, and **Review run** button.
4. Use the top navigation bar (**Dashboard**, **Suppliers**, **Quotation rounds**) or click **+ Create quotation round** to begin new work.

---

### B. Supplier Management

Suppliers are stored centrally with unique codes so historical quotations always reference a consistent supplier record.

1. **View suppliers:**
   - Click **Suppliers** in the navigation bar (`/suppliers`).
   - Use the search box (**Search supplier code or name**) and click **Search** to filter by supplier code or name.
2. **Create a supplier:**
   - Click **+ Add supplier** (`/suppliers/create`).
   - Complete the form fields:
     - **Supplier code** *(required, unique, max 40 characters)* — e.g. `SUP-F`
     - **Supplier name** *(required, max 255 characters)* — e.g. `Lanka Tech Solutions`
     - **Contact name** *(optional)* — e.g. `Nimali Perera`
     - **Contact email** *(optional, valid email format)* — e.g. `sales@lankatech.example`
     - **Contact phone** *(optional, max 40 characters)* — e.g. `+94 11 555 0199`
   - Click **Save supplier**.
   - **Expected result:** Redirects to `/suppliers` with `Supplier added.` and status badge `Active`.
3. **Update a supplier or manage status:**
   - Click **Edit supplier** on any supplier row (`/suppliers/{supplier}/edit`).
   - Update any contact or name fields, or uncheck **Active supplier** to deactivate a supplier (inactive suppliers cannot be selected in new offer captures, while past offers remain intact).
   - Click **Save supplier**.
   - **Expected result:** Redirects to `/suppliers` with `Supplier updated.`

---

### C. Quotation-Round Management

Each quotation round defines one specified item, one common quantity, and shared commercial comparison terms.

1. Click **Quotation rounds** in the navigation bar (`/rounds`), then click **+ Create quotation round** (`/rounds/create`).
2. Complete **Purchase requirement**:
   - **Round code** *(required, unique, max 40 characters)* — auto-suggested as `QR-002`, `QR-003`, etc., or enter your own code.
   - **Item and mandatory specification** *(required, max 1000 characters)* — describe the item and mandatory requirements suppliers must satisfy.
   - **Quantity** *(required, number > 0)* — e.g. `1` or `10`.
   - **Unit** *(required, max 30 characters)* — e.g. `unit`, `set`, `box`.
   - **Currency** *(required, exactly 3 alphabetic characters)* — automatically uppercased, e.g. `LKR` or `USD`.
3. Complete **Comparable terms**:
   - **Tax basis** *(required)*:
     - `Separate confirmed total tax` — tax is added separately to `unit price × quantity` when confirmed.
     - `Included in unit price` — tax is already inside `unit price`, so separate tax is **not** added a second time.
   - **Minimum warranty (months)** *(required, number ≥ 0)* — e.g. `0` or `12`. Confirmed warranty below this value causes an offer to be **Excluded** during evaluation.
   - **Required specification evidence** *(optional, max 255 characters)* — e.g. `Authorised document reference`.
4. Click **Save round**.
   - **Expected result:** Redirects to the round detail page (`/rounds/{round}`) with `Quotation round created.`

> **Important:** Once a Reviewer approves any scoring profile for the round, the round becomes **Terms locked**. After locking, Buyers can no longer add offer revisions or create new profile drafts for that round; any changed requirement must start a new quotation round.

---

### D. Quotation Capture (Offer Revisions)

1. Open an unlocked quotation round (`/rounds/{round}`) and click **+ Add offer revision** (`/rounds/{round}/offers/create`).
2. Complete **Supplier and commercial terms**:
   - **Supplier** *(required)* — select an active supplier from the dropdown.
   - **Quotation reference** *(optional, max 100 characters)* — supplier quote number, e.g. `QT-2026-101`.
   - **Unit price excluding separate costs** *(required, number ≥ 0)* — unit price before separate tax/freight.
   - **Tax amount** & **Confirmed** checkbox — enter confirmed total tax (required if **Confirmed** is checked).
   - **Freight amount** & **Confirmed** checkbox — enter confirmed total freight (required if **Confirmed** is checked).
   - **Quoted quantity matches round** checkbox — check only when the supplier confirmed the exact round quantity.
3. Complete **Evidence and fulfilment**:
   - **Quality level** — choose `Unknown` or `1` through `5` (matched against the round's quality anchors).
   - **Quoted lead time (calendar days)** — integer ≥ `0`, or leave blank if unknown.
   - **Warranty (months)** — number ≥ `0`, or leave blank if unknown.
   - **Mandatory specification** — choose `Unknown / needs evidence`, `Pass`, or `Confirmed fail`.
   - **Commercial terms** — choose `Unknown / needs confirmation` or `Confirmed`.
   - **Evidence document (private)** *(optional)* — upload `.pdf`, `.png`, `.jpg`, `.jpeg`, `.doc`, or `.docx` (max `5 MB`). Files are stored privately in `storage/app/private/quotation-evidence` and can only be downloaded by authenticated Buyers and Reviewers via `/evidence/{evidence}`.
4. Enter any **Notes** *(optional, max 2000 characters)* and click **Save revision**.
   - **Expected result:** Redirects to `/rounds/{round}` with `Offer revision {n} saved.`

#### Unknown Information vs. Confirmed Zero

Venscora LK treats **unknown** and **confirmed zero** very differently:

- **Unknown / unconfirmed:** Leaving `Tax amount` or `Freight amount` unconfirmed (unchecked), leaving `Quality level` on `Unknown`, leaving `Quoted lead time` or `Warranty` blank, leaving `Quoted quantity matches round` unchecked, or leaving `Mandatory specification` / `Commercial terms` on `Unknown` tells the system evidence is missing. During evaluation, the offer is marked **`Pending`** and is **not** scored.
- **Confirmed zero:** If a supplier explicitly confirms zero tax (`Tax amount = 0` **and** **Confirmed** checked), zero freight (`Freight amount = 0` **and** **Confirmed** checked), `0` days lead time, or `0` months warranty, the system treats `0` as a verified factual value, calculates the delivered cost accurately, and allows the offer to be scored if all other criteria are complete and compliant.

#### Creating Quotation Revisions

- To revise a supplier's offer (for example after receiving missing evidence or a revised quote before profile approval), simply click **+ Add offer revision** again, select the **same supplier**, and save the updated details.
- The system automatically assigns the next revision number (`v2`, `v3`, etc.).
- Older revisions remain stored for audit traceability, while evaluations always pick the **latest revision per supplier**.

---

### E. Scoring Profile Preparation

Before an evaluation can run, the Buyer must draft a scoring profile and a Reviewer must approve it.

1. On the round detail page (`/rounds/{round}`), click **Create profile** (or **Open profile**) in the **Scoring profile** panel (`/rounds/{round}/profile`).
2. In **Create a profile draft**, configure the four mandatory criteria:
   - **Delivered cost** *(Lower is better / cost criterion)*
   - **Quality** *(Higher is better / benefit criterion)*
   - **Promised lead time** *(Lower is better / cost criterion)*
   - **Warranty** *(Higher is better / benefit criterion)*
3. For each criterion, enter:
   - **Weight** — percentage points (non-negative number).
   - **Lower bound** and **Upper bound** — realistic comparison range in the criterion's unit.
4. Under **Quality anchors**, enter clear, item-specific evidence descriptions for **Level 1** through **Level 5**.
5. Click **Save draft profile**.
   - **Expected result:** A banner shows `Draft profile version {v} saved.`, and the profile badge reads `Version {v} · Draft`, making it ready for Reviewer inspection.

#### Validation Rules and Error Handling

`ScoringService::validateProfile()` enforces all of the following when saving or approving:

- **Exactly four criteria** (`cost`, `quality`, `lead_time`, `warranty`) must be present.
- **Weights must be non-negative** (`>= 0`) and **must total exactly `100`**.
- **Bounds must satisfy `Lower bound < Upper bound`** for every criterion.
- **All five quality anchors (`Level 1`–`Level 5`) must be non-empty**.

If any rule fails, the form is rejected with an error banner at the top of the page (for example `Weights must total exactly 100.` or `Each lower bound must be less than its upper bound.`), your typed values remain in the form for correction, and no invalid draft is saved.

---

## 6. Reviewer Profile Approval

A Buyer cannot approve their own scoring profile; an independent Reviewer must inspect and approve it.

1. Click **Sign out** in the Buyer session and sign in as **Reviewer** (`reviewer@venscora.test` / `password`).
2. Open **Quotation rounds** (`/rounds`), click **Open round** on the target round, and click **Open profile** (`/rounds/{round}/profile`).
3. Inspect the draft profile details:
   - Verify **Weight points** for all four criteria and confirm `Weight total 100 / 100`.
   - Verify **Lower bound** and **Upper bound** values match the round's commercial expectations (`lower < upper`).
   - Read **Quality anchors — item-specific evidence** (`1` through `5`) to confirm they objectively define quality levels for this item.
   - Check the round header and requirements to confirm consistency.
4. Choose one of the two Reviewer actions:
   - **Approve and lock version** — sets the profile status to `Approved`, records `approved_by` and `approved_at`, and sets `locked_at` on the quotation round.
     - **Expected result:** Banner shows `Profile approved and locked.`, and the badge updates to `Version {v} · Approved`.
   - **Return for changes** — sets the profile status to `Returned` without locking the round, allowing the Buyer to create a revised draft (`Version {v+1}`).
     - **Expected result:** Banner shows `Profile returned for changes.`

> **Why approved profiles and locked rounds are preserved:** Once a profile is approved, it becomes immutable, and the round displays **Terms locked**. Locking prevents post-approval changes to unit prices, quantities, minimum warranty, or scoring weights, ensuring every evaluation and audit report reflects the exact agreed rules.

---

## 7. Running an Evaluation

Once a round has at least one offer and an **Approved** scoring profile, the Buyer can run the weighted evaluation.

1. Sign in as **Buyer** (`buyer@venscora.test` / `password`).
2. Open **Quotation rounds** → **Open round** (`/rounds/{round}`).
3. Verify that the **Scoring profile** panel shows an **Approved** version and that the latest offer revisions are listed under **Offer revisions**.
4. In the **Saved runs** panel, click **Run evaluation**.
   - **Expected result:** The system executes `EvaluationService::evaluate()` inside a database transaction, saves an immutable `EvaluationRun` (`RUN-{id}`) with a JSON snapshot, and opens `/evaluations/{evaluation}` with `Evaluation saved as {id}.`

### How Screening Works

During evaluation, the latest revision of each supplier's offer is screened in this order:

1. **Pending** (`Required comparison data or evidence is missing or unconfirmed.`):
   Assigned if any required comparison input is missing or unconfirmed (`quantity_confirmed` false, `lead_time_days` null, `quality_level` null, `warranty_months` null, `specification_status` = `unknown`, `commercial_terms_status` = `unknown`, or unconfirmed tax/freight). Pending offers are not scored or ranked.
2. **Excluded**:
   - `Mandatory specification requirement failed.` (`specification_status` = `fail`), **or**
   - `Confirmed warranty is below the round minimum.` (`warranty_months < minimum_warranty_months`).
   Excluded offers are not scored or ranked.
3. **Eligible**:
   All mandatory requirements are met and all comparison data is confirmed.

### How Scores and Rankings Are Calculated

For each **Eligible** offer:

1. **Delivered cost** is computed by `DeliveredCostCalculator`:
   $$\text{Delivered cost} = (\text{unit\_price} \times \text{quantity}) + \text{confirmed tax (unless included in unit price)} + \text{confirmed freight}$$
2. **Normalisation** (`ScoringService`):
   - **Benefit criteria** (`Quality`, `Warranty` — higher is better):
     $$s = \frac{x - L}{U - L}$$
   - **Cost criteria** (`Delivered cost`, `Promised lead time` — lower is better):
     $$s = \frac{U - x}{U - L}$$
   - Each normalised value $s$ is clamped to $[0, 1]$.
3. **Weighted contribution & total**:
   - Each criterion contribution equals $s \times \text{weight}$, rounded to 6 decimal places.
   - Contributions are summed into `total_score` (retained to **6 decimal places** in the database and displayed to **2 decimal places** in the main table with the 6-decimal value directly underneath).

### Special Evaluation Outcomes

- **Zero eligible offers:** No offer receives a score or rank (`—` shown for score and rank).
- **One eligible offer:** The eligible offer receives a calculated `total_score`, but **no rank** (`—`), because competition ranking requires at least two eligible offers.
- **Two or more eligible offers:** Standard competition ranks (`#1`, `#2`, `#3`, ...) are assigned in descending order of the 6-decimal `total_score`.
- **Equal six-decimal scores (ties):** Offers with identical 6-decimal `total_score` values share the same rank (for example, two offers tied for `#1` leave `#2` skipped, so the next offer receives `#3`).

---

## 8. Reviewer Decision

After the Buyer runs an evaluation, the Reviewer inspects the comparison and records an official purchasing decision.

1. Sign in as **Reviewer** (`reviewer@venscora.test` / `password`).
2. On the Dashboard under **Recent evaluations**, click **Review run** (or open a round and click `RUN-{id}` under **Saved runs**) to open `/evaluations/{evaluation}`.
3. Review the evaluation screen:
   - The status summary strip displays counts for **Eligible**, **Pending**, and **Excluded** offers plus the run's **Request key**.
   - **Offer comparison** displays each supplier's offer revision, delivered total, quality/lead days, warranty, **Score / 100** (2 decimals + 6-decimal precision), **Rank**, and **State** with eligibility reason.
   - **Saved scoring detail** lists each eligible offer's 6-decimal total and per-criterion point contributions.
4. Complete the **Decision** form in the **Reviewer workspace** panel:
   - **Action**:
     - `Select eligible offer` — award/select one eligible offer from this run.
     - `Defer decision` — postpone selection (e.g., pending offers need clarification in a new round).
     - `Reject evaluated set` — reject all evaluated offers.
   - **Selected offer**: choose the eligible supplier when **Action** is `Select eligible offer`. *(The server rejects selecting a pending or excluded offer with `422`.)*
   - **Reason / rationale** *(required, minimum 5 characters, max 2000)*: document the justification. A written rationale is always required and is especially important when:
     - Selecting a lower-ranked offer (override)
     - Breaking a tie between equal-ranked offers
     - Selecting the sole offer in a single-eligible-offer run
     - Deferring or rejecting the evaluated set
5. Click **Save decision**.
   - **Expected result:** Banner shows `Reviewer decision saved.`, and the **Latest decision** callout updates with the action badge, selected supplier, Reviewer name, and rationale.

### Decision History and Revisions

- Submitting the **Decision** form again on the same evaluation does **not** overwrite or delete the earlier decision.
- Instead, the system creates a new **Decision revision** (`Revision 1`, `Revision 2`, ...) linked to the previous decision via `supersedes_id`.
- Both the `decisions` history and the original `evaluation_runs` snapshot remain permanently preserved for auditability.

---

## 9. Reports and History

Authorized **Buyers** and **Reviewers** can open, inspect, and print immutable historical comparison reports for any saved evaluation run.

1. Open any saved evaluation (`/evaluations/{evaluation}`) and click **Open comparison report** (`/evaluations/{evaluation}/report`).
2. Review the report sheet:
   - **Header & metadata box:** Venscora LK branding, round code, `RUN-{id}`, item specification, quantity, unit, currency, approved profile version, and criterion weights.
   - **Comparison table:** Evaluated offer revisions, delivered totals, quality/lead days, warranty, 2-decimal scores, and ranks.
   - **Decision callout & Reason:** Latest decision action, selected supplier (if any), revision number, Reviewer name, timestamp, and rationale.
   - **Eligibility and saved contributions:** Per-supplier status badge, rank, eligibility reason (for pending/excluded offers), and criterion point contributions.
   - **Saved evidence note:** Explains how the snapshot protects historical integrity.
3. **Print or Save as PDF:**
   - Click **Print / save PDF** at the top right (or use your browser's print shortcut).
   - The print stylesheet automatically hides the website header, navigation bar, footer, and screen-only buttons so only the clean report sheet prints.
   - To save a PDF, select **Save as PDF** (or **Microsoft Print to PDF**) as the destination in your browser's print dialog and save the file.
4. **Historical retention guarantee:**
   - Reports read their profile details, offer revisions, raw values, normalised values, contributions, and eligibility reasons from `evaluation_runs.snapshot`.
   - Even if a supplier's contact details are later edited, or a new quotation round is created, any previously saved report continues to show the exact data evaluated at that point in time.

---

## 10. Complete Practical Demonstration (Synthetic Data)

> **Notice:** All suppliers, prices, dates, and records in this walkthrough are **synthetic demonstration data** based on the First Milestone illustrative scoring example (which is also pre-seeded as `QR-DEMO-001` by `DatabaseSeeder`).

### Scenario Setup (Buyer)

- **Round Code:** `QR-SYNTH-001` *(or inspect the pre-seeded `QR-DEMO-001`)*
- **Item and mandatory specification:** `Illustrative specified computing equipment with mandatory specification evidence`
- **Quantity / Unit / Currency:** `1` `unit` · `LKR`
- **Tax basis:** `Separate confirmed total tax`
- **Minimum warranty:** `0` months
- **Required specification evidence:** `Authorised document reference`

### Approved Scoring Profile (Buyer Draft → Reviewer Approval)

| Criterion | Direction | Weight | Lower Bound | Upper Bound |
| --- | --- | ---: | ---: | ---: |
| Delivered cost | Cost (lower is better) | `40` | `90000` | `120000` |
| Quality | Benefit (higher is better) | `30` | `1` | `5` |
| Promised lead time | Cost (lower is better) | `20` | `2` | `8` |
| Warranty | Benefit (higher is better) | `10` | `0` | `24` |
| **Total Weight** | — | **`100`** | — | — |

**Five item-specific quality anchors:**
1. `Basic acceptable`
2. `Some desirable features`
3. `Agreed intermediate set`
4. `Most desirable features`
5. `All agreed desirable features`

### Baseline Eligible Supplier Offers (Three Eligible Suppliers)

All three suppliers confirm quantity (`Checked`), `Tax amount = 0` (`Confirmed`), `Freight amount = 0` (`Confirmed`), `Mandatory specification = Pass`, and `Commercial terms = Confirmed`.

| Supplier | Unit Price (LKR) | Confirmed Tax / Freight | Delivered Cost (LKR) | Quality | Lead Time (days) | Warranty (months) |
| --- | ---: | ---: | ---: | :---: | :---: | :---: |
| **Supplier A** | `90,000` | `0` / `0` | `90,000.00` | `3` | `8` | `12` |
| **Supplier B** | `102,000` | `0` / `0` | `102,000.00` | `5` | `4` | `24` |
| **Supplier C** | `96,000` | `0` / `0` | `96,000.00` | `4` | `5` | `18` |

### Step-by-Step Expected Evaluation Calculation

Using the documented formulas ($s_{\text{benefit}} = \frac{x-L}{U-L}$ and $s_{\text{cost}} = \frac{U-x}{U-L}$):

- **Supplier A:**
  - Cost: $\frac{120000 - 90000}{30000} \times 40 = 1.000000 \times 40 = \mathbf{40.00}$
  - Quality: $\frac{3 - 1}{4} \times 30 = 0.500000 \times 30 = \mathbf{15.00}$
  - Lead time: $\frac{8 - 8}{6} \times 20 = 0.000000 \times 20 = \mathbf{0.00}$
  - Warranty: $\frac{12 - 0}{24} \times 10 = 0.500000 \times 10 = \mathbf{5.00}$
  - **Total:** **`60.000000`** (displayed **`60.00`**) → **Rank 3**

- **Supplier B:**
  - Cost: $\frac{120000 - 102000}{30000} \times 40 = 0.600000 \times 40 = \mathbf{24.00}$
  - Quality: $\frac{5 - 1}{4} \times 30 = 1.000000 \times 30 = \mathbf{30.00}$
  - Lead time: $\frac{8 - 4}{6} \times 20 = 0.666667 \times 20 = \mathbf{13.333333}$ (displayed `13.33`)
  - Warranty: $\frac{24 - 0}{24} \times 10 = 1.000000 \times 10 = \mathbf{10.00}$
  - **Total:** **`77.333333`** (displayed **`77.33`**) → **Rank 1**

- **Supplier C:**
  - Cost: $\frac{120000 - 96000}{30000} \times 40 = 0.800000 \times 40 = \mathbf{32.00}$
  - Quality: $\frac{4 - 1}{4} \times 30 = 0.750000 \times 30 = \mathbf{22.50}$
  - Lead time: $\frac{8 - 5}{6} \times 20 = 0.500000 \times 20 = \mathbf{10.00}$
  - Warranty: $\frac{18 - 0}{24} \times 10 = 0.750000 \times 10 = \mathbf{7.50}$
  - **Total:** **`72.000000`** (displayed **`72.00`**) → **Rank 2**

### Summary of Expected Rankings

| Supplier | Delivered Cost | Score / 100 | 6-Decimal Total | Rank | State |
| --- | ---: | ---: | ---: | :---: | --- |
| **Supplier B** | `102,000.00 LKR` | **`77.33`** | `77.333333` | **#1** | `Eligible` |
| **Supplier C** | `96,000.00 LKR` | **`72.00`** | `72.000000` | **#2** | `Eligible` |
| **Supplier A** | `90,000.00 LKR` | **`60.00`** | `60.000000` | **#3** | `Eligible` |

### Demonstrating Pending and Excluded Offers Separately

To verify screening behavior alongside or separate from the three eligible offers (as included in `QR-DEMO-001`):

- **Pending Offer (Supplier D — synthetic):**
  - Unit price `110,000`, Quality `4`, Lead `6` days, **Warranty left blank (`Unknown`)**, Mandatory specification `Unknown / needs evidence`, Commercial terms `Unknown / needs confirmation`.
  - **Expected outcome:** Marked **`Pending`** (`Required comparison data or evidence is missing or unconfirmed.`), not scored (`—`), and not ranked (`—`).
- **Excluded Offer (Supplier E — synthetic):**
  - Unit price `95,000`, Quality `4`, Lead `5` days, Warranty `18` months, **Mandatory specification `Confirmed fail`**, Commercial terms `Confirmed`.
  - **Expected outcome:** Marked **`Excluded`** (`Mandatory specification requirement failed.`), not scored (`—`), and not ranked (`—`). *(An offer with confirmed warranty lower than the round's minimum warranty is likewise marked `Excluded` with reason `Confirmed warranty is below the round minimum.`)*

### Expected Reviewer Decision & Comparison Report

- **Reviewer Decision:** Action = `Select eligible offer`, Selected offer = `Supplier B · Rank 1`, Reason = `"Demonstration selection saved from the highest-ranked eligible offer."`
- **Final Report (`/evaluations/{id}/report`):** Shows `Supplier B` ranked `#1` (`77.33`), `Supplier C` ranked `#2` (`72.00`), `Supplier A` ranked `#3` (`60.00`), `Decision: Select · Supplier B · Revision 1`, and itemized criterion contributions (`Cost 24.00 · Quality 30.00 · Warranty 10.00 · Lead Time 13.33` for Supplier B).

---

## 11. Supervisor Demonstration Guide (10–15 Minutes)

Use this sequence for a concise, end-to-end university milestone demonstration:

| Time | Account | Page / Route | What to Demonstrate and Explain |
| --- | --- | --- | --- |
| **0:00–1:30** | Guest → **Admin** (`admin@venscora.test`) | `/login` → `/admin/users` | Show the branded login screen. Sign in as Admin and point out that Admin sees **only** the `Users` tab (`Buyer`, `Reviewer`, `Admin` roles and `Active` status). Briefly visit `/suppliers` directly in the address bar to demonstrate server-side **`403 Forbidden`** role isolation. Sign out. |
| **1:30–4:30** | **Buyer** (`buyer@venscora.test`) | `/` → `/suppliers` → `/rounds/create` | Show the Buyer dashboard summary cards and tables. Briefly show `/suppliers` (search + supplier directory). Create a quick new round (or open `QR-DEMO-001` to show round terms). Highlight **Offer capture** (`/rounds/{id}/offers/create` on an unlocked round) and explain **unknown vs. confirmed zero**, revision tracking (`v1`, `v2`), and private evidence storage. |
| **4:30–6:30** | **Buyer** | `/rounds/{id}/profile` | Show the four criteria (`Delivered cost`, `Quality`, `Promised lead time`, `Warranty`), weights summing to `100`, `lower_bound < upper_bound`, and the five item-specific **Quality anchors**. Submit a draft profile (if using a fresh round) or walk through the seeded `v1` profile. Sign out. |
| **6:30–8:30** | **Reviewer** (`reviewer@venscora.test`) | `/rounds/{id}/profile` | Sign in as Reviewer. Explain independent governance: Reviewer inspects weights, bounds, and quality anchors, and clicks **Approve and lock version** (or **Return for changes**). Point out the **`Terms locked`** state that protects the round from further edits. |
| **8:30–11:00** | **Buyer** → **Reviewer** | `/rounds/{id}` → `/evaluations/{id}` | Briefly switch to Buyer (or inspect `QR-DEMO-001`'s `RUN-1`) to show **Run evaluation** and explain the scoring formula on `/evaluations/{id}`: why **Supplier B (`77.33`)** beats lower-priced **Supplier A (`60.00`)** via quality/delivery/warranty weights, why **Supplier D** is `Pending`, and why **Supplier E** is `Excluded`. |
| **11:00–13:30** | **Reviewer** | `/evaluations/{id}` → `/evaluations/{id}/report` | As Reviewer, show the **Decision** panel (`Select`, `Defer`, `Reject`, required rationale, and immutable decision revisions). Click **Open comparison report** (`/evaluations/{id}/report`), explain snapshot immutability, and click **Print / save PDF** to show the print-ready comparison report. |

---

## 12. Common Errors and Troubleshooting

| Issue / Error Message | Likely Cause | Verified Solution |
| --- | --- | --- |
| **`The email or password is incorrect.`** | Mistyped email/password, or demo users not seeded yet. | Check caps lock and spelling (`admin@venscora.test`, `buyer@venscora.test`, `reviewer@venscora.test`, password `password` for local demo). If accounts do not exist, run `php artisan db:seed --class=Database\\Seeders\\DatabaseSeeder`. Wait 60 seconds if throttled after 5 failed attempts. |
| **`This account is inactive.`** | The user's `Active` flag is unchecked (`is_active = false`). | Sign in as an active **Admin** (`admin@venscora.test`), go to `/admin/users`, check **Active** for that user, and click **Save changes**. |
| **`403 You do not have access to this workspace`** | Your current role is not authorized for that route (e.g., Admin opening `/rounds`, or Buyer opening a Reviewer-only action). | Click **Back to authorized dashboard** and sign in with the role permitted for that task (see the [Roles and Permissions Overview](#1-roles-and-permissions-overview)). |
| **Database connection errors (`SQLSTATE[HY000]` / connection refused)** | Database server is stopped, target database does not exist, or `.env` `DB_*` values are wrong. | Verify MySQL/PostgreSQL is running, confirm the database exists, update `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`, then run `php artisan optimize:clear`. |
| **No demo rounds or demo users present** | Migrations ran without `--seed`. | Run `php artisan db:seed --class=Database\\Seeders\\DatabaseSeeder` (do **not** use `migrate:fresh` if real records exist). |
| **Unstyled pages or `Vite manifest not found`** | Frontend assets have not been compiled into `public/build`. | Run `npm install && npm run build`, then refresh the browser. |
| **`Weights must total exactly 100.`** | Criterion weights sum to more or less than `100`, or a weight is negative. | Adjust the four weights (`Delivered cost`, `Quality`, `Promised lead time`, `Warranty`) so all are `>= 0` and their sum equals `100`. |
| **`Each lower bound must be less than its upper bound.`** | A criterion has `Lower bound >= Upper bound`. | Ensure every criterion satisfies `Lower bound < Upper bound` (even for cost criteria like Delivered cost and Lead time; direction is handled automatically). |
| **`Run evaluation` button does not appear** | You are logged in as Reviewer (only Buyer runs evaluations), no offers exist, or the scoring profile is still `Draft` / `Returned`. | Ensure at least one offer is captured, sign in as **Reviewer** to click **Approve and lock version** on `/rounds/{round}/profile`, then sign in as **Buyer** and refresh `/rounds/{round}`. |
| **Offer stays `Pending` after evaluation** | One or more comparison inputs or compliance statuses are blank or `Unknown`. | Check the latest offer revision: confirm `Quoted quantity matches round`, confirm `Tax` and `Freight` (even if `0`), supply `Quality level`, `Lead time`, and `Warranty`, and set `Mandatory specification` and `Commercial terms`. *(If the round is already locked by profile approval, create a new round for revised offers.)* |
| **Evidence file fails to upload** | Unsupported file extension or file exceeds `5 MB`. | Upload a `.pdf`, `.png`, `.jpg`, `.jpeg`, `.doc`, or `.docx` file of `5 MB` or smaller. |
| **`422 This change cannot be applied`** | Action conflicts with workflow state: round is already locked, profile is already approved, Admin tried to deactivate/demote self, or Reviewer tried selecting a non-eligible offer. | Review the workflow state; start a new round if terms/offers must change after locking, or select only an `Eligible` offer in the Reviewer decision form. |
| **`419 Please refresh and try again`** | CSRF form token expired after leaving a form open or restarting the server. | Click **Return to workspace**, reload the page, and submit the form again. |
| **Port `8000` or `8002` already in use** | Another local process is already listening on that port. | Start `php artisan serve` on another open port, e.g. `php artisan serve --host=127.0.0.1 --port=8003`, and open `http://127.0.0.1:8003/login`. |
