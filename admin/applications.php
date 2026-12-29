<?php
// Review registration applications. Every action is checked again on the server
require_once __DIR__ . '/top.php';
require_once __DIR__ . '/../includes/registration.php';
if (!in_array($user['user_type'], ['superadmin', 'admin', 'registrar', 'dean'], true)) { deny($conn, $user); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && valid_token()) {
    $id = (int)($_POST['id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $comment = substr(trim($_POST['comment'] ?? ''), 0, 255);
    $stmt = mysqli_prepare($conn, "SELECT * FROM registrations WHERE user_id = ? AND status IN ('pending', 'info')");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $app = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$app || !can_approve($conn, $user, $app)) { deny($conn, $user); }

    $role = $app['requested_role'] === 'staff' ? ($_POST['staff_role'] ?? '') : $app['requested_role'];
    if (!in_array($decision, ['approved', 'rejected', 'info'], true)
        || ($decision === 'approved' && $app['requested_role'] === 'staff' && !in_array($role, STAFF_ROLES, true))) {
        echo '<p class="error">Choose a decision, and a role for staff.</p>';
    } else {
        $faculty = null;
        $department = null;
        $scopeValid = true;
        if ($decision === 'approved' && $role === 'dean') {
            $faculty = (int)$app['faculty_id'];
            $stmt = mysqli_prepare($conn, "SELECT id FROM faculties WHERE id = ? AND status = 'active'");
            mysqli_stmt_bind_param($stmt, 'i', $faculty);
            mysqli_stmt_execute($stmt);
            $scopeValid = $faculty > 0 && (bool)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        } elseif ($decision === 'approved' && $role === 'department_head') {
            $department = (int)$app['department_id'];
            $stmt = mysqli_prepare($conn, "SELECT d.faculty_id FROM departments d
                JOIN faculties f ON f.id = d.faculty_id
                WHERE d.id = ? AND d.status = 'active' AND f.status = 'active'");
            mysqli_stmt_bind_param($stmt, 'i', $department);
            mysqli_stmt_execute($stmt);
            $departmentRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            $scopeValid = (bool)$departmentRow;
            if ($departmentRow) { $faculty = (int)$departmentRow['faculty_id']; }
        }
        if (!$scopeValid) {
            echo '<p class="error">The assigned faculty or department is no longer active. Update the application before approval.</p>';
        } else {
            mysqli_begin_transaction($conn);
            $ref = $app['ref_id'];
            if ($decision === 'approved') {
                if ($ref === null) { $ref = 'HU-' . date('Y') . '-' . str_pad($id, 4, '0', STR_PAD_LEFT); }
                $stmt = mysqli_prepare($conn, "UPDATE users SET user_type = ?, status = 'active' WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $role, $id);
                mysqli_stmt_execute($stmt);
                if ($role === 'dean' || $role === 'department_head') {
                    $stmt = mysqli_prepare($conn, "REPLACE INTO user_scopes (user_id, faculty_id, department_id) VALUES (?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "iii", $id, $faculty, $department);
                    mysqli_stmt_execute($stmt);
                }
            }
            if ($decision === 'rejected') {
                $stmt = mysqli_prepare($conn, "UPDATE users SET status = 'rejected' WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
            }
            $stmt = mysqli_prepare($conn, "UPDATE registrations SET status = ?, comment = ?, ref_id = ?, decided_by = ?, decided_at = NOW() WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, "sssii", $decision, $comment, $ref, $user['id'], $id);
            mysqli_stmt_execute($stmt);
            if ($decision === 'approved') {
                create_notification($conn, $id, 'Application approved',
                    'Your application was approved. Your Ciribey University account is ready to access.', 'index.php');
            }
            mysqli_commit($conn);
            log_activity($conn, $user['id'], "Application of user $id: $decision");
            echo '<p class="success">Decision saved.</p>';
        }
    }
}

echo '<h2>Applications</h2><div class="grid">';
$shown = 0;
$result = mysqli_query($conn, "SELECT r.*, u.first_name, u.last_name, u.email, u.university_id,
    f.name AS faculty, d.name AS department
    FROM registrations r JOIN users u ON u.id = r.user_id LEFT JOIN faculties f ON f.id = r.faculty_id
    LEFT JOIN departments d ON d.id = r.department_id ORDER BY r.created_at DESC");
foreach ($result as $a) {
    if (!can_approve($conn, $user, $a)) { continue; }
    $shown++;
    echo '<section class="box half"><h3>' . e($a['first_name'] . ' ' . $a['last_name']) . '</h3><p>'
       . e(ROLES[$a['requested_role']] ?? 'Staff') . ' · ' . e($a['status']) . ' · ' . e($a['created_at']) . '<br>' . e($a['email'])
       . '<br>University ID: ' . e($a['university_id']) . '<br>'
       . e(implode(' / ', array_filter([$a['faculty'], $a['department']]))) . '</p><ul>';
    foreach (json_decode($a['details'], true) ?: [] as $k => $v) {
        echo '<li>' . e(ucfirst(str_replace('_', ' ', $k))) . ': ' . e($v) . '</li>';
    }
    echo '</ul>';
    if (in_array($a['status'], ['pending', 'info'], true)) {
        echo '<form method="post"><input type="hidden" name="token" value="' . e(csrf_token()) . '"><input type="hidden" name="id" value="' . (int)$a['user_id'] . '">';
        if ($a['requested_role'] === 'staff') {
            echo '<label>Staff role <select name="staff_role"><option value="">Choose</option>';
            foreach (STAFF_ROLES as $r) { echo '<option value="' . $r . '">' . e(role_label($r)) . '</option>'; }
            echo '</select></label>';
        }
        echo '<label>Comment for applicant <input name="comment" maxlength="255"></label>'
           . '<button name="decision" value="approved">Approve</button> <button name="decision" value="info">Ask for information</button> <button name="decision" value="rejected">Reject</button></form>';
    } else {
        echo '<p>' . e($a['comment'] ?? '') . '</p>';
    }
    echo '</section>';
}
echo ($shown ? '' : '<p>No applications for you to review.</p>') . '</div></main></body></html>';
