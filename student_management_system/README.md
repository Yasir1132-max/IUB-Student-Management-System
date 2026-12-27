# Student Management System

A PHP and MariaDB/MySQL application for managing student records and academic activities through Admin, Teacher, and Student portals. It runs under Apache with XAMPP and follows an MVC-style structure.

**Author:** Muhammad Yasir

## Features

- Role-based authentication and access control.
- Student and Teacher account management.
- Programs, semesters, sections, subjects, and Teacher assignments.
- Attendance entry, updates, history, and filtering.
- Grade entry, updates, and Student grade views.
- Role dashboards, Student profiles, and academic summaries.

## User roles

- **Admin:** manages users, academic structure, and Teacher assignments.
- **Teacher:** manages assigned classes, attendance, and grades.
- **Student:** views their profile, attendance, and grades.

## Requirements

- Windows and XAMPP with Apache, PHP, and MariaDB/MySQL.
- PHP PDO MySQL extension enabled.
- A modern web browser.

## Install and run with XAMPP

1. Place this folder at `C:\xampp\htdocs\student_management_system`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Create a database named `student_management_system` in phpMyAdmin and import `database/student_management_system.sql`.
4. Provide `SMS_DB_HOST`, `SMS_DB_NAME`, `SMS_DB_USER`, and `SMS_DB_PASS` to the PHP process. For standard local XAMPP, use `localhost`, `student_management_system`, `root`, and an empty password. In XAMPP, private `SetEnv` directives can be placed in the local Apache configuration (for example `C:\xampp\apache\conf\httpd.conf`); restart Apache after changing it. Do not put credentials in `.htaccess` or this repository. The application does not contain a default database username or password.
5. Open `http://localhost/student_management_system/`.

## First Admin account

The first application request creates one Admin only if the `users` table is empty. Before that request, provide these private Apache/PHP environment variables (for XAMPP, using local Apache `SetEnv` directives):

- `SMS_ADMIN_NAME`
- `SMS_ADMIN_EMAIL`
- `SMS_ADMIN_PASSWORD` (at least 12 characters)

For XAMPP, set them with `SetEnv` directives in the local Apache configuration (`httpd.conf` or an existing virtual-host configuration), outside the project, then restart Apache. Use a unique strong password and remove or unset the setup variables after the first account is created. Existing users are not changed on later requests. If the database is empty and these values are missing or invalid, the login page explains that initial Admin setup is required; no default account or password is created.

## Project structure

```text
assets/       CSS and JavaScript used by the application
config/       Database, session, authorization, and first-run setup
controllers/  Request handling and application workflows
database/     Clean schema and database migrations
models/       PDO data access and domain operations
views/        Role pages and shared layouts
index.php     Front controller and route dispatch
```

## Limitations and setup notes

- This project is intended for local XAMPP use; production deployment requires a secured Apache/PHP configuration and a dedicated least-privilege database account.
- The repository contains the clean database schema and migrations, not populated account data or database exports.
- Keep credentials, real database exports, logs, uploads, and academic/test evidence outside the public application repository.
