<?php
// Sets a new password if the link is valid and not expired
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$token = $_GET['token'] ?? '';
$token = is_string($token) ? $token : '';
$hash  = hash('sha256', $token);
$error = '';
$done  = false;

$stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
mysqli_stmt_bind_param($stmt, "s", $hash);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($user && $_SERVER['REQUEST_METHOD'] === 'POST' && valid_token()) {
    $password = $_POST['password'] ?? '';
    if (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Password must be 8 to 72 characters.';
    } elseif ($password !== ($_POST['confirm_password'] ?? '')) {
        $error = 'The two passwords do not match.';
    } else {
        $new = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new, $user['id']);
        mysqli_stmt_execute($stmt);
        $done = true;
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<h2>Reset password</h2>
<?php if ($done): ?>
    <p class="success">Password changed. <a href="login.php">Log in</a></p>
<?php elseif (!$user): ?>
    <p class="error">This link is invalid or has expired. <a href="forgot_password.php">Get a new one</a></p>
<?php else: ?>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
        <label for="password">New password</label>
        <input type="password" id="password" name="password" minlength="8" maxlength="72" required>
        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>
        <button type="submit">Change password</button>
    </form>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
