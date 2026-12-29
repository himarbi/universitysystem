<?php
// Departments belonging to this Dean or Department Head (and to administrators)
require_once __DIR__ . '/top.php';
$list = visible_departments($conn, $user);
$id = (int)($_GET['id'] ?? 0);
if ($id && !can_access_department($conn, $user, $id)) { deny($conn, $user); }

echo '<h2>My departments</h2><div class="grid">';
foreach ($list as $d) {
    if (!$id || $id === (int)$d['id']) {
        panel($d['name'], [[$d['faculty'], 'Faculty', 'area.php?id=' . $d['id']]], 'half');
    }
}
echo $list ? '' : '<p>Nothing has been assigned to you yet.</p>';
echo '</div></main></body></html>';
