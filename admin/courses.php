<?php
// Lecturers see assigned courses. Heads and admins also add courses and assign lecturers
require_once __DIR__ . '/top.php';
$role = $user['user_type'];
if (!is_admin($user) && !in_array($role, ['dean', 'department_head', 'lecturer'], true)) { deny($conn, $user); }
$manage = is_admin($user) || in_array($role, ['dean', 'department_head'], true);
$id = (int)($_GET['id'] ?? 0);
if ($id && !can_access_course($conn, $user, $id)) { deny($conn, $user); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && valid_token()) {
    if (!$manage) { deny($conn, $user); }
    try {
        if (isset($_POST['update_course'])) {
            $course = (int)($_POST['update_course'] ?? 0);
            if (!can_access_course($conn, $user, $course)) { deny($conn, $user); }
            $code = strtoupper(trim(is_string($_POST['code'] ?? null) ? $_POST['code'] : ''));
            $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
            if (!preg_match('/^[A-Z0-9][A-Z0-9-]{1,19}$/', $code) || $name === '' || strlen($name) > 100) {
                throw new InvalidArgumentException('invalid course data');
            }
            $stmt = mysqli_prepare($conn, "UPDATE courses SET code = ?, name = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'ssi', $code, $name, $course);
        } elseif (isset($_POST['code'])) {
            $dept = (int)($_POST['department'] ?? 0);
            if (!can_access_department($conn, $user, $dept)) { deny($conn, $user); }
            $code = strtoupper(trim(is_string($_POST['code'] ?? null) ? $_POST['code'] : ''));
            $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
            if (!preg_match('/^[A-Z0-9][A-Z0-9-]{1,19}$/', $code) || $name === '' || strlen($name) > 100) {
                throw new InvalidArgumentException('invalid course data');
            }
            $stmt = mysqli_prepare($conn, "INSERT INTO courses (department_id, code, name) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iss", $dept, $code, $name);
        } else {
            $course = (int)($_POST['course'] ?? 0);
            $lecturer = (int)($_POST['lecturer'] ?? 0);
            if (!can_access_course($conn, $user, $course)) { deny($conn, $user); }
            $stmt = mysqli_prepare($conn, "SELECT u.id FROM users u
                JOIN user_scopes s ON s.user_id = u.id
                JOIN courses c ON c.department_id = s.department_id
                WHERE u.id = ? AND c.id = ? AND u.user_type = 'lecturer' AND u.status = 'active'");
            mysqli_stmt_bind_param($stmt, 'ii', $lecturer, $course);
            mysqli_stmt_execute($stmt);
            if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
                throw new InvalidArgumentException('lecturer is not active');
            }
            $stmt = mysqli_prepare($conn, "REPLACE INTO lecturer_courses (course_id, user_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, 'ii', $course, $lecturer);
        }
        mysqli_stmt_execute($stmt);
        log_activity($conn, $user['id'], 'Changed courses');
        echo '<p class="success">Saved.</p>';
    } catch (InvalidArgumentException $e) {
        echo '<p class="error">Not saved. Choose a valid active lecturer, active department, unique course code, and course name.</p>';
    } catch (mysqli_sql_exception $e) {
        echo '<p class="error">Not saved. Fill in both fields and use a new course code.</p>';
    }
}
$token = '<input type="hidden" name="token" value="' . e(csrf_token()) . '">';
$lecturers = mysqli_fetch_all(mysqli_query($conn, "SELECT u.id, u.university_id, u.first_name, u.last_name,
    s.department_id FROM users u JOIN user_scopes s ON s.user_id = u.id
    WHERE u.user_type = 'lecturer' AND u.status = 'active'"), MYSQLI_ASSOC);
echo '<h2>Courses</h2><div class="grid">';
$courses = visible_courses($conn, $user);
foreach ($courses as $c) {
    if ($id && $id !== (int)$c['id']) { continue; }
    echo '<section class="box half"><h3><a href="courses.php?id=' . (int)$c['id'] . '">' . e($c['code'] . ' · ' . $c['name']) . '</a></h3>';
    if ($manage) {
        echo '<form method="post">' . $token . '<input type="hidden" name="update_course" value="' . (int)$c['id']
           . '"><label>Course code <input name="code" maxlength="20" required value="' . e($c['code']) . '"></label>'
           . '<label>Course name <input name="name" maxlength="100" required value="' . e($c['name']) . '"></label>'
           . '<button>Save course</button></form>';
        echo '<form method="post">' . $token . '<input type="hidden" name="course" value="' . (int)$c['id'] . '"><select name="lecturer" aria-label="Lecturer"><option value="">Choose lecturer</option>';
        foreach ($lecturers as $l) {
            if ((int)$l['department_id'] !== (int)$c['department_id']) { continue; }
            echo '<option value="' . $l['id'] . '"' . ($l['id'] == $c['lecturer'] ? ' selected' : '') . '>'
               . e($l['university_id'] . ' · ' . $l['first_name'] . ' ' . $l['last_name']) . '</option>';
        }
        echo '</select> <button>Assign</button></form>';
    }
    echo '</section>';
}
echo $courses ? '' : '<p>No courses yet.</p>';
if ($manage) {
    echo '<form method="post" class="box wide"><h3>Add course</h3>' . $token . '<input name="code" maxlength="20" placeholder="Code" required aria-label="Code"> <input name="name" maxlength="100" placeholder="Course name" required aria-label="Course name"> <select name="department" aria-label="Department">';
    foreach (visible_departments($conn, $user) as $d) { echo '<option value="' . $d['id'] . '">' . e($d['name']) . '</option>'; }
    echo '</select> <button>Add</button></form>';
}
echo '</div></main></body></html>';
