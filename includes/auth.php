<?php
// Session, access control and form tokens
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
const TIMEOUT = 300; // 5 minutes, in seconds

// Secret token placed in forms (CSRF protection)
function csrf_token() {
    if (empty($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['token'];
}

function valid_token() {
    return hash_equals(csrf_token(), $_POST['token'] ?? '');
}

// Remove the session data, the session cookie and the session itself
function end_session() {
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    session_destroy();
}

// Call at the top of every protected page. Returns the logged-in user
function require_login($conn, $touch = true) {
    if (empty($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit;
    }
    if (time() - $_SESSION['last_activity'] >= TIMEOUT) {
        end_session();
        header('Location: ../login.php?expired=1');
        exit;
    }
    // Check the database too, so a deactivated user is locked out at once
    $stmt = mysqli_prepare($conn, "SELECT id, university_id, first_name, user_type FROM users WHERE id = ? AND status = 'active'");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$user) {
        end_session();
        header('Location: ../login.php');
        exit;
    }
    if ($touch) {
        $_SESSION['last_activity'] = time(); // restart the 5 minutes
    }
    return $user;
}
