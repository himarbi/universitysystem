<?php
// Grouped menu. It only hides links: every page still checks permission itself
function side_link($href, $label, $icon, $here) {
    echo '<a href="' . e($href) . '"' . ($href === $here ? ' class="active" aria-current="page"' : '') . '>' . icon($icon) . e($label) . '</a>';
}
$here = basename($_SERVER['SCRIPT_NAME']) . (isset($_GET['t']) && is_string($_GET['t']) ? '?t=' . $_GET['t'] : '');
$role = $user['user_type'];
$icons = ['pages' => 'page', 'news' => 'news', 'faculties' => 'building', 'departments' => 'layers',
          'menu' => 'list', 'sidebar_links' => 'link', 'settings' => 'gear', 'messages' => 'mail'];

// group => [ [show?, address, label, icon], ... ]
$groups = [
    'Academic' => [
        [in_array($role, ['superadmin', 'admin', 'registrar', 'dean'], true), 'applications.php', 'Applications', 'inbox'],
        [is_admin($user) || in_array($role, ['dean', 'department_head', 'lecturer'], true), 'courses.php', 'Courses', 'book'],
        [in_array($role, ['dean', 'department_head'], true), 'area.php', 'My departments', 'layers'],
    ],
    'Website' => [],
    'System' => [
        [is_admin($user) && can($conn, $user, 'users.manage'), 'users.php', 'Users', 'users'],
        [$role === 'superadmin', 'roles.php', 'Roles and access', 'shield'],
        [$role === 'superadmin', 'invite.php', 'Invitations', 'send'],
        [can($conn, $user, 'logs.view'), 'activity.php', 'Activity log', 'clock'],
    ],
];
foreach ($tables as $name => $table) {
    $group = in_array($name, ['faculties', 'departments'], true) ? 'Academic' : ($name === 'settings' ? 'System' : 'Website');
    $groups[$group][] = [allowed($user, $table), "manage.php?t=$name", $table['label'], $icons[$name]];
}

echo '<aside class="side" id="dashboard-sidebar"><div class="sidebar-identity"><strong>' . e(site_name())
    . '</strong><small>' . e(role_label($role)) . '</small></div><nav id="dashboard-menu" aria-label="Dashboard menu">';
side_link('index.php', 'Dashboard', 'home', $here);
foreach ($groups as $title => $links) {
    $links = array_filter($links, fn($l) => $l[0]);
    if (!$links) { continue; }
    echo '<em>' . $title . '</em>';
    foreach ($links as [, $href, $label, $icon]) { side_link($href, $label, $icon, $here); }
}
echo '<hr>';
side_link('../index.php', 'View website', 'globe', $here);
echo '</nav></aside><button type="button" class="sidebar-backdrop" id="sidebar-backdrop" aria-label="Close dashboard navigation" tabindex="-1"></button>';
