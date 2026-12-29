<?php
if (!isset($user)) { exit; }
$role = $user['user_type'];
$roleName = role_label($role);
$quickActions = ['My profile' => 'profile.php', 'University news' => '../news.php'];
echo '<div class="grid"><section class="box hero wide"><h2>Welcome, ' . e($user['first_name']) . '</h2><p>'
   . e($roleName) . ' · University ID ' . e($user['university_id']) . '</p></section>';

if ($role === 'lecturer') {
    $courseStats = chart_rows($conn, "SELECT c.code AS label, COUNT(DISTINCT e.student_id) AS n
        FROM lecturer_courses lc JOIN courses c ON c.id = lc.course_id
        JOIN departments d ON d.id = c.department_id JOIN faculties f ON f.id = d.faculty_id
        LEFT JOIN course_enrollments e ON e.course_id = c.id AND e.status = 'enrolled'
        WHERE lc.user_id = ? AND d.status = 'active' AND f.status = 'active'
        GROUP BY c.id, c.code ORDER BY c.code", 'i', [(int)$user['id']]);
    $lecturerCourses = rows_prepared($conn, "SELECT c.id, c.code, c.name, d.name AS department
        FROM lecturer_courses lc JOIN courses c ON c.id = lc.course_id
        JOIN departments d ON d.id = c.department_id JOIN faculties f ON f.id = d.faculty_id
        WHERE lc.user_id = ? AND d.status = 'active' AND f.status = 'active' ORDER BY c.code",
        'i', [(int)$user['id']]);
    $enrollmentCount = $courseStats === false ? 'Unavailable'
        : array_sum(array_map('intval', array_column($courseStats, 'n')));
    stat_card('Assigned courses', count($lecturerCourses), 'book');
    stat_card('Active student enrollments', $enrollmentCount, 'users');
    panel('Your courses', array_map(fn($course) => [
        $course['code'] . ' · ' . $course['name'], $course['department'], 'courses.php?id=' . (int)$course['id'],
    ], $lecturerCourses), 'half');
    bars('Active enrollments by course', $courseStats);
    $quickActions['Manage courses'] = 'courses.php';
} elseif (in_array($role, ['dean', 'department_head'], true)) {
    $departments = visible_departments($conn, $user);
    $courses = visible_courses($conn, $user);
    $courseIds = array_unique(array_map('intval', array_column($courses, 'id')));
    $scopeCondition = $role === 'dean' ? 'd.faculty_id = s.faculty_id' : 'd.id = s.department_id';
    $departmentStats = chart_rows($conn, "SELECT d.name AS label,
        COUNT(DISTINCT CASE WHEN e.status = 'enrolled' THEN e.student_id END) AS n
        FROM user_scopes s JOIN departments d ON $scopeCondition
        JOIN faculties f ON f.id = d.faculty_id
        LEFT JOIN courses c ON c.department_id = d.id
        LEFT JOIN course_enrollments e ON e.course_id = c.id
        WHERE s.user_id = ? AND d.status = 'active' AND f.status = 'active'
        GROUP BY d.id, d.name ORDER BY d.name", 'i', [(int)$user['id']]);
    if ($departmentStats !== false) {
        $departmentStats = array_values(array_filter($departmentStats, fn($item) => (int)$item['n'] > 0));
    }
    stat_card('Departments in scope', count($departments), 'building');
    stat_card('Courses in scope', count($courseIds), 'book');
    $enrollmentCount = $departmentStats === false ? 'Unavailable'
        : array_sum(array_map('intval', array_column($departmentStats, 'n')));
    stat_card('Active student enrollments', $enrollmentCount, 'users');
    panel('Your departments', array_map(fn($department) => [
        $department['name'], $department['code'] . ' · ' . $department['faculty'], 'area.php',
    ], $departments), 'half');
    bars('Active enrollments by department', $departmentStats);
    $quickActions['View departments'] = 'area.php';
    $quickActions['Manage courses'] = 'courses.php';
} elseif ($role === 'registrar') {
    $applicationStats = chart_rows($conn, "SELECT status AS label, COUNT(*) AS n FROM registrations
        WHERE requested_role = 'user' GROUP BY status ORDER BY status");
    $pendingApplications = total($conn, "SELECT COUNT(*) FROM registrations
        WHERE requested_role = 'user' AND status IN ('pending', 'info')");
    stat_card('Student applications to review', $pendingApplications, 'inbox', 'applications.php');
    bars('Student application status', $applicationStats);
    $quickActions['Review applications'] = 'applications.php';
} elseif ($role === 'finance') {
    echo '<section class="box wide"><h3>Finance records</h3><p class="empty-state">Fee and payment records are not available in the current portal database.</p></section>';
} elseif ($role === 'librarian') {
    echo '<section class="box wide"><h3>Library records</h3><p class="empty-state">A catalogue and borrowing records are not available in the current portal database.</p></section>';
} else {
    echo '<section class="box wide"><h3>' . e($roleName) . ' workspace</h3><p class="empty-state">No role-specific records are available in the current portal database.</p></section>';
}

panel('Announcements', news_items($conn, 4), 'half');
actions($quickActions + ['Quick links' => '../quicklinks.php']);
echo '</div>';
