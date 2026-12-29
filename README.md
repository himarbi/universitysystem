# Ciribey University Portal

A PHP and MySQL university website and management portal. It brings public university information and a permission-controlled dashboard together for managing academic structure, content, and user accounts.

![PHP](https://img.shields.io/badge/PHP-MySQLi-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-database-4479A1?logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-markup-E34F26?logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-styles-1572B6?logo=css3&logoColor=white)

## Table of Contents

- [Project Overview](#project-overview)
- [Project Objectives](#project-objectives)
- [Key Features](#key-features)
- [User Roles](#user-roles)
- [Technology Stack](#technology-stack)
- [Project Structure](#project-structure)
- [Installation and Setup](#installation-and-setup)
- [Usage Guide](#usage-guide)
- [Screenshots](#screenshots)
- [Group Members](#group-members)
- [Future Improvements](#future-improvements)

## Project Overview

The Ciribey University Portal provides a public-facing site for university information alongside a protected management area. Public pages display news, admissions information, and searchable faculty and department directories. Authorized users manage site content, academic records, and accounts according to their assigned permissions and organizational scope.

The project addresses the need to keep university information and administrative workflows in one database-backed application, while limiting management access to authorized users.

## Project Objectives

- Present university information and academic structure through a single website.
- Let authorized staff maintain public content and academic directories.
- Provide user accounts and role-based access to protected dashboard features.
- Keep account and academic records connected to faculty and department assignments.

## Key Features

- **Public information:** Database-driven home, about, admissions, and other content pages; news; contact form; and quick links.
- **Academic directories:** Searchable faculty and department listings, including faculty details and department filters.
- **Account access:** Sign-in with username, email, or University ID; password reset; session logout; and a “Remember me” option.
- **Managed accounts:** Public self-registration is disabled. Authorized staff manage accounts; privileged invitations use one-time links that expire after 48 hours.
- **Role-aware dashboard:** Manage site content, users, settings, faculties, departments, and courses where permissions allow. Faculty and department assignments limit access for scoped academic roles.
- **Academic records:** Create and manage courses, assign lecturers, and maintain student, lecturer, and staff profiles.
- **Identifiers and status:** Generate University IDs and faculty, department, and course codes; records support active/inactive status where applicable.
- **Security controls:** Password hashing, prepared database statements, CSRF form tokens, escaped output, login-failure throttling, and session expiry after five minutes of inactivity.

> **Development limitation:** Password-reset links are simulated on the local server, and activation links must be shared privately. Email delivery is not configured. Do not deploy the default database credentials to a public server.

## User Roles

The portal defines the roles below. A Super Admin can configure dashboard permissions for roles; faculty- and department-scoped roles are also restricted to their assignments.

| Role | Access and responsibilities |
|---|---|
| Super Admin | Full permission access; manages role permissions, administrator access, invitations, and faculty or department assignments. |
| Administrator | Receives dashboard permissions from the Super Admin and can manage non-administrator accounts when authorized. |
| Student | Uses the student dashboard and own profile; access is controlled by the account’s permissions. |
| Lecturer | Sees assigned courses and information available to the lecturer’s role. |
| Dean | Works within the assigned faculty scope, including its departments and courses where authorized. |
| Department Head | Works within the assigned department scope, including its courses where authorized. |
| Registrar, Editor, Finance Officer, Librarian | Use dashboard functions granted to their role by the Super Admin. |

## Technology Stack

| Area | Technologies |
|---|---|
| Server-side | PHP with MySQLi |
| Database | MySQL (`university_portal`) |
| Front-end | HTML and CSS |
| Local development | XAMPP (Apache and MySQL) |

No application framework or external PHP package manager is configured in the repository.

## Project Structure

```text
.
├── admin/                  Protected dashboard and management pages
│   └── dashboards/         Role-specific dashboard pages
├── includes/               Shared authentication, permissions, layout, and helpers
├── css/                    Public-site and dashboard stylesheets
├── tools/                  Local maintenance and sample-data scripts
├── uploads/avatars/        Default avatar SVG files
├── index.php               Public home and database-driven content pages
├── faculties.php           Faculty directory and faculty details
├── departments.php         Department directory and details
├── news.php                News listing and details
├── contact.php             Public contact form
├── login.php               Sign-in page
├── db.php                  MySQL connection settings
├── database.sql            Canonical schema and upgrade script
└── README.md
```

Other root-level PHP pages handle authentication, invitations, password recovery, quick links, and account entry points.

## Installation and Setup

### Requirements

- PHP with the MySQLi extension
- MySQL
- A web server such as Apache; XAMPP is the documented local-development option

The repository does not specify minimum PHP or MySQL versions.

### Local setup with XAMPP

1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Clone the repository into XAMPP’s web root. For a typical Windows installation:

   ```powershell
   git clone https://github.com/himarbi/universitysystem.git C:\xampp\htdocs\universitysystem
   ```

3. Open `http://localhost/phpmyadmin`, choose **Import**, and import the project’s `database.sql` file. The script creates and selects the `university_portal` database. If upgrading an existing installation, back up the database first; the script is designed to retain records when re-run.
4. Check `db.php`. Its local defaults are host `localhost`, user `root`, an empty password, and database `university_portal`. Update these values if your local MySQL setup differs. The empty root password is for local development only.
5. A fresh database has no Super Admin account. An authorized database administrator must provision the first Super Admin before anyone can sign in. The SQL script promotes the oldest existing Administrator only when no Super Admin exists; it does not create an account on an empty install. Public self-registration is disabled.
6. Visit `http://localhost/universitysystem/login.php` and sign in with an authorized account.

If you place the project in a different folder under the web root, use that folder name in the local URL.

## Usage Guide

- Browse the public home page, news, admissions information, and faculty or department directories without signing in. Use directory search and filters to find academic areas.
- For portal access, contact an authorized university administrator or Registrar. There is no public account sign-up flow.
- Sign in using your username, email address, or University ID. Dashboard pages and actions depend on your role permissions and, where applicable, faculty or department assignment.
- Authorized managers maintain content and academic records through the dashboard. Lecturers can view courses assigned to them; Deans and Department Heads can manage courses within their assigned scope when permitted.
- For local development only, optional sample data can be added from the project directory with:

  ```bash
  php tools/seed_sample_data.php
  ```

  The script adds marked fictional records to the local database and prints a temporary password. It also supports `--reset-credentials` and `--rollback`; use the rollback option only when you intend to remove the marked sample records.

## Screenshots

No application screenshots are currently included in the repository.

## Group Members

| No. | Full Name |
|---:|---|
| 1 | Ibrahim Abukar Ahmed |
| 2 | Mohammed Isse Ali |
| 3 | Ahmed Abdirahman Ahmed |
| 4 | Muad Ahmad Mohammed |

## Future Improvements

These are possible next steps, not implemented features:

- Configure email delivery for password resets, account activation, and invitations.
- Replace local database defaults with secure deployment configuration and review authentication protections for production use.
- Add automated tests and document a repeatable deployment process, including supported PHP and MySQL versions.
- Provide a managed workflow for adding and updating site images instead of copying assets manually.
