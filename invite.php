<?php
// The invited person sets up the account. Role and scope come from the database
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/identifiers.php';
$token = is_string($_GET['token'] ?? '') ? ($_GET['token'] ?? '') : '';
$hash = hash('sha256', $token);
$stmt = mysqli_prepare($conn, "SELECT * FROM invitations WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()");
mysqli_stmt_bind_param($stmt, "s", $hash);
mysqli_stmt_execute($stmt);
$invite = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$error = '';
$done = false;
$newUniversityId = '';
$f = [];
foreach (['first_name', 'last_name', 'sex', 'phone', 'username'] as $k) { $f[$k] = trim($_POST[$k] ?? ''); }

if ($invite && $_SERVER['REQUEST_METHOD'] === 'POST' && valid_token()) {
    $password = $_POST['password'] ?? '';
    if ($f['first_name'] === '' || $f['last_name'] === '' || !in_array($f['sex'], ['male', 'female'], true)
        || !preg_match('/^\+?[0-9 ]{7,20}$/', $f['phone']) || !preg_match('/^\w{4,30}$/', $f['username'])
        || strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Fill in every field. Username: 4+ characters. Password: 8 to 72.';
    } else {
        try {
            mysqli_begin_transaction($conn);
            $stmt = mysqli_prepare($conn, "SELECT * FROM invitations
                WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() FOR UPDATE");
            mysqli_stmt_bind_param($stmt, 's', $hash);
            mysqli_stmt_execute($stmt);
            $lockedInvite = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            if (!$lockedInvite) { throw new RuntimeException('Invitation is no longer valid.'); }
            $invite = $lockedInvite;
            if ($invite['role'] === 'dean') {
                $stmt = mysqli_prepare($conn, "SELECT id FROM faculties WHERE id = ? AND status = 'active' FOR UPDATE");
                mysqli_stmt_bind_param($stmt, 'i', $invite['faculty_id']);
            } elseif ($invite['role'] === 'department_head') {
                $stmt = mysqli_prepare($conn, "SELECT d.id, d.faculty_id FROM departments d
                    JOIN faculties f ON f.id = d.faculty_id
                    WHERE d.id = ? AND d.status = 'active' AND f.status = 'active' FOR UPDATE");
                mysqli_stmt_bind_param($stmt, 'i', $invite['department_id']);
            } else {
                $stmt = null;
            }
            if ($stmt) {
                mysqli_stmt_execute($stmt);
                $activeScope = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                if (!$activeScope) {
                    throw new RuntimeException('Invitation assignment is no longer active.');
                }
                if ($invite['role'] === 'department_head') {
                    $invite['faculty_id'] = (int)$activeScope['faculty_id'];
                }
            }
            $pw = password_hash($password, PASSWORD_DEFAULT);
            $newUniversityId = generate_university_id($conn, $invite['role']);
            $stmt = mysqli_prepare($conn, "INSERT INTO users
                (first_name, last_name, sex, username, password, phone, email, university_id, user_type, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
            mysqli_stmt_bind_param($stmt, "sssssssss", $f['first_name'], $f['last_name'], $f['sex'],
                $f['username'], $pw, $f['phone'], $invite['email'], $newUniversityId, $invite['role']);
            mysqli_stmt_execute($stmt);
            $newId = mysqli_insert_id($conn);
            if ($invite['faculty_id'] || $invite['department_id']) {
                $stmt = mysqli_prepare($conn, "INSERT INTO user_scopes (user_id, faculty_id, department_id) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iii", $newId, $invite['faculty_id'], $invite['department_id']);
                mysqli_stmt_execute($stmt);
            }
            $stmt = mysqli_prepare($conn, "UPDATE invitations SET used_at = NOW() WHERE token_hash = ? AND used_at IS NULL");
            mysqli_stmt_bind_param($stmt, "s", $hash);
            mysqli_stmt_execute($stmt);
            if (mysqli_stmt_affected_rows($stmt) !== 1) { throw new mysqli_sql_exception('used'); }
            mysqli_commit($conn);
            log_activity($conn, $newId, 'Accepted invitation');
            $done = true;
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($conn);
            $error = 'Could not create the account. The username or email may be taken.';
        } catch (RuntimeException $e) {
            mysqli_rollback($conn);
            $error = 'This invitation is no longer valid or its organizational assignment is inactive.';
        }
    }
}
require_once __DIR__ . '/includes/header.php';
echo '<h2>Accept invitation</h2>';
if ($done) {
    echo '<p class="success">Account created. Your University ID is <strong>' . e($newUniversityId)
       . '</strong>. <a href="login.php">Log in</a></p>';
} elseif (!$invite) {
    echo '<p class="error">This invitation is invalid, used or expired.</p>';
} else {
    echo '<p>' . e($invite['email']) . ' · ' . e(role_label($invite['role'])) . '</p>' . ($error ? '<p class="error">' . e($error) . '</p>' : '');
    echo '<form method="post"><input type="hidden" name="token" value="' . e(csrf_token()) . '">';
    foreach (['first_name' => 'First name', 'last_name' => 'Last name', 'phone' => 'Phone', 'username' => 'Username'] as $k => $label) {
        echo "<label for=\"$k\">$label</label><input id=\"$k\" name=\"$k\" required value=\"" . e($f[$k]) . '">';
    }
    echo '<label for="sex">Sex</label><select id="sex" name="sex"><option value="male">Male</option><option value="female">Female</option></select>';
    echo '<label for="password">Password</label><input type="password" id="password" name="password" minlength="8" required><button>Create account</button></form>';
}
require_once __DIR__ . '/includes/footer.php';
