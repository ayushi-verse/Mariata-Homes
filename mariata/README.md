# Mariata Homes – Accommodation Application (functional prototype)

A PHP / MySQL (MariaDB) web application that lets clients sign up, log in and register their details for accommodation assistance. Administrators can view every registered user and Create, Read, Update and Delete (CRUD) their records.

## Run it on your PC with XAMPP

1. Install XAMPP (Apache + MariaDB + PHP 8.1 or newer) and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the whole `mariata` folder into `C:\xampp\htdocs\` (macOS: `/Applications/XAMPP/htdocs/`).
3. Open **phpMyAdmin** at <http://localhost/phpmyadmin>:
   1. **Import** → choose `mariata/database/schema.sql` → **Go**. This creates the `mariata` database, seven tables, the referral types and illness list.
   2. **Import** → choose `mariata/database/seed.sql` → **Go**. This creates the first administrator.
4. Open <http://localhost/mariata/>.

`config.php` assumes the XAMPP default database user `root` with no password. Change it there if your setup is different.

### Check the connection

Open <http://localhost/mariata/check.php>. It tests PHP, the connection to the `mariata` database you see in phpMyAdmin, the seven tables, the admin account and the upload folders, and tells you how to fix anything shown in red.

Common causes when the website does not save to phpMyAdmin:

- Opening the static HTML demo, or double-clicking a `.php` file, instead of using `http://localhost/mariata/`.
- MySQL not started in the XAMPP control panel.
- `schema.sql` / `seed.sql` not imported, or imported into a different server.
- A MySQL password has been set – put it in `config.php` (`'pass' => '...'`).
- XAMPP-VM on a Mac: use the normal XAMPP installer instead.

### First administrator

| Username | Temporary password |
|---|---|
| `ayushi` | `Admin@Mariata2026` |

After logging in, use **Administrators** to create more admin accounts. Replace or deactivate the seeded account before any real use.

## What each page does

| Page | Who | Purpose | Tables |
|---|---|---|---|
| `register.php` | Public | Sign up (username + password, hashed with `password_hash`) | USER_ACCOUNT |
| `login.php` / `logout.php` | All | Log in with role-based redirect; log out | USER_ACCOUNT |
| `client/details.php` | Client | Step 1: personal details, photo, illnesses | (session) |
| `client/referral.php` | Client | Step 2: referral type, organisation, address | (session) |
| `client/review.php` | Client | Step 3: review + declaration; saves everything in one transaction | CLIENT, CLIENT_ILLNESS, REFERRAL_SOURCE, APPLICATION |
| `client/status.php` | Client | Read-only status and details (clients cannot edit or delete) | read only |
| `admin/index.php` | Admin | **Read** all users, search, filter, stats | all |
| `admin/view.php` | Admin | **Read** one full record | all |
| `admin/edit.php` | Admin | **Create** (no id) and **Update** (`?id=`) | CLIENT, CLIENT_ILLNESS, APPLICATION |
| `admin/delete.php` | Admin | **Delete** (POST + confirmation, cascades) | CLIENT (+ cascade) |
| `admin/admins.php` | Admin | Register new administrators | USER_ACCOUNT |
| `photo.php` | Logged in | Streams a photo only to its owner or an admin | CLIENT |

## Security measures

- Passwords hashed with `password_hash()` / checked with `password_verify()`; never stored in plain text.
- Every query uses PDO prepared statements (no SQL injection).
- `session_regenerate_id()` on login; HttpOnly, SameSite session cookie.
- CSRF token on every form.
- Role checks on the server for every admin and client page.
- Photo uploads: JPG/PNG only (checked from file content), 2 MB maximum, random file name, stored in `storage/` which is blocked by `.htaccess` and served only through `photo.php`.
- All output escaped with `htmlspecialchars()`.

## Folder structure

```
mariata/
├── index.php, register.php, login.php, logout.php, photo.php, config.php
├── includes/   bootstrap, database connection, authentication, helpers, header/footer
├── client/     3-step registration and status page
├── admin/      dashboard and CRUD pages
├── assets/     css/style.css, js/app.js
├── storage/    uploaded photos (not web-accessible)
└── database/   schema.sql, seed.sql
```
