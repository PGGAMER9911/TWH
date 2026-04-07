# The Wedding House (TWH)

A premium cinematic wedding website built with PHP, MySQL, Tailwind CSS, and JavaScript.

It includes:
- Public marketing pages: Home, About, Films, Gallery, Info
- Authentication system: register, log in, forgot/reset password
- Client dashboard: requests, project progress, delivery files, chat
- Admin panel: users, requests, projects, project updates, messages

## Tech Stack
- PHP 8+
- MySQL / MariaDB
- Tailwind CSS (CDN)
- Vanilla JavaScript
- PHPMailer (via Composer)

## Project Structure
- `index.php`, `about.php`, `films.php`, `gallery.php`, `info.php`
- `login.php`, `register.php`, `forgot-password.php`, `reset-password.php`
- `dashboard.php`, `user/`, `admin/`
- `includes/` shared backend logic (DB, layout, data, mailer)
- `assets/` frontend CSS/JS/media

## Local Setup (XAMPP)

### 1) Place Project
1. Put this folder in your XAMPP htdocs directory.
2. Example path: `D:\xampp\htdocs\twh`

### 2) Install PHP Dependencies
1. Open terminal in project root.
2. Run:
	- `composer install`

### 3) Database Setup
1. Start Apache and MySQL from XAMPP.
2. Create a database named `twh_app` (or set your own via environment vars).
3. Import or create required tables using your SQL setup file/process.
4. DB connection defaults are read from environment variables in `includes/db.php`:
	- `DB_HOST` (default `127.0.0.1`)
	- `DB_PORT` (default `3306`)
	- `DB_NAME` (default `twh_app`)
	- `DB_USER` (default `root`)
	- `DB_PASS` (default empty)

### 4) Mail (Password Reset) Setup
1. Copy `includes/mail-config.example.php` to `includes/mail-config.php`.
2. Fill in your SMTP credentials in `includes/mail-config.php`.
3. Never commit `includes/mail-config.php` (already ignored by `.gitignore`).

### 5) Open the Website
1. Visit: `http://localhost/twh/`
2. Admin and user flows will work after DB setup.

## Security Notes
- Sensitive files are excluded via `.gitignore`:
  - `/vendor/`
  - `/node_modules/`
  - `/.env`
  - `composer.phar`
  - `/assets/uploads/`
  - `/includes/mail-config.php`

- If any credential was ever exposed publicly, rotate it immediately.

## Main Features
- Cinematic premium UI theme
- Role-based access (admin/user)
- Request acceptance/rejection workflow
- Project status + delivery management
- WhatsApp-style admin-client chat
- Password reset via SMTP

## Deployment Notes
- Ensure `vendor/` is installed on server (`composer install --no-dev`).
- Configure DB and SMTP credentials on server environment.
- Confirm writable permissions for runtime upload directories.