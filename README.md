# GyanGrid - Learn together. Find faster.

A student platform to upload, discover, bookmark and rate study resources (notes, slides, past papers).
Built with HTML, CSS, JavaScript (Fetch), Bootstrap 5, PHP 8 (OOP + PDO) and MySQL.

## Setup (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP.
2. Copy this folder to `htdocs/gyangrid`.
3. Open phpMyAdmin > Import > `sql/schema.sql`, then `sql/seed.sql`.
4. Put your DB login in `config/database.php` (and `base_url`, the folder name, e.g. `/gyangrid`).
5. Make sure `uploads/resources` and `uploads/avatars` are writable.
6. Open `http://localhost/gyangrid`.

Default admin: `admin@gyangrid.test` / `Admin@12345` (change it from the Profile page after first login).

If you use another folder name, also edit the `ErrorDocument 404` path in `.htaccess`.
Uploads up to 10 MB need `upload_max_filesize` and `post_max_size` of at least 10M in `php.ini`.

## Folder map
- `classes/` Database (PDO), User (auth + login limits), Resource (search, pagination, CRUD)
- `includes/` shared helpers (sessions, CSRF, uploads, pagination), header/footer, form partials
- `api/` JSON endpoints used by Fetch (bookmark, rating, report, theme, admin)
- `admin/` dashboard, review queue, users, reports
- `assets/` CSS and `app.js` (validation, Fetch + spinners, toasts)
- `sql/` schema and seed data

## Requirements coverage
Signup/login/logout with `password_hash()` / `password_verify()`; login-only and admin-only pages; CRUD on resources;
prepared statements everywhere; friendly errors; search + filters; pagination (10 per page); Fetch actions with spinners;
file upload checks; admin dashboard; Chart.js; CSRF tokens + login attempt limit; dark mode per user; JSON API; notifications.
