<?php
// Shows the logged-in user's own profile. No ID is taken from the address
require_once __DIR__ . '/top.php';

$stmt = mysqli_prepare($conn, "SELECT u.id, u.university_id, u.first_name, u.last_name, u.username,
    u.email, u.phone, u.sex, u.user_type, u.profile_picture, u.created_at,
    f.name AS faculty_name, d.name AS department_name,
    sp.programme, sp.admission_year, sp.academic_level,
    lp.specialization, lp.qualification, st.job_title, st.office
    FROM users u LEFT JOIN user_scopes s ON s.user_id = u.id
    LEFT JOIN faculties f ON f.id = s.faculty_id
    LEFT JOIN departments d ON d.id = s.department_id
    LEFT JOIN student_profiles sp ON sp.user_id = u.id
    LEFT JOIN lecturer_profiles lp ON lp.user_id = u.id
    LEFT JOIN staff_profiles st ON st.user_id = u.id
    WHERE u.id = ?");
mysqli_stmt_bind_param($stmt, "i", $user['id']);
mysqli_stmt_execute($stmt);
$me = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
?>
<section class="card">
    <img class="avatar large" src="<?= e(avatar_url($me, '../')) ?>" alt="Your profile picture">
    <h2><?= e($me['first_name'] . ' ' . $me['last_name']) ?></h2>
    <dl>
        <?php foreach (['University ID' => $me['university_id'], 'Username' => $me['username'],
                        'Email' => $me['email'], 'Phone' => $me['phone'],
                        'Gender' => ucfirst($me['sex']), 'Role' => role_label($me['user_type']),
                        'Faculty' => $me['faculty_name'] ?? 'Not assigned',
                        'Department' => $me['department_name'] ?? 'Not assigned',
                        'Programme' => $me['programme'] ?? '',
                        'Academic level' => $me['academic_level'] ?? '',
                        'Specialization' => $me['specialization'] ?? '',
                        'Qualification' => $me['qualification'] ?? '',
                        'Job title' => $me['job_title'] ?? '',
                        'Office' => $me['office'] ?? '',
                        'Registered' => date('d M Y', strtotime($me['created_at']))] as $label => $value): ?>
            <dt><?= $label ?></dt><dd><?= e($value) ?></dd>
        <?php endforeach; ?>
    </dl>
    <a class="button" href="users.php?edit=<?= (int)$me['id'] ?>">Edit profile</a>
    <p><a href="index.php">Back to dashboard</a></p>
</section>
</main>
</body>
</html>
