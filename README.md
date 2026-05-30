# ExamPro — Online Examination System

A complete online exam platform built with **PHP, MySQL, HTML, CSS and JavaScript**, designed to run on free PHP/MySQL hosting such as **InfinityFree**.

## Features

### Students
- Register with **full name, phone, grade and sex**, then log in / log out (login is by phone number).
- Browse published exams, enroll (free or paid).
- Download study **notes** once enrolled and approved.
- Take **timed multiple-choice exams** with a live countdown.
- Get **instant results** with a full answer review (your answer vs. the correct one).

### Admin
- Secure admin dashboard with key stats.
- **Create / edit / publish exams**: duration (timer), pass mark, price, max attempts, shuffle questions, shuffle options.
- Add **multiple-choice questions** (up to 4 options each, configurable marks).
- **Upload notes / materials** (PDF, Word, PowerPoint, images, zip…), attached to a specific exam or shared with all.
- Manage **students** (block/unblock, quick‑enroll).
- Approve / reject **enrollments** and **payments**.
- View **results** and an **anti‑cheat security log**.

### Anti‑cheating & security
- Enforced **fullscreen**, **tab‑switch / window‑blur detection** with on‑screen warnings and **auto‑submit** after too many violations.
- Disabled **right‑click, copy, cut, paste, text selection** and risky shortcuts (F12, DevTools, view‑source, print, save).
- **Shuffled questions and options**, configurable **attempt limit**, **server‑side time enforcement**.
- All violations are logged to a database **security log**.
- **PDO prepared statements** (SQL‑injection safe), **CSRF tokens** on every form, **password hashing** (`password_hash`), hardened sessions, security headers and `.htaccess` protections.

## Payment

By default the system uses a **manual / offline payment approval** flow, which works reliably on free hosts (InfinityFree blocks most outbound API calls used by live gateways):

1. Student enrolls in a paid exam and is asked to pay.
2. Student submits a **transaction reference and/or screenshot** on the payment page.
3. Admin reviews it under **Admin → Payments** and approves — which automatically approves the enrollment and grants access.

To plug in a real gateway later (PayPal, Chapa, Telebirr, etc.), add the redirect/callback logic in `payment.php` and mark the matching row in the `payments` table as `approved` from the gateway callback.

## Project structure

```
config/        config.php (DB + settings), db.php (PDO connection)
includes/      functions.php, header/footer + admin layout
admin/         admin pages (exams, questions, notes, students, enrollments, payments, results, security)
assets/        css/style.css, js/exam.js (timer + anti-cheat), js/main.js
uploads/       notes/ and payments/ (uploaded files; not web-executable)
schema.sql     database schema
setup.php      one-time admin account creation (delete after use)
index.php register.php login.php logout.php dashboard.php exam.php exam_run.php
exam_submit.php result_view.php payment.php download.php log_event.php
```

## Deploy to InfinityFree

1. **Create an account** at <https://infinityfree.net> and create a hosting account (you get a free subdomain or can attach your own domain).
2. **Create a MySQL database**: Control Panel → *MySQL Databases*. Note the **host**, **database name**, **username** and **password**.
3. **Import the schema**: open *phpMyAdmin* for that database → *Import* → choose `schema.sql` → *Go*.
4. **Edit `config/config.php`** and fill in your database details:
   ```php
   define('DB_HOST', 'sqlXXX.infinityfree.com');
   define('DB_NAME', 'epiz_XXXXXXXX_examdb');
   define('DB_USER', 'epiz_XXXXXXXX');
   define('DB_PASS', 'your-db-password');
   ```
   You can also customise `SITE_NAME`, `CURRENCY`, and `MAX_CHEAT_WARNINGS` here.
5. **Upload the files** into the `htdocs` folder using the File Manager or FTP (FileZilla). Upload everything **inside** this project so that `index.php` sits directly in `htdocs`.
6. **Create the admin account**: visit `https://your-site/setup.php`, fill in the admin name, phone and password, then **delete `setup.php`** from the server.
7. **Log in** at `https://your-site/login.php` with the admin phone + password and start creating exams.
8. Make sure the `uploads/` directory is writable (on InfinityFree it is by default).

> **Security tip:** after first login, keep `setup.php` deleted and use a strong admin password. The app already forces HTTPS‑only cookies when the site is served over HTTPS (free SSL is available in the InfinityFree control panel).

## Local development

Requirements: PHP 7.4+ and MySQL/MariaDB.

```bash
# 1. Create a database and import the schema
mysql -u root -e "CREATE DATABASE exam_system CHARACTER SET utf8mb4;"
mysql -u root exam_system < schema.sql

# 2. Point the app at it (env vars override config.php defaults)
export EXAM_DB_HOST=127.0.0.1 EXAM_DB_NAME=exam_system EXAM_DB_USER=root EXAM_DB_PASS= EXAM_DEBUG=1

# 3. Serve it
php -S localhost:8000

# 4. Open http://localhost:8000/setup.php to create the admin, then log in.
```

## Default config notes
- Currency label and price formatting: `CURRENCY` in `config/config.php`.
- Allowed note file types: `$GLOBALS['ALLOWED_NOTE_EXT']` in `config/config.php`.
- Number of anti‑cheat warnings before auto‑submit: `MAX_CHEAT_WARNINGS`.
