# Student Management System

A web-based Student Management System developed to make academic record management easier, more organized, and more efficient. The system provides a central place to manage student information, teacher records, attendance, grades, and academic activities.

It has three user roles: Administrator, Teacher, and Student. Each role has its own dashboard and access to the features needed for its responsibilities.

## Project Overview

The Student Management System helps educational institutions manage important academic information through a single application.

Instead of maintaining student records, attendance, and grades separately, the system organizes this information in a structured database. It also provides role-based access so users can access only the features permitted for their accounts.

## Main Features

- User registration and login.
- Separate dashboards for Administrator, Teacher, and Student.
- Student record management.
- Teacher record management.
- Academic setup for programs, semesters, sections, and subjects.
- Teacher assignments to academic classes and subjects.
- Student search and academic information.
- Attendance recording and updating.
- Student grade entry and updating.
- Student attendance history.
- Subject-wise grade records.
- Student profile and dashboard.

## User Roles

### 1. Administrator

The Administrator manages the main activities of the system.

- Register and manage student accounts.
- Register and manage teacher accounts.
- Manage academic programs, semesters, sections, and subjects.
- Assign teachers to classes and subjects.
- View and manage student and teacher records.

### 2. Teacher

Teachers manage the academic activities assigned to them.

- Access assigned classes and subjects.
- Search for students and view their academic information.
- Record and update student attendance.
- Enter and update student grades.
- View relevant student records.

### 3. Student

Students can view their own academic information.

- Access the student dashboard.
- View personal profile information.
- Check attendance history.
- View subject-wise grades.

## Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Server-side application development |
| MariaDB / MySQL | Database management |
| HTML | Web page structure |
| CSS | Interface design and styling |
| JavaScript | Client-side functionality |
| PDO | Database connectivity and prepared queries |
| Apache | Local web server through XAMPP |

## System Requirements

To run the project locally, you need:

- Windows computer.
- XAMPP with Apache and MariaDB/MySQL.
- PHP version compatible with the application.
- A modern web browser.
- phpMyAdmin for database management.

## Project Installation Guide

Follow these steps to install and run the project on your computer.

### Step 1: Download the Project

1. Open this GitHub repository.
2. Click the green **Code** button.
3. Select **Download ZIP**.
4. Extract the downloaded ZIP file.

### Step 2: Move the Project to XAMPP

1. Open the XAMPP installation directory.
2. Open the `htdocs` folder.
3. Copy the extracted project folder into `htdocs`.
4. Make sure the project folder is named:

   `student_management_system`

The expected location is:

`C:\xampp\htdocs\student_management_system`

### Step 3: Start XAMPP Services

1. Open XAMPP Control Panel.
2. Start **Apache**.
3. Start **MySQL**.
4. Make sure both services are running.

### Step 4: Create the Database

1. Open your browser.
2. Visit `http://localhost/phpmyadmin/`.
3. Create a new database named:

   `student_management_system`

4. Select the `utf8mb4_unicode_ci` collation if available.
5. Open the newly created database.
6. Select the **Import** tab.
7. Choose the file:

   `database/student_management_system.sql`

8. Click **Import** or **Go**.

The database tables will be created automatically.

### Step 5: Configure Database Connection

The application reads its database connection settings from private environment variables.

Configure the following variables for Apache:

| Variable | Description |
|---|---|
| `SMS_DB_HOST` | Database server address |
| `SMS_DB_NAME` | Database name |
| `SMS_DB_USER` | Database username |
| `SMS_DB_PASSWORD` | Database password |
| `SMS_DB_CHARSET` | Database character set |

For a standard local XAMPP installation, the host is usually `localhost`, the database name is `student_management_system`, the username is commonly `root`, and the password is whatever is configured for that local MariaDB account.

Use your own local database credentials. Do not publish private passwords or environment configuration files to GitHub.

After configuring Apache environment variables, restart Apache.

### Step 6: Set Up the First Administrator Account

The system uses a secure first-run Admin setup process.

Before opening the application for the first time, configure these private environment variables:

| Variable | Description |
|---|---|
| `SMS_ADMIN_NAME` | Administrator's name |
| `SMS_ADMIN_EMAIL` | Administrator's email address |
| `SMS_ADMIN_PASSWORD` | Administrator's private password |

Important points:

- The first Admin account is created only when the `users` table is empty.
- All three Admin environment variables must contain valid values.
- The Admin password is stored using secure password hashing.
- Later requests do not create duplicate Admin accounts or reset existing accounts.
- Never share or upload your Admin credentials to GitHub.

**Note:** Configure these variables in Apache's local configuration, not in the public project files.

### Step 7: Open the Application

After completing the database and environment configuration, open:

`http://localhost/student_management_system/`

The login page should appear.

Sign in using the Administrator account created during the first-run setup.

## Database Structure

The project uses a relational database with ten main tables.

| Table | Purpose |
|---|---|
| `users` | Stores user account information and roles |
| `programs` | Stores academic programs |
| `semesters` | Stores semester information |
| `sections` | Stores class and section information |
| `subjects` | Stores academic subjects |
| `students` | Stores student academic records |
| `teachers` | Stores teacher information |
| `teacher_assignments` | Stores teacher and subject assignments |
| `attendance` | Stores student attendance records |
| `grades` | Stores student marks and grade information |

The database schema is provided in the `database` folder.

The folder also contains migration files for specific database changes. The complete schema is provided separately for a fresh installation. Do not run migrations automatically after importing the complete schema.

## Project Folder Structure

```text
student_management_system/
│
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── main.js
│
├── config/
│   ├── auth.php
│   ├── database.php
│   └── seed_data.php
│
├── controllers/
│   ├── academic_controller.php
│   ├── attendance_controller.php
│   ├── grade_controller.php
│   └── user_controller.php
│
├── database/
│   ├── migration_academic_structure.sql
│   ├── migration_teacher_department.sql
│   └── student_management_system.sql
│
├── models/
│   ├── academic.php
│   ├── attendance.php
│   ├── grade.php
│   ├── student.php
│   ├── teacher.php
│   └── user.php
│
├── views/
│   ├── layouts/
│   ├── academic_management.php
│   ├── admin_dashboard.php
│   ├── attendance.php
│   ├── edit_student.php
│   ├── edit_teacher.php
│   ├── grades.php
│   ├── login.php
│   ├── my_profile.php
│   ├── register_user.php
│   ├── student_dashboard.php
│   ├── student_info.php
│   ├── student_list.php
│   ├── teacher_assignments.php
│   ├── teacher_dashboard.php
│   └── teacher_list.php
│
├── .gitignore
├── index.php
└── README.md
```

## Security

The application includes several security measures to protect user accounts and academic information.

- Password hashing for account passwords.
- PDO prepared statements for database queries.
- Input validation.
- Output escaping.
- CSRF protection.
- Role-based access control.
- Private environment-based database configuration.
- Secure first-run Administrator account creation.

These measures help reduce common application security risks. A separate security audit is still recommended before using the application in a public production environment.

## Testing

The project has undergone functional and technical testing during development.

Testing activities included:

- PHP syntax verification.
- Login and authentication checks.
- Role-based access checks.
- Student record operations.
- Attendance and grade operations.
- Database integrity checks.
- Backup and recovery verification in an isolated test environment.
- Interface and responsive layout checks.

The testing evidence and academic project material are maintained separately from the public source repository.

## Important Notes

- This project is designed for local installation using XAMPP.
- Database credentials and initial Administrator credentials must be configured privately.
- Do not upload personal student information, database dumps, backups, or private environment files.
- The supplied SQL schema is intended for a fresh database installation.
- Production deployment requires additional server configuration, HTTPS, security review, and operational testing.

## Project Repository

The source code is available on GitHub:

[Student Management System – GitHub Repository](https://github.com/Yasir1132-max/IUB-Student-Management-System)

---

**Student Management System**

Developed as a BS Information Technology Final Year Project.
