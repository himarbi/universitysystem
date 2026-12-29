<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$hash = hash('sha256', $token);
$stmt = mysqli_prepare($conn, "SELECT t.user_id, u.university_id, u.status
    FROM activation_tokens t JOIN users u ON u.id = t.user_id
    WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > NOW()");
mysqli_stmt_bind_param($stmt, 's', $hash);
mysqli_stmt_execute($stmt);
$activation = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$error = '';
$done = false;

if ($activation && $activation['status'] === 'pending_activation'
    && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    if (!valid_token()) {
        $error = 'The form expired. Reload this page and try again.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Password must be 8 to 72 characters.';
    } elseif ($password !== $confirmation) {
        $error = 'The passwords do not match.';
    } else {
        try {
            mysqli_begin_transaction($conn);
            $stmt = mysqli_prepare($conn, "SELECT user_id FROM activation_tokens
                WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() FOR UPDATE");
            mysqli_stmt_bind_param($stmt, 's', $hash);
            mysqli_stmt_execute($stmt);
            $lockedToken = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            if (!$lockedToken || (int)$lockedToken['user_id'] !== (int)$activation['user_id']) {
                throw new RuntimeException('Activation token is no longer valid.');
            }
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, status = 'active'
                WHERE id = ? AND status = 'pending_activation'");
            mysqli_stmt_bind_param($stmt, 'si', $passwordHash, $activation['user_id']);
            mysqli_stmt_execute($stmt);
            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                throw new RuntimeException('Account is no longer pending activation.');
            }
            $stmt = mysqli_prepare($conn, "UPDATE activation_tokens SET used_at = NOW()
                WHERE token_hash = ? AND used_at IS NULL");
            mysqli_stmt_bind_param($stmt, 's', $hash);
            mysqli_stmt_execute($stmt);
            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                throw new RuntimeException('Activation token was already used.');
            }
            create_notification($conn, (int)$activation['user_id'], 'Account activated',
                'Your Ciribey University account is active and ready to use.', 'index.php');
            mysqli_commit($conn);
            log_activity($conn, $activation['user_id'], 'Completed first account activation');
            $done = true;
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($conn);
            error_log($e->getMessage());
            $error = 'Activation could not be completed. Request a new link from the university administrator.';
        } catch (RuntimeException $e) {
            mysqli_rollback($conn);
            $error = 'This activation link is no longer valid. Request a new link from the university administrator.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<h2>Activate university account</h2>
<?php if ($done): ?>
    <p class="success">Account activated. Your University ID is <strong><?= e($activation['university_id']) ?></strong>. You can now sign in.</p>
    <p><a class="button" href="login.php">Sign in</a></p>
<?php elseif (!$activation || $activation['status'] !== 'pending_activation'): ?>
    <p class="error">This activation link is invalid, expired, or already used. Contact the university administrator for a new link.</p>
<?php else: ?>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <p>University ID: <strong><?= e($activation['university_id']) ?></strong></p>
    <form method="post">
        <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
        <label for="password">Create password</label>
        <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required>
        <button type="submit">Activate account</button>
    </form>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
