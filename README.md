# BookEasy – Online Appointment Booking System

University project (BSCS). Users register, book appointments for a service, date and time, view their history and cancel. An admin approves or rejects appointments, manages services and views users.

**Technologies:** HTML, CSS, JavaScript, PHP, MySQL
**Live hosting:** Vercel (PHP runtime `vercel-php`) + TiDB Cloud (MySQL-compatible database)

## Folder structure

```
bookeasy-vercel/
├── api/
│   ├── index.php              The ONE entry point Vercel runs; loads the right page from _app/
│   └── _app/                  The normal project pages (same as the XAMPP version)
│       ├── index.php, services.php, register.php, login.php, logout.php,
│       │   book.php, my_appointments.php, cancel_appointment.php
│       ├── admin/             Admin panel: login, dashboard, appointments, services, users
│       └── includes/
│           ├── config.php           Database connection (values from Environment Variables)
│           ├── session_handler.php  Saves login sessions in the database
│           ├── functions.php        Helpers: login checks, CSRF, flash messages
│           └── header.php, footer.php
├── assets/css/style.css       Design
├── assets/js/script.js        Mobile menu, form validation, confirm popups
├── database/bookeasy.sql      Tables + sample services (run in TiDB Cloud SQL Editor)
├── local-dev/router.php       Run this Vercel version on your own computer
├── vercel.json                Tells Vercel to run PHP and send every page to api/index.php
├── .vercelignore              Files not uploaded to the live site
└── .gitignore                 Files never uploaded to GitHub
```

## Why it is built this way for Vercel

| Problem on Vercel | Solution in this project |
|---|---|
| Vercel does not run PHP by default | `vercel.json` uses the community PHP runtime `vercel-php` |
| Free plan limits the number of functions | All pages go through one file, `api/index.php` |
| No MySQL on Vercel | External database: TiDB Cloud (MySQL compatible), connected over SSL |
| Each request may run on a different server, so session files are lost | `session_handler.php` stores sessions in the `sessions` table |
| Passwords must not be in the code on GitHub | All secrets come from Vercel **Environment Variables** |

## Database

3 main tables with primary and foreign keys: `users`, `services`, `appointments` (`appointments.user_id → users.id`, `appointments.service_id → services.id`, `ON DELETE CASCADE`).
1 helper table: `sessions` (login sessions for Vercel).

## Environment Variables (set in Vercel → Project → Settings)

| Name | Example |
|---|---|
| `DB_HOST` | `gateway01.ap-southeast-1.prod.aws.tidbcloud.com` |
| `DB_PORT` | `4000` |
| `DB_USER` | `xxxxxxxx.root` |
| `DB_PASS` | *(your TiDB password)* |
| `DB_NAME` | `bookeasy` |
| `ADMIN_EMAIL` | admin login email |
| `ADMIN_PASSWORD` | admin login password (stored hashed with `password_hash()`) |

## Security

- Passwords hashed with `password_hash()` / `password_verify()`
- Prepared statements for every query with user input (no SQL injection)
- Server-side and client-side form validation
- Admin pages protected with `require_admin()`; separate admin login
- CSRF tokens on all forms, output escaped with `htmlspecialchars()`
- Secure, HttpOnly session cookie; encrypted (SSL) database connection

## Pages

| URL | Page |
|---|---|
| `/` | Homepage |
| `/services.php` | Services |
| `/register.php`, `/login.php` | User register / login |
| `/book.php`, `/my_appointments.php` | Book, appointment history |
| `/admin/` | Admin login and dashboard |
