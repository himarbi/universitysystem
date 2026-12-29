<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/identifiers.php';

if (!in_array($host, ['localhost', '127.0.0.1'], true) || $database !== 'university_portal') {
    fwrite(STDERR, "Refusing to seed anything except the local university_portal database.\n");
    exit(1);
}

$rollback = in_array('--rollback', $argv, true);
$resetCredentials = in_array('--reset-credentials', $argv, true);
$help = in_array('--help', $argv, true);
$validOptions = ['--rollback', '--reset-credentials', '--help'];
foreach (array_slice($argv, 1) as $argument) {
    if (!in_array($argument, $validOptions, true)) {
        fwrite(STDERR, "Unknown option: $argument\n");
        exit(1);
    }
}
if ($rollback && $resetCredentials) {
    fwrite(STDERR, "Choose one option at a time.\n");
    exit(1);
}
if ($help && count($argv) > 2) {
    fwrite(STDERR, "Choose one option at a time.\n");
    exit(1);
}
if ($help) {
    echo "Usage: php tools/seed_sample_data.php [--rollback|--reset-credentials]\n";
    exit(0);
}

function seed_execute($conn, $sql, $types = '', $values = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        $arguments = [$stmt, $types];
        foreach ($values as &$value) {
            $arguments[] = &$value;
        }
        call_user_func_array('mysqli_stmt_bind_param', $arguments);
        unset($value);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

function seed_one($conn, $sql, $types = '', $values = [])
{
    $result = mysqli_stmt_get_result(seed_execute($conn, $sql, $types, $values));
    return mysqli_fetch_assoc($result);
}

function seed_account($key, $first, $last, $sex, $role, $facultyKey = null, $departmentKey = null,
    $programme = null, $level = null, $jobTitle = null, $office = null,
    $specialization = null, $qualification = null)
{
    static $phoneNumber = 0;
    $phoneNumber++;
    return [
        'key' => $key,
        'first_name' => $first,
        'last_name' => $last,
        'sex' => $sex,
        'role' => $role,
        'username' => 'seed.' . $key,
        'email' => 'seed.' . $key . '@ciribey.test',
        'phone' => '+2526112' . str_pad((string)$phoneNumber, 5, '0', STR_PAD_LEFT),
        'faculty_key' => $facultyKey,
        'department_key' => $departmentKey,
        'programme' => $programme,
        'level' => $level,
        'job_title' => $jobTitle,
        'office' => $office,
        'specialization' => $specialization,
        'qualification' => $qualification,
    ];
}

function seed_definitions()
{
    $departments = [
        'nursing' => [
            'faculty' => 'health',
            'name' => 'TEST - CIRIBEY: Department of Nursing',
            'programme' => 'TEST - BSc Nursing',
            'courses' => [
                ['TST-NUR101', 'TEST - Foundations of Nursing'],
                ['TST-NUR201', 'TEST - Community Health Nursing'],
            ],
        ],
        'public_health' => [
            'faculty' => 'health',
            'name' => 'TEST - CIRIBEY: Department of Public Health',
            'programme' => 'TEST - BSc Public Health',
            'courses' => [
                ['TST-PH101', 'TEST - Introduction to Public Health'],
                ['TST-PH201', 'TEST - Epidemiology'],
            ],
        ],
        'business' => [
            'faculty' => 'business',
            'name' => 'TEST - CIRIBEY: Department of Business Administration',
            'programme' => 'TEST - BBA Business Administration',
            'courses' => [
                ['TST-BUS101', 'TEST - Principles of Business'],
                ['TST-BUS201', 'TEST - Business Finance'],
            ],
        ],
        'economics' => [
            'faculty' => 'business',
            'name' => 'TEST - CIRIBEY: Department of Economics',
            'programme' => 'TEST - BSc Economics',
            'courses' => [
                ['TST-ECO101', 'TEST - Principles of Economics'],
                ['TST-ECO201', 'TEST - Development Economics'],
            ],
        ],
    ];
    $faculties = [
        'health' => [
            'name' => 'TEST - CIRIBEY: Faculty of Health Sciences',
            'description' => 'Fictional test-data faculty for development and QA.',
        ],
        'business' => [
            'name' => 'TEST - CIRIBEY: Faculty of Business and Economics',
            'description' => 'Fictional test-data faculty for development and QA.',
        ],
    ];

    $accounts = [];
    $maleStudents = [
        ['Ahmed', 'Abdirahman Ahmed'],
        ['Mohamed', 'Isse Ali'],
        ['Abdi', 'Hassan Nur'],
        ['Yusuf', 'Mohamed Warsame'],
        ['Omar', 'Ali Farah'],
        ['Hassan', 'Abdullahi Osman'],
        ['Ismail', 'Jama Abdi'],
        ['Said', 'Ali Ahmed'],
        ['Farhan', 'Osman Ibrahim'],
        ['Khalid', 'Ahmed Hersi'],
        ['Abdirizak', 'Hassan Mohamud'],
        ['Mohamed', 'Abdi Nur'],
        ['Cabdiraxmaan', 'Ismail Yusuf'],
        ['Liban', 'Abdullahi Ali'],
        ['Mustaf', 'Osman Ahmed'],
        ['Abdinasir', 'Farah Abdi'],
    ];
    $femaleStudents = [
        ['Amina', 'Hassan Ali'],
        ['Fadumo', 'Mohamed Jama'],
        ['Hani', 'Abdirahman Nur'],
        ['Hodan', 'Ismail Ahmed'],
        ['Leyla', 'Yusuf Abdi'],
        ['Maryan', 'Ali Warsame'],
        ['Nasteexo', 'Osman Farah'],
        ['Sahra', 'Abdullahi Mohamud'],
        ['Ifrah', 'Hassan Ibrahim'],
        ['Asha', 'Mohamed Hersi'],
        ['Roda', 'Ahmed Nur'],
        ['Khadra', 'Abdi Ismail'],
        ['Sumaya', 'Jama Farah'],
        ['Nimco', 'Ali Hassan'],
        ['Sagal', 'Yusuf Osman'],
        ['Deqa', 'Mohamud Mohamed'],
    ];
    $departmentKeys = array_keys($departments);
    $studentNumber = 0;
    foreach ([['male', $maleStudents], ['female', $femaleStudents]] as [$sex, $names]) {
        foreach ($names as $index => [$first, $last]) {
            $studentNumber++;
            $departmentKey = $departmentKeys[intdiv($index, 4)];
            $department = $departments[$departmentKey];
            $yearLevel = $index % 4 + 1;
            $account = seed_account(
                'student.' . str_pad((string)$studentNumber, 2, '0', STR_PAD_LEFT),
                $first,
                $last,
                $sex,
                'user',
                $department['faculty'],
                $departmentKey,
                $department['programme'],
                'Year ' . $yearLevel
            );
            $accounts[] = $account;
        }
    }

    $roleAccounts = [
        ['lecturer.nursing', 'Samira', 'Hassan Abdulle', 'female', 'lecturer', 'health', 'nursing', null, null, null, null, 'Nursing', 'Master of Science in Nursing'],
        ['lecturer.public_health', 'Ibrahim', 'Abdi Warsame', 'male', 'lecturer', 'health', 'public_health', null, null, null, null, 'Public Health', 'Master of Public Health'],
        ['lecturer.business', 'Yusuf', 'Mohamed Ahmed', 'male', 'lecturer', 'business', 'business', null, null, null, null, 'Business Administration', 'Master of Business Administration'],
        ['lecturer.economics', 'Fartun', 'Ismail Hassan', 'female', 'lecturer', 'business', 'economics', null, null, null, null, 'Economics', 'Master of Economics'],
        ['head.nursing', 'Ayaan', 'Abdullahi Omar', 'female', 'department_head', 'health', 'nursing', null, null, 'Department Head', 'Nursing'],
        ['head.public_health', 'Abdirahman', 'Hassan Ali', 'male', 'department_head', 'health', 'public_health', null, null, 'Department Head', 'Public Health'],
        ['head.business', 'Muna', 'Yusuf Osman', 'female', 'department_head', 'business', 'business', null, null, 'Department Head', 'Business Administration'],
        ['head.economics', 'Abdullahi', 'Mohamed Farah', 'male', 'department_head', 'business', 'economics', null, null, 'Department Head', 'Economics'],
        ['dean.health', 'Hawa', 'Ahmed Ismail', 'female', 'dean', 'health', null, null, null, 'Dean', 'Faculty of Health Sciences'],
        ['dean.business', 'Abdiqani', 'Jama Hassan', 'male', 'dean', 'business', null, null, null, 'Dean', 'Faculty of Business and Economics'],
        ['registrar', 'Mahad', 'Abdirahman Ali', 'male', 'registrar', null, null, null, null, 'Registrar', 'Central Registry'],
        ['finance', 'Shukri', 'Mohamed Nur', 'female', 'finance', null, null, null, null, 'Finance Officer', 'Finance Office'],
        ['librarian', 'Abdinasir', 'Hassan Yusuf', 'male', 'librarian', null, null, null, null, 'Librarian', 'University Library'],
        ['editor', 'Nimco', 'Abdi Mohamed', 'female', 'editor', null, null, null, null, 'Editor', 'Communications Office'],
        ['admin', 'Farah', 'Ahmed Osman', 'male', 'admin', null, null, null, null, 'Administrator', 'Central Administration'],
        ['superadmin', 'Sahra', 'Ali Abdi', 'female', 'superadmin', null, null, null, null, 'Super Administrator', 'Central Administration'],
    ];
    foreach ($roleAccounts as $roleAccount) {
        $accounts[] = seed_account(...$roleAccount);
    }

    return [$faculties, $departments, $accounts];
}

function seed_expected_org_names($faculties, $departments)
{
    $names = array_column($faculties, 'name');
    foreach ($departments as $department) {
        $names[] = $department['name'];
    }
    return $names;
}

function seed_names_to_ids($conn, $accounts)
{
    $ids = [];
    foreach ($accounts as $account) {
        $row = seed_one($conn, 'SELECT id,email,user_type FROM users WHERE username=?', 's', [$account['username']]);
        if (!$row || $row['email'] !== $account['email'] || $row['user_type'] !== $account['role']) {
            throw new RuntimeException('A seed username is missing or does not match the expected test identity.');
        }
        $ids[$account['username']] = (int)$row['id'];
    }
    return $ids;
}

function seed_check_login_accounts($conn, $accounts, $password)
{
    $roleAccounts = [];
    foreach ($accounts as $account) {
        if (!isset($roleAccounts[$account['role']])) {
            $roleAccounts[$account['role']] = $account;
        }
    }
    $results = [];
    foreach ($roleAccounts as $role => $account) {
        $row = seed_one($conn, 'SELECT password,status FROM users WHERE username=?', 's', [$account['username']]);
        $ok = $row && $row['status'] === 'active' && password_verify($password, $row['password']);
        $results[$role] = ['username' => $account['username'], 'result' => $ok ? 'passed' : 'failed'];
        if (!$ok) {
            throw new RuntimeException('Temporary login credential verification failed for a seeded role.');
        }
    }
    return $results;
}

function seed_create_enrollments_table($conn)
{
    $table = seed_one($conn, 'SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', 's', ['course_enrollments']);
    if (!$table) {
        mysqli_query($conn, "CREATE TABLE course_enrollments (
            student_id INT NOT NULL,
            course_id INT NOT NULL,
            status ENUM('enrolled','completed','withdrawn') NOT NULL DEFAULT 'enrolled',
            enrolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (student_id, course_id),
            INDEX idx_course_enrollments_course (course_id),
            CONSTRAINT fk_course_enrollments_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_course_enrollments_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
    } else {
        if ($table['ENGINE'] !== 'InnoDB') {
            throw new RuntimeException('Existing course_enrollments table must use InnoDB.');
        }
        $columns = [];
        $result = seed_execute($conn, 'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', 's', ['course_enrollments']);
        foreach (mysqli_stmt_get_result($result) as $row) {
            $columns[] = $row['COLUMN_NAME'];
        }
        foreach (['student_id', 'course_id', 'status', 'enrolled_at'] as $required) {
            if (!in_array($required, $columns, true)) {
                throw new RuntimeException('Existing course_enrollments table has an incompatible schema.');
            }
        }
        $keys = seed_execute(
            $conn,
            'SELECT CONSTRAINT_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY CONSTRAINT_NAME,ORDINAL_POSITION',
            's',
            ['course_enrollments']
        );
        $primary = [];
        $foreign = [];
        foreach (mysqli_stmt_get_result($keys) as $row) {
            if ($row['CONSTRAINT_NAME'] === 'PRIMARY') {
                $primary[] = $row['COLUMN_NAME'];
            } elseif ($row['REFERENCED_TABLE_NAME'] !== null) {
                $foreign[$row['COLUMN_NAME']] = [$row['REFERENCED_TABLE_NAME'], $row['REFERENCED_COLUMN_NAME']];
            }
        }
        if ($primary !== ['student_id', 'course_id']
            || ($foreign['student_id'] ?? null) !== ['users', 'id']
            || ($foreign['course_id'] ?? null) !== ['courses', 'id']) {
            throw new RuntimeException('Existing course_enrollments table must have the expected primary key and foreign keys.');
        }
    }
}

function seed_report($conn, $accounts, $loginResults = [])
{
    $usernames = array_column($accounts, 'username');
    $placeholders = implode(',', array_fill(0, count($usernames), '?'));
    $rolesStmt = seed_execute(
        $conn,
        'SELECT user_type,COUNT(*) AS n FROM users WHERE username IN (' . $placeholders . ') GROUP BY user_type ORDER BY user_type',
        str_repeat('s', count($usernames)),
        $usernames
    );
    $roles = [];
    foreach (mysqli_stmt_get_result($rolesStmt) as $row) {
        $roles[$row['user_type']] = (int)$row['n'];
    }
    $sexStmt = seed_execute(
        $conn,
        'SELECT sex,COUNT(*) AS n FROM users WHERE user_type=? AND username IN (' . $placeholders . ') GROUP BY sex ORDER BY sex',
        's' . str_repeat('s', count($usernames)),
        array_merge(['user'], $usernames)
    );
    $sex = [];
    foreach (mysqli_stmt_get_result($sexStmt) as $row) {
        $sex[$row['sex']] = (int)$row['n'];
    }
    $counts = seed_one($conn, "SELECT
        (SELECT COUNT(*) FROM faculties WHERE name LIKE 'TEST - CIRIBEY:%') AS faculties,
        (SELECT COUNT(*) FROM departments WHERE name LIKE 'TEST - CIRIBEY:%') AS departments,
        (SELECT COUNT(*) FROM courses WHERE code LIKE 'TST-%') AS courses,
        (SELECT COUNT(*) FROM course_enrollments e JOIN courses c ON c.id=e.course_id WHERE c.code LIKE 'TST-%') AS enrollments,
        (SELECT COUNT(*) FROM faculties) AS faculties_total,
        (SELECT COUNT(*) FROM departments) AS departments_total,
        (SELECT COUNT(*) FROM courses) AS courses_total,
        (SELECT COUNT(*) FROM course_enrollments) AS enrollments_total");
    $portalRoles = [];
    foreach (mysqli_query($conn, 'SELECT user_type,COUNT(*) AS n FROM users GROUP BY user_type ORDER BY user_type') as $row) {
        $portalRoles[$row['user_type']] = (int)$row['n'];
    }
    return [
        'students_by_gender' => $sex,
        'accounts_by_role' => $roles,
        'portal_accounts_by_role' => $portalRoles,
        'test_faculties' => (int)$counts['faculties'],
        'test_departments' => (int)$counts['departments'],
        'test_courses' => (int)$counts['courses'],
        'test_enrollments' => (int)$counts['enrollments'],
        'portal_faculties_total' => (int)$counts['faculties_total'],
        'portal_departments_total' => (int)$counts['departments_total'],
        'portal_courses_total' => (int)$counts['courses_total'],
        'portal_enrollments_total' => (int)$counts['enrollments_total'],
        'relationships_and_generated_ids_valid' => true,
        'test_login_results' => $loginResults,
    ];
}

function seed_validate($conn, $accounts, $expectedEnrollments)
{
    $ids = seed_names_to_ids($conn, $accounts);
    $usernames = array_keys($ids);
    $placeholders = implode(',', array_fill(0, count($usernames), '?'));
    $identifierFormat = configured_identifier_setting($conn, 'university_id_format');
    $identifierPattern = preg_quote($identifierFormat, '/');
    $identifierPattern = str_replace(
        [preg_quote('{prefix}', '/'), preg_quote('{year}', '/'), preg_quote('{sequence}', '/')],
        ['[A-Z0-9]{2,8}', '[0-9]{4}', '[0-9]+'],
        $identifierPattern
    );
    $checkedIds = [];
    foreach (mysqli_stmt_get_result(seed_execute(
        $conn,
        'SELECT university_id FROM users WHERE username IN (' . $placeholders . ')',
        str_repeat('s', count($usernames)),
        $usernames
    )) as $row) {
        $checkedIds[] = $row['university_id'];
        if (preg_match('/^' . $identifierPattern . '$/D', $row['university_id']) !== 1) {
            throw new RuntimeException('A generated University ID does not match the configured format.');
        }
    }
    if (count($checkedIds) !== count($accounts) || count(array_unique($checkedIds)) !== count($accounts)) {
        throw new RuntimeException('Generated University IDs are missing or duplicated.');
    }
    $codeCheck = seed_one(
        $conn,
        "SELECT
            (SELECT COUNT(*) FROM faculties WHERE name LIKE 'TEST - CIRIBEY:%') AS faculties,
            (SELECT COUNT(DISTINCT code) FROM faculties WHERE name LIKE 'TEST - CIRIBEY:%') AS unique_faculties,
            (SELECT COUNT(*) FROM departments WHERE name LIKE 'TEST - CIRIBEY:%') AS departments,
            (SELECT COUNT(DISTINCT code) FROM departments WHERE name LIKE 'TEST - CIRIBEY:%') AS unique_departments,
            (SELECT COUNT(*) FROM courses WHERE code LIKE 'TST-%') AS courses,
            (SELECT COUNT(DISTINCT code) FROM courses WHERE code LIKE 'TST-%') AS unique_courses"
    );
    $facultyPrefix = preg_quote(configured_identifier_prefix($conn, 'faculty_code_prefix'), '/');
    $departmentPrefix = preg_quote(configured_identifier_prefix($conn, 'department_code_prefix'), '/');
    $facultyCodeRows = mysqli_query($conn, "SELECT code FROM faculties WHERE name LIKE 'TEST - CIRIBEY:%'");
    $departmentCodeRows = mysqli_query($conn, "SELECT code FROM departments WHERE name LIKE 'TEST - CIRIBEY:%'");
    $validFacultyCodes = true;
    foreach ($facultyCodeRows as $row) {
        $validFacultyCodes = $validFacultyCodes && preg_match('/^' . $facultyPrefix . '-[0-9]+$/D', $row['code']) === 1;
    }
    $validDepartmentCodes = true;
    foreach ($departmentCodeRows as $row) {
        $validDepartmentCodes = $validDepartmentCodes && preg_match('/^' . $departmentPrefix . '-[0-9]+$/D', $row['code']) === 1;
    }
    if ((int)$codeCheck['faculties'] !== 2 || (int)$codeCheck['unique_faculties'] !== 2
        || !$validFacultyCodes || (int)$codeCheck['departments'] !== 4
        || (int)$codeCheck['unique_departments'] !== 4 || !$validDepartmentCodes
        || (int)$codeCheck['courses'] !== 8 || (int)$codeCheck['unique_courses'] !== 8) {
        throw new RuntimeException('Faculty, department, or course identifiers are invalid.');
    }
    $genderCheck = seed_one(
        $conn,
        "SELECT SUM(sex='male') AS male,SUM(sex='female') AS female
         FROM users WHERE user_type='user' AND username LIKE 'seed.student.%'"
    );
    if ((int)$genderCheck['male'] !== 16 || (int)$genderCheck['female'] !== 16) {
        throw new RuntimeException('The student seed must contain a balanced 16 male / 16 female sample.');
    }
    $studentCheck = seed_one(
        $conn,
        "SELECT COUNT(*) AS n FROM users u
         JOIN student_profiles p ON p.user_id=u.id
         JOIN user_scopes s ON s.user_id=u.id
         JOIN departments d ON d.id=s.department_id AND d.faculty_id=s.faculty_id
         WHERE u.user_type='user' AND u.username LIKE 'seed.student.%'"
    );
    $studentCount = count(array_filter($accounts, function ($account) { return $account['role'] === 'user'; }));
    if ((int)$studentCheck['n'] !== $studentCount) {
        throw new RuntimeException('Student profile or organizational assignments are invalid.');
    }
    $lecturerCheck = seed_one(
        $conn,
        "SELECT COUNT(*) AS n FROM lecturer_courses lc
         JOIN users u ON u.id=lc.user_id AND u.user_type='lecturer'
         JOIN courses c ON c.id=lc.course_id
         JOIN user_scopes s ON s.user_id=u.id AND s.department_id=c.department_id
         WHERE c.code LIKE 'TST-%'"
    );
    if ((int)$lecturerCheck['n'] !== 8) {
        throw new RuntimeException('Lecturer-to-course assignments are invalid.');
    }
    $enrollmentCheck = seed_one(
        $conn,
        "SELECT COUNT(*) AS n FROM course_enrollments e
         JOIN users u ON u.id=e.student_id AND u.user_type='user'
         JOIN user_scopes s ON s.user_id=u.id
         JOIN courses c ON c.id=e.course_id
         JOIN departments d ON d.id=c.department_id AND d.id=s.department_id
         WHERE c.code LIKE 'TST-%'"
    );
    if ((int)$enrollmentCheck['n'] !== $expectedEnrollments) {
        throw new RuntimeException('Student course enrollments are invalid.');
    }
    $scopeCheck = seed_one(
        $conn,
        "SELECT COUNT(*) AS n FROM users u
         LEFT JOIN user_scopes s ON s.user_id=u.id
         WHERE u.username LIKE 'seed.head.%' AND (s.department_id IS NULL OR s.faculty_id IS NULL)
            OR u.username LIKE 'seed.dean.%' AND (s.faculty_id IS NULL OR s.department_id IS NOT NULL)"
    );
    if ((int)$scopeCheck['n'] !== 0) {
        throw new RuntimeException('Department Head or Dean organizational assignments are invalid.');
    }
    return $ids;
}

function seed_expected_enrollments($accounts, $departments)
{
    $courseCounts = [];
    foreach ($departments as $key => $department) {
        $courseCounts[$key] = count($department['courses']);
    }
    $expected = 0;
    foreach ($accounts as $account) {
        if ($account['role'] === 'user') {
            $expected += $courseCounts[$account['department_key']];
        }
    }
    return $expected;
}

function seed_create($conn, $faculties, $departments, $accounts)
{
    $facultyIds = [];
    foreach ($faculties as $key => $faculty) {
        $code = generate_faculty_code($conn);
        seed_execute($conn, 'INSERT INTO faculties (name,description,code,status) VALUES (?,?,?,?)',
            'ssss', [$faculty['name'], $faculty['description'], $code, 'active']);
        $facultyIds[$key] = mysqli_insert_id($conn);
    }
    $departmentIds = [];
    foreach ($departments as $key => $department) {
        $code = generate_department_code($conn);
        seed_execute($conn, 'INSERT INTO departments (faculty_id,name,code,status) VALUES (?,?,?,?)',
            'isss', [$facultyIds[$department['faculty']], $department['name'], $code, 'active']);
        $departmentIds[$key] = mysqli_insert_id($conn);
    }
    $courseIds = [];
    foreach ($departments as $key => $department) {
        foreach ($department['courses'] as [$code, $name]) {
            seed_execute($conn, 'INSERT INTO courses (department_id,code,name) VALUES (?,?,?)',
                'iss', [$departmentIds[$key], $code, $name]);
            $courseIds[$key][] = mysqli_insert_id($conn);
        }
    }

    $password = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
    $accountIds = [];
    $departmentLecturers = [];
    foreach ($accounts as $account) {
        $universityId = generate_university_id($conn, $account['role']);
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        seed_execute(
            $conn,
            "INSERT INTO users (first_name,last_name,sex,username,password,phone,email,profile_picture,
                university_id,user_type,status)
             VALUES (?,?,?,?,?,?,?,'default.png',?,?,'active')",
            'sssssssss',
            [$account['first_name'], $account['last_name'], $account['sex'], $account['username'],
                $passwordHash, $account['phone'], $account['email'], $universityId, $account['role']]
        );
        $userId = mysqli_insert_id($conn);
        $accountIds[$account['username']] = $userId;

        if ($account['faculty_key'] !== null || $account['department_key'] !== null) {
            $facultyId = $account['faculty_key'] === null ? null : $facultyIds[$account['faculty_key']];
            $departmentId = $account['department_key'] === null ? null : $departmentIds[$account['department_key']];
            seed_execute($conn, 'INSERT INTO user_scopes (user_id,faculty_id,department_id) VALUES (?,?,?)',
                'iii', [$userId, $facultyId, $departmentId]);
        }
        if ($account['role'] === 'user') {
            seed_execute(
                $conn,
                'INSERT INTO student_profiles (user_id,programme,admission_year,academic_level) VALUES (?,?,?,?)',
                'isis',
                [$userId, $account['programme'], (int)date('Y'), $account['level']]
            );
        } elseif ($account['role'] === 'lecturer') {
            seed_execute(
                $conn,
                'INSERT INTO lecturer_profiles (user_id,specialization,qualification) VALUES (?,?,?)',
                'iss',
                [$userId, $account['specialization'], $account['qualification']]
            );
            $departmentLecturers[$account['department_key']] = $userId;
        } else {
            seed_execute(
                $conn,
                'INSERT INTO staff_profiles (user_id,job_title,office) VALUES (?,?,?)',
                'iss',
                [$userId, $account['job_title'], $account['office']]
            );
        }
    }

    foreach ($courseIds as $departmentKey => $departmentCourseIds) {
        foreach ($departmentCourseIds as $courseId) {
            seed_execute($conn, 'INSERT INTO lecturer_courses (course_id,user_id) VALUES (?,?)',
                'ii', [$courseId, $departmentLecturers[$departmentKey]]);
        }
    }
    foreach ($accounts as $account) {
        if ($account['role'] !== 'user') {
            continue;
        }
        foreach ($courseIds[$account['department_key']] as $courseId) {
            seed_execute($conn, 'INSERT INTO course_enrollments (student_id,course_id) VALUES (?,?)',
                'ii', [$accountIds[$account['username']], $courseId]);
        }
    }
    return [$password, $courseIds];
}

function seed_cleanup($conn, $faculties, $departments, $accounts)
{
    $usernames = array_column($accounts, 'username');
    $emails = array_column($accounts, 'email');
    $roles = [];
    foreach ($accounts as $account) {
        $roles[$account['username']] = ['email' => $account['email'], 'role' => $account['role']];
    }
    $placeholders = implode(',', array_fill(0, count($usernames), '?'));
    $rows = seed_execute(
        $conn,
        'SELECT id,username,email,user_type FROM users WHERE username IN (' . $placeholders . ')
            OR email IN (' . implode(',', array_fill(0, count($emails), '?')) . ')',
        str_repeat('s', count($usernames) + count($emails)),
        array_merge($usernames, $emails)
    );
    $ids = [];
    foreach (mysqli_stmt_get_result($rows) as $row) {
        $expected = $roles[$row['username']] ?? null;
        if (!$expected || $row['email'] !== $expected['email'] || $row['user_type'] !== $expected['role']) {
            throw new RuntimeException('Cleanup stopped: a seed identity no longer matches its test marker.');
        }
        $ids[] = (int)$row['id'];
    }

    $facultyNames = array_column($faculties, 'name');
    $departmentNames = array_column($departments, 'name');
    $courseCodes = [];
    foreach ($departments as $department) {
        foreach ($department['courses'] as [$code]) {
            $courseCodes[] = $code;
        }
    }
    $orgExists = seed_one($conn,
        "SELECT (SELECT COUNT(*) FROM faculties WHERE name LIKE 'TEST - CIRIBEY:%')
          + (SELECT COUNT(*) FROM departments WHERE name LIKE 'TEST - CIRIBEY:%')
          + (SELECT COUNT(*) FROM courses WHERE code LIKE 'TST-%') AS n");
    if (!$ids && (int)$orgExists['n'] > 0) {
        throw new RuntimeException('Cleanup stopped: marked organizational records exist without matching seed accounts.');
    }

    if ($ids) {
        $facultyRows = seed_execute(
            $conn,
            'SELECT id,name FROM faculties WHERE name IN (' . implode(',', array_fill(0, count($facultyNames), '?')) . ')',
            str_repeat('s', count($facultyNames)),
            $facultyNames
        );
        $facultyIds = [];
        foreach (mysqli_stmt_get_result($facultyRows) as $row) {
            $facultyIds[] = (int)$row['id'];
        }
        $departmentRows = seed_execute(
            $conn,
            'SELECT id,faculty_id FROM departments WHERE name IN (' . implode(',', array_fill(0, count($departmentNames), '?')) . ')',
            str_repeat('s', count($departmentNames)),
            $departmentNames
        );
        $departmentIds = [];
        $departmentIdsByFaculty = [];
        foreach (mysqli_stmt_get_result($departmentRows) as $row) {
            $departmentIds[] = (int)$row['id'];
            $departmentIdsByFaculty[(int)$row['faculty_id']][] = (int)$row['id'];
        }
        if (count($facultyIds) !== count($facultyNames) || count($departmentIds) !== count($departmentNames)) {
            throw new RuntimeException('Cleanup stopped: some marked organizational records are missing.');
        }
        $testDeptCount = intdiv(count($departments), count($faculties));
        foreach ($facultyIds as $facultyId) {
            if (count($departmentIdsByFaculty[$facultyId] ?? []) !== $testDeptCount) {
                throw new RuntimeException('Cleanup stopped: a test faculty now contains unexpected departments.');
            }
        }
        $nonSeedCourses = seed_one(
            $conn,
            'SELECT COUNT(*) AS n FROM courses WHERE department_id IN (' . implode(',', array_fill(0, count($departmentIds), '?')) . ')
                AND code NOT IN (' . implode(',', array_fill(0, count($courseCodes), '?')) . ')',
            str_repeat('i', count($departmentIds)) . str_repeat('s', count($courseCodes)),
            array_merge($departmentIds, $courseCodes)
        );
        $invitationRefs = seed_one(
            $conn,
            'SELECT COUNT(*) AS n FROM invitations
             WHERE faculty_id IN (' . implode(',', array_fill(0, count($facultyIds), '?')) . ')
                OR department_id IN (' . implode(',', array_fill(0, count($departmentIds), '?')) . ')',
            str_repeat('i', count($facultyIds) + count($departmentIds)),
            array_merge($facultyIds, $departmentIds)
        );
        if ((int)$nonSeedCourses['n'] !== 0 || (int)$invitationRefs['n'] !== 0) {
            throw new RuntimeException('Cleanup stopped: other records depend on the marked test organization.');
        }
        $idMarks = implode(',', array_fill(0, count($ids), '?'));
        $nonSeedScope = seed_one(
            $conn,
            'SELECT COUNT(*) AS n FROM user_scopes s JOIN users u ON u.id=s.user_id
             WHERE (s.faculty_id IN (SELECT id FROM faculties WHERE name IN (' . implode(',', array_fill(0, count($facultyNames), '?')) . '))
                OR s.department_id IN (SELECT id FROM departments WHERE name IN (' . implode(',', array_fill(0, count($departmentNames), '?')) . ')))
                AND u.id NOT IN (' . $idMarks . ')',
            str_repeat('s', count($facultyNames) + count($departmentNames)) . str_repeat('i', count($ids)),
            array_merge($facultyNames, $departmentNames, $ids)
        );
        $nonSeedRegistrations = seed_one(
            $conn,
            'SELECT COUNT(*) AS n FROM registrations r
             WHERE (r.faculty_id IN (SELECT id FROM faculties WHERE name IN (' . implode(',', array_fill(0, count($facultyNames), '?')) . '))
                OR r.department_id IN (SELECT id FROM departments WHERE name IN (' . implode(',', array_fill(0, count($departmentNames), '?')) . ')))
                AND r.user_id NOT IN (' . $idMarks . ')',
            str_repeat('s', count($facultyNames) + count($departmentNames)) . str_repeat('i', count($ids)),
            array_merge($facultyNames, $departmentNames, $ids)
        );
        $seedUserReferences = seed_one(
            $conn,
            'SELECT
                (SELECT COUNT(*) FROM registrations WHERE decided_by IN (' . $idMarks . ') AND user_id NOT IN (' . $idMarks . ')) +
                (SELECT COUNT(*) FROM invitations WHERE created_by IN (' . $idMarks . ')) +
                (SELECT COUNT(*) FROM activation_tokens WHERE created_by IN (' . $idMarks . ') AND user_id NOT IN (' . $idMarks . ')) AS n',
            str_repeat('i', count($ids) * 5),
            array_merge($ids, $ids, $ids, $ids, $ids)
        );
        $nonSeedCourseUsers = seed_one(
            $conn,
            'SELECT COUNT(*) AS n FROM lecturer_courses lc JOIN courses c ON c.id=lc.course_id
             WHERE c.code IN (' . implode(',', array_fill(0, count($courseCodes), '?')) . ')
                AND lc.user_id NOT IN (' . $idMarks . ')',
            str_repeat('s', count($courseCodes)) . str_repeat('i', count($ids)),
            array_merge($courseCodes, $ids)
        );
        $nonSeedEnrollmentUsers = seed_one(
            $conn,
            'SELECT COUNT(*) AS n FROM course_enrollments e JOIN courses c ON c.id=e.course_id
             WHERE c.code IN (' . implode(',', array_fill(0, count($courseCodes), '?')) . ')
                AND e.student_id NOT IN (' . $idMarks . ')',
            str_repeat('s', count($courseCodes)) . str_repeat('i', count($ids)),
            array_merge($courseCodes, $ids)
        );
        foreach ([$nonSeedScope, $nonSeedRegistrations, $seedUserReferences, $nonSeedCourseUsers, $nonSeedEnrollmentUsers] as $dependency) {
            if ((int)$dependency['n'] !== 0) {
                throw new RuntimeException('Cleanup stopped: a non-test account depends on the marked test records.');
            }
        }
        seed_execute($conn, 'DELETE FROM activity_log WHERE user_id IN (' . $idMarks . ')',
            str_repeat('i', count($ids)), $ids);
        seed_execute($conn, 'DELETE FROM users WHERE id IN (' . $idMarks . ')',
            str_repeat('i', count($ids)), $ids);
    }
    seed_execute($conn, 'DELETE FROM courses WHERE code IN (' . implode(',', array_fill(0, count($courseCodes), '?')) . ')',
        str_repeat('s', count($courseCodes)), $courseCodes);
    seed_execute($conn, 'DELETE FROM departments WHERE name IN (' . implode(',', array_fill(0, count($departmentNames), '?')) . ')',
        str_repeat('s', count($departmentNames)), $departmentNames);
    seed_execute($conn, 'DELETE FROM faculties WHERE name IN (' . implode(',', array_fill(0, count($facultyNames), '?')) . ')',
        str_repeat('s', count($facultyNames)), $facultyNames);
}

$transactionOpen = false;
try {
    [$faculties, $departments, $accounts] = seed_definitions();
    if (!$rollback && !$resetCredentials) {
        seed_create_enrollments_table($conn);
    }
    mysqli_begin_transaction($conn);
    $transactionOpen = true;

    if ($rollback) {
        seed_cleanup($conn, $faculties, $departments, $accounts);
        mysqli_commit($conn);
        $transactionOpen = false;
        echo "Test sample data removed. Identifier counters were left advanced to prevent ID reuse.\n";
        exit(0);
    }

    $usernames = array_column($accounts, 'username');
    $existingCount = seed_one(
        $conn,
        'SELECT COUNT(*) AS n FROM users WHERE username IN (' . implode(',', array_fill(0, count($usernames), '?')) . ')',
        str_repeat('s', count($usernames)),
        $usernames
    );
    if ((int)$existingCount['n'] > 0) {
        if ((int)$existingCount['n'] !== count($accounts)) {
            throw new RuntimeException('Partial sample accounts found. Run --rollback before reseeding.');
        }
        seed_names_to_ids($conn, $accounts);
        seed_validate($conn, $accounts, seed_expected_enrollments($accounts, $departments));
        if ($resetCredentials) {
            $password = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
            foreach ($accounts as $account) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                seed_execute($conn, 'UPDATE users SET password=? WHERE username=?',
                    'ss', [$hash, $account['username']]);
            }
            $loginResults = seed_check_login_accounts($conn, $accounts, $password);
            $report = seed_report($conn, $accounts, $loginResults);
            mysqli_commit($conn);
            $transactionOpen = false;
            echo json_encode(['report' => $report, 'temporary_password' => $password], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
            exit(0);
        }
        $report = seed_report($conn, $accounts, ['status' => 'Not rechecked; use --reset-credentials to issue a fresh temporary password and test login.']);
        mysqli_commit($conn);
        $transactionOpen = false;
        echo json_encode(['report' => $report, 'credentials' => 'Not reissued. Use --reset-credentials to rotate and display a new temporary password.'], JSON_PRETTY_PRINT), PHP_EOL;
        exit(0);
    }
    if ($resetCredentials) {
        throw new RuntimeException('No complete sample dataset exists to reset.');
    }

    foreach ($accounts as $account) {
        $collision = seed_one($conn, 'SELECT COUNT(*) AS n FROM users WHERE username=? OR email=?',
            'ss', [$account['username'], $account['email']]);
        if ((int)$collision['n'] !== 0) {
            throw new RuntimeException('A test username or email is already owned by another account. No existing records were changed.');
        }
    }
    foreach (seed_expected_org_names($faculties, $departments) as $name) {
        $collision = seed_one($conn,
            'SELECT (SELECT COUNT(*) FROM faculties WHERE name=?)+(SELECT COUNT(*) FROM departments WHERE name=?) AS n',
            'ss', [$name, $name]);
        if ((int)$collision['n'] !== 0) {
            throw new RuntimeException('A marked test faculty or department already exists. No existing records were changed.');
        }
    }
    foreach ($departments as $department) {
        foreach ($department['courses'] as [$code]) {
            $collision = seed_one($conn, 'SELECT COUNT(*) AS n FROM courses WHERE code=?', 's', [$code]);
            if ((int)$collision['n'] !== 0) {
                throw new RuntimeException('A marked test course code already exists. No existing records were changed.');
            }
        }
    }

    [$password, $courseIds] = seed_create($conn, $faculties, $departments, $accounts);
    $expectedEnrollments = seed_expected_enrollments($accounts, $departments);
    seed_validate($conn, $accounts, $expectedEnrollments);
    $loginResults = seed_check_login_accounts($conn, $accounts, $password);
    $report = seed_report($conn, $accounts, $loginResults);
    mysqli_commit($conn);
    $transactionOpen = false;
    echo json_encode([
        'report' => $report,
        'test_login_accounts' => array_map(function ($account) {
            return ['role' => $account['role'], 'username' => $account['username']];
        }, array_values(array_reduce($accounts, function ($result, $account) {
            if (!isset($result[$account['role']])) {
                $result[$account['role']] = $account;
            }
            return $result;
        }, []))),
        'temporary_password' => $password,
        'credential_note' => 'Local test accounts only. Passwords are stored as password_hash() values; rotate or roll back after testing.',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
} catch (Throwable $exception) {
    if ($transactionOpen) {
        mysqli_rollback($conn);
    }
    fwrite(STDERR, 'Sample data operation failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
