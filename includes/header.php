<?php
// Top part of every public page: header, menu and sidebar
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$settings = get_settings($conn);
$menu     = mysqli_query($conn, "SELECT title, link FROM menu ORDER BY position");
$sidebar  = array_slice(visible_links($conn), 0, 6);
$logo     = 'uploads/' . basename($settings['logo']);
$loggedIn = !empty($_SESSION['user_id']) && time() - $_SESSION['last_activity'] < TIMEOUT;

// The address of the current page, to highlight it in the menu
$current = basename($_SERVER['SCRIPT_NAME']);
if (isset($_GET['page']) && is_string($_GET['page'])) {
    $current .= '?page=' . $_GET['page'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($settings['site_name']) ?></title>
    <link rel="stylesheet" href="css/style.css?v=<?= (int)filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body>
<a class="skip" href="#content">Skip to content</a>
<header class="site-header">
    <?php if (is_file(__DIR__ . '/../' . $logo)): ?>
        <img src="<?= e($logo) ?>" alt="University logo">
    <?php endif; ?>
    <div class="site-brand">
        <h1><?= e($settings['site_name']) ?></h1>
        <p><?= e($settings['tagline']) ?></p>
    </div>
</header>

<nav aria-label="Main menu">
    <?php
    // Menu rows come from the database. These links are gathered into drop-down groups
    $groupOf = ['index.php?page=about' => 'About', 'contact.php' => 'About',
                'faculties.php' => 'Academics', 'departments.php' => 'Academics', 'index.php?page=admissions' => 'Academics'];
    $items = [];
    $links = mysqli_fetch_all($menu, MYSQLI_ASSOC);
    if (!in_array('departments.php', array_column($links, 'link'), true)) {
        $links[] = ['title' => 'Departments', 'link' => 'departments.php'];
    }
    foreach ($links as $item) {
        if (is_registration_link($item['link']) || $loggedIn && $item['link'] === 'login.php') { continue; }
        $group = $groupOf[$item['link']] ?? null;
        if ($group) {
            $items[$group]['children'][] = $item;
        } else {
            $items[] = $item; // any other link stays on the bar
        }
    }
    $active = fn($link) => $link === $current ? ' class="active" aria-current="page"' : '';
    foreach ($items as $name => $item): ?>
        <?php if (isset($item['children'])): ?>
            <details class="drop">
                <summary<?= in_array($current, array_column($item['children'], 'link'), true) ? ' class="active"' : '' ?>><?= e($name) ?> <span aria-hidden="true">▾</span></summary>
                <div>
                    <?php foreach ($item['children'] as $child): ?>
                        <a href="<?= e($child['link']) ?>"<?= $active($child['link']) ?>><?= e($child['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php else: ?>
            <a href="<?= e($item['link']) ?>"<?= $active($item['link']) ?>><?= e($item['title']) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($loggedIn) { profile_menu($conn, ''); } ?>
</nav>
<script>
// Only one group stays open. An outside click or Escape closes it
document.addEventListener('click', e => document.querySelectorAll('.drop[open]').forEach(d => { if (!d.contains(e.target)) d.open = false; }));
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.drop[open]').forEach(d => { d.open = false; d.querySelector('summary').focus(); });
});
</script>

<div class="wrapper">
    <aside>
        <h2>Quick links</h2>
        <?php foreach ($sidebar as $item): ?>
            <a href="<?= e($item['link']) ?>"><?= e($item['title']) ?></a>
        <?php endforeach; ?>
        <a href="quicklinks.php">All quick links</a>
    </aside>
    <main id="content">
