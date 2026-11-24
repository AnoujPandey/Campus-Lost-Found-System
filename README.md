# Campus Lost & Found System

A PHP 8 / MySQL application for reporting, searching, claiming and returning lost campus belongings.

## Requirements

- PHP 8.0 or newer
- MySQL 8.0 or compatible MariaDB
- PHP extensions: PDO, PDO MySQL and Fileinfo

## Local setup

1. Create the database:

   `CREATE DATABASE campus_lost_found CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`

2. Import `database/schema.sql`, then `database/seed.sql` into that database (schema first, seed second).

3. Copy `config/db.example.php` to `config/db.php`. Edit the copied file with your local MySQL host, database name, username and password. **Never commit `config/db.php`**; it is excluded by `.gitignore`.

4. Ensure the web server can write to the project `uploads/` directory. Uploaded images are stored in `uploads/items/`, outside the public web root, and served through `public/image.php`.

5. From the project root, start the PHP development server:

   `php -S 127.0.0.1:8000 -t public`

6. Open `http://127.0.0.1:8000/listings.php`. Register an account, log in, then create a lost or found report.

## Item management

- Lost and found submissions require a signed-in user and a valid CSRF token.
- Item ownership is taken from the authenticated session, never from form fields.
- Search supports keyword, lost/found type, category and location.
- Images are limited to JPG, PNG and WEBP, checked by server-side MIME detection, and limited to 5 MB.
- Only the report owner can edit or close an active report.

## Notes

- The database schema and seed scripts are in `database/`.
- Local credentials belong in the ignored `config/db.php` file.
- The project uses the existing shared authentication and CSRF helpers in `includes/`.
