# Ciribey University Portal

## Conditional Development Roadmap and Implementation Specification

**Project:** Ciribey University Portal\
**Current stack:** PHP, MySQL/MySQLi, HTML, CSS, JavaScript, XAMPP\
**Development approach:** Inspect first, reuse what works, implement
only what is missing, test before advancing.

------------------------------------------------------------------------

# 1. Master Instructions for the Coding Agent

Act as a senior full-stack developer, database architect, UI/UX
designer, and application security engineer. Your task is to
progressively improve the existing Ciribey University Portal into a
secure, modern, responsive university management platform.

## 1.1 Mandatory condition-based rule

**For every phase and every individual feature, first inspect the
existing source code, database schema, routes, interfaces, and actual
behavior.**

Apply this decision rule:

-   **If the feature is already implemented and works correctly:** KEEP
    IT. Do not rebuild it, duplicate it, or create another table, page,
    or workflow for it. Verify that it meets the requirements and record
    it as **Already implemented --- retained**.
-   **If it exists but is incomplete, inconsistent, insecure, broken, or
    not responsive:** IMPROVE or FIX the existing implementation. Reuse
    its code and data model wherever practical. Record what was changed.
-   **If it does not exist:** IMPLEMENT it, following the existing
    architecture where reasonable. Add database changes only when
    necessary.
-   **If its implementation cannot be confirmed:** Investigate and test
    it. Do not assume it exists or does not exist.
-   **If the existing design conflicts with this specification:**
    Preserve working functionality and data, then safely adapt the
    implementation to meet this specification.
-   **If a requested feature is not appropriate for the current project
    or cannot be completed safely:** Explain why and propose the
    smallest safe alternative. Do not create a fake or non-functional
    interface.

Do not blindly execute every item. The purpose of this roadmap is to
close gaps, not duplicate completed work.

## 1.2 Before making changes

1.  Inspect the full project structure.
2.  Identify the PHP entry points, shared includes, helpers, CSS,
    JavaScript, upload directories, and configuration files.
3.  Inspect the live database schema and relationships.
4.  Identify current user roles, authentication, sessions, permissions,
    and account statuses.
5.  List existing pages and features.
6.  Test important existing workflows before changing them.
7.  Create a backup or a clear rollback plan before database migrations.
8.  Prepare a feature audit showing: `Already implemented`,
    `Needs improvement`, `Missing`, or `Blocked`.
9.  Do not claim a feature works based only on the presence of a button
    or page. Verify the actual server-side behavior.

## 1.3 Preservation rules

-   Do not rebuild the project from scratch.
-   Do not replace working pages with static templates.
-   Do not reset the database or delete existing user records.
-   Do not create duplicate tables, helpers, routes, or features.
-   Preserve existing URLs where possible, or provide safe redirects.
-   Reuse existing tables and components when they are suitable.
-   Use prepared SQL statements and server-side validation.
-   Keep configuration and secrets out of public source files.
-   Make changes incrementally and test after each meaningful change.

## 1.4 Required report for every phase

At the beginning of each phase, report: - What already exists. - What
works correctly. - What is incomplete or broken. - What is missing. -
Which files and tables are involved. - Whether a database migration is
necessary.

At the end of each phase, report: - Features retained without
rebuilding. - Features fixed or improved. - Features newly
implemented. - Files created or modified. - Database migrations and
backup/rollback instructions. - Tests performed and their results. -
Known limitations or work remaining.

Do not proceed to the next phase until the current phase passes its
acceptance checks, or clearly document any blocker and obtain approval
to continue.

------------------------------------------------------------------------

# 2. Product Vision

Transform Ciribey University Portal from a basic university information
website into a professional, database-driven university management
platform.

The platform should be:

-   Secure and permission-controlled.
-   Centrally administered.
-   Organized around faculties, departments, courses, staff, and
    students.
-   Personalized for each authorized user.
-   Responsive across desktop, laptop, tablet, and mobile.
-   Minimal, accessible, fast, and maintainable.
-   Built on the existing PHP/MySQL project unless an architectural
    change is justified.

The system must distinguish between the public university information
website and the authenticated university management portal. Public
information pages may remain publicly accessible. Private academic,
administrative, and financial information must require authentication
and authorization.

------------------------------------------------------------------------

# 3. Target User Types

Support these roles where required by the university:

1.  Super Admin
2.  Administrator
3.  Student
4.  Lecturer / Teacher
5.  Department Head
6.  Dean
7.  Registrar
8.  Finance Officer
9.  Librarian
10. Editor
11. Other staff roles approved by the university

A person may hold multiple roles only when explicitly authorized. Each
role must have an appropriate scope and permissions.

Do not assume every role needs public self-registration. The account
model in this roadmap is centrally controlled.

------------------------------------------------------------------------

# 4. Phase 0 --- Project Audit and Baseline

## Condition

-   **If** a reliable project and database audit already exists and
    accurately reflects the current code, verify it and update only
    stale findings.
-   **If not**, perform the audit before implementing other phases.

## Approach

1.  Inspect all project files and database tables.
2.  Map public pages, authenticated pages, admin pages, routes, and
    shared components.
3.  Identify the current authentication and authorization design.
4.  Identify existing roles and their actual permissions.
5.  Map faculty, department, user, news, page, and other existing
    relationships.
6.  Check for duplicate or obsolete code.
7.  Run PHP syntax checks and available tests.
8.  Identify security and data-integrity risks.
9.  Create a prioritized implementation plan based on actual gaps.

## Deliverables

-   Project architecture summary.
-   Existing database relationship summary.
-   Feature audit matrix.
-   Security and quality issue list.
-   Backup and migration strategy.

## Acceptance condition

No major implementation begins until the current project and database
are understood. Do not infer unseen schema fields or assume that a
feature is functional because a file exists.

------------------------------------------------------------------------

# 5. Phase 1 --- Centralized Accounts, Authentication, and Role-Specific Profiles

## Condition

-   **If** secure authentication, account statuses, role-specific
    profiles, and first-login handling already exist and pass tests,
    retain them and fix only gaps.
-   **If partially implemented**, improve the existing system without
    creating a competing login or account system.
-   **If missing**, implement the requirements below.

## 5.1 Remove public Sign Up

The university will control account creation.

-   Remove public Sign Up buttons and links from login pages,
    navigation, and footers.
-   Disable public self-registration routes.
-   Protect old registration URLs; redirect them to login or an
    account-assistance page.
-   Do not delete existing accounts.
-   Do not remove the administrator-controlled account creation
    workflow.
-   Keep public university information pages accessible as appropriate.
-   Provide clear instructions such as: "Your university account is
    created by an authorized university administrator. Contact the
    university office if you need access."

## 5.2 One secure login system

All approved user types use one login system.

Login page should include: - University logo and portal identity. -
University ID or approved email field. - Password field and visibility
toggle. - Remember-me option only if implemented securely. -
Forgot-password workflow. - Sign In button. - Account assistance
instructions.

After authentication: - Check account status. - Load authorized roles
and scopes. - Redirect to the correct dashboard. - Load role-appropriate
navigation. - Enforce permissions on the server, not only in the
interface.

## 5.3 Role-specific profile data

Use a common authentication identity and separate profile data for
role-specific information when appropriate.

Student profile may include: - Student number / University ID. - Full
name. - Contact information. - Date of birth and other approved
demographic fields. - Faculty and department. - Programme. - Admission
year and academic level. - Student status.

Lecturer profile may include: - Staff number / University ID. - Full
name and official contact. - Faculty and department. - Qualifications
and specialization. - Employment details. - Assigned courses.

Department Head profile may include: - Staff number / University ID. -
Official contact. - Assigned department. - Appointment details.

Dean profile may include: - Staff number / University ID. - Official
contact. - Assigned faculty. - Appointment details.

Other staff profiles should contain only fields relevant to their
function. Collect only information the university genuinely needs.

## 5.4 Account statuses

Support clear statuses such as: - Pending Activation - Active -
Inactive - Suspended

Use additional application statuses only if an approval workflow is
actually required. A rejected application is not the same as an active
account.

## Acceptance checks

-   Public Sign Up is disabled.
-   Existing approved users can still log in.
-   Suspended or inactive accounts cannot access protected pages.
-   Users cannot change their own privileged roles or University IDs.
-   Login and password reset are secure.
-   Role-specific profile information is stored and retrieved correctly.

------------------------------------------------------------------------

# 6. Phase 2 --- Super Admin-Controlled User Creation and Unique University IDs

## Condition

-   **If** authorized account creation and reliable unique identifier
    generation already work, test and retain them.
-   **If** account creation exists but IDs, scope assignment, or
    safeguards are missing, extend the current workflow.
-   **If missing**, implement it.

## 6.1 Central User Management

The Super Admin and explicitly authorized administrators can: - Create
student accounts. - Create lecturer accounts. - Create Department Head
accounts. - Create Dean accounts. - Create Registrar accounts. - Create
Finance Officer accounts. - Create Librarian accounts. - Create Editor
accounts. - Create other approved staff accounts. - Assign approved
roles and organizational scope. - Activate, deactivate, or suspend
accounts. - Update profile information. - Initiate secure password
resets. - Review account activity. - Search, filter, and export
authorized user records.

Only the Super Admin or a specifically authorized administrator may
create privileged administrative accounts. Administrators must not be
able to grant themselves higher privileges.

## 6.2 Unique University IDs

Generate IDs on the server. Never accept a user-submitted ID as
authoritative.

Illustrative formats: - Student: `CBU-STU-2027-1` - Lecturer:
`CBU-LEC-2027-1` - Department Head: `CBU-DH-2027-1` - Dean:
`CBU-DEAN-2027-1` - Registrar: `CBU-REG-2027-1` - Staff:
`CBU-STF-2027-1`

The format should be configurable. Decide whether the year is the
creation year or admission/employment year and apply the rule
consistently.

Requirements: - Unique database constraint. - Server-side generation. -
Safe handling of simultaneous account creation. - Transaction-safe
sequence allocation. - IDs remain stable after profile edits. - Database
internal IDs are not exposed as public University IDs. - Existing IDs
are preserved or migrated with a documented mapping; never silently
replace them.

## 6.3 Unique faculty and department codes

Each faculty receives a permanent unique code, for example `FAC-001`.

Each department receives a permanent unique code, for example
`DEP-CS-001`.

Requirements: - Department codes are unique across the university. -
Department code is independent of the department's display name. -
Renaming a department does not change its permanent code. - A department
belongs to a valid faculty. - Prevent duplicate codes. - Support
active/inactive status without deleting historical records.

The Super Admin or authorized academic administrator can create and
manage faculties and departments.

## 6.4 Course codes

Each course receives a unique course code, for example `CS101`.

Prevent duplicates and preserve course-code history if the university
changes a code.

## 6.5 First login and credentials

-   Create a secure activation or temporary credential workflow.
-   Never store or email plaintext passwords.
-   Require users to establish their own password at first login.
-   Use one-time, expiring activation tokens where supported.
-   If email delivery is not configured, provide a secure administrator
    handover process.
-   Record account creation and activation events.

## Acceptance checks

-   No public user can create an account.
-   Authorized administrators can create the allowed account types.
-   University IDs and organizational codes are unique.
-   Concurrent creation cannot generate duplicate IDs.
-   Existing user records remain intact.
-   First-login activation works.
-   Privileged role creation is restricted and audited.

------------------------------------------------------------------------

# 7. Phase 3 --- University Organizational Structure

## Condition

-   **If** faculties and departments already exist and are correctly
    related, preserve them and add only missing codes, validation, or
    management capabilities.
-   **If incomplete**, repair relationships safely.
-   **If missing**, implement the structure.

## Structure

University → Faculties → Departments → Programmes / Courses → Students
and Lecturers.

Requirements: - Every department belongs to a valid faculty. - Students
are assigned to the correct department and programme. - Lecturers are
assigned to the appropriate department. - Department Heads are linked to
their assigned department. - Deans are linked to their assigned
faculty. - Courses belong to the appropriate academic unit. -
Organizational assignments are validated on the server. - Historical
records are not deleted when a department or faculty is deactivated.

Provide management screens for authorized administrators to create,
edit, view, search, filter, and deactivate faculties and departments.

## Acceptance checks

-   No invalid faculty/department relationship can be saved.
-   Department codes are unique.
-   Scope assignments are enforced.
-   Existing records remain valid.
-   Deactivation does not destroy academic history.

------------------------------------------------------------------------

# 8. Phase 4 --- Role-Based Access Control and Resource-Level Permissions

## Condition

-   **If** a complete authorization system already checks permissions
    and resource ownership on every protected server operation, test it
    and retain it.
-   **If** permissions are only used to hide navigation or buttons, the
    system is incomplete and must be fixed.
-   **If missing**, implement centralized authorization.

## 8.1 Two required authorization checks

Every protected operation must pass both:

1.  **Role/permission check:** Is this user allowed to perform this type
    of action?
2.  **Resource/scope check:** Is this particular record within the
    user's authorized scope?

Hiding buttons or menu items is not security. Enforce authorization on
the server for every page, endpoint, database operation, file download,
and sensitive action.

## 8.2 General access scope

-   Student: own permitted academic and personal records.
-   Lecturer: assigned courses and students enrolled in those courses.
-   Department Head: assigned department and its authorized records.
-   Dean: assigned faculty and its departments.
-   Registrar: authorized university-wide academic administration.
-   Finance Officer: authorized financial records.
-   Librarian: library operations.
-   Editor: public website content.
-   Administrator: explicitly assigned administrative permissions.
-   Super Admin: full system control.

## 8.3 Example granular permissions

Use existing equivalent permissions if already present. Examples: -
`students.view`, `students.create`, `students.update` - `courses.view`,
`courses.manage`, `courses.assign_lecturer` - `attendance.view`,
`attendance.mark`, `attendance.update` - `grades.view`, `grades.submit`,
`grades.approve`, `grades.publish` - `assignments.create`,
`assignments.grade` - `departments.manage`, `faculties.manage` -
`payments.view`, `payments.manage` - `reports.view` - `users.manage` -
`roles.manage` - `settings.manage`

Define permissions according to real workflows; do not create unused
permissions merely to enlarge the list.

## 8.4 Resource validation examples

-   Lecturer opens a course: verify the lecturer is assigned to it.
-   Lecturer opens a student record: verify the student is enrolled in
    an assigned course, and limit visible fields to what is needed.
-   Department Head opens a student: verify the student belongs to the
    assigned department.
-   Dean opens a department: verify the department belongs to the Dean's
    assigned faculty.
-   Student requests grades: verify the records belong to the
    authenticated student.
-   User downloads a file: verify authorization for that exact file and
    its parent record.

Never trust IDs from URLs, hidden inputs, form values, or JavaScript
without server-side relationship checks.

## 8.5 Reusable authorization helpers

Reuse or implement secure helpers such as: - `requireLogin()` -
`requirePermission()` - `requireRole()` - `canAccessStudent()` -
`canAccessCourse()` - `canAccessDepartment()` - `canAccessFaculty()`

Use consistent denial behavior. Return or display HTTP 403 for
authenticated users who lack permission. Do not reveal sensitive record
details in error messages.

## 8.6 Permission management interface

Authorized administrators can: - View roles and permissions. - Assign
permissions to roles or users where policy allows. - Assign lecturers to
courses. - Assign Department Heads to departments. - Assign Deans to
faculties. - Review and revoke assignments. - Review access-related
audit logs.

Prevent accidental removal of essential Super Admin access and prevent
unauthorized privilege escalation.

## Acceptance checks

Test with separate accounts: - Student A cannot access Student B's
private records by changing an ID. - Lecturer A cannot manage Lecturer
B's course. - Department Head A cannot access another department's
restricted records. - Dean A cannot access another faculty's restricted
records. - Finance Officer cannot modify grades. - Editor cannot access
confidential academic or financial records. - Direct URL access is
protected. - Revoked permissions take effect on subsequent requests. -
Unauthorized file downloads are blocked.

------------------------------------------------------------------------

# 9. Phase 5 --- Personalized Dashboards and Navigation

## Condition

-   **If** dashboards already exist and show the correct role-specific
    data and actions, retain and improve them only where needed.
-   **If** dashboards are generic, incomplete, static, or show
    unauthorized data, redesign the relevant parts.
-   **If missing**, create dashboards for the roles in use.

## Common dashboard elements

-   Personalized welcome.
-   Relevant statistics.
-   Recent activities.
-   Pending tasks.
-   Upcoming events.
-   Important announcements.
-   Notifications.
-   Frequently used actions.

Do not show the same dashboard to every user. Do not show statistics the
current user is not authorized to see.

## Role-specific priorities

### Student

-   Enrolled courses.
-   Timetable.
-   Attendance.
-   Assignments and deadlines.
-   Examination schedules.
-   Grades and results.
-   Learning materials.
-   Announcements.
-   Fee status, only where authorized.
-   Library information.

### Lecturer

-   Assigned courses.
-   Enrolled student lists.
-   Attendance actions.
-   Assignments and submissions.
-   Grading tasks.
-   Course materials.
-   Timetable.
-   Course announcements.
-   Student performance for assigned courses.

### Department Head

-   Department overview.
-   Department students and lecturers.
-   Department courses.
-   Academic performance.
-   Attendance summaries.
-   Lecturer assignments.
-   Department announcements.
-   Authorized approvals.

### Dean

-   Assigned faculty overview.
-   Departments within the faculty.
-   Faculty lecturers and students.
-   Faculty-level academic reports.
-   Department comparisons.
-   Authorized faculty approvals.

### Registrar

-   Student records.
-   Registration and enrollment.
-   Academic records.
-   Transcript requests.
-   Examination records.
-   Graduation eligibility.

### Finance Officer

-   Fee records.
-   Payment tracking.
-   Outstanding balances.
-   Payment history.
-   Receipts.
-   Financial reports.

### Librarian

-   Book catalog.
-   Borrowing and returns.
-   Due dates.
-   Overdue records.
-   Library activity.

### Editor

-   Pages.
-   News.
-   Announcements.
-   Media/content management.

### Administrator / Super Admin

-   User management.
-   Roles and permissions.
-   Faculties and departments.
-   System settings.
-   Activity logs.
-   Authorized reports.

## Acceptance checks

-   Each role sees relevant dashboard content.
-   Data is filtered by the user's actual scope.
-   Quick actions work.
-   Navigation links are permission-aware.
-   Direct URL access is still protected independently.

------------------------------------------------------------------------

# 10. Phase 6 --- Student Information Management

## Condition

-   **If** student records and CRUD operations already work securely,
    retain them and improve missing validation, search, or reporting.
-   **If incomplete**, extend the existing student module.
-   **If missing**, implement it.

Requirements: - Create and manage student profiles. - Generate unique
student IDs through the central ID service. - Assign faculty,
department, and programme. - Track academic status. - Manage permitted
student documents. - Search and filter student records. - Export
authorized records. - Preserve academic history. - Restrict access by
role and scope.

## Acceptance checks

-   No duplicate University IDs.
-   Students cannot view another student's private record.
-   Staff can access only records within their permissions.
-   Profile edits are validated and audited.

------------------------------------------------------------------------

# 11. Phase 7 --- Courses, Lecturer Assignments, and Enrollment

## Condition

-   **If** course management and enrollment are already implemented
    correctly, test and retain them.
-   **If incomplete**, improve the existing workflows.
-   **If missing**, implement them.

Requirements: - Create and manage courses. - Assign course codes and
credit hours. - Associate courses with departments/programmes. - Assign
lecturers to courses. - Allow authorized student enrollment. - Prevent
duplicate enrollment. - Check prerequisites and enrollment windows if
university rules require them. - Display enrolled students to authorized
lecturers. - Support course capacity if required. - Detect invalid or
conflicting assignments.

## Acceptance checks

-   Course codes are unique.
-   Enrollment relationships are valid.
-   A lecturer sees only assigned courses.
-   A student sees only their own enrollment.
-   Duplicate enrollment is prevented.

------------------------------------------------------------------------

# 12. Phase 8 --- Attendance Management

## Condition

-   **If** attendance works and is scoped correctly, retain it and
    verify calculations and reports.
-   **If incomplete or insecure**, fix it.
-   **If missing**, implement it.

Requirements: - Lecturer attendance interface. - Present, absent, and
late statuses. - Attendance history. - Attendance percentage. - Reports
for authorized users. - Review and correction workflow where required. -
Audit trail for attendance changes.

Lecturers may mark attendance only for their assigned courses and valid
class sessions.

## Acceptance checks

-   Unauthorized lecturers cannot mark another course's attendance.
-   Students can view only their own permitted attendance.
-   Changes are logged.
-   Attendance calculations are tested.

------------------------------------------------------------------------

# 13. Phase 9 --- Assignments, Submissions, and Learning Materials

## Condition

-   **If** assignment and upload features already work securely, retain
    them and test access, deadlines, and file validation.
-   **If incomplete**, repair and extend them.
-   **If missing**, implement them.

Requirements: - Lecturers create assignments for assigned courses. - Set
deadlines and instructions. - Students submit work. - Validate file
type, size, and storage location. - Prevent unauthorized file
execution. - Record submission time and status. - Lecturers grade
submissions and provide feedback. - Students view their own feedback and
grades. - Lecturers upload course materials.

## Acceptance checks

-   Students cannot access another student's private submissions.
-   Lecturers can grade only authorized submissions.
-   Upload validation is enforced server-side.
-   File downloads require authorization.
-   Deadlines and late-submission rules behave as configured.

------------------------------------------------------------------------

# 14. Phase 10 --- Examinations, Grades, and Transcripts

## Condition

-   **If** examination and grading workflows already exist and are
    secure, retain and verify them.
-   **If incomplete**, improve them without duplicating grade tables or
    logic.
-   **If missing**, implement them.

Requirements: - Examination schedules. - Authorized mark entry. -
Configurable grading rules. - Grade calculation. - GPA calculation
according to university policy. - Grade review and approval workflow. -
Controlled publication of results. - Student result access. - Transcript
generation. - Audit history for changes to grades.

Do not invent grading scales or GPA rules. Make them configurable
according to approved university policy.

## Acceptance checks

-   Students can access only their own published results.
-   Lecturers can submit grades only for authorized courses.
-   Approval and publication permissions are enforced.
-   Grade changes are audited.
-   GPA calculations are tested against approved rules.

------------------------------------------------------------------------

# 15. Phase 11 --- Timetables and Academic Calendar

## Condition

-   **If** timetable and calendar features already exist and work,
    retain them and fix gaps only.
-   **If missing**, implement them.

Requirements: - Create class schedules. - Assign rooms and lecturers. -
Display weekly timetables. - Show student schedules. - Manage
examination schedules. - Display academic calendar events. - Detect
lecturer, room, and course scheduling conflicts.

## Acceptance checks

-   Conflicting assignments are detected.
-   Users see only relevant schedules.
-   Time zones and displayed dates are consistent.
-   Changes are visible to affected users.

------------------------------------------------------------------------

# 16. Phase 12 --- Notifications and Communication

## Condition

-   **If** notifications and messaging already exist, test delivery,
    permissions, read status, and recipient scoping before extending
    them.
-   **If missing**, implement the necessary communication features.

Requirements: - In-app notifications. - University announcements. -
Department and faculty announcements. - Course announcements. -
Read/unread status. - Notification counters. - Relevant user inbox. -
Student-to-lecturer communication only if approved by university
policy. - Email notifications only if a secure email service is
configured.

## Acceptance checks

-   Users receive only notifications intended for them.
-   Private messages are access-controlled.
-   Read status is persisted.
-   No false claim of email delivery when email is not configured.

------------------------------------------------------------------------

# 17. Phase 13 --- Finance and Payments

## Condition

-   **If** financial records already exist, audit their access controls
    and calculations before changing them.
-   **If incomplete**, improve them.
-   **If missing**, implement only the financial workflows the
    university requires.

Requirements: - Student fee records. - Payment tracking. - Outstanding
balances. - Payment history. - Receipts. - Financial summaries and
reports. - Role-restricted access.

Do not claim online payment processing unless a legitimate payment
gateway is integrated, tested, and configured. Do not store card details
or sensitive payment credentials.

## Acceptance checks

-   Students see only their own permitted fee information.
-   Finance users have appropriate scope.
-   Financial changes are audited.
-   Totals and balances are tested.
-   Payment status is not falsely marked as paid.

------------------------------------------------------------------------

# 18. Phase 14 --- Library Management

## Condition

-   **If** a library module already exists and works, retain and improve
    it only where necessary.
-   **If missing**, implement it if the university intends to manage its
    library through this portal.

Requirements: - Book catalog. - Book search. - Book registration. -
Borrowing and returns. - Due dates. - Overdue records. - Availability
status. - Student borrowing history. - Librarian-only management
actions.

## Acceptance checks

-   Book availability updates correctly.
-   Borrowing and returns are recorded.
-   Students can view only their own borrowing history.
-   Librarians can manage authorized library records.

------------------------------------------------------------------------

# 19. Phase 15 --- Reports and Analytics

## Condition

-   **If** reports already exist and are accurate, permission-filtered,
    and useful, retain them.
-   **If incomplete**, improve them.
-   **If missing**, implement reports for authorized roles.

Possible reports: - Total students. - Students by faculty and
department. - Course enrollment. - Attendance statistics. - Academic
performance. - Lecturer workload. - Financial summaries. - Library
activity.

Requirements: - Use charts only where they improve understanding. -
Provide filters by approved date range, faculty, department, and
course. - Export CSV or PDF where practical. - Respect all data-access
permissions in reports and exports.

## Acceptance checks

-   Report totals match source records.
-   Users cannot export data outside their scope.
-   Filters work.
-   Exports do not leak hidden or restricted fields.

------------------------------------------------------------------------

# 20. Phase 16 --- Public Website and Quick Links Improvement

## Condition

-   **If** public pages and Quick Links are already current, responsive,
    dynamic, and functional, retain them.
-   **If pages are static, outdated, broken, or inconsistent**, improve
    the existing pages.
-   **If a required public page is missing**, add it using the existing
    routing and content-management approach.

Pages to audit: - Homepage. - About. - Faculties. - Departments. -
News. - Admissions. - Quick Links. - Contact. - Other existing public
information pages.

Requirements: - Database-driven content where appropriate. - Search and
filters where useful. - Dynamic faculty and department listings. - News
listing and article details. - Clear admissions information using
approved university content. - Functional contact form with validation
and spam protection. - Quick Links managed by authorized
administrators. - Responsive navigation and breadcrumbs. - Useful empty
states.

Do not invent university policies, admission requirements, fees,
statistics, or contact details. Use approved database content or clearly
mark missing content for administrators to provide.

------------------------------------------------------------------------

# 21. Phase 17 --- Minimalist Design and Global Image Cleanup

## Condition

-   **If** the current interface is already minimal, consistent,
    responsive, and free of unnecessary imagery, retain it and fix only
    specific problems.
-   **If** pages contain unnecessary stock photos, decorative images,
    oversized banners, or clutter, simplify them.
-   **If an image carries real information or is an essential user
    asset**, preserve it.

## 21.1 Images to remove where unnecessary

Audit and consider removing: - Decorative stock photographs. - Generic
campus/building photographs used only as decoration. - Decorative hero
illustrations. - Large background pictures. - Repeated promotional
graphics. - Unnecessary dashboard illustrations. - Images that make
cards or pages crowded.

Do not indiscriminately delete all images.

## 21.2 Images to preserve

Preserve: - User-uploaded profile pictures. - Profile avatars for
students, lecturers, Department Heads, Deans, staff, and
administrators. - Gender-based default profile avatars when no user
photo exists. - University logo and essential brand marks. - Images that
are genuinely required to communicate information. - User-uploaded files
and documents.

Never delete profile uploads or user files as part of decorative asset
cleanup.

## 21.3 Replace removed imagery with meaningful content

Do not leave blank spaces after removing images.

Examples: - Campus hero image → concise university introduction, strong
heading, useful action links, and verified statistics. - Faculty photos
→ faculty name, short description, icon, and department count. -
Department photos → department name, faculty, and relevant details. -
News thumbnails → editorial text cards with title, category if
supported, date, and excerpt. - Dashboard illustrations → useful
statistics, status summaries, or simple icons. - Decorative empty space
→ reorganized layout and appropriate whitespace.

Do not add filler text or invented statistics.

## 21.4 Minimalist design system

Use: - Clear typography hierarchy. - Consistent font family and sizes. -
Restrained university color palette. - Neutral backgrounds. - Consistent
spacing. - Clean alignment. - Subtle borders and shadows only when
useful. - Accessible contrast. - Consistent buttons, forms, tables,
cards, badges, modals, dropdowns, and notifications.

Avoid: - Excessive gradients. - Too many colors. - Unnecessary
animations. - Oversized decorative sections. - Excessive rounded
cards. - Cluttered dashboards. - Repeated information.

## 21.5 Avatars

Keep profile avatars visible in: - Header/profile dropdown. - User
profile. - User management lists. - Student and lecturer directories. -
Messaging interfaces where relevant.

Use consistent avatar sizes and fallback behavior. Allow users to upload
their own picture where permitted.

## 21.6 Asset cleanup

-   Remove unused image references from templates and stylesheets.
-   Delete an asset only after confirming it is not referenced by code,
    database records, or user content.
-   Preserve upload directories and user files.
-   Optimize essential remaining images.
-   Check for broken image references.
-   Remove CSS made obsolete by the redesign.

## Acceptance checks

-   No unnecessary decorative images remain in the audited pages.
-   Profile avatars and uploads still work.
-   No broken image references.
-   Removed images have meaningful replacements or a better layout.
-   Desktop and mobile layouts remain complete and balanced.
-   No university content has been invented.

------------------------------------------------------------------------

# 22. Phase 18 --- Security, Performance, Accessibility, and Production Readiness

## Condition

-   **If** a current security and performance audit exists, verify that
    it covers the current code and fix any new findings.
-   **If not**, perform a full audit before deployment.
-   **If a test cannot be performed in the local environment**, document
    it as not tested rather than claiming success.

## Security checklist

-   Password hashing with PHP password APIs.
-   Prepared statements.
-   Server-side input validation.
-   Output escaping against XSS.
-   CSRF protection.
-   Secure session handling and session ID regeneration.
-   Authorization checks on every protected operation.
-   Secure password reset and activation tokens.
-   Login rate limiting and abuse protection.
-   Secure file upload validation.
-   File access authorization.
-   Least-privilege database credentials.
-   Secrets outside public web directories.
-   Audit logging for sensitive operations.
-   Safe error handling without leaking credentials or SQL details.
-   Database backups and tested recovery procedure.

## Performance checklist

-   Optimize database queries.
-   Add indexes for commonly searched and joined fields.
-   Avoid repeated queries inside loops.
-   Paginate large tables.
-   Load only required data.
-   Optimize CSS and JavaScript.
-   Remove unused assets safely.
-   Avoid unnecessary image downloads.
-   Cache only where safe and appropriate.

## Accessibility and responsive checklist

-   Semantic HTML.
-   Keyboard navigation.
-   Visible focus states.
-   Form labels and useful validation messages.
-   Accessible color contrast.
-   Responsive navigation.
-   Usable tables on mobile.
-   Responsive forms and dashboards.
-   Clear loading, success, error, and empty states.

## Acceptance checks

-   PHP syntax checks pass.
-   Available automated tests pass.
-   Security test scenarios pass.
-   No known critical authorization vulnerabilities remain.
-   Backup and recovery procedure is documented.
-   Production secrets and debug settings are handled safely.
-   Deployment checklist is complete.

------------------------------------------------------------------------

# 23. Cross-Phase Data and Database Rules

Before adding any table or column:

1.  Inspect the existing schema.
2.  Search for an existing equivalent.
3.  Reuse it if appropriate.
4.  Add a migration only if a genuine gap exists.
5.  Use primary keys, foreign keys, unique constraints, and indexes
    appropriately.
6.  Use transactions for multi-step operations such as ID generation and
    account creation.
7.  Preserve historical academic and financial records.
8.  Prefer deactivation or archival over destructive deletion where
    records must be retained.
9.  Include rollback instructions where practical.
10. Test migrations on a backup or development database before applying
    them to important data.

Do not assume example field names in this document exist in the current
database. Inspect and adapt to the actual schema.

------------------------------------------------------------------------

# 24. Mandatory Cross-Role Test Matrix

Create safe local test accounts for the roles used by the system. Do not
use real user passwords or expose production personal information.

Test at minimum:

  -----------------------------------------------------------------------
  Scenario                            Expected result
  ----------------------------------- -----------------------------------
  Student opens own permitted record  Allowed

  Student opens another student's     Denied
  private record

  Lecturer opens assigned course      Allowed

  Lecturer opens unassigned course    Denied

  Lecturer views enrolled student in  Allowed within permitted fields
  assigned course

  Lecturer modifies another           Denied
  lecturer's course

  Department Head opens own           Allowed
  department

  Department Head opens another       Denied
  department's restricted records

  Dean opens assigned faculty         Allowed

  Dean opens another faculty's        Denied
  restricted records

  Finance Officer changes academic    Denied
  grades

  Editor opens confidential student   Denied
  records

  User accesses a protected page by   Same authorization checks apply
  direct URL

  Suspended account signs in          Denied

  Public visitor tries old Sign Up    Denied or safely redirected
  URL

  Unauthorized user creates a         Denied
  privileged account

  User downloads another user's       Denied
  private file
  -----------------------------------------------------------------------

Adapt tests to the actual permission policy and record the results.

------------------------------------------------------------------------

# 25. Suggested Implementation Order and Dependencies

Follow this order, but apply the condition-based rule to every phase:

1.  Phase 0 --- Project audit and baseline.
2.  Phase 1 --- Centralized accounts and authentication.
3.  Phase 2 --- Super Admin account creation and unique IDs.
4.  Phase 3 --- University organizational structure.
5.  Phase 4 --- Role-based and resource-level permissions.
6.  Phase 5 --- Personalized dashboards.
7.  Phase 6 --- Student information management.
8.  Phase 7 --- Courses and enrollment.
9.  Phase 8 --- Attendance.
10. Phase 9 --- Assignments and learning materials.
11. Phase 10 --- Examinations, grades, and transcripts.
12. Phase 11 --- Timetables and academic calendar.
13. Phase 12 --- Notifications and communication.
14. Phase 13 --- Finance.
15. Phase 14 --- Library.
16. Phase 15 --- Reports and analytics.
17. Phase 16 --- Public website and Quick Links.
18. Phase 17 --- Minimalist design and image cleanup.
19. Phase 18 --- Security, performance, accessibility, and production
    readiness.

The minimalist design system may be established earlier and applied
incrementally to new or modified pages. Phase 17 is the final global
consistency and asset-cleanup pass.

------------------------------------------------------------------------

# 26. Final Instruction to the Coding Agent

Work on the existing Ciribey University Portal, not a replacement
project.

For every phase and every feature, use this exact decision process:

**INSPECT → VERIFY → KEEP, FIX, OR IMPLEMENT → TEST → REPORT.**

-   If it is implemented correctly, do not rebuild it.
-   If it is partially implemented or broken, repair it.
-   If it is missing, implement it.
-   If its status is uncertain, investigate before deciding.
-   If implementation would risk existing data, stop and propose a safe
    migration.
-   Never claim a test passed unless it was actually performed.

Complete one phase at a time. Preserve working features, existing
accounts, uploaded user files, and database records.

The final platform should provide centrally managed accounts, unique
university and department identifiers, distinct role experiences, strict
resource-level permissions, useful academic and administrative tools,
and a clean minimalist interface that preserves profile avatars.

**The goal is not to add the largest number of features. The goal is to
deliver a reliable, secure, maintainable university platform without
duplicating what already works.**
