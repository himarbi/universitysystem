<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$user = require_login($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Use the notification controls on the dashboard.');
}
if (!valid_token()) {
    http_response_code(400);
    exit('The form expired. Reload the page and try again.');
}

$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
if ($action === 'read_one') {
    $notificationId = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT);
    if (!$notificationId || $notificationId < 1) {
        http_response_code(400);
        exit('A valid notification is required.');
    }
    $stmt = mysqli_prepare($conn, 'UPDATE notifications SET read_at = NOW()
        WHERE id = ? AND user_id = ? AND read_at IS NULL');
    mysqli_stmt_bind_param($stmt, 'ii', $notificationId, $user['id']);
    mysqli_stmt_execute($stmt);
} elseif ($action === 'read_all') {
    $stmt = mysqli_prepare($conn, 'UPDATE notifications SET read_at = NOW()
        WHERE user_id = ? AND read_at IS NULL');
    mysqli_stmt_bind_param($stmt, 'i', $user['id']);
    mysqli_stmt_execute($stmt);
} else {
    http_response_code(400);
    exit('Choose a valid notification action.');
}

$returnTo = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : 'index.php';
if (!preg_match('/^[A-Za-z0-9_-]+\.php$/', $returnTo) || !is_file(__DIR__ . DIRECTORY_SEPARATOR . $returnTo)) {
    $returnTo = 'index.php';
}
header('Location: ' . $returnTo);
exit;
