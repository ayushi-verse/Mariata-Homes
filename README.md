# Mariata Homes

A web application for Mariata Homes, a charity scenario offering subsidised short-term accommodation. It replaces paper application forms with an online system where clients apply for housing and administrators manage their records.

Built for the COMP1430 System Design and Development coursework (2026-27).

## Features

**Clients**
- Sign up and log in
- Apply through a three-step form: personal details and photo, referral, then review and submit
- View their submitted record and application status (read-only)

**Administrators**
- View all registered users, with search and filter
- Create, view, edit and delete client records
- Register new administrators

## Security

- Passwords hashed with bcrypt (`password_hash()`)
- PDO prepared statements and escaped output
- Role checks on the server and session ID regeneration at login
- CSRF token on record deletion
- Photo uploads checked for content and size, and stored under random names

## Built with

- HTML, CSS and a small amount of JavaScript
- PHP 8
- MySQL
- XAMPP for local development

## Database

Seven tables, designed from a data model normalised to third normal form (3NF):

`USER_ACCOUNT`, `CLIENT`, `APPLICATION`, `CLIENT_ILLNESS`, `ILLNESS`, `REFERRAL_SOURCE`, `REFERRAL_TYPE`

Foreign keys maintain integrity, and deleting a client also removes their related records.

## How to run

1. Install XAMPP and start Apache and MySQL.
2. Copy the `mariata` folder into XAMPP's `htdocs` directory.
3. In phpMyAdmin, import `database/schema.sql`, then `database/seed.sql`.
4. Open `http://localhost/mariata/check.php` to confirm the set-up.
5. Open `http://localhost/mariata/`.

The seed file creates the first administrator account. Change its password after the first login.

## Testing

24 automated browser tests cover registration, applications, login, CRUD, validation and access control. All 24 passed on 4 December 2026, using PHP 8.3 and MariaDB 10.11. The script is `test/run_tests.py` and needs Python Playwright.

## Design files

These open in [draw.io](https://app.diagrams.net):

- `Part_b_Physical_ERD.drawio`
- `Part_c_UML_Class_Diagram.drawio`
- `Part_d_Use_Case_Diagrams.drawio`

## Limitations and future work

- No audit log of administrator actions
- Referral sources can be duplicated through spelling differences
- No data retention rule for health data
- Planned improvements: multi-factor authentication for administrators and automatic deletion after an agreed period

## Credits

The code is adapted from the module's tutorial file (the London charity association scenario). The UI design is my own, and I used Claude to rework the front-end code.

This is a student prototype. All sample data is fictional.

## Author

Ayushi Kumari
