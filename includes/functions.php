<?php
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/permissions.php';
// Helper functions used by all pages

// Make text safe to show in HTML (prevents script injection)
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function is_registration_link($link) {
    $path = parse_url((string)$link, PHP_URL_PATH);
    return is_string($path) && strtolower(basename($path)) === 'register.php';
}

// Read all settings into an array: ['site_name' => '...', ...]
function get_settings($conn) {
    $settings = [];
    $result = mysqli_query($conn, "SELECT name, value FROM settings");
    while ($row = mysqli_fetch_assoc($result)) {
        $settings[$row['name']] = $row['value'];
    }
    return $settings;
}

// Picture to show: the user's own upload, otherwise a default chosen by sex
function avatar_url($user, $base = '') {
    $file = basename($user['profile_picture'] ?? '');
    if ($file !== '' && $file !== 'default.png' && is_file(__DIR__ . '/../uploads/' . $file)) {
        return $base . 'uploads/' . $file;
    }
    $sex = $user['sex'] ?? '';
    $name = in_array($sex, ['male', 'female'], true) ? $sex : 'neutral';
    return $base . 'uploads/avatars/' . $name . '.svg';
}

// Profile button and dropdown for the logged-in user
function profile_menu($conn, $base) {
    $id = (int)($_SESSION['user_id'] ?? 0);
    $stmt = mysqli_prepare($conn, "SELECT first_name, last_name, sex, user_type, university_id, profile_picture
                                   FROM users WHERE id = ? AND status = 'active'");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$u) {
        return;
    }
    $admin = $base . 'admin/';
    ?>
    <details class="profile">
        <summary>
            <img class="avatar" src="<?= e(avatar_url($u, $base)) ?>" alt="">
            <span><?= e($u['first_name'] . ' ' . $u['last_name']) ?><small><?= e($u['university_id']) ?> · <?= e(role_label($u['user_type'])) ?></small></span>
            <span aria-hidden="true">▾</span>
        </summary>
        <div>
            <div class="profile-menu-identity">
                <strong><?= e($u['first_name'] . ' ' . $u['last_name']) ?></strong>
                <small><?= e(role_label($u['user_type'])) ?> · <?= e($u['university_id']) ?></small>
            </div>
            <a href="<?= e($admin) ?>index.php">Dashboard</a>
            <a href="<?= e($admin) ?>profile.php">View my profile</a>
            <a href="<?= e($admin) ?>users.php?edit=<?= $id ?>">Edit profile</a>
            <a href="<?= e($admin) ?>users.php?edit=<?= $id ?>#profile_picture">Change picture</a>
            <?php if (in_array($u['user_type'], ['superadmin', 'admin', 'registrar', 'dean'], true)): ?><a href="<?= e($admin) ?>applications.php">Applications</a><?php endif; ?>
            <a href="<?= e($base) ?>logout.php">Log out</a>
        </div>
    </details>
    <script>
    // Close the menu on an outside click or the Escape key
    const menu = document.querySelector('.profile');
    document.addEventListener('click', e => { if (!menu.contains(e.target)) menu.open = false; });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && menu.open) { menu.open = false; menu.querySelector('summary').focus(); }
    });
    </script>
    <?php
}

function notification_count($conn, $userId) {
    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    return (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
}
function notification_rows($conn, $userId, $limit = 6) {
    $limit = max(1, min(20, (int)$limit));
    $stmt = mysqli_prepare($conn, "SELECT id, title, body, link, created_at, read_at FROM notifications
        WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT $limit");
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}
function create_notification($conn, $userId, $title, $body, $link = null) {
    if ((int)$userId < 1 || trim((string)$title) === '' || strlen((string)$title) > 160
        || trim((string)$body) === '' || strlen((string)$body) > 500) {
        throw new InvalidArgumentException('Notification data is invalid.');
    }
    $stmt = mysqli_prepare($conn, 'INSERT INTO notifications (user_id, title, body, link) VALUES (?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'isss', $userId, $title, $body, $link);
    mysqli_stmt_execute($stmt);
}

// Page text: a line starting with "## " becomes a heading
function render_text($text) {
    foreach (preg_split('/\R/', $text) as $line) {
        if (strncmp($line, '## ', 3) === 0) {
            echo '<h3>' . e(substr($line, 3)) . '</h3>';
        } elseif (trim($line) !== '') {
            echo '<p>' . e($line) . '</p>';
        }
    }
}
function news_card($n) {
    $short = preg_match('/^.{100}(?=.)/us', $n['body'], $m) ? $m[0] . '…' : $n['body'];
    echo '<article><h3>' . e($n['title']) . '</h3><small>' . date('d M Y', strtotime($n['created_at'])) . '</small>';
    echo '<p>' . e($short) . '</p><p><a href="news.php?id=' . (int)$n['id'] . '">Read more<span class="skip"> about ' . e($n['title']) . '</span></a></p></article>';
}
// Cards for every faculty, with the number of departments
function faculty_cards($conn) {
    $result = mysqli_query($conn, "SELECT f.id, f.name, f.description, COUNT(d.id) AS n FROM faculties f
        LEFT JOIN departments d ON d.faculty_id = f.id AND d.status = 'active'
        WHERE f.status = 'active' GROUP BY f.id, f.name, f.description ORDER BY f.name");
    echo '<div class="cards">';
    foreach ($result as $f) {
        echo '<article><h3>' . e($f['name']) . '</h3><p>' . e($f['description']) . '</p><p>Departments: ' . (int)$f['n']
           . '</p><p><a href="faculties.php?id=' . (int)$f['id'] . '">View details</a></p></article>';
    }
    echo '</div>';
}

// Active quick links that the current visitor is allowed to see
function visible_links($conn) {
    $allowed = ['everyone'];
    $id = (int)($_SESSION['user_id'] ?? 0);
    if ($id && time() - $_SESSION['last_activity'] < TIMEOUT) {
        $stmt = mysqli_prepare($conn, "SELECT user_type FROM users WHERE id = ? AND status = 'active'");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if ($user) {
            $allowed[] = 'logged_in';
            if (is_admin($user) || $user['user_type'] === 'editor') { $allowed[] = 'staff'; }
        }
    }
    $result = mysqli_query($conn, "SELECT title, link, category, description, visibility
        FROM sidebar_links WHERE is_active = 'yes' ORDER BY position");
    return array_filter(mysqli_fetch_all($result, MYSQLI_ASSOC), fn($l) =>
        in_array($l['visibility'], $allowed, true) && !is_registration_link($l['link']));
}

// The one source of the site name: the "site_name" row in settings
function site_name() {
    global $conn;
    static $name = null;
    if ($name === null) {
        $name = get_settings($conn)['site_name'] ?? 'University';
    }
    return $name;
}
