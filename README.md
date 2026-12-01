# Horizon Public Library Management System (PHP + MySQL)

## Technologies
- PHP (server-side validation, registration, authentication, sessions)
- MySQL / MariaDB (`mysqli` prepared statements)
- HTML5, CSS3 and JavaScript

## Features included for CIE-2
- Member registration saved in the MySQL database
- Server-side checks for required fields, email format, password length, and duplicate email
- Password hashing with PHP `password_hash()` and verification with `password_verify()`
- Member login and PHP session handling
- Session-protected member dashboard
- Logout that destroys the PHP session
- Forgot Password and token-based password reset (30-minute expiration)
- Admin login with a PHP session guard
- Existing library UI, book search/issue/return interface, reservations and admin book controls retained

## Run with XAMPP
1. Copy the `Horizon Public Library` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Use **Import** and select `database.sql` from this project. It creates the `horizon_library` database and `members` table.
5. If your MySQL username/password differ from the usual local XAMPP settings, edit `includes/db.php`.
6. Open `http://localhost/Horizon%20Public%20Library/index.php` in your browser.

## Demo credentials
- Admin ID: `admin`
- Admin password: `hpl2026`

These are classroom demo credentials defined in `admin-login.php`; change them before any public deployment.

## Forgot Password demonstration
This local classroom project does not have SMTP/email delivery configured. To make the password reset process demonstrable without a mail server, `forgot-password.php` displays the generated reset link on-screen when the entered email belongs to a member. The link expires after 30 minutes and the database stores only a SHA-256 hash of the reset token. For a public deployment, send the link through a real email service instead of displaying it on the page.

## Note about the existing book features
Registration and authentication are database-backed. The existing book borrowing, reservation, and related demo state still uses browser `localStorage`, so it is local to the browser and is not yet shared across computers. The member roster is loaded from MySQL for the admin view, but book activity and inventory still use the original front-end implementation.
