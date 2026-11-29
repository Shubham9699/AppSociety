# 🏢 SocityApp

### Society management, organized in one place

<p align="center">
  <strong>Residents · Committee · Billing · Notices · Complaints · Platform Admin</strong>
</p>

SocityApp is a multi-society portal for managing resident accounts, committee and staff roles, maintenance billing, notices, complaints, and tenant contact records. Each society has its own isolated workspace, overseen by a platform-level Super Admin.

| 🧰 Built with | 🗄️ Data | 📄 Documents |
| --- | --- | --- |
| Laravel 10 · PHP · Blade · JavaScript · jQuery | MySQL / MariaDB | DomPDF bills · Private agreement and payment-proof files |

> **Payment gateway:** Not connected. Residents can submit payment references or proof for review; the portal does not transfer money.

## 🧭 Quick navigation

| Get started | Understand the app | Operate the app |
| --- | --- | --- |
| [Requirements](#-requirements) · [Local setup](#-get-running-locally) · [Demo accounts](#-demo-accounts) | [Roles](#-roles-at-a-glance) · [How it fits together](#-how-the-app-fits-together) · [Data model](#-data-model) | [Workflows](#-everyday-workflows) · [Routes](#-key-routes) · [Testing](#-test-and-maintain) |

## 👀 At a glance

| 👥 People | 🏘️ Society workspace | 🌐 Platform |
| --- | --- | --- |
| Residents, Admins, Secretaries, Chairmen, Staff | Residents, flats, bills, notices, complaints, tenant contacts | Approvals, suspension, workspace switching, activity log |

## 📋 Requirements

- PHP 8.1 or later (PHP 8.2 is supported)
- Composer 2
- MySQL or MariaDB with PHP's `pdo_mysql` extension
- Apache/XAMPP is optional; Laravel's local development server can be used

The current Blade/CSS/JavaScript frontend has no separate build step.

## 🚀 Get running locally

Run commands from the project root in PowerShell.

### 1 · Prepare the database

Create an empty MySQL database. The default documented database name is `society_portal`.

### 2 · Install dependencies

```powershell
composer install
```

### 3 · Configure the environment

Create `.env` from `.env.example` if it does not exist:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Set the database connection values for your local MySQL account. Keep `.env` private and never commit it.

### 4 · Create the application key and tables

```powershell
php artisan key:generate
php artisan migrate --seed
```

### 5 · Start the app

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Open **[http://127.0.0.1:8000](http://127.0.0.1:8000)**.

> **On a machine whose default `php` is older than 8.1:** use `.\run-local.ps1` (start the server), `.\run-local.ps1 test` or `.\run-local.ps1 migrate --seed`. It runs the PHP 8 install with a private `php.ini` that enables the PDO drivers. For a quick trial without MySQL, set `DB_CONNECTION=sqlite` and `DB_DATABASE` to the full path of `database/database.sqlite` in `.env`.

> **Database trouble?** Make sure MySQL is running, the database exists, and the connection settings in `.env` are correct. Do not share or paste `.env` contents.

<details>
<summary><strong>Using an existing database</strong></summary>

- `php artisan migrate` applies migrations that have not yet run.
- `php artisan migrate:fresh` drops and recreates all application tables. **Never use it if you need to keep existing data.**
- `php artisan migrate:fresh --seed` is only for a disposable database.
- Laravel migrations are the only schema source.

</details>

## 🔑 Demo accounts

All demo accounts use **`Secret@123`**. The login form accepts email and password; account permissions are determined automatically.

| Account | Email | Password |
| --- | --- | --- |
| Resident | `ramesh.patel@gmail.com` | `Secret@123` |
| Society Admin | `admin@societymanager.org` | `Secret@123` |
| Staff | `maintenance.lead@societymanager.org` | `Secret@123` |
| Platform Super Admin | `superadmin@societymanager.org` | `Secret@123` |

> ⚠️ These are demo credentials. Change or disable demo accounts before production deployment.

To create or reset the Super Admin demo account on an existing database:

```powershell
php artisan db:seed --class="Database\Seeders\SuperAdminSeeder"
```

To create or refresh all demo accounts (the `Lotus Orchid` demo society must already exist):

```powershell
php artisan db:seed --class="Database\Seeders\DemoAccountsSeeder"
```

The standard demo seed also creates ten additional resident accounts, assigns each one a flat, and sets their shared demo password to `Secret@123`. For an existing database, the resident seeder uses `Lotus Orchid` when present, or the only society if the database contains exactly one:

```powershell
php artisan db:seed --class="Database\Seeders\DemoResidentsSeeder"
```

These resident accounts use `example.com` email addresses and are for local testing only.

For a fresh disposable demo database, use `php artisan migrate:fresh --seed` instead. Do not run that command against data you need to keep.

## 🧑‍🤝‍🧑 Registration and approval

Registering a society creates the workspace and its first Admin together. The society and Admin remain pending until the Platform Super Admin approves them.

```mermaid
flowchart LR
    A[Register society and first Admin] --> B[Pending review]
    B --> C[Super Admin approves]
    C --> D[Society and Admin activated]
    D --> E[Admin signs in]
    E --> F[Admin creates resident accounts]
```

Public resident signup is disabled. The `/register` endpoints redirect to login; residents should contact their society office. Society Admins create resident accounts from their authenticated workspace.

## 🛡️ Roles at a glance

Permissions are enforced by backend authorization checks. Hiding a screen or button is not a security boundary.

| Role | Access |
| --- | --- |
| **Super Admin** | Platform-wide society approval/suspension and activity review. Can open an active workspace and create an Admin for it. Cannot create resident-owner accounts or manage tenant records. |
| **Admin** | Full administration within their own society: residents, flats, billing, payment review, notices, complaints, and tenant records. |
| **Secretary** | Same society permissions as Admin. |
| **Chairman** | Same society permissions as Admin. |
| **Staff** | Can publish notices and update complaint status/history within their society. No resident-management or billing tools. |
| **Resident** | Can see their own bills and complaints, submit maintenance requests and payment details, and manage tenant contact details for their own flat. |
| **Tenant** | No portal account. Tenant contact information and optional rent agreements are stored against a flat. |

### Permission map

| Task | Super Admin | Admin / Secretary / Chairman | Staff | Resident |
| --- | :---: | :---: | :---: | :---: |
| Approve societies | ✅ | — | — | — |
| Create society Admin | ✅ | ✅ | — | — |
| Create resident and assign flat | — | ✅ | — | — |
| Import residents / bills | — | ✅ | — | — |
| Publish notices | ✅* | ✅ | ✅ | — |
| Update complaint status | ✅* | ✅ | ✅ | — |
| Submit own complaint / payment | — | — | — | ✅ |
| Manage own-flat tenant contact | — | — | — | ✅ |

`*` Super Admin must first open an active society workspace.

## 🧩 How the app fits together

```mermaid
flowchart TB
    SA[Platform Super Admin]
    subgraph SocietyWorkspace["Isolated society workspace"]
        ADM[Admin / Secretary / Chairman]
        ST[Staff]
        RES[Resident]
        TEN[Tenant contact record]
        FL[Flats and residents]
        BILL[Bills and payment review]
        NOTICE[Notices]
        COMP[Complaints and history]
    end
    SA -->|approve / suspend / open workspace| ADM
    ADM -->|manage| FL
    ADM -->|manage| BILL
    ADM -->|manage| NOTICE
    ADM -->|manage| COMP
    ST -->|publish / update| NOTICE
    ST -->|update status| COMP
    RES -->|view own / submit| BILL
    RES -->|submit| COMP
    RES -->|maintain own flat| TEN
```

When a Super Admin opens a workspace, the account keeps its platform role. The active society is stored in the session, while society data remains scoped to the selected workspace.

## ⚡ Everyday workflows

### 🏠 Residents and flats

Society Admins add resident-owner accounts with a name, email, phone, initial password, and flat details. Flat records include wing, flat number, floor, area, occupancy, parking, and monthly maintenance amount.

In the Directory, **Add resident manually** opens a two-step popup: **Account** collects the resident's sign-in details, then **Flat details** assigns their home and maintenance information. Use **Next** and **Back** to move between steps; required fields are checked before moving forward. Validation errors reopen the popup on the relevant step and retain the submitted values.

**Bulk import:** CSV files support up to 500 rows. The whole file is validated before saving; any invalid row rejects the import. Use the in-app blank template or sample, replace all sample data (including passwords), and save the completed spreadsheet as CSV.

### 👥 Society team

From the Directory, an authorized society administrator can use **Add a team member** to create an Admin, Secretary, Chairman, or Staff account. The popup separates **Contact details** from **Role & access**, where the role and temporary password are set. The Super Admin's **Add society admin** action creates only an Admin account for the selected society; it does not create resident or tenant accounts.

### 🏷️ Tenant contacts

Tenants do not sign in. A resident owner can add, update, or remove tenant contact details for their own flat and optionally upload a PDF rent agreement. Files are stored privately. Society Admins can review tenant records across their society and download agreements. The Super Admin cannot manage tenant records.

### 💳 Bills and payment review

Society Admins can generate monthly bills, generate one flat's bill, or import monthly charges and payment records. Duplicate billing for the same flat and month is prevented.

Residents can submit a transaction reference and/or a JPG, PNG, or WebP payment screenshot (up to 5 MB). Submission does not transfer money or automatically mark a bill paid. An authorized Admin approves or rejects the proof; rejected submissions can be corrected and resubmitted.

Bill PDFs are generated by the app. No card, UPI, banking, or other payment gateway is connected.

### 📢 Notices

Authorized society roles publish notices with a category, priority, content, and optional pinning. Residents can search and filter the notice board. Staff can publish notices but do not get the full Admin toolset.

### 🔧 Complaints

Residents submit maintenance requests with a category, priority, subject, and description. Authorized team members update status, add notes, and record status history. Statuses: **Submitted → In progress → Resolved → Closed**.

### 📊 Dashboards and directory

Dashboards show role-appropriate bills, complaints, notices, and society metrics. The directory lists members and flats. Society Admins, Secretaries, and Chairmen can open a resident's **Payments** or **Complaints** history directly from the directory. The Billing and Complaints pages also provide a resident filter so administrators can review one resident's records or the society-wide list. Payment history includes submitted proof and review activity; complaint history includes status changes and notes.

Society administrators can also review tenancy records. The Directory's **Add a team member** and **Add resident manually** actions use compact, tabbed popups instead of inline forms.

### 📜 Activity history

Important events include sign-ins, failed or blocked sign-ins, society registration and approval, workspace switching, and selected society data changes. Passwords and private file paths are not recorded. Activity history is recorded going forward; earlier actions are not reconstructed.

## 🗃️ Data model

Laravel migrations create and maintain the schema.

| Table | What it stores |
| --- | --- |
| `societies` | Workspace identity, approval state, and approver. |
| `users` | Platform, committee, staff, and resident accounts. |
| `flats` | Wing/flat information, owner, occupancy, parking, and maintenance amount. |
| `tenants` | Optional tenant contact and agreement data for a flat; not login accounts. |
| `bills` | Per-flat charges, billing period, payment state, transaction reference, and proof review. |
| `notices` | Society announcements, categories, priorities, and publishing metadata. |
| `complaints` | Resident requests, assignment, status, and resolution information. |
| `complaint_logs` | Complaint status history and notes. |
| `activity_logs` | Platform and society audit history. |
| Laravel support tables | Migrations, password resets, failed jobs, and personal access tokens. |

Society-owned models use the `BelongsToSociety` concern to scope queries and associate new records with the current workspace. The authenticated Super Admin remains available to Laravel's authentication lookup while workspace data stays isolated.

## 🗂️ Project map

| Path | Purpose |
| --- | --- |
| `app/Http/Controllers/` | Authentication, dashboard, society registration, and platform-admin requests. |
| `app/Http/Middleware/` | Authentication, role authorization, society context, and response-cache behavior. |
| `app/Models/` | Eloquent models and society-scoping concern. |
| `app/Services/` | Shared services, including activity logging. |
| `database/migrations/` | Versioned schema changes. |
| `database/seeders/` | Demo users and demo data. |
| `resources/views/` | Blade login, registration, dashboard, billing, and admin pages. |
| `public/css/`, `public/js/` | Static frontend assets. |
| `routes/web.php` | Browser routes and their authentication/role middleware. |
| `tests/Feature/` | Request, workflow, and authorization tests. |

## 🔗 Key routes

| URL | Method | Purpose |
| --- | --- | --- |
| `/login` | GET/POST | Sign in with email and password. |
| `/register` | GET/POST | Disabled public resident signup; redirects to login. |
| `/register-society` | GET/POST | Submit a society and its first Admin for approval. |
| `/forgot-password` | GET/POST | Request a password reset. |
| `/dashboard` | GET | Role- and workspace-specific portal. |
| `/society-members` | POST | Create an allowed team account in the active society. |
| `/residents` | POST | Create a resident and flat (society Admin/Secretary/Chairman). |
| `/residents/import` | POST | Import residents and flat details from CSV. |
| `/notices` | POST | Publish a notice for an authorized team member. |
| `/complaints/{complaint}` | PATCH | Update complaint status/history. |
| `/super-admin/societies/{society}/status` | PATCH | Approve or suspend a society (Super Admin). |
| `/super-admin/societies/{society}/workspace` | POST | Open an active society workspace (Super Admin). |
| `/super-admin/workspace` | DELETE | Leave the selected workspace (Super Admin). |

Billing, payment, tenant, file-download, and CSV-template routes are also defined in `routes/web.php`.

## ⚙️ Configuration and deployment

- Keep `.env` private and out of source control. Apache's document root must be the project's `public` folder.
- Use a unique `APP_KEY` and strong database credentials.
- Set production `APP_ENV=production` and `APP_DEBUG=false`.
- Replace seeded demo passwords and remove or disable demo accounts before production.
- Configure SMTP or another supported mail transport for password resets. Local mail configuration may write reset messages to logs instead of sending them.
- Tenant agreements and payment proofs are private documents; do not expose their storage paths.
- Use HTTPS and configure session cookies for the deployment domain.
- `php artisan serve` is for local development, not production hosting.

## 🧪 Test and maintain

| Check | Command |
| --- | --- |
| Run all tests | `php artisan test` |
| Check PHP formatting | `vendor\bin\pint --test` |
| Inspect migration status | `php artisan migrate:status` |
| List browser routes | `php artisan route:list` |

**Disposable database only — this drops all tables:**

```powershell
php artisan migrate:fresh --seed
```

## 📌 Important behavior and limitations

- Public resident signup is intentionally disabled; an authorized society Admin creates resident accounts.
- Society registration creates a pending society and a pending first Admin. The Admin cannot sign in until a Super Admin approves the society.
- The Super Admin can create a society Admin but cannot create residents or manage tenant records.
- Tenant records are contacts linked to flats, not application users.
- Payment-proof submission is not payment processing.
- Password reset delivery depends on mail configuration.
- Society query isolation depends on model scopes and route authorization. Preserve these controls when adding data access.
