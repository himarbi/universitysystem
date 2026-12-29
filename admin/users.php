<?php
ob_start();
require_once __DIR__ . '/top.php';
require_once __DIR__ . '/../includes/identifiers.php';

$isAdmin = is_admin($user);
$canManageUsers = $isAdmin && can($conn, $user, 'users.manage');
$id = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0;
$viewId = filter_input(INPUT_GET, 'view', FILTER_VALIDATE_INT) ?: 0;
$creating = isset($_GET['create']);
$self = $id > 0 && $id === (int)$user['id'];
$errors = [];
$activationUrl = '';
$savedId = 0;
$roleOptions = assignable_roles($user);
unset($roleOptions['superadmin']);
$statusOptions = [
    'active' => 'Active',
    'inactive' => 'Inactive',
    'suspended' => 'Suspended',
    'pending' => 'Pending (legacy)',
    'rejected' => 'Rejected (legacy)',
];
$data = [
    'first_name' => '', 'last_name' => '', 'sex' => 'male', 'username' => '',
    'phone' => '', 'email' => '', 'user_type' => 'user', 'status' => 'pending_activation',
    'profile_picture' => 'default.png', 'faculty_id' => '', 'department_id' => '',
    'programme' => '', 'admission_year' => '', 'academic_level' => '',
    'specialization' => '', 'qualification' => '', 'job_title' => '', 'office' => '',
];

function account_load_user($conn, $id) {
    $stmt = mysqli_prepare($conn, "SELECT u.*, s.faculty_id, s.department_id,
        sp.programme, sp.admission_year, sp.academic_level,
        lp.specialization, lp.qualification, st.job_title, st.office,
        f.name AS faculty_name, d.name AS department_name
        FROM users u
        LEFT JOIN user_scopes s ON s.user_id = u.id
        LEFT JOIN student_profiles sp ON sp.user_id = u.id
        LEFT JOIN lecturer_profiles lp ON lp.user_id = u.id
        LEFT JOIN staff_profiles st ON st.user_id = u.id
        LEFT JOIN faculties f ON f.id = s.faculty_id
        LEFT JOIN departments d ON d.id = s.department_id
        WHERE u.id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

function account_issue_activation($conn, $userId, $creatorId) {
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $stmt = mysqli_prepare($conn, "UPDATE activation_tokens SET used_at = NOW()
        WHERE user_id = ? AND used_at IS NULL");
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $stmt = mysqli_prepare($conn, "INSERT INTO activation_tokens
        (token_hash, user_id, created_by, expires_at) VALUES (?, ?, ?, NOW() + INTERVAL 48 HOUR)");
    mysqli_stmt_bind_param($stmt, 'sii', $hash, $userId, $creatorId);
    mysqli_stmt_execute($stmt);
    return $token;
}

function account_bind_dynamic($stmt, $types, $values) {
    if ($types === '') {
        return;
    }
    $args = [$stmt, $types];
    foreach ($values as &$value) {
        $args[] = &$value;
    }
    call_user_func_array('mysqli_stmt_bind_param', $args);
    unset($value);
}

function account_user_rows($conn, $filters) {
    $where = [];
    $types = '';
    $values = [];
    if ($filters['q'] !== '') {
        $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ?
            OR u.email LIKE ? OR u.university_id LIKE ?)";
        $like = '%' . $filters['q'] . '%';
        $types .= 'sssss';
        array_push($values, $like, $like, $like, $like, $like);
    }
    foreach (['role' => 'u.user_type', 'status' => 'u.status',
              'faculty' => 's.faculty_id', 'department' => 's.department_id'] as $key => $column) {
        if ($filters[$key] !== '') {
            $where[] = "$column = ?";
            $types .= in_array($key, ['faculty', 'department'], true) ? 'i' : 's';
            $values[] = $filters[$key];
        }
    }
    if (!empty($filters['exclude_admins'])) {
        $where[] = "(u.user_type NOT IN ('superadmin', 'admin') OR u.id = ?)";
        $types .= 'i';
        $values[] = (int)$filters['exclude_admins'];
    }
    $sql = "SELECT u.id, u.university_id, u.first_name, u.last_name, u.username, u.email,
        u.sex, u.profile_picture, u.user_type, u.status, u.created_at, f.name AS faculty, d.name AS department
        FROM users u LEFT JOIN user_scopes s ON s.user_id = u.id
        LEFT JOIN faculties f ON f.id = s.faculty_id
        LEFT JOIN departments d ON d.id = s.department_id";
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY u.created_at DESC, u.id DESC';
    $stmt = mysqli_prepare($conn, $sql);
    account_bind_dynamic($stmt, $types, $values);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

if (($creating || $viewId > 0) && !$canManageUsers) {
    deny($conn, $user);
}
if (!$canManageUsers && !$self) {
    $id = (int)$user['id'];
    $self = true;
    $creating = false;
}

$record = $id ? account_load_user($conn, $id) : null;
if ($id && !$record) {
    http_response_code(404);
    exit('<p class="error">Account not found.</p></main></body></html>');
}
if ($record && !$self && (!$canManageUsers || !can_manage_user($user, $record))) {
    deny($conn, $user);
}
if ($record) {
    $data = array_merge($data, $record);
    $data['faculty_id'] = $record['faculty_id'] ?? '';
    $data['department_id'] = $record['department_id'] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_token()) {
        $errors[] = 'The form expired. Please try again.';
    } elseif (($_POST['action'] ?? '') === 'reset_access') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $target = account_load_user($conn, $targetId);
        if (!$canManageUsers || !$target || !can_manage_user($user, $target)) {
            deny($conn, $user);
        }
        try {
            mysqli_begin_transaction($conn);
            $randomPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, status = 'pending_activation' WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $randomPassword, $targetId);
            mysqli_stmt_execute($stmt);
            $token = account_issue_activation($conn, $targetId, (int)$user['id']);
            mysqli_commit($conn);
            log_activity($conn, $user['id'], 'Reset access for ' . $target['university_id']);
            $activationUrl = '../activate.php?token=' . rawurlencode($token);
            $savedId = $targetId;
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($conn);
            $errors[] = 'Could not issue a new activation link.';
        }
    } else {
        $isCreate = !$id;
        if ($isCreate && !$canManageUsers) {
            deny($conn, $user);
        }
        if (!$isCreate && !$record) {
            deny($conn, $user);
        }
        foreach (['first_name', 'last_name', 'sex', 'username', 'phone', 'email'] as $field) {
            $data[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
        }
        if ($isCreate || ($canManageUsers && !$self)) {
            foreach (['faculty_id', 'department_id', 'programme', 'admission_year', 'academic_level',
                      'specialization', 'qualification', 'job_title', 'office'] as $field) {
                $data[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
            }
        }
        if ($isCreate || ($canManageUsers && !$self)) {
            $data['user_type'] = is_string($_POST['user_type'] ?? null) ? $_POST['user_type'] : '';
        }
        if ($canManageUsers && !$self && !$isCreate) {
            $data['status'] = is_string($_POST['status'] ?? null) ? $_POST['status'] : $record['status'];
        }

        if (!preg_match("/^[\p{L} '\-]{2,50}$/u", $data['first_name'])
            || !preg_match("/^[\p{L} '\-]{2,50}$/u", $data['last_name'])) {
            $errors[] = 'Names must be 2 to 50 letters.';
        }
        if (!in_array($data['sex'], ['male', 'female'], true)) { $errors[] = 'Choose a valid sex.'; }
        if (!preg_match('/^\w{4,30}$/', $data['username'])) { $errors[] = 'Username must be 4 to 30 letters, numbers or underscores.'; }
        if (!preg_match('/^\+?[0-9 ]{7,20}$/', $data['phone'])) { $errors[] = 'Enter a valid phone number.'; }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) { $errors[] = 'Enter a valid email address.'; }
        if (($isCreate || ($canManageUsers && !$self)) && !isset($roleOptions[$data['user_type']])) {
            $errors[] = 'Choose a role you are authorized to assign.';
        }
        if ($canManageUsers && !$self && !$isCreate && !isset($statusOptions[$data['status']])
            && !($record['status'] === 'pending_activation' && $data['status'] === 'pending_activation')) {
            $errors[] = 'Choose a valid account status.';
        }
        if ($data['programme'] !== '' && strlen($data['programme']) > 120) { $errors[] = 'Programme name is too long.'; }
        if ($data['admission_year'] !== '' && (!ctype_digit($data['admission_year'])
            || (int)$data['admission_year'] < 1900 || (int)$data['admission_year'] > (int)date('Y') + 10)) {
            $errors[] = 'Enter a valid admission year.';
        }

        $facultyId = (int)$data['faculty_id'];
        $departmentId = (int)$data['department_id'];
        $assignedFacultyId = null;
        $assignedDepartmentId = null;
        if (in_array($data['user_type'], ['user', 'lecturer', 'department_head'], true) && $departmentId === 0) {
            $errors[] = 'Choose an active department for this role.';
        }
        if ($data['user_type'] === 'dean' && $facultyId === 0) {
            $errors[] = 'Choose an active faculty for a Dean.';
        }
        if ($departmentId > 0) {
            $stmt = mysqli_prepare($conn, "SELECT d.faculty_id FROM departments d
                JOIN faculties f ON f.id = d.faculty_id
                WHERE d.id = ? AND d.status = 'active' AND f.status = 'active'");
            mysqli_stmt_bind_param($stmt, 'i', $departmentId);
            mysqli_stmt_execute($stmt);
            $department = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            if (!$department || ($facultyId > 0 && $facultyId !== (int)$department['faculty_id'])) {
                $errors[] = 'The selected department is not active or does not belong to the selected faculty.';
            } else {
                $assignedFacultyId = (int)$department['faculty_id'];
                $assignedDepartmentId = $departmentId;
            }
        } elseif ($facultyId > 0) {
            $stmt = mysqli_prepare($conn, "SELECT id FROM faculties WHERE id = ? AND status = 'active'");
            mysqli_stmt_bind_param($stmt, 'i', $facultyId);
            mysqli_stmt_execute($stmt);
            if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
                $errors[] = 'Choose an active faculty.';
            } else {
                $assignedFacultyId = $facultyId;
            }
        }
        if ($data['user_type'] === 'dean') {
            $assignedDepartmentId = null;
        } elseif ($data['user_type'] === 'department_head' && $assignedDepartmentId === null) {
            $errors[] = 'A Department Head must be assigned to a department.';
        }
        if ($data['user_type'] === 'user' && $data['programme'] === '') {
            $errors[] = 'Enter the student programme.';
        }
        if ($data['user_type'] === 'lecturer' && $data['specialization'] === '') {
            $errors[] = 'Enter the lecturer specialization.';
        }

        $oldPicture = $record['profile_picture'] ?? 'default.png';
        $picture = $oldPicture;
        $file = $_FILES['profile_picture'] ?? null;
        if (!$errors && $file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $mimeTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
            $mime = $file['error'] === UPLOAD_ERR_OK ? mime_content_type($file['tmp_name']) : '';
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['jpg', 'jpeg', 'png'], true) || !isset($mimeTypes[$mime])
                || $file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Picture must be a JPG or PNG under 2 MB.';
            } else {
                $picture = bin2hex(random_bytes(8)) . '.' . $mimeTypes[$mime];
                if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $picture)) {
                    $errors[] = 'The picture could not be saved.';
                    $picture = $oldPicture;
                }
            }
        }

        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (!$isCreate && $self && $password !== '') {
            if (strlen($password) < 8 || strlen($password) > 72) {
                $errors[] = 'Password must be 8 to 72 characters.';
            } elseif (!password_verify($_POST['current_password'] ?? '', $record['password'])) {
                $errors[] = 'Your current password is incorrect.';
            }
        }

        if (!$errors) {
            try {
                mysqli_begin_transaction($conn);
                if ($isCreate) {
                    $universityId = generate_university_id($conn, $data['user_type']);
                    $unusablePassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, "INSERT INTO users
                        (first_name, last_name, sex, username, password, phone, email, profile_picture,
                         university_id, user_type, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_activation')");
                    mysqli_stmt_bind_param($stmt, 'ssssssssss', $data['first_name'], $data['last_name'],
                        $data['sex'], $data['username'], $unusablePassword, $data['phone'], $data['email'],
                        $picture, $universityId, $data['user_type']);
                    mysqli_stmt_execute($stmt);
                    $id = mysqli_insert_id($conn);
                    $token = account_issue_activation($conn, $id, (int)$user['id']);
                    $activationUrl = '../activate.php?token=' . rawurlencode($token);
                    $savedId = $id;
                } else {
                    $newStatus = $canManageUsers && !$self ? $data['status'] : $record['status'];
                    if ($self && $password !== '') {
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = mysqli_prepare($conn, "UPDATE users SET first_name = ?, last_name = ?,
                            sex = ?, username = ?, phone = ?, email = ?, profile_picture = ?, password = ?
                            WHERE id = ?");
                        mysqli_stmt_bind_param($stmt, 'ssssssssi', $data['first_name'], $data['last_name'],
                            $data['sex'], $data['username'], $data['phone'], $data['email'], $picture,
                            $passwordHash, $id);
                    } else {
                        $newRole = $canManageUsers && !$self ? $data['user_type'] : $record['user_type'];
                        $stmt = mysqli_prepare($conn, "UPDATE users SET first_name = ?, last_name = ?,
                            sex = ?, username = ?, phone = ?, email = ?, profile_picture = ?,
                            user_type = ?, status = ? WHERE id = ?");
                        mysqli_stmt_bind_param($stmt, 'sssssssssi', $data['first_name'], $data['last_name'],
                            $data['sex'], $data['username'], $data['phone'], $data['email'], $picture,
                            $newRole, $newStatus, $id);
                        $data['user_type'] = $newRole;
                    }
                    mysqli_stmt_execute($stmt);
                    $savedId = $id;
                }

                if ($assignedFacultyId !== null || $assignedDepartmentId !== null) {
                    $stmt = mysqli_prepare($conn, "INSERT INTO user_scopes (user_id, faculty_id, department_id)
                        VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE faculty_id = VALUES(faculty_id),
                        department_id = VALUES(department_id)");
                    mysqli_stmt_bind_param($stmt, 'iii', $id, $assignedFacultyId, $assignedDepartmentId);
                    mysqli_stmt_execute($stmt);
                } else {
                    $stmt = mysqli_prepare($conn, "DELETE FROM user_scopes WHERE user_id = ?");
                    mysqli_stmt_bind_param($stmt, 'i', $id);
                    mysqli_stmt_execute($stmt);
                }

                if ($data['user_type'] === 'user') {
                    $admissionYear = $data['admission_year'] === '' ? null : (int)$data['admission_year'];
                    $stmt = mysqli_prepare($conn, "INSERT INTO student_profiles
                        (user_id, programme, admission_year, academic_level) VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE programme = VALUES(programme),
                        admission_year = VALUES(admission_year), academic_level = VALUES(academic_level)");
                    mysqli_stmt_bind_param($stmt, 'isis', $id, $data['programme'], $admissionYear, $data['academic_level']);
                    mysqli_stmt_execute($stmt);
                } elseif ($data['user_type'] === 'lecturer') {
                    $stmt = mysqli_prepare($conn, "INSERT INTO lecturer_profiles
                        (user_id, specialization, qualification) VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE specialization = VALUES(specialization),
                        qualification = VALUES(qualification)");
                    mysqli_stmt_bind_param($stmt, 'iss', $id, $data['specialization'], $data['qualification']);
                    mysqli_stmt_execute($stmt);
                } else {
                    $stmt = mysqli_prepare($conn, "INSERT INTO staff_profiles (user_id, job_title, office)
                        VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE job_title = VALUES(job_title), office = VALUES(office)");
                    mysqli_stmt_bind_param($stmt, 'iss', $id, $data['job_title'], $data['office']);
                    mysqli_stmt_execute($stmt);
                }
                mysqli_commit($conn);
                if ($picture !== $oldPicture && $oldPicture !== 'default.png') {
                    $oldPath = __DIR__ . '/../uploads/' . basename($oldPicture);
                    if (is_file($oldPath)) { unlink($oldPath); }
                }
                log_activity($conn, $user['id'], ($isCreate ? 'Created account ' . $universityId : 'Updated account ' . $record['university_id']));
                if ($isCreate) {
                    $data['university_id'] = $universityId;
                }
                if (!$activationUrl) {
                    header('Location: users.php?edit=' . $id . '&saved=1');
                    exit;
                }
            } catch (mysqli_sql_exception $e) {
                mysqli_rollback($conn);
                if ($picture !== $oldPicture) {
                    $newPath = __DIR__ . '/../uploads/' . basename($picture);
                    if (is_file($newPath)) { unlink($newPath); }
                }
                $errors[] = 'Could not save this account. Check that the username and email are unique.';
            } catch (RuntimeException | InvalidArgumentException $e) {
                mysqli_rollback($conn);
                if ($picture !== $oldPicture) {
                    $newPath = __DIR__ . '/../uploads/' . basename($picture);
                    if (is_file($newPath)) { unlink($newPath); }
                }
                $errors[] = 'Could not generate the University ID. Check the identifier settings.';
            }
        }
    }
}

if ($savedId && $activationUrl) {
    if ($creating) {
        $id = $savedId;
        $creating = false;
    }
    $record = account_load_user($conn, $savedId);
    if ($record) {
        $data = array_merge($data, $record);
        $data['faculty_id'] = $record['faculty_id'] ?? '';
        $data['department_id'] = $record['department_id'] ?? '';
        $self = $savedId === (int)$user['id'];
    }
}

$filters = [
    'q' => is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '',
    'role' => is_string($_GET['role'] ?? null) ? $_GET['role'] : '',
    'status' => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
    'faculty' => is_string($_GET['faculty'] ?? null) ? $_GET['faculty'] : '',
    'department' => is_string($_GET['department'] ?? null) ? $_GET['department'] : '',
];
$faculties = mysqli_fetch_all(mysqli_query($conn, "SELECT id, name, code FROM faculties WHERE status = 'active' ORDER BY name"), MYSQLI_ASSOC);
$departments = mysqli_fetch_all(mysqli_query($conn, "SELECT id, name, code, faculty_id FROM departments WHERE status = 'active' ORDER BY name"), MYSQLI_ASSOC);

if ($viewId > 0) {
    $view = account_load_user($conn, $viewId);
    if (!$view || !$canManageUsers
        || ((int)$view['id'] !== (int)$user['id'] && !can_manage_user($user, $view))) { deny($conn, $user); }
}

if (isset($_GET['export']) && $canManageUsers) {
    $exportFilters = $filters;
    if ($user['user_type'] === 'admin') { $exportFilters['exclude_admins'] = (int)$user['id']; }
    $result = account_user_rows($conn, $exportFilters);
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="university-users.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['University ID', 'First name', 'Last name', 'Username', 'Email', 'Role', 'Faculty', 'Department', 'Status', 'Created']);
    while ($row = mysqli_fetch_assoc($result)) {
        $values = [$row['university_id'], $row['first_name'], $row['last_name'], $row['username'],
            $row['email'], role_label($row['user_type']), $row['faculty'], $row['department'],
            $row['status'], $row['created_at']];
        foreach ($values as &$value) {
            $value = (string)$value;
            if (preg_match('/^[=+\-@]/', $value)) { $value = "'" . $value; }
        }
        unset($value);
        fputcsv($output, $values);
    }
    fclose($output);
    exit;
}
?>
<?php if ($canManageUsers): ?>
    <h2>User management</h2>
    <div class="grid">
        <?php
        $stats = [
            ['Total users', 'SELECT COUNT(*) FROM users'],
            ['Students', "SELECT COUNT(*) FROM users WHERE user_type = 'user'"],
            ['Lecturers', "SELECT COUNT(*) FROM users WHERE user_type = 'lecturer'"],
            ['Department Heads', "SELECT COUNT(*) FROM users WHERE user_type = 'department_head'"],
            ['Deans', "SELECT COUNT(*) FROM users WHERE user_type = 'dean'"],
            ['Other staff', "SELECT COUNT(*) FROM users WHERE user_type IN ('registrar','finance','librarian','editor','admin','superadmin')"],
            ['Active accounts', "SELECT COUNT(*) FROM users WHERE status = 'active'"],
            ['Suspended accounts', "SELECT COUNT(*) FROM users WHERE status = 'suspended'"],
        ];
        foreach ($stats as [$label, $sql]) { stat_card($label, total($conn, $sql), 'users'); }
        ?>
    </div>
    <p><a class="button" href="users.php?create=1">Create user</a>
        <a class="button" href="users.php?<?= e(http_build_query(array_merge($filters, ['export' => 1]))) ?>">Export filtered users</a></p>

    <?php if ($activationUrl): ?>
        <section class="box"><h3>One-time activation handover</h3>
            <p>Share this link privately with <?= e($data['first_name'] . ' ' . $data['last_name']) ?>. It expires in 48 hours and can be used once. It will not be shown again.</p>
            <p>University ID: <strong><?= e($data['university_id'] ?? '') ?></strong></p>
            <p><a href="<?= e($activationUrl) ?>"><?= e($activationUrl) ?></a></p>
        </section>
    <?php elseif ($savedId && isset($_GET['edit'])): ?>
        <p class="success">A new activation link has been created. Copy it now; it will not be shown again.</p>
    <?php endif; ?>

    <?php if ($viewId > 0):
        $profileSections = [
            'Account details' => [
                'Username' => $view['username'],
                'Email' => $view['email'],
                'Phone' => $view['phone'],
                'Gender' => ucfirst($view['sex']),
                'Created' => date('d M Y', strtotime($view['created_at'])),
            ],
            'University assignment' => [
                'Role' => role_label($view['user_type']),
                'Faculty' => $view['faculty_name'] ?: 'Not assigned',
                'Department' => $view['department_name'] ?: 'Not assigned',
                'Status' => ucwords(str_replace('_', ' ', $view['status'])),
            ],
        ];
        if ($view['user_type'] === 'user') {
            $profileSections['Academic profile'] = [
                'Programme' => $view['programme'],
                'Admission year' => $view['admission_year'],
                'Academic level' => $view['academic_level'],
            ];
        } elseif ($view['user_type'] === 'lecturer') {
            $profileSections['Teaching profile'] = [
                'Specialization' => $view['specialization'],
                'Qualification' => $view['qualification'],
            ];
        } else {
            $profileSections['Staff profile'] = [
                'Job title' => $view['job_title'],
                'Office' => $view['office'],
            ];
        }
        $statusClass = preg_replace('/[^a-z0-9-]/', '-', strtolower($view['status']));
        ?>
        <section class="box user-detail-card">
            <header class="user-detail-header">
                <img class="avatar large user-detail-avatar" src="<?= e(avatar_url($view, '../')) ?>"
                    alt="<?= e($view['first_name'] . ' ' . $view['last_name']) ?>">
                <div class="user-detail-heading">
                    <p class="user-detail-eyebrow">Account profile</p>
                    <h3><?= e($view['first_name'] . ' ' . $view['last_name']) ?></h3>
                    <div class="user-detail-id"><span>University ID</span><strong><?= e($view['university_id']) ?></strong></div>
                </div>
                <span class="user-detail-status is-<?= e($statusClass) ?>"><?= e(ucwords(str_replace('_', ' ', $view['status']))) ?></span>
            </header>
            <div class="user-detail-grid">
                <?php foreach ($profileSections as $sectionTitle => $fields): ?>
                    <section class="user-detail-section">
                        <h4><?= e($sectionTitle) ?></h4>
                        <dl>
                            <?php foreach ($fields as $label => $value):
                                if ($value === null || $value === '') { continue; } ?>
                                <dt><?= e($label) ?></dt>
                                <dd><?= e($value) ?></dd>
                            <?php endforeach; ?>
                        </dl>
                    </section>
                <?php endforeach; ?>
            </div>
            <div class="user-detail-actions">
                <a class="button" href="users.php?edit=<?= (int)$view['id'] ?>">Edit account</a>
                <a class="button button-outline" href="users.php">Back to accounts</a>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($creating || $id > 0): ?>
        <h3><?= $creating ? 'Create a university account' : ($self ? 'My profile' : 'Edit account') ?></h3>
        <?php if ($creating): ?>
            <p>New accounts stay pending until the user completes the private, one-time activation link.</p>
        <?php endif; ?>
        <?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach; ?>
        <form method="post" action="users.php<?= $id ? '?edit=' . (int)$id : '?create=1' ?>" enctype="multipart/form-data">
            <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
            <?php foreach (['first_name' => 'First name', 'last_name' => 'Last name', 'username' => 'Username',
                            'phone' => 'Phone', 'email' => 'Email'] as $field => $label): ?>
                <label for="<?= $field ?>"><?= e($label) ?></label>
                <input type="<?= $field === 'email' ? 'email' : 'text' ?>" id="<?= $field ?>" name="<?= $field ?>"
                    maxlength="<?= $field === 'email' ? 100 : 50 ?>" required value="<?= e($data[$field]) ?>">
            <?php endforeach; ?>
            <label for="sex">Sex</label>
            <select id="sex" name="sex"><?php foreach (['male' => 'Male', 'female' => 'Female'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= $data['sex'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?></select>

            <?php if ($creating || ($canManageUsers && !$self)): ?>
                <label for="user_type">Role</label>
                <select id="user_type" name="user_type" required>
                    <?php foreach ($roleOptions as $role => $label): ?>
                        <option value="<?= e($role) ?>" <?= $data['user_type'] === $role ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="faculty_id">Faculty assignment</label>
                <select id="faculty_id" name="faculty_id"><option value="">No faculty</option>
                    <?php foreach ($faculties as $faculty): ?>
                        <option value="<?= (int)$faculty['id'] ?>" <?= (int)$data['faculty_id'] === (int)$faculty['id'] ? 'selected' : '' ?>>
                            <?= e($faculty['code'] . ' · ' . $faculty['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label for="department_id">Department assignment</label>
                <select id="department_id" name="department_id"><option value="">No department</option>
                    <?php foreach ($departments as $department): ?>
                        <option value="<?= (int)$department['id'] ?>" data-faculty="<?= (int)$department['faculty_id'] ?>"
                            <?= (int)$data['department_id'] === (int)$department['id'] ? 'selected' : '' ?>>
                            <?= e($department['code'] . ' · ' . $department['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!$creating): ?>
                    <label for="status">Account status</label>
                    <select id="status" name="status">
                        <?php if ($data['status'] === 'pending_activation'): ?><option value="pending_activation" selected disabled>Pending activation</option><?php endif; ?>
                        <?php foreach ($statusOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $data['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            <?php endif; ?>

            <fieldset><legend>Role-specific profile</legend>
                <label for="programme">Student programme</label>
                <input id="programme" name="programme" maxlength="120" value="<?= e($data['programme'] ?? '') ?>">
                <label for="admission_year">Admission year</label>
                <input id="admission_year" name="admission_year" type="number" min="1900" max="<?= (int)date('Y') + 10 ?>" value="<?= e($data['admission_year'] ?? '') ?>">
                <label for="academic_level">Academic level</label>
                <input id="academic_level" name="academic_level" maxlength="40" value="<?= e($data['academic_level'] ?? '') ?>">
                <label for="specialization">Lecturer specialization</label>
                <input id="specialization" name="specialization" maxlength="120" value="<?= e($data['specialization'] ?? '') ?>">
                <label for="qualification">Lecturer qualification</label>
                <input id="qualification" name="qualification" maxlength="120" value="<?= e($data['qualification'] ?? '') ?>">
                <label for="job_title">Staff job title</label>
                <input id="job_title" name="job_title" maxlength="120" value="<?= e($data['job_title'] ?? '') ?>">
                <label for="office">Office</label>
                <input id="office" name="office" maxlength="120" value="<?= e($data['office'] ?? '') ?>">
            </fieldset>

            <?php if ($self): ?>
                <label for="current_password">Current password (required to change password)</label>
                <input type="password" id="current_password" name="current_password">
                <label for="password">New password (optional)</label>
                <input type="password" id="password" name="password" minlength="8" maxlength="72">
            <?php endif; ?>
            <label for="profile_picture">Profile picture</label>
            <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png">
            <button type="submit"><?= $creating ? 'Create account and activation link' : 'Save changes' ?></button>
        </form>
        <?php if ($record && $canManageUsers && !$self): ?>
            <form method="post" onsubmit="return confirm('Issue a new activation link and suspend the current password?')">
                <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="user_id" value="<?= (int)$id ?>">
                <button type="submit" name="action" value="reset_access">Reset access / issue activation link</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <?php
    $listFilters = $filters;
    if ($user['user_type'] === 'admin') { $listFilters['exclude_admins'] = (int)$user['id']; }
    $list = account_user_rows($conn, $listFilters);
    $roleFilter = $roleOptions + ['superadmin' => ROLES['superadmin']];
    ?>
    <h3>Accounts</h3>
    <form method="get" class="user-filters">
        <label for="q">Search name, username, email or University ID</label>
        <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>">
        <label for="role-filter">Role</label>
        <select id="role-filter" name="role"><option value="">All roles</option>
            <?php foreach ($roleFilter as $value => $label): ?><option value="<?= e($value) ?>" <?= $filters['role'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <label for="status-filter">Status</label>
        <select id="status-filter" name="status"><option value="">All statuses</option>
            <?php foreach (array_unique(array_merge(array_keys($statusOptions), ['pending_activation'])) as $value): ?>
                <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $value))) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="faculty-filter">Faculty</label>
        <select id="faculty-filter" name="faculty"><option value="">All faculties</option>
            <?php foreach ($faculties as $faculty): ?><option value="<?= (int)$faculty['id'] ?>" <?= $filters['faculty'] === (string)$faculty['id'] ? 'selected' : '' ?>><?= e($faculty['name']) ?></option><?php endforeach; ?>
        </select>
        <label for="department-filter">Department</label>
        <select id="department-filter" name="department"><option value="">All departments</option>
            <?php foreach ($departments as $department): ?><option value="<?= (int)$department['id'] ?>" <?= $filters['department'] === (string)$department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?></option><?php endforeach; ?>
        </select>
        <button type="submit">Filter</button>
        <a href="users.php">Clear</a>
    </form>
    <div class="scroll"><table>
        <tr><th>University ID</th><th>Name</th><th>Role</th><th>Faculty</th><th>Department</th><th>Status</th><th>Actions</th></tr>
        <?php while ($row = mysqli_fetch_assoc($list)): ?>
            <tr>
                <td><?= e($row['university_id']) ?></td>
                <td class="user-name-cell"><img class="avatar" src="<?= e(avatar_url($row, '../')) ?>" alt=""><span><?= e($row['first_name'] . ' ' . $row['last_name']) ?></span></td>
                <td><?= e(role_label($row['user_type'])) ?></td>
                <td><?= e($row['faculty'] ?? '') ?></td>
                <td><?= e($row['department'] ?? '') ?></td>
                <td><?= e(ucwords(str_replace('_', ' ', $row['status']))) ?></td>
                <td><?php if (can_manage_user($user, $row) || (int)$row['id'] === (int)$user['id']): ?>
                        <a href="users.php?view=<?= (int)$row['id'] ?>">View</a>
                    <?php endif; ?>
                    <?php if (can_manage_user($user, $row) || (int)$row['id'] === (int)$user['id']): ?>
                        <a href="users.php?edit=<?= (int)$row['id'] ?>">Edit</a>
                    <?php endif; ?>
                    <?php if (can_manage_user($user, $row) || (int)$row['id'] === (int)$user['id']): ?>
                        <a href="activity.php?user=<?= (int)$row['id'] ?>">Activity</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
    </table></div>
<?php else: ?>
    <h2>My profile</h2>
    <?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach; ?>
    <?php if (isset($_GET['saved'])): ?><p class="success">Profile updated.</p><?php endif; ?>
    <p>University ID: <strong><?= e($data['university_id']) ?></strong></p>
    <p>Role: <?= e(role_label($data['user_type'])) ?></p>
    <form method="post" action="users.php?edit=<?= (int)$id ?>" enctype="multipart/form-data">
        <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
        <?php foreach (['first_name' => 'First name', 'last_name' => 'Last name', 'username' => 'Username',
                        'phone' => 'Phone', 'email' => 'Email'] as $field => $label): ?>
            <label for="<?= $field ?>"><?= e($label) ?></label>
            <input type="<?= $field === 'email' ? 'email' : 'text' ?>" id="<?= $field ?>" name="<?= $field ?>" required value="<?= e($data[$field]) ?>">
        <?php endforeach; ?>
        <label for="sex">Sex</label><select id="sex" name="sex"><option value="male" <?= $data['sex'] === 'male' ? 'selected' : '' ?>>Male</option><option value="female" <?= $data['sex'] === 'female' ? 'selected' : '' ?>>Female</option></select>
        <label for="profile_picture">Profile picture</label><input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png">
        <label for="current_password">Current password (required to change password)</label><input type="password" id="current_password" name="current_password">
        <label for="password">New password (optional)</label><input type="password" id="password" name="password" minlength="8" maxlength="72">
        <button type="submit">Save profile</button>
    </form>
<?php endif; ?>
</main>
</body>
</html>
