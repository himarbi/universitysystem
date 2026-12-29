<?php
// Latest logins and account changes, for administrators only
require_once __DIR__ . '/top.php';
$userId = filter_input(INPUT_GET, 'user', FILTER_VALIDATE_INT) ?: 0;
if (!can($conn, $user, 'logs.view') && !($userId && is_admin($user) && can($conn, $user, 'users.manage'))) {
    deny($conn, $user);
}
if ($userId && (!is_admin($user) || !can($conn, $user, 'users.manage'))) {
    deny($conn, $user);
}
if ($userId) {
    $account = mysqli_prepare($conn, "SELECT id, username, university_id, user_type FROM users WHERE id = ?");
    mysqli_stmt_bind_param($account, 'i', $userId);
    mysqli_stmt_execute($account);
    $account = mysqli_fetch_assoc(mysqli_stmt_get_result($account));
    if (!$account || ((int)$account['id'] !== (int)$user['id'] && !can_manage_user($user, $account))) {
        deny($conn, $user);
    }
    $result = mysqli_prepare($conn, "SELECT a.action, a.ip, a.created_at, u.username, u.university_id
        FROM activity_log a LEFT JOIN users u ON u.id = a.user_id
        WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 100");
    mysqli_stmt_bind_param($result, 'i', $userId);
    mysqli_stmt_execute($result);
    $result = mysqli_stmt_get_result($result);
    echo '<h2>Account activity: ' . e($account['university_id']) . ' · ' . e($account['username']) . '</h2>';
} else {
    $result = mysqli_query($conn, "SELECT a.action, a.ip, a.created_at, u.username, u.university_id FROM activity_log a
        LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 100");
    echo '<h2>Activity log</h2>';
}
echo '<div class="scroll"><table><tr><th>Time</th><th>User</th><th>University ID</th><th>Action</th><th>IP address</th></tr>';
foreach ($result as $row) {
    echo '<tr><td>' . e($row['created_at']) . '</td><td>' . e($row['username'] ?? '—') . '</td><td>'
       . e($row['university_id'] ?? '—') . '</td><td>' . e($row['action']) . '</td><td>' . e($row['ip']) . '</td></tr>';
}
echo '</table></div></main></body></html>';
