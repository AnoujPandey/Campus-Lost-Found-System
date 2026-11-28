# Campus Lost & Found System

A web-based campus lost and found management system developed
for the Web Programming II term project at Dong-Eui University.

The system allows students to report lost and found belongings,
search existing reports, submit ownership claims and track their
recovery. Campus staff can review claims, confirm matches,
manage item returns and expire overdue found reports.

---

## 1. Development Team

| Member | Responsibilities |
|---|---|
| Anouj Pandey | Claims, matching, item lifecycle and activity logging |
| Anish Kafle | Lost & Found Item Management: reporting, database persistence, image uploads, search/filtering, listings, item details, owner-only editing and report closure |
| Kabiraj | Authentication, registration, sessions, roles and profiles |
| Topendra | Administration, contact system and demonstration data |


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

The system was tested using XAMPP with PHP 8.2
and MariaDB 10.4.

---

## 4. Project Structure

    Campus-Lost-Found-System/
    |
    |-- config/
    |   |-- db.example.php
    |   |-- db.php (local, ignored by Git)
    |
    |-- database/
    |   |-- schema.sql
    |   |-- seed.sql
    |   |-- seed-demo-items.sql
    |   |-- migrate-claims.sql
    |
    |-- includes/
    |   |-- auth.php
    |   |-- csrf.php
    |   |-- claim-access.php
    |   |-- claim-layout.php
    |   |-- match-lifecycle.php
    |   |-- item-submit.php
    |   |-- item-form-data.php
    |   |-- report-form.php
    |   |-- upload-item-image.php
    |
    |-- models/
    |   |-- Item.php
    |   |-- Claim.php
    |   |-- ItemMatcher.php
    |   |-- ItemLifecycle.php
    |   |-- ActivityLog.php
    |
    |-- public/
    |   |-- assets/
    |   |-- admin/
    |   |-- staff/
    |   |   |-- claims.php
    |   |   |-- items.php
    |   |   |-- activity-logs.php
    |   |-- listings.php
    |   |-- login.php
    |   |-- register.php
    |   |-- logout.php
    |   |-- profile.php
    |   |-- report-lost.php
    |   |-- report-found.php
    |   |-- item-detail.php
    |   |-- edit-item.php
    |   |-- close-item.php
    |   |-- claim-item.php
    |   |-- my-claims.php
    |   |-- item-matches.php
    |   |-- image.php
    |
    |-- uploads/
    |   |-- .htaccess
    |
    |-- .gitignore
    |-- README.md

The admin directory is reserved for the administration module.

---

## 5. Installation Guide

### Step 1: Clone the repository

For macOS XAMPP:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs

git clone https://github.com/AnoujPandey/Campus-Lost-Found-System.git

cd Campus-Lost-Found-System
```

For Windows XAMPP, clone the repository inside:

    C:\xampp\htdocs\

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

For an existing database created before report verification was added,
run database/migrate-report-verification.sql once before using the
staff report verification screen. Do not run that migration on a fresh
database because schema.sql already creates the verification columns.

The single seed.sql file contains the essential reference data,
four local demonstration accounts, sample contact messages and
eight sample lost/found reports. Importing seed.sql repeatedly
does not intentionally duplicate the demonstration records.

On macOS, the scripts can also be imported using:

```bash
/Applications/XAMPP/xamppfiles/bin/mysql \
-u root -p campus_lost_found < database/schema.sql

/Applications/XAMPP/xamppfiles/bin/mysql \
-u root -p campus_lost_found < database/seed.sql
```

Do not import the migration script into a fresh installation.

### Step 5: Configure the database connection

Copy the example configuration file:

```bash
cp config/db.example.php config/db.php
```

For Windows, copy the file manually or use the equivalent
command for your terminal.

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
making changes. These commands are optional hardening steps for
that specific XAMPP installation; adjust paths for your own setup:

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

For Windows XAMPP, open phpMyAdmin and import the two SQL files,
or use the MySQL client from your XAMPP installation. The PHP
project itself uses relative include paths and does not require
the macOS-specific paths shown in the optional Apache commands.

The XAMPP repository-root installation is intended for
local classroom development, not public production hosting.

### Step 8: Open the application

For the standard local XAMPP installation, open:

    http://localhost/Campus-Lost-Found-System/public/listings.php

Register an account or use the optional demonstration accounts.

---

## 6. Demonstration Accounts

The combined database/seed.sql script creates four local
demonstration accounts.

| Role | Email | Password |
|---|---|---|
| Administrator | admin_test@example.com | CampusAdminDemo!2026 |
| Staff | staff_test@example.com | CampusStaffDemo!2026 |
| Student / Lost Reporter | lost_test@example.com | CampusLostDemo!2026 |
| Student / Found Reporter | found_test@example.com | CampusFoundDemo!2026 |

These public credentials are for local classroom demonstration only.
Never use them in a production deployment. Existing accounts and
passwords are not overwritten by the demonstration inserts.

A fresh demonstration database contains:

- 3 roles
- 4 demonstration users
- 6 categories
- 6 campus locations
- 4 lost reports
- 4 found reports

The demonstration seed can be imported repeatedly without
duplicating its records under normal sequential use.

---

## 7. User Roles

### Guest

- Browse active lost and found reports.
- Search and filter active reports.
- View active item details and authorized public photographs.
- Register or log in.

### Student / User

- Create lost and found reports.
- Upload item photographs.
- Edit and close eligible owned reports.
- Submit ownership claims.
- View and cancel personal pending claims.
- View matching suggestions.
- View eligible claimed or returned items.

### Staff

- Create found item reports.
- Cannot submit ownership claims or lost reports.
- Review ownership claims.
- Approve or reject pending claims.
- Confirm and remove eligible item matches.
- Manage physical item returns.
- Expire overdue found reports.
- Review activity logs.

### Administrator

- Access the administrator dashboard and system statistics.
- Search accounts by name, email or student ID.
- Filter accounts by role.
- Change student/staff roles and update student IDs.
- Deactivate or restore student/staff accounts without deleting their recovery history.
- Manage incoming contact messages.
- Administrator accounts are protected from role and status changes in the account-management screen.

Staff authorization also permits administrators to use staff operational tools.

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
    active -> expired

The donated status is reserved in the database.
A donation management workflow is not currently implemented.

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
- Administrator contact-message status changes and deletion.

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
- HttpOnly, SameSite and HTTPS-aware Secure session cookies.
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
| public/report-lost.php | Submit lost report |
| public/report-found.php | Submit found report |
| public/item-detail.php | View report details |
| public/edit-item.php | Edit eligible owned report |
| public/claim-item.php | Submit ownership claim |
| public/my-claims.php | Personal claim management |
| public/item-matches.php | View and manage matches |
| public/admin/dashboard.php | Administrator statistics and contact inbox |
| public/admin/users.php | Account search and management |
| public/admin/messages.php | Dedicated contact message inbox |
| public/staff/intake.php | Physical found-item intake |
| database/migrate-report-verification.sql | Existing database verification migration |
| public/staff/dashboard.php | Staff operations overview |
| public/staff/reports.php | Lost/found report review |
| public/staff/claims.php | Staff claim review |
| public/staff/items.php | Returns and expiry |
| public/staff/activity-logs.php | Activity history |

---

## 15. Testing and Verification

The following tests were performed during development.

### Claim consistency tests

- Conflicting claim approval prevention.
- Transaction rollback after invalid approval.
- Correct claimant approval.
- Automatic competing claim rejection.

Result: All four regression tests passed.

### Match lifecycle tests

- Closure of matched lost reports.
- Obsolete match removal.
- Replacement match confirmation.
- Expiration of matched found reports.
- Approved handover protection.
- Completed recovery history preservation.
- Match removal activity logging.

Result: All seven regression test scenarios passed.

### Fresh installation tests

- Database schema installation.
- Essential seed installation.
- Demonstration seed installation.
- Duplicate seed prevention.
- Demonstration account authentication.
- Correct role assignment.
- Item retrieval.
- Automatic calculator matching.

Result: All tested fresh installation checks passed.

### Multilingual validation tests

- English, Korean and Nepali text.
- Mixed-language text.
- Maximum-length boundaries.
- Emoji support.
- Invalid UTF-8 rejection.
- Prevention of invalid claim insertion.

Result: All 15 tests passed.

### Browser and access tests

Verified workflows include:

- Staff dashboards.
- Guest and student restrictions.
- Report owner permissions.
- Approved claimant permissions.
- Claim submission and cancellation.
- Duplicate claim prevention.
- Staff approval.
- Automatic competing claim rejection.
- Match confirmation and removal.
- Item returns.
- Linked lost-item recovery.
- Item expiration.
- Protected photograph access.
- Missing and invalid CSRF token rejection.

Result: 64 browser checks passed.

Manual rejection was verified through backend testing;
the separate manual-rejection browser checklist remains
to be confirmed.

### Concurrent operation tests

Independent PHP processes were used to test:

1. Two simultaneous claims by the same student.
2. Two competing approvals for the same found item.
3. Two competing match confirmations for one lost report.

Result: All three concurrency scenarios passed.

The tests confirmed that only one conflicting operation
succeeded and database records remained consistent.

These tests do not establish that every possible
combination of concurrent operations is free of deadlocks.

---

### Course-aligned refactoring — November 27, 2026

The implementation was simplified to follow the Web
Programming II lecture examples more closely.

- Replaced nine anonymous transaction callbacks with
  explicit beginTransaction(), commit() and rollBack().
- Simplified matching result sorting using PHP array functions.
- Removed the unused transaction callback helper.
- Preserved prepared statements, database locking,
  authorization checks and activity logging.
- Retained multilingual input validation.

Post-refactoring verification:

- PHP syntax validation: 38/38 files passed.
- Functional model regression tests: 12/12 passed.
- Activity records generated during testing: 23.
- Manual claim rejection passed at the model level.
- Matching scores and equal-score ordering verified.
- Temporary test database removed successfully.
- Original demonstration database preserved.

The regression tests cover the claims, matching, item
management, lifecycle and activity logging modules.
They do not replace full browser or administration testing.

---

## 16. PHP Syntax Validation

Run from the project root:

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

A second demonstration can show:

- Pending claim cancellation.
- Competing claim rejection.
- Unauthorized access prevention.
- Expiration of an overdue found report.

---

## 19. Known Limitations and Future Improvements

- The system is intended for local academic demonstration.
- The demo seed provides eight sample reports; additional varied scenarios may be added for broader testing.
- Matching suggestions require human verification.
- Expiration requires manual staff approval.
- A donation management workflow is not implemented.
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

Department: Intelligence Computing

Semester: Fall 2026

Project: Campus Lost & Found System

Developed as a collaborative academic term project.

---

## 22. Team Responsibilities and Integration Ownership

The team should use the following ownership map. It reflects the
actual filenames in this repository; the original assignment names
`public/report.php` and `public/items.php` are represented here by
`report-lost.php`, `report-found.php`, and `listings.php`.

| Member | Primary responsibility | Repository files |
|---|---|---|
| Kabiraj | Authentication and security | `includes/auth.php`, `includes/csrf.php`, `public/login.php`, `public/register.php`, `public/logout.php`, `public/profile.php` |
| Anish | Lost/found reports and item presentation | `public/report-lost.php`, `public/report-found.php`, `public/listings.php`, `public/item-detail.php`, `public/edit-item.php`, item image handling, `models/Item.php` |
| Topendra | Contact and administration | `public/contact.php`, `public/admin/dashboard.php`, `public/admin/users.php`, `public/admin/messages.php`, `includes/header.php`, `includes/footer.php` |
| Anouj | Claims, matching, lifecycle and operational audit | `public/my-claims.php`, `public/item-matches.php`, `public/staff/claims.php`, `public/staff/items.php`, `public/staff/activity-logs.php`, `models/Claim.php`, `models/ItemMatcher.php`, `models/ItemLifecycle.php`, `models/ActivityLog.php` |

Supporting pages cross module boundaries: `public/staff/reports.php`
should be coordinated by Anish (report workflow) and Kabiraj (access
control); `public/staff/intake.php` needs Anish (item data) and Anouj
(audit/lifecycle); `public/staff/dashboard.php` is an integration
surface for staff operations.

### Shared database ownership

The table domains are divided by responsibility:

- Kabiraj: `roles`, `users`.
- Anish: `categories`, `locations`, `items`.
- Topendra: `contact_messages`.
- Anouj: `claims`, `matches`, `activity_logs`.

**One designated integrator must own the final merged
`database/schema.sql` and `database/seed.sql`.** Each member should
submit a focused SQL change or migration for their tables rather than
replacing the complete shared files. The integrator checks foreign
keys, column names, indexes, role values, seed IDs and migration order.

For a new database, create the database, import `schema.sql`, then
import `seed.sql`, and finally configure the local
`config/db.php` from `config/db.example.php`. For an existing
database, back it up first and apply only the migrations required by
its current schema. Do not blindly re-run seed data or migration
statements on a populated database.

### Integration and review checklist

Before a module is considered complete:

1. Use the shared PDO connection from `config/db.php`; do not introduce
   a second connection file or MySQLi-style `$conn` code.
2. Use the canonical database column names from `schema.sql`.
3. Protect state-changing POST actions with the shared CSRF helper.
4. Recheck active account status and current database role for
   privileged operations; do not rely only on a role cached in session.
5. Record important staff/admin changes in `activity_logs`. When a
   database update and its audit record are one operation, commit them
   in the same transaction.
6. Escape output, validate submitted data types and lengths, and use
   prepared statements.
7. Run PHP syntax checks and the module's functional tests before
   requesting integration.

The current navigation and staff workflows should use the real
repository filenames listed above. Do not add duplicate alias pages
named `report.php` or `items.php` unless a course rubric explicitly
requires those exact paths.

