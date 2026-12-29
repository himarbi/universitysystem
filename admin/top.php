<?php
ob_start(); // lets a page send 403 after the layout has started
// Shared start of every dashboard page: login check and menu
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/tables.php';
require_once __DIR__ . '/../includes/dashboard_widgets.php';

$user = require_login($conn, !isset($_GET['timeout']));

// Can the logged-in user manage this table?
function allowed($user, $table) {
    global $conn;
    return can($conn, $user, $table['perm']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="<?= TIMEOUT + 1 ?>;url=index.php?timeout=1">
    <title>Dashboard</title>
    <link rel="stylesheet" href="../css/style.css?v=<?= (int)filemtime(__DIR__ . '/../css/style.css') ?>">
    <link rel="stylesheet" href="../css/dashboard.css?v=<?= (int)filemtime(__DIR__ . '/../css/dashboard.css') ?>">
</head>
<body class="dash">
<?php
require __DIR__ . '/../includes/sidebar.php';
require __DIR__ . '/../includes/dashboard_header.php';
?>
<main>
