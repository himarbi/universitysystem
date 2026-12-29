<?php
// Super Admin only: permissions per role, and faculty or department assignments
require_once __DIR__ . '/top.php';
if ($user['user_type'] !== 'superadmin') { deny($conn, $user); }
$editable = array_diff_key(ROLES, ['superadmin' => 1]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && valid_token()) {
    if (isset($_POST['role'], $editable[$_POST['role']])) {
        $role = $_POST['role'];
        $stmt = mysqli_prepare($conn, "DELETE FROM role_permissions WHERE role = ?");
        mysqli_stmt_bind_param($stmt, "s", $role);
        mysqli_stmt_execute($stmt);
        $stmt = mysqli_prepare($conn, "INSERT INTO role_permissions (role, permission) VALUES (?, ?)");
        foreach (array_intersect(array_keys(PERMISSIONS), (array)($_POST['perms'] ?? [])) as $p) {
            mysqli_stmt_bind_param($stmt, "ss", $role, $p);
            mysqli_stmt_execute($stmt);
        }
        log_activity($conn, $user['id'], 'Changed permissions of ' . $role);
    } elseif (isset($_POST['person'])) {
        $person = (int)$_POST['person'];
        [$kind, $target] = array_pad(explode(':', (string)($_POST['scope'] ?? '')), 2, 0);
        $stmt = mysqli_prepare($conn, "SELECT user_type FROM users WHERE id = ? AND status = 'active'");
        mysqli_stmt_bind_param($stmt, 'i', $person);
        mysqli_stmt_execute($stmt);
        $personRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $faculty = null;
        $department = null;
        $valid = false;
        if ($personRow && $kind === '' && (string)$target === '0') {
            $valid = true;
        } elseif ($personRow && $personRow['user_type'] === 'dean' && $kind === 'f' && (int)$target > 0) {
            $faculty = (int)$target;
            $stmt = mysqli_prepare($conn, "SELECT id FROM faculties WHERE id = ? AND status = 'active'");
            mysqli_stmt_bind_param($stmt, 'i', $faculty);
            mysqli_stmt_execute($stmt);
            $valid = (bool)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        } elseif ($personRow && $personRow['user_type'] === 'department_head' && $kind === 'd' && (int)$target > 0) {
            $department = (int)$target;
            $stmt = mysqli_prepare($conn, "SELECT d.id, d.faculty_id FROM departments d
                JOIN faculties f ON f.id = d.faculty_id
                WHERE d.id = ? AND d.status = 'active' AND f.status = 'active'");
            mysqli_stmt_bind_param($stmt, 'i', $department);
            mysqli_stmt_execute($stmt);
            $departmentRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            $valid = (bool)$departmentRow;
            if ($departmentRow) { $faculty = (int)$departmentRow['faculty_id']; }
        }
        if ($valid) {
            if ($kind === '') {
                $stmt = mysqli_prepare($conn, "DELETE FROM user_scopes WHERE user_id = ?");
                mysqli_stmt_bind_param($stmt, 'i', $person);
            } else {
                $stmt = mysqli_prepare($conn, "REPLACE INTO user_scopes (user_id, faculty_id, department_id) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt, 'iii', $person, $faculty, $department);
            }
            mysqli_stmt_execute($stmt);
            log_activity($conn, $user['id'], "Set assignment of user $person to " . ($kind ? "$kind:$target" : 'none'));
        } else {
            echo '<p class="error">That role-to-faculty/department assignment is not valid.</p>';
        }
    }
}
$token = '<input type="hidden" name="token" value="' . e(csrf_token()) . '">';
echo '<h2>Roles and access</h2><div class="grid">';
foreach ($editable as $role => $label) {
    echo '<form method="post" class="box half"><h3>' . e($label) . '</h3>' . $token . '<input type="hidden" name="role" value="' . $role . '">';
    foreach (PERMISSIONS as $p => $text) {
        $checked = can($conn, ['user_type' => $role], $p) ? 'checked' : '';
        echo "<label><input type=\"checkbox\" name=\"perms[]\" value=\"$p\" $checked> " . e($text) . '</label>';
    }
    echo '<button type="submit">Save ' . e($label) . '</button></form>';
}
$options = [];
foreach (mysqli_query($conn, "SELECT id, name, code FROM faculties WHERE status = 'active' ORDER BY name") as $f) { $options['dean']["f:{$f['id']}"] = $f['code'] . ' · ' . $f['name']; }
foreach (mysqli_query($conn, "SELECT id, name, code FROM departments WHERE status = 'active' ORDER BY name") as $d) { $options['department_head']["d:{$d['id']}"] = $d['code'] . ' · ' . $d['name']; }
$people = mysqli_query($conn, "SELECT u.id, u.username, u.user_type, s.faculty_id, s.department_id FROM users u
    LEFT JOIN user_scopes s ON s.user_id = u.id WHERE u.user_type IN ('dean', 'department_head')");
foreach ($people as $person) {
    $now = $person['user_type'] === 'dean'
        ? ($person['faculty_id'] ? "f:{$person['faculty_id']}" : '')
        : ($person['department_id'] ? "d:{$person['department_id']}" : '');
    echo '<form method="post" class="box half"><h3>' . e($person['username'] . ' · ' . role_label($person['user_type'])) . '</h3>' . $token
       . '<input type="hidden" name="person" value="' . (int)$person['id'] . '"><label>Assigned to <select name="scope"><option value="">Nothing</option>';
    foreach ($options[$person['user_type']] ?? [] as $v => $name) {
        echo '<option value="' . $v . '"' . ($v === $now ? ' selected' : '') . '>' . e($name) . '</option>';
    }
    echo '</select></label><button type="submit">Assign</button></form>';
}
echo '</div></main></body></html>';
