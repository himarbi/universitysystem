<?php
if (!isset($user)) { exit; } // no direct access
?>
<div class="grid">
<section class="box hero wide"><h2>Welcome, <?= e($user['first_name']) ?></h2>
    <p>University ID <?= e($user['university_id']) ?> · Student</p><a class="button" href="profile.php">View profile</a></section>
<?php
$enrollments = rows_prepared($conn, "SELECT c.code, c.name, e.status, d.name AS department
    FROM course_enrollments e JOIN courses c ON c.id = e.course_id
    JOIN departments d ON d.id = c.department_id
    WHERE e.student_id = ? ORDER BY c.code", 'i', [(int)$user['id']]);
$enrolledCount = total_prepared($conn, "SELECT COUNT(*) AS n FROM course_enrollments
    WHERE student_id = ? AND status = 'enrolled'", 'i', [(int)$user['id']]);
stat_card('Currently enrolled courses', $enrolledCount, 'book');
$courseStatus = chart_rows($conn, 'SELECT status AS label, COUNT(*) AS n FROM course_enrollments
    WHERE student_id = ? GROUP BY status ORDER BY status', 'i', [(int)$user['id']]);
panel('Announcements', news_items($conn, 4), 'half');
panel('Faculties', array_map(fn($f) => [$f['name'], (string)$f['description'], '../faculties.php'], rows($conn, "SELECT name, description FROM faculties WHERE status = 'active' ORDER BY name")), 'half');
panel('My courses', array_map(fn($course) => [
    $course['code'] . ' · ' . $course['name'], ucfirst($course['status']) . ' · ' . $course['department'], '',
], $enrollments), 'half');
bars('My course enrollment status', $courseStatus);
actions(['View profile' => 'profile.php', 'University news' => '../news.php', 'Contact university' => '../contact.php']);
echo '</div>';
