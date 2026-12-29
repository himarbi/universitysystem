<?php
if (!isset($user) || !is_admin($user)) { exit; }
echo '<h2>Administration center</h2><div class="grid">';
$canUsers = can($conn, $user, 'users.manage');
$canContent = can($conn, $user, 'content.manage');
$canFaculties = can($conn, $user, 'faculties.manage');
$canDepartments = can($conn, $user, 'departments.manage');
$canMessages = can($conn, $user, 'messages.view');
$canLogs = can($conn, $user, 'logs.view');
$quickActions = [];

if ($canUsers) {
    stat_card('Total users', total($conn, 'SELECT COUNT(*) FROM users'), 'user', 'users.php');
    stat_card('Active accounts', total($conn, "SELECT COUNT(*) FROM users WHERE status = 'active'"), 'users', 'users.php?status=active');
    stat_card('Suspended accounts', total($conn, "SELECT COUNT(*) FROM users WHERE status = 'suspended'"), 'shield', 'users.php?status=suspended');
    $roleRows = chart_rows($conn, 'SELECT user_type, COUNT(*) AS n FROM users GROUP BY user_type');
    $roleData = false;
    if ($roleRows !== false) {
        $roleCounts = array_column($roleRows, 'n', 'user_type');
        $roleData = [];
        foreach (ROLES as $role => $label) {
            $roleData[] = ['label' => $label, 'n' => (int)($roleCounts[$role] ?? 0)];
        }
    }
    bars('Accounts by role', $roleData);
    $monthlyEnrollments = chart_rows($conn, "SELECT DATE_FORMAT(enrolled_at, '%b %Y') AS label, COUNT(*) AS n
        FROM course_enrollments GROUP BY YEAR(enrolled_at), MONTH(enrolled_at)
        ORDER BY YEAR(enrolled_at) DESC, MONTH(enrolled_at) DESC LIMIT 6", '', [], true);
    bars('Course enrollments recorded by month', $monthlyEnrollments);
    $manageableUsersOnly = $user['user_type'] === 'admin'
        ? "WHERE user_type NOT IN ('admin', 'superadmin')" : '';
    $recentUsers = rows($conn, "SELECT id, first_name, last_name, user_type, created_at
        FROM users $manageableUsersOnly ORDER BY created_at DESC, id DESC LIMIT 5");
    panel('Recently created accounts', array_map(fn($u) => [
        $u['first_name'] . ' ' . $u['last_name'], role_label($u['user_type']) . ' · ' . date('d M Y', strtotime($u['created_at'])),
        can_manage_user($user, $u) ? 'users.php?view=' . (int)$u['id'] : '',
    ], $recentUsers), 'half');
    $quickActions['Manage users'] = 'users.php';
}
if ($canContent) {
    stat_card('News articles', total($conn, 'SELECT COUNT(*) FROM news'), 'news', 'manage.php?t=news');
    stat_card('Pages', total($conn, 'SELECT COUNT(*) FROM pages'), 'page', 'manage.php?t=pages');
    $quickActions['Create news'] = 'manage.php?t=news';
    $quickActions['Create page'] = 'manage.php?t=pages';
    $monthlyNews = chart_rows($conn, "SELECT DATE_FORMAT(created_at, '%b %Y') AS label, COUNT(*) AS n
        FROM news GROUP BY YEAR(created_at), MONTH(created_at)
        ORDER BY YEAR(created_at) DESC, MONTH(created_at) DESC LIMIT 6", '', [], true);
    bars('News published by month', $monthlyNews);
}
if ($canFaculties) {
    stat_card('Active faculties', total($conn, "SELECT COUNT(*) FROM faculties WHERE status = 'active'"), 'building', 'manage.php?t=faculties');
    $quickActions['Manage faculties'] = 'manage.php?t=faculties';
}
if ($canDepartments) {
    stat_card('Active departments', total($conn, "SELECT COUNT(*) FROM departments WHERE status = 'active'"), 'layers', 'manage.php?t=departments');
    $quickActions['Manage departments'] = 'manage.php?t=departments';
}
if ($canMessages) {
    stat_card('Contact messages', total($conn, 'SELECT COUNT(*) FROM messages'), 'mail', 'manage.php?t=messages');
    $quickActions['Review messages'] = 'manage.php?t=messages';
    $recentMessages = rows($conn, 'SELECT name, message, sent_at FROM messages ORDER BY sent_at DESC LIMIT 4');
    panel('Recent contact messages', array_map(fn($m) => [
        $m['name'], date('d M Y', strtotime($m['sent_at'])) . ' · ' . short_text($m['message']), 'manage.php?t=messages',
    ], $recentMessages), 'half');
}
if ($canLogs) {
    $monthlyActivity = chart_rows($conn, "SELECT DATE_FORMAT(created_at, '%b %Y') AS label, COUNT(*) AS n
        FROM activity_log GROUP BY YEAR(created_at), MONTH(created_at)
        ORDER BY YEAR(created_at) DESC, MONTH(created_at) DESC LIMIT 6", '', [], true);
    bars('Recorded system activity by month', $monthlyActivity);
    $activity = rows($conn, 'SELECT a.action, a.created_at, u.university_id
        FROM activity_log a LEFT JOIN users u ON u.id = a.user_id
        ORDER BY a.created_at DESC, a.id DESC LIMIT 6');
    panel('Recent system activity', array_map(fn($a) => [
        $a['action'], date('d M Y H:i', strtotime($a['created_at'])) . ' · ' . ($a['university_id'] ?: 'System'), '',
    ], $activity), 'half');
}
if ($user['user_type'] === 'superadmin' || can($conn, $user, 'menus.manage')) {
    $quickActions['Manage navigation'] = 'manage.php?t=menu';
}
if ($user['user_type'] === 'superadmin' || can($conn, $user, 'settings.manage')) {
    $quickActions['Website settings'] = 'manage.php?t=settings';
}
actions($quickActions);
echo '</div>';
