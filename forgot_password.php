<?php
// Creates a reset link that is valid for 15 minutes
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$link = $message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && valid_token()) {
    $email = trim($_POST['email'] ?? '');
    $token = bin2hex(random_bytes(32));
    $hash  = hash('sha256', $token); // only the hash is stored

    $stmt = mysqli_prepare($conn, "UPDATE users SET reset_token = ?,
        reset_expires = NOW() + INTERVAL 15 MINUTE WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "ss", $hash, $email);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) === 1) {
        // The demo link is shown only on the server computer itself
        if (in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)) {
            $link = 'reset_password.php?token=' . $token;
        }
    }
    $message = 'If that email is registered, a reset link has been created.';
}
require_once __DIR__ . '/includes/header.php';
?>
<h2>Forgot password</h2>
<?php if ($message): ?><p class="success"><?= e($message) ?></p><?php endif; ?>
<?php if ($link): ?>
    <!-- DEMO ONLY: a real website would email this link, never show it -->
    <p>Demo (simulated email): <a href="<?= e($link) ?>">Reset your password</a></p>
<?php endif; ?>
<form method="post">
    <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
    <label for="email">Your email</label>
    <input type="email" id="email" name="email" required>
    <button type="submit">Get reset link</button>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
