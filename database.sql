-- Ciribey University Portal: canonical schema and upgrade script.
-- Back up an existing database before importing this file.
-- The statements below retain existing records and can be re-run safely.

CREATE DATABASE IF NOT EXISTS university_portal CHARACTER SET utf8mb4;
USE university_portal;

CREATE TABLE IF NOT EXISTS users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    first_name      VARCHAR(50) NOT NULL,
    last_name       VARCHAR(50) NOT NULL,
    sex             ENUM('male','female') NOT NULL,
    username        VARCHAR(30) NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL,
    phone           VARCHAR(20) NOT NULL,
    email           VARCHAR(100) NOT NULL UNIQUE,
    profile_picture VARCHAR(255) DEFAULT 'default.png',
    university_id   VARCHAR(32) NULL,
    user_type       ENUM('superadmin','admin','user','lecturer','department_head','dean',
                         'registrar','editor','finance','librarian') NOT NULL DEFAULT 'user',
    status          ENUM('pending_activation','pending','active','inactive','rejected','suspended') NOT NULL DEFAULT 'pending_activation',
    reset_token     VARCHAR(64) NULL,
    reset_expires   DATETIME NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS settings (
    name  VARCHAR(50) PRIMARY KEY,
    value VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS menu (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    title    VARCHAR(50) NOT NULL,
    link     VARCHAR(100) NOT NULL,
    position INT NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS sidebar_links (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(50) NOT NULL,
    link        VARCHAR(100) NOT NULL,
    position    INT NOT NULL DEFAULT 0,
    category    VARCHAR(20) NOT NULL DEFAULT 'academic',
    description VARCHAR(100) NOT NULL DEFAULT 'Open this resource.',
    is_active   VARCHAR(3) NOT NULL DEFAULT 'yes',
    visibility  VARCHAR(10) NOT NULL DEFAULT 'everyone'
);

CREATE TABLE IF NOT EXISTS pages (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    slug    VARCHAR(50) NOT NULL UNIQUE,
    title   VARCHAR(100) NOT NULL,
    content TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS news (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(150) NOT NULL,
    body       TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS faculties (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    description TEXT,
    code        VARCHAR(20) NULL,
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active'
);

CREATE TABLE IF NOT EXISTS departments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    name       VARCHAR(100) NOT NULL,
    code       VARCHAR(30) NULL,
    status     ENUM('active','inactive') NOT NULL DEFAULT 'active',
    CONSTRAINT fk_departments_faculty
        FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS messages (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    name    VARCHAR(100) NOT NULL,
    email   VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notifications (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    title      VARCHAR(160) NOT NULL,
    body       VARCHAR(500) NOT NULL,
    link       VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at    DATETIME NULL,
    INDEX idx_notifications_user_created (user_id, created_at, id),
    INDEX idx_notifications_user_unread (user_id, read_at),
    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NULL,
    action     VARCHAR(150) NOT NULL,
    ip         VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activity_created_at (created_at),
    CONSTRAINT fk_activity_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS role_permissions (
    role       VARCHAR(20) NOT NULL,
    permission VARCHAR(40) NOT NULL,
    PRIMARY KEY (role, permission)
);

CREATE TABLE IF NOT EXISTS user_scopes (
    user_id       INT PRIMARY KEY,
    faculty_id    INT NULL,
    department_id INT NULL,
    CONSTRAINT fk_user_scopes_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_scopes_faculty
        FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_scopes_department
        FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS registrations (
    user_id       INT PRIMARY KEY,
    requested_role VARCHAR(20) NOT NULL,
    faculty_id    INT NULL,
    department_id INT NULL,
    ref_id        VARCHAR(30) NULL UNIQUE,
    details       TEXT NOT NULL,
    status        ENUM('pending','approved','rejected','info') NOT NULL DEFAULT 'pending',
    decided_by    INT NULL,
    decided_at    DATETIME NULL,
    comment       VARCHAR(255) NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_registrations_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_registrations_faculty
        FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE SET NULL,
    CONSTRAINT fk_registrations_department
        FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    CONSTRAINT fk_registrations_decided_by
        FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS invitations (
    token_hash   CHAR(64) PRIMARY KEY,
    email        VARCHAR(100) NOT NULL,
    role         VARCHAR(20) NOT NULL,
    faculty_id   INT NULL,
    department_id INT NULL,
    created_by   INT NULL,
    expires_at   DATETIME NOT NULL,
    used_at      DATETIME NULL,
    CONSTRAINT fk_invitations_faculty
        FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE CASCADE,
    CONSTRAINT fk_invitations_department
        FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    CONSTRAINT fk_invitations_created_by
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS courses (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    department_id INT NOT NULL,
    code          VARCHAR(20) NOT NULL UNIQUE,
    name          VARCHAR(100) NOT NULL,
    CONSTRAINT fk_courses_department
        FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS lecturer_courses (
    course_id INT NOT NULL,
    user_id   INT NOT NULL,
    PRIMARY KEY (course_id, user_id),
    CONSTRAINT fk_lecturer_courses_course
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_lecturer_courses_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS course_enrollments (
    student_id INT NOT NULL,
    course_id  INT NOT NULL,
    status     ENUM('enrolled','completed','withdrawn') NOT NULL DEFAULT 'enrolled',
    enrolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (student_id, course_id),
    INDEX idx_course_enrollments_course (course_id),
    CONSTRAINT fk_course_enrollments_student
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_course_enrollments_course
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS identifier_sequences (
    entity      VARCHAR(20) NOT NULL,
    period      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    next_value  BIGINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (entity, period)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activation_tokens (
    token_hash CHAR(64) PRIMARY KEY,
    user_id    INT NOT NULL,
    created_by INT NULL,
    expires_at DATETIME NOT NULL,
    used_at    DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activation_user (user_id),
    CONSTRAINT fk_activation_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_activation_creator
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS student_profiles (
    user_id       INT PRIMARY KEY,
    programme     VARCHAR(120) NOT NULL,
    admission_year SMALLINT UNSIGNED NULL,
    academic_level VARCHAR(40) NULL,
    CONSTRAINT fk_student_profiles_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS lecturer_profiles (
    user_id        INT PRIMARY KEY,
    specialization VARCHAR(120) NULL,
    qualification  VARCHAR(120) NULL,
    CONSTRAINT fk_lecturer_profiles_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS staff_profiles (
    user_id   INT PRIMARY KEY,
    job_title VARCHAR(120) NULL,
    office    VARCHAR(120) NULL,
    CONSTRAINT fk_staff_profiles_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Upgrade older installations without replacing accounts or existing role assignments.
ALTER TABLE users MODIFY user_type ENUM('superadmin','admin','user','lecturer','department_head','dean',
    'registrar','editor','finance','librarian') NOT NULL DEFAULT 'user';
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS university_id VARCHAR(32) NULL,
    MODIFY status ENUM('pending_activation','pending','active','inactive','not_active','rejected','suspended') NOT NULL DEFAULT 'pending_activation';
ALTER TABLE faculties
    ADD COLUMN IF NOT EXISTS code VARCHAR(20) NULL,
    ADD COLUMN IF NOT EXISTS status ENUM('active','inactive') NOT NULL DEFAULT 'active';
ALTER TABLE departments
    ADD COLUMN IF NOT EXISTS code VARCHAR(30) NULL,
    ADD COLUMN IF NOT EXISTS status ENUM('active','inactive') NOT NULL DEFAULT 'active';
UPDATE users u
JOIN registrations r ON r.user_id = u.id
SET u.status = 'pending'
WHERE u.status = 'not_active' AND r.status IN ('pending','info');
UPDATE users u
JOIN registrations r ON r.user_id = u.id
SET u.status = 'rejected'
WHERE u.status = 'not_active' AND r.status = 'rejected';
UPDATE users SET status = 'suspended' WHERE status = 'not_active';
ALTER TABLE users MODIFY status ENUM('pending_activation','pending','active','inactive','rejected','suspended')
    NOT NULL DEFAULT 'pending_activation';

-- Assign opaque, stable identifiers to legacy rows without exposing their internal keys.
UPDATE users u
JOIN (
    SELECT id, CONCAT('CBU-', role_code, '-', YEAR(created_at), '-',
        ROW_NUMBER() OVER (PARTITION BY role_code, YEAR(created_at) ORDER BY created_at, id)) AS generated_id
    FROM (
        SELECT id, created_at,
            CASE user_type
                WHEN 'user' THEN 'STU'
                WHEN 'lecturer' THEN 'LEC'
                WHEN 'department_head' THEN 'DH'
                WHEN 'dean' THEN 'DEAN'
                WHEN 'registrar' THEN 'REG'
                WHEN 'finance' THEN 'FIN'
                WHEN 'librarian' THEN 'LIB'
                WHEN 'editor' THEN 'EDT'
                WHEN 'admin' THEN 'ADM'
                WHEN 'superadmin' THEN 'ADM'
                ELSE 'STF'
            END AS role_code
        FROM users
    ) legacy_users
) identifiers ON identifiers.id = u.id
SET u.university_id = identifiers.generated_id
WHERE u.university_id IS NULL OR u.university_id = '';

UPDATE faculties f
JOIN (
    SELECT id, CONCAT('FAC-', LPAD(ROW_NUMBER() OVER (ORDER BY id), 3, '0')) AS generated_code
    FROM faculties
) identifiers ON identifiers.id = f.id
SET f.code = identifiers.generated_code
WHERE f.code IS NULL OR f.code = '';

UPDATE departments d
JOIN (
    SELECT id, CONCAT('DEP-', LPAD(ROW_NUMBER() OVER (ORDER BY id), 5, '0')) AS generated_code
    FROM departments
) identifiers ON identifiers.id = d.id
SET d.code = identifiers.generated_code
WHERE d.code IS NULL OR d.code = '';

ALTER TABLE users MODIFY university_id VARCHAR(32) NOT NULL;
SET @horizon_sql = IF(
    (SELECT COUNT(*) FROM information_schema.statistics
     WHERE table_schema = DATABASE() AND table_name = 'users' AND index_name = 'uq_users_university_id') = 0,
    'CREATE UNIQUE INDEX uq_users_university_id ON users (university_id)', 'SELECT 1');
PREPARE horizon_stmt FROM @horizon_sql;
EXECUTE horizon_stmt;
DEALLOCATE PREPARE horizon_stmt;
SET @horizon_sql = IF(
    (SELECT COUNT(*) FROM information_schema.statistics
     WHERE table_schema = DATABASE() AND table_name = 'faculties' AND index_name = 'uq_faculties_code') = 0,
    'CREATE UNIQUE INDEX uq_faculties_code ON faculties (code)', 'SELECT 1');
PREPARE horizon_stmt FROM @horizon_sql;
EXECUTE horizon_stmt;
DEALLOCATE PREPARE horizon_stmt;
SET @horizon_sql = IF(
    (SELECT COUNT(*) FROM information_schema.statistics
     WHERE table_schema = DATABASE() AND table_name = 'departments' AND index_name = 'uq_departments_code') = 0,
    'CREATE UNIQUE INDEX uq_departments_code ON departments (code)', 'SELECT 1');
PREPARE horizon_stmt FROM @horizon_sql;
EXECUTE horizon_stmt;
DEALLOCATE PREPARE horizon_stmt;

INSERT INTO identifier_sequences (entity, period, next_value)
SELECT CONCAT('user:', SUBSTRING_INDEX(SUBSTRING_INDEX(university_id, '-', 2), '-', -1)),
       CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(university_id, '-', 3), '-', -1) AS UNSIGNED),
       MAX(CAST(SUBSTRING_INDEX(university_id, '-', -1) AS UNSIGNED)) + 1
FROM users
WHERE university_id LIKE 'HZN-%-%-%' OR university_id LIKE 'CBU-%-%-%'
GROUP BY 1, 2
ON DUPLICATE KEY UPDATE next_value = GREATEST(next_value, VALUES(next_value));
INSERT INTO identifier_sequences (entity, period, next_value)
SELECT 'faculty', 0, MAX(CAST(SUBSTRING_INDEX(code, '-', -1) AS UNSIGNED)) + 1
FROM faculties
WHERE code LIKE 'FAC-%'
HAVING COUNT(*) > 0
ON DUPLICATE KEY UPDATE next_value = GREATEST(next_value, VALUES(next_value));
INSERT INTO identifier_sequences (entity, period, next_value)
SELECT 'department', 0, MAX(CAST(SUBSTRING_INDEX(code, '-', -1) AS UNSIGNED)) + 1
FROM departments
WHERE code LIKE 'DEP-%'
HAVING COUNT(*) > 0
ON DUPLICATE KEY UPDATE next_value = GREATEST(next_value, VALUES(next_value));

INSERT INTO user_scopes (user_id, faculty_id, department_id)
SELECT u.id, COALESCE(d.faculty_id, r.faculty_id), r.department_id
FROM users u
JOIN registrations r ON r.user_id = u.id
LEFT JOIN departments d ON d.id = r.department_id
WHERE u.user_type IN ('user','lecturer','department_head','dean')
  AND (r.faculty_id IS NOT NULL OR r.department_id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM user_scopes s WHERE s.user_id = u.id);

INSERT INTO student_profiles (user_id, programme, admission_year, academic_level)
SELECT u.id, JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.programme')),
       CASE
           WHEN JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.admission_year')) REGEXP '^[0-9]{4}$'
           THEN CAST(JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.admission_year')) AS UNSIGNED)
           ELSE NULL
       END,
       NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.level')), '')
FROM users u
JOIN registrations r ON r.user_id = u.id
WHERE u.user_type = 'user' AND JSON_VALID(r.details)
  AND JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.programme')) IS NOT NULL
  AND JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.programme')) <> ''
  AND JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.programme')) <> 'null'
  AND NOT EXISTS (SELECT 1 FROM student_profiles p WHERE p.user_id = u.id);

INSERT INTO lecturer_profiles (user_id, specialization, qualification)
SELECT u.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.specialization')), ''),
       NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.qualification')), '')
FROM users u
JOIN registrations r ON r.user_id = u.id
WHERE u.user_type = 'lecturer' AND JSON_VALID(r.details)
  AND NOT EXISTS (SELECT 1 FROM lecturer_profiles p WHERE p.user_id = u.id);

INSERT INTO staff_profiles (user_id, job_title, office)
SELECT u.id,
       COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.job_title')), ''),
                NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.employment')), '')),
       NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.details, '$.office')), '')
FROM users u
JOIN registrations r ON r.user_id = u.id
WHERE u.user_type NOT IN ('user','lecturer') AND JSON_VALID(r.details)
  AND NOT EXISTS (SELECT 1 FROM staff_profiles p WHERE p.user_id = u.id);

-- Add Quick Links fields to databases created with the earlier base schema.
ALTER TABLE sidebar_links
    ADD COLUMN IF NOT EXISTS category VARCHAR(20) NOT NULL DEFAULT 'academic',
    ADD COLUMN IF NOT EXISTS description VARCHAR(100) NOT NULL DEFAULT 'Open this resource.',
    ADD COLUMN IF NOT EXISTS is_active VARCHAR(3) NOT NULL DEFAULT 'yes',
    ADD COLUMN IF NOT EXISTS visibility VARCHAR(10) NOT NULL DEFAULT 'everyone';

-- Promote the oldest existing administrator only when no Super Admin exists.
SET @supers = (SELECT COUNT(*) FROM users WHERE user_type = 'superadmin');
UPDATE users SET user_type = 'superadmin'
WHERE user_type = 'admin' AND @supers = 0 ORDER BY id LIMIT 1;

-- Starter content is inserted only when its key/link is not already present.
INSERT IGNORE INTO settings (name, value) VALUES
('site_name', 'Ciribey University'),
('tagline', 'Knowledge for a better future'),
('logo', 'logo.png'),
('footer_text', 'Ciribey University. All rights reserved.'),
('contact_address', 'Sample address: edit in Settings'),
('contact_phone', '+000 000 000'),
('contact_email', 'info@example.edu'),
('office_hours', 'Sample: Saturday to Thursday, 8:00 to 16:00'),
('university_id_format', 'CBU-{prefix}-{year}-{sequence}'),
('university_id_prefix_student', 'STU'),
('university_id_prefix_lecturer', 'LEC'),
('university_id_prefix_department_head', 'DH'),
('university_id_prefix_dean', 'DEAN'),
('university_id_prefix_registrar', 'REG'),
('university_id_prefix_finance', 'FIN'),
('university_id_prefix_librarian', 'LIB'),
('university_id_prefix_editor', 'EDT'),
('university_id_prefix_admin', 'ADM'),
('faculty_code_prefix', 'FAC'),
('department_code_prefix', 'DEP');

UPDATE settings SET value = 'Ciribey University'
WHERE name = 'site_name' AND value = 'Horizon University';
UPDATE settings SET value = 'Ciribey University. All rights reserved.'
WHERE name = 'footer_text' AND value = 'Horizon University. All rights reserved.';
UPDATE settings SET value = 'CBU-{prefix}-{year}-{sequence}'
WHERE name = 'university_id_format' AND value = 'HZN-{prefix}-{year}-{sequence}';

INSERT INTO menu (title, link, position)
SELECT 'Home', 'index.php', 1 WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = 'index.php');
INSERT INTO menu (title, link, position)
SELECT 'About', 'index.php?page=about', 2 WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = 'index.php?page=about');
INSERT INTO menu (title, link, position)
SELECT 'Faculties', 'faculties.php', 3 WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = 'faculties.php');
INSERT INTO menu (title, link, position)
SELECT 'News', 'news.php', 4 WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = 'news.php');
INSERT INTO menu (title, link, position)
SELECT 'Admissions', 'index.php?page=admissions', 5 WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = 'index.php?page=admissions');
INSERT INTO menu (title, link, position)
SELECT 'Contact', 'contact.php', 6 WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = 'contact.php');
INSERT INTO menu (title, link, position)
SELECT 'Quick Links', 'quicklinks.php', 7 WHERE NOT EXISTS (SELECT 1 FROM menu WHERE link = 'quicklinks.php');

INSERT INTO sidebar_links (title, link, position)
SELECT 'Academic Calendar', 'index.php?page=calendar', 1 WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE link = 'index.php?page=calendar');
INSERT INTO sidebar_links (title, link, position)
SELECT 'Library', 'index.php?page=library', 2 WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE link = 'index.php?page=library');
INSERT INTO sidebar_links (title, link, position)
SELECT 'Exam Timetable', 'index.php?page=exams', 3 WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE link = 'index.php?page=exams');

UPDATE sidebar_links SET category = 'services', description = 'Library information for students.'
WHERE link = 'index.php?page=library' AND category = 'academic';

INSERT INTO sidebar_links (title, link, position, category, description, visibility)
SELECT 'About University', 'index.php?page=about', 10, 'university', 'Who we are.', 'everyone'
WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE title = 'About University');
INSERT INTO sidebar_links (title, link, position, category, description, visibility)
SELECT 'Faculties', 'faculties.php', 11, 'university', 'Faculties and departments.', 'everyone'
WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE title = 'Faculties');
INSERT INTO sidebar_links (title, link, position, category, description, visibility)
SELECT 'Admissions', 'index.php?page=admissions', 12, 'university', 'Requirements and how to apply.', 'everyone'
WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE title = 'Admissions');
INSERT INTO sidebar_links (title, link, position, category, description, visibility)
SELECT 'News', 'news.php', 13, 'university', 'News and announcements.', 'everyone'
WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE title = 'News');
INSERT INTO sidebar_links (title, link, position, category, description, visibility)
SELECT 'Contact', 'contact.php', 14, 'university', 'Send us a message.', 'everyone'
WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE title = 'Contact');
INSERT INTO sidebar_links (title, link, position, category, description, visibility)
SELECT 'My profile', 'admin/profile.php', 20, 'services', 'View your account details.', 'logged_in'
WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE title = 'My profile');
INSERT INTO sidebar_links (title, link, position, category, description, visibility)
SELECT 'My dashboard', 'admin/index.php', 21, 'services', 'Your personal dashboard.', 'logged_in'
WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE title = 'My dashboard');
INSERT INTO sidebar_links (title, link, position, category, description, visibility)
SELECT 'Content workspace', 'admin/index.php', 30, 'staff', 'Manage website content.', 'staff'
WHERE NOT EXISTS (SELECT 1 FROM sidebar_links WHERE title = 'Content workspace');

INSERT INTO pages (slug, title, content)
SELECT 'home', 'Welcome', 'Welcome to Ciribey University.'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'home');
INSERT INTO pages (slug, title, content)
SELECT 'about', 'About Us', 'Ciribey University is committed to quality education and research.'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'about');
INSERT INTO pages (slug, title, content)
SELECT 'admissions', 'Admissions', 'Applications are open to secondary school graduates.'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'admissions');
INSERT INTO pages (slug, title, content)
SELECT 'calendar', 'Academic Calendar', 'Semester dates will be published here.'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'calendar');
INSERT INTO pages (slug, title, content)
SELECT 'library', 'Library', 'The library is open to all registered students.'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'library');
INSERT INTO pages (slug, title, content)
SELECT 'exams', 'Exam Timetable', 'The exam timetable will be published here.'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'exams');
INSERT INTO pages (slug, title, content)
SELECT 'why', 'Why choose us', 'Sample content.\n## Practical learning\nProgrammes combine theory with practice.\n## Student support\nStaff guide students through their studies.'
WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = 'why');

UPDATE pages
SET content = 'Sample content: replace with official information.\n## Introduction\nCiribey University offers programmes in computing and economics.\n## Vision\nTo be a trusted centre of learning.\n## Mission\nTo provide quality teaching and research that serves the community.\n## Core values\nIntegrity, respect, excellence and service.'
WHERE slug = 'about' AND content = 'Ciribey University is committed to quality education and research.';
UPDATE pages
SET content = 'Sample content: confirm every detail with the university. Applications are not processed online.\n## Entry requirements\nA secondary school certificate or equivalent.\n## Required documents\nCertificate, identity document and passport photos.\n## How to apply\nContact the admissions office, submit your documents and wait for a reply.\n## Important dates\nDates will be announced in News.\n## Questions\nUse the Contact page to ask about fees and programmes.'
WHERE slug = 'admissions' AND content = 'Applications are open to secondary school graduates.';

INSERT INTO news (title, body)
SELECT 'Registration is open', 'Students can now register for the new semester.'
WHERE NOT EXISTS (SELECT 1 FROM news WHERE title = 'Registration is open');

INSERT INTO faculties (name, description)
SELECT 'Faculty of Computing', 'Programs in computing and technology.'
WHERE NOT EXISTS (SELECT 1 FROM faculties WHERE name = 'Faculty of Computing');
INSERT INTO faculties (name, description)
SELECT 'Faculty of Economics', 'Programs in economics and management.'
WHERE NOT EXISTS (SELECT 1 FROM faculties WHERE name = 'Faculty of Economics');

INSERT INTO departments (faculty_id, name)
SELECT f.id, 'Computer Science' FROM faculties f
WHERE f.name = 'Faculty of Computing'
  AND NOT EXISTS (SELECT 1 FROM departments d WHERE d.faculty_id = f.id AND d.name = 'Computer Science');
INSERT INTO departments (faculty_id, name)
SELECT f.id, 'Information Technology' FROM faculties f
WHERE f.name = 'Faculty of Computing'
  AND NOT EXISTS (SELECT 1 FROM departments d WHERE d.faculty_id = f.id AND d.name = 'Information Technology');
INSERT INTO departments (faculty_id, name)
SELECT f.id, 'Accounting' FROM faculties f
WHERE f.name = 'Faculty of Economics'
  AND NOT EXISTS (SELECT 1 FROM departments d WHERE d.faculty_id = f.id AND d.name = 'Accounting');

-- Seed default permissions only when no permission policy has been configured.
INSERT INTO role_permissions (role, permission)
SELECT defaults.role, defaults.permission
FROM (
    SELECT 'admin' AS role, 'content.manage' AS permission UNION ALL
    SELECT 'admin', 'faculties.manage' UNION ALL
    SELECT 'admin', 'departments.manage' UNION ALL
    SELECT 'admin', 'menus.manage' UNION ALL
    SELECT 'admin', 'settings.manage' UNION ALL
    SELECT 'admin', 'messages.view' UNION ALL
    SELECT 'admin', 'messages.delete' UNION ALL
    SELECT 'admin', 'users.manage' UNION ALL
    SELECT 'admin', 'logs.view' UNION ALL
    SELECT 'editor', 'content.manage' UNION ALL
    SELECT 'editor', 'faculties.manage' UNION ALL
    SELECT 'editor', 'departments.manage' UNION ALL
    SELECT 'editor', 'messages.view'
) AS defaults
WHERE NOT EXISTS (SELECT 1 FROM role_permissions);

-- Assign codes to seeded faculties and departments after starter content is added.
UPDATE faculties f
JOIN (
    SELECT id, CONCAT('FAC-', LPAD(ROW_NUMBER() OVER (ORDER BY id), 3, '0')) AS generated_code
    FROM faculties
) identifiers ON identifiers.id = f.id
SET f.code = identifiers.generated_code
WHERE f.code IS NULL OR f.code = '';
UPDATE departments d
JOIN (
    SELECT id, CONCAT('DEP-', LPAD(ROW_NUMBER() OVER (ORDER BY id), 5, '0')) AS generated_code
    FROM departments
) identifiers ON identifiers.id = d.id
SET d.code = identifiers.generated_code
WHERE d.code IS NULL OR d.code = '';
ALTER TABLE faculties MODIFY code VARCHAR(20) NOT NULL;
ALTER TABLE departments MODIFY code VARCHAR(30) NOT NULL;

INSERT INTO identifier_sequences (entity, period, next_value)
SELECT 'faculty', 0, MAX(CAST(SUBSTRING_INDEX(code, '-', -1) AS UNSIGNED)) + 1
FROM faculties WHERE code LIKE 'FAC-%' HAVING COUNT(*) > 0
ON DUPLICATE KEY UPDATE next_value = GREATEST(next_value, VALUES(next_value));
INSERT INTO identifier_sequences (entity, period, next_value)
SELECT 'department', 0, MAX(CAST(SUBSTRING_INDEX(code, '-', -1) AS UNSIGNED)) + 1
FROM departments WHERE code LIKE 'DEP-%' HAVING COUNT(*) > 0
ON DUPLICATE KEY UPDATE next_value = GREATEST(next_value, VALUES(next_value));
