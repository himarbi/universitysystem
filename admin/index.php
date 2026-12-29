<?php
// One entry point: the role stored in the database picks the dashboard
require_once __DIR__ . '/top.php';
$role = ['superadmin' => 'admin', 'admin' => 'admin', 'editor' => 'editor', 'user' => 'student'][$user['user_type']] ?? 'staff';
require __DIR__ . "/dashboards/$role.php";
echo '</main></body></html>';
