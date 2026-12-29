<?php
// The one place that defines roles and who may manage whom
const ROLES = [
    'superadmin' => 'Super Admin', 'admin' => 'Administrator', 'user' => 'Student',
    'lecturer' => 'Lecturer', 'department_head' => 'Department Head', 'dean' => 'Dean',
    'registrar' => 'Registrar', 'editor' => 'Editor', 'finance' => 'Finance Officer', 'librarian' => 'Librarian',
];
const ADMIN_ROLES = ['superadmin', 'admin'];

function is_admin($user) { return in_array($user['user_type'], ADMIN_ROLES, true); }
function role_label($role) { return ROLES[$role] ?? 'Unknown'; }

// Only a Super Admin may create, change or delete administrator accounts
function assignable_roles($actor) {
    if ($actor['user_type'] === 'superadmin') { return ROLES; }
    return is_admin($actor) ? array_diff_key(ROLES, array_flip(ADMIN_ROLES)) : [];
}
function can_manage_user($actor, $target) {
    return isset(assignable_roles($actor)[$target['user_type']]);
}

// Login history and audit trail. A logging problem must not break the page
function log_activity($conn, $userId, $action) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = mysqli_prepare($conn, "INSERT INTO activity_log (user_id, action, ip) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iss", $userId, $action, $ip);
        mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
    }
}

// Five failures from one address within 15 minutes pauses logins
function too_many_failures($conn) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM activity_log
        WHERE action = 'Failed login' AND ip = ? AND created_at > NOW() - INTERVAL 15 MINUTE");
    mysqli_stmt_bind_param($stmt, "s", $ip);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0] >= 5;
}

// ----- Permissions: what a role may do -----
const PERMISSIONS = [
    'content.manage' => 'Manage pages and news', 'faculties.manage' => 'Manage faculties',
    'departments.manage' => 'Manage departments', 'menus.manage' => 'Manage menu and quick links',
    'settings.manage' => 'Change website settings', 'messages.view' => 'Read messages',
    'messages.delete' => 'Delete messages', 'users.manage' => 'Manage users', 'logs.view' => 'View activity log',
];

// Read from the database on each request, so a revoked permission stops at once
function can($conn, $user, $permission) {
    if ($user['user_type'] === 'superadmin') { return true; }
    static $cache = [];
    $role = $user['user_type'];
    if (!isset($cache[$role])) {
        try {
            $stmt = mysqli_prepare($conn, "SELECT permission FROM role_permissions WHERE role = ?");
            mysqli_stmt_bind_param($stmt, "s", $role);
            mysqli_stmt_execute($stmt);
            $cache[$role] = array_column(mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC), 'permission');
        } catch (mysqli_sql_exception $e) {
            exit('Please import database.sql first.');
        }
    }
    return in_array($permission, $cache[$role], true);
}
function deny($conn, $user) {
    http_response_code(403);
    log_activity($conn, $user['id'], 'Denied: ' . substr($_SERVER['REQUEST_URI'] ?? '', 0, 140));
    exit('<p class="error">403 Forbidden: you cannot open this page.</p></main></body></html>');
}
function require_permission($conn, $user, $permission) {
    if (!can($conn, $user, $permission)) { deny($conn, $user); }
}

// ----- Resource level: which faculty or department belongs to this user -----
function visible_departments($conn, $user) {
    $sql = "SELECT d.id, d.name, d.code, d.faculty_id, f.name AS faculty, f.code AS faculty_code
        FROM departments d JOIN faculties f ON f.id = d.faculty_id";
    if (is_admin($user)) {
        return mysqli_fetch_all(mysqli_query($conn, "$sql WHERE d.status = 'active' AND f.status = 'active'
            ORDER BY f.name, d.name"), MYSQLI_ASSOC);
    }
    $column = ['dean' => 'd.faculty_id = s.faculty_id', 'department_head' => 'd.id = s.department_id'][$user['user_type']] ?? null;
    if (!$column) { return []; }
    $stmt = mysqli_prepare($conn, "$sql JOIN user_scopes s ON $column
        WHERE s.user_id = ? AND d.status = 'active' AND f.status = 'active' ORDER BY d.name");
    mysqli_stmt_bind_param($stmt, "i", $user['id']);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}
function can_access_department($conn, $user, $departmentId) {
    return in_array((int)$departmentId, array_map('intval', array_column(visible_departments($conn, $user), 'id')), true);
}

// ----- Course ownership -----
function visible_courses($conn, $user) {
    $departments = array_map('intval', array_column(visible_departments($conn, $user), 'id'));
    $rows = mysqli_fetch_all(mysqli_query($conn, "SELECT c.id, c.code, c.name, c.department_id, l.user_id AS lecturer
        FROM courses c JOIN departments d ON d.id = c.department_id
        JOIN faculties f ON f.id = d.faculty_id
        LEFT JOIN lecturer_courses l ON l.course_id = c.id
        WHERE d.status = 'active' AND f.status = 'active' ORDER BY c.code"), MYSQLI_ASSOC);
    return array_filter($rows, fn($c) => $user['user_type'] === 'lecturer'
        ? (int)$c['lecturer'] === (int)$user['id'] : in_array((int)$c['department_id'], $departments, true));
}
function can_access_course($conn, $user, $courseId) {
    return in_array((int)$courseId, array_map('intval', array_column(visible_courses($conn, $user), 'id')), true);
}
