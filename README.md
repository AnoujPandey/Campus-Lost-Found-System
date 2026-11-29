# Campus Lost & Found System

A web-based campus lost and found management system developed
for the Web Programming II term project at Dong-Eui University.

The system allows students to report lost and found belongings,
search existing reports, submit ownership claims and track their
recovery. Campus staff can review claims, confirm matches,
manage item returns, expire overdue found reports and record authorized donations after expiry. Administrators manage student/staff accounts and contact messages.

**Course:** Web Programming II · Dong-Eui University · Fall 2026

**Reference branch:** `main` (integrated project, updated November 30, 2026). This README documents the integrated version on both branches. The older `kabiraj` branch does not contain every feature described below and accepts email login rather than account ID login. For installation and demonstration, use `main`.

---

## 1. Development Team

| Member | Responsibilities |
|---|---|
| Anouj Pandey | Claims, matching, item lifecycle and activity logging |
| Anish Kafle | Lost & Found Item Management: reporting, database persistence, image uploads, search/filtering, listings, item details, owner-only editing and report closure |
| Kabiraj | Authentication, registration, sessions, roles and profiles |
| Topendra | Administration, contact system and demonstration data |


The contribution assignments below are retained from the team’s earlier README; they describe module responsibilities, not an independently measured commit-by-commit attribution.

### Anish Kafle — Detailed Contribution

Anish Kafle is responsible for the **Lost & Found Item Management module**, covering the complete item-reporting and management workflow.

**Implemented responsibilities:**
- Lost-item report submission.
- Found-item report submission.
- Saving item reports to the MySQL database.
- Secure item-photo uploads, including file type and size validation.
- Browsing and displaying lost and found item listings.
- Individual item detail pages.
- Keyword search and filtering by item type, category and location.
- Owner-only editing of eligible item reports.
- Owner-only closure of eligible reports.
- Server-side validation, CSRF protection integration and ownership checks for item-management actions.
- Integration with the shared authentication, database and item-lifecycle components.

**Main files associated with this module:**
- `models/Item.php`
- `includes/item-submit.php`
- `includes/item-form-data.php`
- `includes/report-form.php`
- `includes/upload-item-image.php`
- `public/report-lost.php`
- `public/report-found.php`
- `public/listings.php`
- `public/item-detail.php`
- `public/edit-item.php`
- `public/close-item.php`
- `public/image.php`

Authentication, registration, claims/matching and administration/contact workflows are separate team responsibilities; Anish's contribution is the item-management functionality and its integration with those shared modules.

---

## 2. Technologies Used

- HTML5
- CSS3
- JavaScript
- PHP 8+
- MySQL / MariaDB
- PDO prepared statements
- Apache / XAMPP
- Git and GitHub

---

## 3. System Requirements

- PHP 8.0 or newer
- MySQL 8.0 or compatible MariaDB
- Apache 2.4
- XAMPP or an equivalent PHP environment

Required PHP extensions:

- PDO
- PDO MySQL
- mbstring
- Fileinfo
- Session

PHP 8.2 is the version used by the GitHub Actions syntax workflow. XAMPP with PHP 8.2 and a compatible MariaDB installation is recommended for the classroom setup.

---

## 4. Project Structure

Main branch (placeholder files omitted; asset folders summarized):

```text
Campus-Lost-Found-System/
├── .github/workflows/php-lint.yml
├── config/
│   ├── db.example.php
│   └── db.php (local only; copy from example)
├── database/
│   ├── migrate-claims.sql
│   ├── reset-demo-credentials.sql
│   ├── schema.sql
│   ├── seed-demo-admin.sql
│   ├── seed-demo-items.sql
│   └── seed.sql
├── includes/
│   ├── auth-form.php
│   ├── auth.php
│   ├── claim-access.php
│   ├── claim-layout.php
│   ├── csrf.php
│   ├── footer.php
│   ├── header.php
│   ├── item-form-data.php
│   ├── item-options.php
│   ├── item-submit.php
│   ├── match-lifecycle.php
│   ├── portal-nav.php
│   ├── report-form.php
│   ├── upload-item-image.php
│   └── validation.php
├── models/
│   ├── ActivityLog.php
│   ├── Claim.php
│   ├── Item.php
│   ├── ItemLifecycle.php
│   └── ItemMatcher.php
├── public/
│   ├── admin/
│   │   ├── dashboard.php
│   │   └── users.php
│   ├── staff/
│   │   ├── activity-logs.php
│   │   ├── claims.php
│   │   ├── dashboard.php
│   │   ├── items.php
│   │   └── walk-in-claims.php
│   ├── assets/
│   │   ├── branding/deu-logo.webp
│   │   ├── css/ (app, auth, forms, layout, style)
│   │   ├── images/ (demo photos and .htaccess)
│   │   └── js/item-options.js
│   ├── claim-item.php
│   ├── close-item.php
│   ├── contact.php
│   ├── edit-item.php
│   ├── edit-profile.php
│   ├── image.php
│   ├── item-detail.php
│   ├── item-matches.php
│   ├── listings.php
│   ├── login.php
│   ├── logout.php
│   ├── my-claims.php
│   ├── my-reports.php
│   ├── notifications.php
│   ├── profile.php
│   ├── register.php
│   ├── report-found.php
│   └── report-lost.php
├── uploads/ (.htaccess and items/)
├── .gitignore
└── README.md
```

`config/` provides the PDO connection; `database/` contains schema, seed and maintenance SQL; `includes/` contains shared authentication, validation, navigation and form helpers; `models/` implements item, claim, matching and lifecycle logic; `public/` contains browser entry points. Uploaded user photographs are stored outside `public/`. The unused campus video was removed; no video download is needed.

---

## 5. Installation Guide

### Step 1: Clone the repository

For macOS XAMPP:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs

git clone https://github.com/AnoujPandey/Campus-Lost-Found-System.git

cd Campus-Lost-Found-System
```

For Windows XAMPP (PowerShell):

```powershell
cd C:\xampp\htdocs
git clone https://github.com/AnoujPandey/Campus-Lost-Found-System.git
cd Campus-Lost-Found-System
git switch main
Copy-Item config/db.example.php config/db.php
```

The repository requires GitHub access. If you already cloned it, do not clone again; run `git switch main` and `git pull --ff-only origin main` after saving or committing local changes.

### Step 2: Start XAMPP

Start the following services:

- Apache
- MySQL

### Step 3: Create the database

Open phpMyAdmin or the MySQL command line and execute:

```sql
CREATE DATABASE campus_lost_found
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

### Step 4: Import database scripts

Import the following files in order:

1. database/schema.sql
2. database/seed.sql
3. database/seed-demo-items.sql (optional)
4. database/seed-demo-admin.sql (optional, local classroom demonstration only)

In phpMyAdmin, select `campus_lost_found`, open **Import**, choose each SQL file in the order shown, then click **Import**. Do not import `reset-demo-credentials.sql` on a fresh database; it is only for existing demo accounts.

The demonstration script is intended only for local
development and classroom testing.

On macOS, the scripts can also be imported using:

```bash
/Applications/XAMPP/xamppfiles/bin/mysql \
-u root -p campus_lost_found < database/schema.sql

/Applications/XAMPP/xamppfiles/bin/mysql \
-u root -p campus_lost_found < database/seed.sql

/Applications/XAMPP/xamppfiles/bin/mysql \
-u root -p campus_lost_found < database/seed-demo-items.sql

/Applications/XAMPP/xamppfiles/bin/mysql \
-u root -p campus_lost_found < database/seed-demo-admin.sql
```

Do not import the migration script into a fresh installation.

### Step 5: Configure the database connection

Copy the example configuration file:

```bash
cp config/db.example.php config/db.php
```

For Windows, use `Copy-Item config/db.example.php config/db.php` if you have not already created the local configuration. Do not overwrite a working local configuration.

Edit config/db.php and configure:

```php
$host = '127.0.0.1';
$port = '3306';
$dbname = 'campus_lost_found';
$username = 'root';
$password = '';
```

Use the actual credentials for your local database.

The local database configuration is excluded from Git.

Never commit database passwords or config/db.php.

### Step 6: Configure image storage

Ensure the Apache/PHP process has permission to write
to the uploads directory.

Uploaded item photographs are stored in:

    uploads/items/

The directory is automatically created when needed.

Uploaded files are excluded from Git.

Do not give unrestricted write permissions to the
entire project directory.

### Step 7: Configure Apache security

The project contains two .htaccess files that prevent
direct HTTP access to item photographs:

    uploads/.htaccess

    public/assets/images/.htaccess

Both files contain:

```apache
Require all denied
```

Apache must honor these restrictions.

For macOS XAMPP, back up the Apache configuration before
making changes:

```bash
sudo cp /Applications/XAMPP/xamppfiles/etc/httpd.conf \
/Applications/XAMPP/xamppfiles/etc/httpd.conf.backup
```

Add the following project-specific configuration to httpd.conf:

```apache
<Directory "/Applications/XAMPP/xamppfiles/htdocs/Campus-Lost-Found-System/uploads">
    AllowOverride AuthConfig
    Require all denied
</Directory>

<Directory "/Applications/XAMPP/xamppfiles/htdocs/Campus-Lost-Found-System/public/assets/images">
    AllowOverride AuthConfig
    Require all denied
</Directory>
```

For Windows or another installation, adjust the directory
paths to match the actual project location.

Validate the Apache configuration before restarting Apache:

```bash
sudo /Applications/XAMPP/xamppfiles/bin/httpd \
-t -f /Applications/XAMPP/xamppfiles/etc/httpd.conf
```

The expected result is:

    Syntax OK

Restart Apache and confirm that direct image and upload
storage URLs return HTTP 403.

All authorized item photographs should be served through:

    public/image.php?file=filename

The PHP built-in development server does not enforce
Apache .htaccess restrictions.

For deployment, use public/ as the document root and
retain the image directory restrictions.

The XAMPP repository-root installation is intended for
local classroom development, not public production hosting.

### Step 8: Open the application

For the standard local XAMPP installation, open:

    http://localhost/Campus-Lost-Found-System/public/listings.php

Login page: `http://localhost/Campus-Lost-Found-System/public/login.php`.

Register an account or use the optional demonstration accounts.

---

## 6. Demonstration Accounts

The optional seed-demo-items.sql script creates three
demonstration accounts.

| Role | Account ID | Email | Password |
|---|---|---|---|
| Student / Lost Reporter | student1 | lost_test@example.com | Student123! |
| Student / Found Reporter | student2 | found_test@example.com | Student123! |
| Staff | staff | staff_test@example.com | Staff123! |
| Admin (optional) | admin | admin_test@example.com | Admin123! |

These credentials apply to newly seeded demonstration accounts.

Existing accounts and passwords are not overwritten by the seed files. To update existing demo accounts in a local classroom database, import `database/reset-demo-credentials.sql` once in phpMyAdmin. It targets only existing demo accounts by email, role and old/new account ID; it preserves user IDs, reports and claims. Back up the database first. If an account ID is already taken by a different account, resolve that conflict before running the reset. Git pulls do not update an existing MySQL database.

Log in using the account ID or email.

### Create an administrator account for local demonstration

For a disposable classroom database, optionally import `database/seed-demo-admin.sql` after `seed.sql`. The demo admin ID is `admin` (email `admin_test@example.com`), password `Admin123!`. Never deploy this known account publicly. Alternatively, register a normal account through the application, then promote that account using phpMyAdmin or the MySQL command line:

```sql
UPDATE users
SET role_id = (SELECT role_id FROM roles WHERE role_name = 'admin')
WHERE email = 'YOUR_REGISTERED_EMAIL';
```

Replace `YOUR_REGISTERED_EMAIL` with the email address you registered.
Then log out and log back in so the new role is loaded into your session.
Never promote an account you do not control, and do not use a demo account
for a production administrator.

WARNING:

These are publicly known demonstration credentials.
Never use these accounts in a production deployment.

A fresh demonstration database contains:

- 3 roles
- 3 demonstration users (4 if the optional admin seed is imported)
- 6 categories
- 6 campus locations
- 4 lost reports
- 8 found reports (4 recent and 4 overdue, initially active)

The demonstration seed can be imported repeatedly without
duplicating its records under normal sequential use.

---

## 7. User Roles and Features

| Role | Capabilities |
|---|---|
| Guest | Browse active reports, search/filter, view public item details and images, register, log in and use the contact form |
| Student (database role `user`) | Report lost/found items, upload photos, view own reports, edit or close eligible reports, submit and cancel pending claims, view matches and claim notifications, edit profile and change password |
| Staff | Report found items, review and approve/reject claims, record walk-in claims for eligible students, confirm/remove matches, manage handovers, overdue items and donations, view activity logs |
| Admin | View system totals, manage student/staff roles and account activation, review/mark read/mark replied/delete contact messages, access authorized staff workflows |

### Additional integrated features

- Login using account ID or email, with role-specific redirects.
- Profile editing and password changes with validation.
- Personal reports and in-app notifications for confirmed matches and reviewed claims.
- Staff dashboard with pending claims, active found reports, awaiting handover and overdue counts.
- Walk-in claim recording: staff verify identity/consent and enter proof for an active student; claims still require normal review.
- Custom category/location: select **Other (specify)** to enter a new name. The server validates and resolves the value to a database record; JavaScript toggles the input.
- Admin user management protects administrator accounts from role/status changes through that page.
- Contact form and admin message management. Marking a message replied records status; the README does not claim automatic email delivery.

---

## 8. Ownership Claim Management

Students can submit ownership proof for active found items.

The system prevents:

- Claims on lost reports.
- Claims on inactive or overdue found reports.
- Claims on the student's own report.
- Duplicate pending claims.
- Unauthorized claim cancellation.
- Unauthorized staff review.
- Staff reviewing their own claims.
- Conflicting approvals involving confirmed matches.

Claim statuses:

    pending
    approved
    rejected
    cancelled

When a claim is approved:

1. The item becomes claimed.
2. Competing pending claims are automatically rejected.
3. Staff review information is recorded.
4. Activity logs are created.
5. The item becomes available for physical handover.

Ownership proof supports English, Korean, Nepali and emoji.

The maximum length is 4,000 UTF-16 code units, consistent
with the browser textarea maxlength validation.

---

## 9. Automatic Item Matching

The matching system compares active lost and found reports
using a weighted similarity algorithm.

| Matching criterion | Maximum points |
|---|---:|
| Same category | 30 |
| Same location | 25 |
| Item name similarity | 25 |
| Description similarity | 10 |
| Date proximity | 10 |
| Total | 100 |

The default minimum matching score is 40.

The default maximum number of suggestions is 10.

Matching scores represent similarity, not a verified
probability of ownership.

Staff must confirm a suggested match manually.

The system prevents multiple confirmed matches involving
the same lost or found report through application-level
transaction and row-locking logic.

Incorrect confirmed matches can be removed before handover
approval.

If the claimant does not own the confirmed lost report,
staff must review or remove the conflicting match before
approving the claim.

---

## 10. Item Lifecycle Management

Supported database item statuses:

    active
    claimed
    returned
    closed
    expired
    donated

Implemented lifecycle transitions:

    active -> claimed -> returned
    active -> closed
    active -> expired -> donated

Donation is a separate manual staff action, not an automatic result of expiration.

### Item returns

Only authorized staff can mark an approved claimed
found item as returned.

If the found item has a confirmed match with an eligible
lost report belonging to the approved claimant, the lost
report is also marked as returned.

Completed recovery matches are preserved as history.

### Report closure

Owners may close their active reports.

Pending claims associated with a closed report are cancelled.

Obsolete confirmed matches are removed and logged.

A report linked to an approved claim awaiting physical
handover cannot be closed by the owner.

### Thirty-day expiry

Found items become eligible for expiry 30 days after
their report creation timestamp.

Staff must manually confirm expiration.

The system does not automatically delete or donate items.

During expiration:

- The found report becomes expired.
- Pending claims are cancelled.
- Obsolete confirmed matches are removed.
- Related lost reports remain active.
- All affected operations are recorded in activity logs.

### Demonstration of expiry and donation

The optional demo seed includes a folding umbrella, water bottle, black frame eyeglasses and spiral notebook with both the report creation timestamp and incident date aged 35, 40, 45 and 50 days respectively. All four start active and appear in Staff > Overdue items. Staff can expire them and then record an authorized completed donation. The original calculator pair stays recent. Re-importing the seed does not reset existing reports or donation history. Illustrative Wikimedia Commons photo attribution is in `public/assets/images/DEMO-PHOTO-CREDITS.md`. The JPEGs must be present before distributing the project; the optional `scripts/download-overdue-demo-photos.sh` retrieves them on macOS if missing.

### Donation after expiry

Authorized staff (including administrators with staff access) can open the Expired items section and mark an expired found item as donated only after confirming that campus authorization and the physical donation are complete. Active, claimed, returned, closed and lost reports cannot be donated. Pending or approved claims block donation. A successful action moves the report to the Donated items history and records the staff actor, item, timestamp and `expired` → `donated` transition in the activity log. The operation is transactional and repeat donation is rejected. Reports and historical records are retained; no automatic physical disposal, custody tracking or donation-recipient registry is provided. No database migration is required.

---

## 11. Activity Logging

The activity log records:

- Lost and found report creation.
- Ownership claim submission.
- Claim cancellation.
- Claim approval and rejection.
- Automatic competing claim rejection.
- Match confirmation.
- Match removal.
- Item return.
- Linked lost-item recovery.
- Report closure.
- Item expiration.
- Completed donation recording.

Each record contains:

- Responsible user.
- Associated item.
- Performed action.
- Previous status, when applicable.
- New status, when applicable.
- Date and time.

Staff can search, filter and paginate the activity history.

Ordinary students cannot access the staff activity dashboard.

---

## 12. Database Structure

The database contains nine main tables.

| Table | Purpose |
|---|---|
| roles | User authorization roles |
| users | Accounts and authentication |
| categories | Item categories |
| locations | Campus locations |
| items | Lost and found reports |
| claims | Ownership requests and reviews |
| matches | Confirmed lost/found relationships |
| activity_logs | Operational audit history |
| contact_messages | Contact message storage |

The schema uses:

- Primary keys.
- Foreign keys.
- Unique constraints.
- Indexes.
- InnoDB transactions.
- UTF-8 compatible utf8mb4 encoding.

---

## 13. Security Features

The system implements the following protections:

- Password hashing and verification.
- Session-based authentication.
- Session ID regeneration after login.
- Database role checks for protected staff operations.
- PDO prepared statements.
- CSRF protection.
- Escaped dynamic HTML output.
- Ownership validation.
- Image filename validation.
- File MIME type validation.
- Image size restrictions.
- Directory traversal prevention.
- Image access authorization.
- Transactional claim and lifecycle operations.
- Database row locking for competing operations.

Accepted upload formats:

- JPEG
- PNG
- WEBP

Maximum upload size: 5 MB.

Inactive item photographs are restricted to authorized
report owners, eligible approved claimants and staff.

Photographs referenced by active public reports remain
publicly accessible through the authorized image endpoint.

Apache restrictions must be configured correctly
to prevent direct file access.

---

## 14. Important Application Pages

| Page | Purpose |
|---|---|
| public/listings.php | Browse and search reports |
| public/login.php | User login |
| public/register.php | Account registration |
| public/profile.php | User profile |
| public/edit-profile.php | Edit profile and change password |
| public/my-reports.php | Personal item reports |
| public/notifications.php | Confirmed matches and claim updates |
| public/contact.php | Contact campus administration |
| public/report-lost.php | Submit lost report |
| public/report-found.php | Submit found report |
| public/item-detail.php | View report details |
| public/edit-item.php | Edit eligible owned report |
| public/claim-item.php | Submit ownership claim |
| public/my-claims.php | Personal claim management |
| public/item-matches.php | View and manage matches |
| public/staff/dashboard.php | Staff overview |
| public/staff/walk-in-claims.php | Record a pending walk-in claim |
| public/staff/claims.php | Staff claim review |
| public/staff/items.php | Returns, expiry and donation history |
| public/staff/verify-found.php | Verify student-submitted found reports |
| public/staff/receive-found.php | Record walk-in items and physical receipt of existing reports |
| public/staff/activity-logs.php | Activity history |
| public/admin/dashboard.php | Administration and contact messages |
| public/admin/users.php | Student/staff role and account status management |
| public/logout.php | End authenticated session |
| public/close-item.php | Close eligible report |
| public/image.php | Authorized image delivery |

---

## 15. Testing and Verification

### Latest verified checks (November 30, 2026)

- The integrated main branch passed [GitHub Actions PHP syntax checking](https://github.com/AnoujPandey/Campus-Lost-Found-System/actions/runs/46283919000) on PHP 8.2 after video removal and the demo credential update (commit `163e57b`).
- All four published demo password hashes were verified against their respective plaintext demo passwords using PHP password verification.
- The reset script uses the existing users/roles schema and restricts updates to the named demo accounts.

PHP lint does not exercise the database or browser workflows. The earlier README documented regression checks for claims, matching, item lifecycle, concurrency and image access during development, but those checks were not rerun for the latest integrated version.

### Final localhost checklist

- [ ] Start Apache/MySQL and check the PDO connection.
- [ ] Import the fresh schema and seeds, or back up and update an existing demo database.
- [ ] Log in as both students, staff and admin; confirm correct role navigation and logout.
- [ ] Register a new student and test profile editing/password changes.
- [ ] Report lost/found items with photographs and custom category/location values.
- [ ] Search/filter reports; verify edit/close permissions and personal reports.
- [ ] Submit, cancel, approve and reject claims; test duplicate claim prevention.
- [ ] Verify matching, notifications, walk-in claims, physical handover and activity logging.
- [ ] Test staff expiration, donation after expiry, invalid donation attempts, and admin user/contact management.
- [ ] Verify guest/role restrictions, invalid CSRF handling and direct-image access denial.

Run functional checks on a disposable local database before submission. A successful syntax check alone is not proof of full runtime correctness.

---

## 16. PHP Syntax Validation

For Windows PowerShell with standard XAMPP, run from the project root:

```powershell
Get-ChildItem config,includes,models,public -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
```

For macOS/Linux, run from the project root:

```bash
find config includes models public \
-type f -name '*.php' -print0 | xargs -0 -n 1 php -l
```

The project also includes GitHub Actions PHP linting.

Syntax validation should be performed before merging
new PHP changes into the main branch.

---

## 17. Database Backup and Migration

Before updating an existing database, create a backup.

Example for macOS XAMPP:

```bash
/Applications/XAMPP/xamppfiles/bin/mysqldump \
-u root -p --single-transaction campus_lost_found \
> ~/Desktop/campus_lost_found_backup.sql
```

Existing database installations may require:

    database/migrate-claims.sql

Review the current schema and migration script before
executing migration statements.

Import missing tables from schema.sql where appropriate.

Test migrations and backup restoration on a separate
database before modifying important demonstration data.

Do not delete or reset the existing database simply
to install a new application version.

Database backups may contain personal information
and must not be committed to GitHub.

---

## 18. Demonstration Workflow

A recommended classroom demonstration:

1. Log in as the lost-item reporter.
2. Create a lost-item report.
3. Log in as the found-item reporter.
4. Create a corresponding found-item report.
5. Log in as staff.
6. Review automatic matching suggestions.
7. Confirm the matching pair.
8. Log in as the lost-item reporter.
9. Submit ownership proof.
10. Log in as staff.
11. Approve the ownership claim.
12. Mark the found item as returned.
13. Verify automatic recovery of the lost report.
14. Review the activity logs.

A second demonstration can show custom categories/locations, account profile editing, notifications, staff walk-in claims, administrator role/status management and contact-message handling, as well as:

- Pending claim cancellation.
- Competing claim rejection.
- Unauthorized access prevention.
- Expiration of an overdue found report.

---

## 19. Known Limitations and Future Improvements

- The system is intended for local academic demonstration.
- Admin user and contact management exist; complete end-to-end testing of the integrated workflows is still required.
- Notifications are in-app; automated email delivery is not documented as an implemented feature.
- The optional seed provides 12 illustrative demonstration reports; larger-dataset performance testing is still required.
- Matching suggestions require human verification.
- Expiration requires manual staff approval.
- Donation records a completed authorized physical donation; it does not manage recipient details or authorize disposal.
- Concurrency testing covers selected conflicting operations.
- Backup restoration and large-dataset performance testing
  require additional verification.
- Sensitive demonstration photographs should be removed
  or anonymized before public deployment.

---

## 20. Git Collaboration

Before starting work:

```bash
git switch main
git pull --ff-only origin main
```

Create a dedicated feature branch:

```bash
git switch -c feature/module-name
```

Validate and commit completed changes:

```bash
git status
git diff --check
git add path/to/changed-file
git commit -m "Describe the completed change"
git push -u origin feature/module-name
```

Review changes before merging into main.

Never commit:

- Local database credentials.
- Uploaded user photographs.
- Environment secrets.
- Private database backups.
- Personal or confidential student data.

---

## 21. Project Information

Course: Web Programming II

University: Dong-Eui University

Department: Intelligent Computing

Semester: Fall 2026

Project: Campus Lost & Found System

Developed as a collaborative academic term project.

For a classroom submission, install from `main`, run the checklist above, and keep local database configuration and personal data out of version control.
## Final integration scope

The application uses the original nine-table schema. Walk-in claims use the same student ownership and pending review rules as online claims; the staff recorder is identified in `activity_logs`. Notifications are live views of existing claims and confirmed matches, not emails or a separate notification table. The staff workflow now verifies student-submitted found reports and records physical custody on the existing item row, including receiving staff, receipt timestamp and storage location. Use the staff claims, returns, expiry and donation screens for the existing recovery workflow.

### Custom category and location

The lost, found and edit forms offer **Other (specify)** for both category and location. Enter a public, descriptive name (up to 100 and 150 characters respectively). The server validates the name, reuses an existing lookup row or creates a new one, and saves the item's foreign keys in the same transaction. Custom names become shared options for future reports and filters; do not enter personal information. No new tables, columns or migration are required. Existing placeholder rows named Other/Others are represented by the manual option in the report forms.

 
## Found-report verification and physical receipt

Student-submitted found reports are stored with the `pending_verification` status. They are excluded from public active listings and claim flows until authorized staff verify them. Staff can review these reports at `public/staff/verify-found.php`.

Staff can record a walk-in physical found item at `public/staff/receive-found.php`, including the receiving staff account, receipt timestamp and storage location. If a student has already reported the item online, staff must select that existing report in the first form; the application updates its custody fields and does not create another item row. Physical receipt of a pending student report also verifies it.

### Existing database upgrade

Back up the database first, then run `database/migrate-found-receipt.sql` exactly once against the existing `campus_lost_found` database. Fresh installations receive the same columns and status from `database/schema.sql`. Existing active found reports remain active; only newly submitted student found reports enter pending verification.
