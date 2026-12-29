<?php
function configured_identifier_setting($conn, $setting) {
    $stmt = mysqli_prepare($conn, "SELECT value FROM settings WHERE name = ?");
    mysqli_stmt_bind_param($stmt, 's', $setting);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$row) {
        throw new RuntimeException('Identifier setting is missing.');
    }
    return $row['value'];
}

function configured_identifier_prefix($conn, $setting) {
    $prefix = configured_identifier_setting($conn, $setting);
    if (!preg_match('/^[A-Z0-9]{2,8}$/', $prefix)) {
        throw new RuntimeException('Identifier prefix settings are invalid.');
    }
    return $prefix;
}

function next_identifier_sequence($conn, $entity, $period = 0) {
    $stmt = mysqli_prepare($conn, "INSERT INTO identifier_sequences (entity, period, next_value)
        VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE next_value = next_value");
    mysqli_stmt_bind_param($stmt, 'si', $entity, $period);
    mysqli_stmt_execute($stmt);

    $stmt = mysqli_prepare($conn, "SELECT next_value FROM identifier_sequences
        WHERE entity = ? AND period = ? FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'si', $entity, $period);
    mysqli_stmt_execute($stmt);
    $next = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$next) {
        throw new RuntimeException('Identifier sequence could not be allocated.');
    }

    $value = (int)$next['next_value'];
    $stmt = mysqli_prepare($conn, "UPDATE identifier_sequences
        SET next_value = next_value + 1 WHERE entity = ? AND period = ?");
    mysqli_stmt_bind_param($stmt, 'si', $entity, $period);
    mysqli_stmt_execute($stmt);
    return $value;
}

function generate_university_id($conn, $role) {
    $settings = [
        'user' => 'student',
        'lecturer' => 'lecturer',
        'department_head' => 'department_head',
        'dean' => 'dean',
        'registrar' => 'registrar',
        'finance' => 'finance',
        'librarian' => 'librarian',
        'editor' => 'editor',
        'admin' => 'admin',
        'superadmin' => 'admin',
    ];
    if (!isset($settings[$role])) {
        throw new InvalidArgumentException('Cannot generate an identifier for this role.');
    }

    $year = (int)date('Y');
    $prefix = configured_identifier_prefix($conn, 'university_id_prefix_' . $settings[$role]);
    $sequence = next_identifier_sequence($conn, 'user:' . $prefix, $year);
    $format = configured_identifier_setting($conn, 'university_id_format');
    if (!preg_match('/^[A-Za-z0-9{}-]+$/', $format)) {
        throw new RuntimeException('University ID format contains unsupported characters.');
    }
    foreach (['prefix', 'year', 'sequence'] as $placeholder) {
        if (substr_count($format, '{' . $placeholder . '}') !== 1) {
            throw new RuntimeException('University ID format must contain each placeholder once.');
        }
    }
    $identifier = str_replace(
        ['{prefix}', '{year}', '{sequence}'],
        [$prefix, sprintf('%04d', $year), (string)$sequence],
        $format
    );
    if (strlen($identifier) > 32) {
        throw new RuntimeException('Generated University ID exceeds the database limit.');
    }
    return $identifier;
}

function generate_faculty_code($conn) {
    $prefix = configured_identifier_prefix($conn, 'faculty_code_prefix');
    return $prefix . '-' . sprintf('%03d', next_identifier_sequence($conn, 'faculty'));
}

function generate_department_code($conn) {
    $prefix = configured_identifier_prefix($conn, 'department_code_prefix');
    return $prefix . '-' . sprintf('%05d', next_identifier_sequence($conn, 'department'));
}
