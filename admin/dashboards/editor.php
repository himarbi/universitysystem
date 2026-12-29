<?php
if (!isset($user)) { exit; }
if (!can($conn, $user, 'content.manage')) {
    echo '<h2>Content workspace</h2><p class="empty-state">Your account does not have permission to manage content.</p>';
    return;
}
echo '<h2>Content workspace</h2><div class="grid">';
stat_card('Pages', total($conn, 'SELECT COUNT(*) FROM pages'), 'page', 'manage.php?t=pages');
stat_card('Published news', total($conn, 'SELECT COUNT(*) FROM news'), 'news', 'manage.php?t=news');
$monthlyNews = chart_rows($conn, "SELECT DATE_FORMAT(created_at, '%b %Y') AS label, COUNT(*) AS n
    FROM news GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY YEAR(created_at) DESC, MONTH(created_at) DESC LIMIT 6", '', [], true);
bars('News published by month', $monthlyNews);

$quickActions = ['Create page' => 'manage.php?t=pages', 'Publish news' => 'manage.php?t=news'];
if (can($conn, $user, 'faculties.manage')) {
    stat_card('Active faculties', total($conn, "SELECT COUNT(*) FROM faculties WHERE status = 'active'"), 'building', 'manage.php?t=faculties');
    $quickActions['Manage faculties'] = 'manage.php?t=faculties';
}
if (can($conn, $user, 'departments.manage')) {
    stat_card('Active departments', total($conn, "SELECT COUNT(*) FROM departments WHERE status = 'active'"), 'layers', 'manage.php?t=departments');
    $quickActions['Manage departments'] = 'manage.php?t=departments';
    panel('Departments without courses', array_map(fn($d) => [
        $d['name'], $d['faculty'], 'manage.php?t=departments',
    ], rows($conn, "SELECT d.name, f.name AS faculty FROM departments d
        JOIN faculties f ON f.id = d.faculty_id
        LEFT JOIN courses c ON c.department_id = d.id
        WHERE d.status = 'active' AND f.status = 'active' AND c.id IS NULL
        ORDER BY d.name LIMIT 6")), 'half');
}
if (can($conn, $user, 'messages.view')) {
    stat_card('Contact messages', total($conn, 'SELECT COUNT(*) FROM messages'), 'mail', 'manage.php?t=messages');
    $messages = rows($conn, 'SELECT name, message, sent_at FROM messages ORDER BY sent_at DESC LIMIT 4');
    panel('Latest contact messages', array_map(fn($m) => [
        $m['name'], date('d M Y', strtotime($m['sent_at'])) . ' · ' . short_text($m['message']), 'manage.php?t=messages',
    ], $messages), 'half');
    $quickActions['Review messages'] = 'manage.php?t=messages';
}
panel('Recently published news', news_items($conn, 4), 'half');
panel('Newest pages', array_map(fn($p) => [$p['title'], $p['slug'], "manage.php?t=pages&edit={$p['id']}"], rows($conn, "SELECT id, title, slug FROM pages ORDER BY id DESC LIMIT 4")), 'half');
actions($quickActions);
echo '</div>';
