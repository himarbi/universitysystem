<?php
// Super Admin only: create a one-time invitation for a privileged account
require_once __DIR__ . '/top.php';
if ($user['user_type'] !== 'superadmin') { deny($conn, $user); }
$roles = array_intersect_key(ROLES, array_flip(['admin', 'dean', 'department_head', 'registrar', 'finance']));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && valid_token()) {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';
    $faculty = $role === 'dean' && is_scalar($_POST['faculty'] ?? null) ? (int)$_POST['faculty'] : null;
    $department = $role === 'department_head' && is_scalar($_POST['department'] ?? null)
        ? (int)$_POST['department'] : null;
    $scopeValid = true;
    if ($role === 'dean' && $faculty > 0) {
        $check = mysqli_prepare($conn, "SELECT id FROM faculties WHERE id = ? AND status = 'active'");
        mysqli_stmt_bind_param($check, 'i', $faculty);
        mysqli_stmt_execute($check);
        $scopeValid = (bool)mysqli_fetch_assoc(mysqli_stmt_get_result($check));
    } elseif ($role === 'department_head' && $department > 0) {
        $check = mysqli_prepare($conn, "SELECT d.id, d.faculty_id FROM departments d
            JOIN faculties f ON f.id = d.faculty_id
            WHERE d.id = ? AND d.status = 'active' AND f.status = 'active'");
        mysqli_stmt_bind_param($check, 'i', $department);
        mysqli_stmt_execute($check);
        $departmentRow = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
        $scopeValid = (bool)$departmentRow;
        if ($departmentRow) { $faculty = (int)$departmentRow['faculty_id']; }
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !isset($roles[$role])
        || ($role === 'dean' && (!$faculty || $faculty < 1))
        || ($role === 'department_head' && (!$department || $department < 1))
        || !$scopeValid) {
        echo '<p class="error">Enter an email and role. A Dean needs a faculty, a Department Head a department.</p>';
    } else {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $stmt = mysqli_prepare($conn, "INSERT INTO invitations (token_hash, email, role, faculty_id, department_id, created_by, expires_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW() + INTERVAL 48 HOUR)");
        mysqli_stmt_bind_param($stmt, "sssiii", $hash, $email, $role, $faculty, $department, $user['id']);
        mysqli_stmt_execute($stmt);
        log_activity($conn, $user['id'], "Invited $email as $role");
        echo '<p class="success">Send this link privately. It works once, for 48 hours: <a id="link" href="../invite.php?token=' . $token . '">invitation link</a></p>';
    }
}
echo '<h2>Invite a privileged account</h2><form method="post"><input type="hidden" name="token" value="' . e(csrf_token()) . '">';
echo '<label for="email">Email</label><input type="email" id="email" name="email" required><label for="role">Role</label><select id="role" name="role">';
foreach ($roles as $k => $label) { echo '<option value="' . $k . '">' . e($label) . '</option>'; }
echo '</select>';
foreach (['faculty' => ['faculties', 'Faculty (Dean only)'], 'department' => ['departments', 'Department (Head only)']] as $name => [$table, $label]) {
    echo "<label for=\"$name\">$label</label><select id=\"$name\" name=\"$name\"><option value=\"0\">None</option>";
foreach (mysqli_query($conn, "SELECT id, name, code FROM $table WHERE status = 'active' ORDER BY name") as $r) { echo '<option value="' . $r['id'] . '">' . e($r['code'] . ' · ' . $r['name']) . '</option>'; }
    echo '</select>';
}
echo '<button>Create invitation</button></form></main></body></html>';
