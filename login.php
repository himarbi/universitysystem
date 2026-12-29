<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';
$identifier = $_COOKIE['remember_user'] ?? ''; // filled in by "Remember me"

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim(is_string($_POST['identifier'] ?? null) ? $_POST['identifier'] : '');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!valid_token()) {
        $error = 'The form expired. Please try again.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Enter your email, University ID, or username and password.';
    } elseif (too_many_failures($conn)) {
        $error = 'Too many failed attempts. Please wait 15 minutes.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, password, status FROM users
            WHERE username = ? OR email = ? OR university_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "sss", $identifier, $identifier, $identifier);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($user && $user['status'] === 'active' && password_verify($password, $user['password'])) {
            log_activity($conn, $user['id'], 'Logged in');
            session_regenerate_id(true); // new session ID after login
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['last_activity'] = time();

            // Cookie lasts 30 days, or is deleted if the box is unticked
            $expires = isset($_POST['remember']) ? time() + 30 * 24 * 3600 : time() - 3600;
            setcookie('remember_user', $identifier, ['expires' => $expires, 'httponly' => true, 'samesite' => 'Lax']);

            header('Location: admin/index.php');
            exit;
        }
        log_activity($conn, $user['id'] ?? null, $user && password_verify($password, $user['password']) ? 'Inactive account login' : 'Failed login');
        $waiting = ['pending' => 'is waiting for approval', 'info' => 'needs more information', 'rejected' => 'was not approved'];
        // Only someone who knows the password is told the application status
        if ($user && password_verify($password, $user['password'])) {
            $stmt = mysqli_prepare($conn, "SELECT status, comment FROM registrations WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $user['id']);
            mysqli_stmt_execute($stmt);
            $app = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        }
        $error = 'Wrong username or password, or the account is not active.';
        if (isset($app, $waiting[$app['status']])) {
            $error = 'Your application ' . $waiting[$app['status']] . '. ' . ($app['comment'] ?? '');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<h2>Log in</h2>
<?php if (isset($_GET['expired'])): ?>
    <p class="error">Your session expired after 5 minutes of inactivity. Please log in again.</p>
<?php endif; ?>
<?php if (isset($_GET['account'])): ?>
    <p class="success">University accounts are created by an authorized administrator. Contact your university office if you need access.</p>
<?php endif; ?>
<p>Need portal access? Contact your university administrator or Registrar. Accounts are created by authorized university staff.</p>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>

<form method="post" action="login.php">
    <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
    <label for="identifier">Email, University ID, or username</label>
    <input type="text" id="identifier" name="identifier" autocomplete="username" required value="<?= e($identifier) ?>">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>
    <label><input type="checkbox" name="remember" style="width:auto" <?= isset($_COOKIE['remember_user']) ? 'checked' : '' ?>> Remember me</label>
    <button type="submit">Sign In</button>
</form>
<p><a href="forgot_password.php">Forgot password?</a></p>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
