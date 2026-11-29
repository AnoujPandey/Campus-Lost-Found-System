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
    |   |-- seed-demo-admin.sql
    |   |-- reset-demo-credentials.sql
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
3. database/seed-demo-items.sql (optional)
4. database/seed-demo-admin.sql (optional, local classroom demonstration only)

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

Existing accounts and passwords are not overwritten by the seed files. To update existing demo accounts in a local classroom database, import `database/reset-demo-credentials.sql` once in phpMyAdmin. It preserves user IDs, reports and claims.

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

The administrator role is recognized by staff authorization.

Additional administration and contact management features
are part of the separate administration module.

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
| public/report-lost.php | Submit lost report |
| public/report-found.php | Submit found report |
| public/item-detail.php | View report details |
| public/edit-item.php | Edit eligible owned report |
| public/claim-item.php | Submit ownership claim |
| public/my-claims.php | Personal claim management |
| public/item-matches.php | View and manage matches |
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
- Complete administration and contact workflows are
  separate development responsibilities.
- The optional seed currently provides eight demonstration
  reports rather than the planned larger dataset.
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
## Final integration scope

The application uses the original nine-table schema. Walk-in claims use the same student ownership and pending review rules as online claims; the staff recorder is identified in `activity_logs`. Notifications are live views of existing claims and confirmed matches, not emails or a separate notification table. The staff found-report form records a report, not physical custody. Report verification gates and separate custody records are not implemented in this schema. Use the staff claims, returns and expiry screens for the existing recovery workflow.

### Custom category and location

The lost, found and edit forms offer **Other (specify)** for both category and location. Enter a public, descriptive name (up to 100 and 150 characters respectively). The server validates the name, reuses an existing lookup row or creates a new one, and saves the item's foreign keys in the same transaction. Custom names become shared options for future reports and filters; do not enter personal information. No new tables, columns or migration are required. Existing placeholder rows named Other/Others are represented by the manual option in the report forms.
