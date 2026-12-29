# Ciribey University Portal

A university website and management portal built with PHP, MySQL, HTML and CSS. Website content is read from the database and managed through a protected dashboard. Development follows the phased, inspect-first requirements in [ROADMAP.md](ROADMAP.md).

## Features

- Public pages: Home, About, Faculties, News, Admissions, Contact and sidebar pages
- Public self-registration disabled; account creation is permission-controlled
- Centrally managed user accounts with one-time activation links and role-specific profiles
- Generated University IDs, faculty codes, department codes, and unique course codes
- Faculty/department assignments with active/inactive status and preserved historical records
- Login, "Remember me", forgot password and logout
- Session expiry after 5 minutes of inactivity
- Dashboard with insert, update, delete and select operations
- User management and own profile editing
- Form validation and responsive teal and orange design

## Technologies

PHP (MySQLi), MySQL, HTML, CSS, XAMPP

## Installation

1. Start Apache and MySQL in XAMPP.
2. Copy the `university` folder into `C:\xampp\htdocs`.
3. Back up the existing database if this is an upgrade, then import `database.sql` in phpMyAdmin. This is the single schema-and-migrations file; re-importing it preserves existing records and avoids applying the former migrations separately.
4. Existing administrator accounts are retained, and the oldest administrator is promoted to Super Admin only when none exists. For a fresh install, have the database administrator provision the first Super Admin before opening the portal; public registration is intentionally disabled.
5. Open `http://localhost/university/login.php` and sign in with an authorized account.

## User roles

| Role | Permissions |
|---|---|
| Super Admin | Manage accounts, assign privileges, configure identifiers, and control the university structure |
| Administrator | Manage non-administrator accounts and the features granted to the role |
| Academic roles | Access courses and organizational data allowed by their faculty or department assignment |
| Student and other staff | Access their role dashboard and manage their own profile |

## Folder structure

```
university/
├── index.php, faculties.php, departments.php, news.php
├── contact.php, quicklinks.php                 Public URL entry points
├── login.php, logout.php, register.php,        Authentication/account URLs
│   activate.php, invite.php, forgot_password.php, reset_password.php
├── db.php, database.sql                        Database connection and canonical schema
├── admin/                                       Protected management pages and dashboards
├── includes/                                    Shared auth, permissions, layout and helpers
├── tools/                                       CLI-only maintenance and sample-data scripts
├── css/                                         Shared public and dashboard styles
├── uploads/                                     Logo and profile/avatar images
├── README.md, ROADMAP.md, FUTURE_MODULES.md     Project documentation
```

Root PHP pages are kept as separate URL entry points so existing navigation, forms, and bookmarks continue to work. Shared behavior belongs in `includes/`; authentication and admin pages stay separate because they have distinct security and authorization responsibilities. Avoid combining them into a single large router just to lower the file count.

## Database tables

`users` (with immutable University ID), `settings`, `menu`, `sidebar_links`, `pages`, `news`, `faculties` (unique code and status), `departments` (unique code and faculty link), `messages`, `activity_log`, `role_permissions`, `user_scopes`, `registrations` (legacy applications retained), `invitations`, `activation_tokens`, `identifier_sequences`, `student_profiles`, `lecturer_profiles`, `staff_profiles`, `courses`, `lecturer_courses`, `course_enrollments`

## Local sample data

For development only, run `php tools/seed_sample_data.php` from the project directory. It adds clearly marked fictional Somali accounts and academic records to the local `university_portal` database, uses the configured identifier generators, and does not alter existing users or organizational records. The script prints a randomly generated temporary password once; seed accounts use it with their listed usernames and are stored with `password_hash()`.

Run `php tools/seed_sample_data.php --reset-credentials` to issue a fresh temporary password for an existing complete sample dataset. Run `php tools/seed_sample_data.php --rollback` to remove only the marked sample records; cleanup stops if non-test records now depend on them. Identifier sequence values are intentionally not decremented, to prevent ID reuse.

## Security

- Passwords are hashed with `password_hash`
- Prepared statements protect against SQL injection
- Output is escaped to prevent script injection
- CSRF tokens on login, password reset, invitation and dashboard forms
- Access to the dashboard is checked by session and user role
- New accounts have no usable password until a one-time activation link is completed
- Administrators hand activation links to users privately; links expire after 48 hours and can be reissued by resetting access
- Sequence rows are locked inside account/organization transactions to prevent duplicate generated IDs
- Identifier prefixes and the University ID template are configurable in authorized Settings

## Known limitations

- Password reset shows the link on screen to simulate email. A live site must email it.
- Account activation links are also handed over privately because email delivery is not configured.
- Login rate limiting is based on the activity log and should be reviewed before production deployment
- The logo and campus photo are copied into `uploads` by hand
- The empty MySQL `root` password is for local use only

## Planned improvements

- Implement the remaining roadmap phases incrementally, auditing existing behavior before each phase
