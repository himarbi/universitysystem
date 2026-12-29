<?php
// What each registration type asks for. name => [label, input type, required]
$dob = ['Date of birth', 'date', true];
$qual = ['Academic qualification', 'text', true];
$years = ['Years of experience', 'number', true];
$job = ['Employment type', 'text', true];
const STAFF_ROLES = ['editor', 'registrar', 'finance', 'librarian'];
$types = [
    'student' => ['role' => 'user', 'title' => 'Student', 'icon' => '🎓', 'about' => 'Apply for a student account.', 'scope' => 'department', 'id' => false,
        'fields' => ['date_of_birth' => $dob, 'country' => ['Country', 'text', true], 'programme' => ['Academic programme', 'text', true],
                     'admission_year' => ['Admission year', 'number', true], 'level' => ['Academic level or year', 'text', true]]],
    'lecturer' => ['role' => 'lecturer', 'title' => 'Lecturer', 'icon' => '🧑‍🏫', 'about' => 'For teaching staff.', 'scope' => 'department', 'id' => false,
        'fields' => ['qualification' => $qual, 'specialization' => ['Specialization', 'text', true], 'experience' => $years,
                     'employment' => $job, 'personal_email' => ['Personal email', 'email', false]]],
    'head' => ['role' => 'department_head', 'title' => 'Department Head', 'icon' => '🏢', 'about' => 'Needs Dean or Super Admin approval.', 'scope' => 'department', 'id' => true,
        'fields' => ['qualification' => $qual, 'experience' => $years, 'appointment' => ['Appointment reference', 'text', false]]],
    'dean' => ['role' => 'dean', 'title' => 'Dean', 'icon' => '🏛️', 'about' => 'Needs Super Admin approval.', 'scope' => 'faculty', 'id' => true,
        'fields' => ['qualification' => $qual, 'experience' => $years, 'appointment' => ['Appointment reference', 'text', false]]],
    'staff' => ['role' => 'staff', 'title' => 'Staff', 'icon' => '💼', 'about' => 'Registry, finance, library and web staff.', 'scope' => null, 'id' => true,
        'fields' => ['office' => ['Department or office', 'text', true], 'job_title' => ['Job title', 'text', true], 'employment' => $job]],
];

// Who may decide an application. $app holds requested_role and faculty_id
function can_approve($conn, $actor, $app) {
    $role = $actor['user_type'];
    $wanted = $app['requested_role'];
    if ($role === 'superadmin') { return true; }
    if ($role === 'admin') { return in_array($wanted, ['user', 'lecturer', 'staff'], true); }
    if ($role === 'registrar') { return $wanted === 'user'; }
    if ($role === 'dean' && $wanted === 'department_head') {
        $stmt = mysqli_prepare($conn, "SELECT 1 FROM user_scopes WHERE user_id = ? AND faculty_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $actor['id'], $app['faculty_id']);
        mysqli_stmt_execute($stmt);
        return (bool)mysqli_fetch_row(mysqli_stmt_get_result($stmt));
    }
    return false;
}
