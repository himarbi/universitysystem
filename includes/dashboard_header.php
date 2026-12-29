<header class="top">
    <?php
    $pageFile = basename($_SERVER['SCRIPT_NAME']);
    $pageTitles = [
        'index.php' => 'Dashboard', 'users.php' => 'User management', 'roles.php' => 'Roles and access',
        'invite.php' => 'Invitations', 'activity.php' => 'Activity log', 'courses.php' => 'Courses',
        'applications.php' => 'Applications', 'profile.php' => 'My profile', 'manage.php' => 'Management',
        'area.php' => 'My departments',
    ];
    $pageTitle = $pageTitles[$pageFile] ?? 'University portal';
    if ($pageFile === 'manage.php' && isset($tables[$_GET['t'] ?? ''])) {
        $pageTitle = $tables[$_GET['t']]['label'];
    }
    $unreadNotifications = notification_count($conn, (int)$user['id']);
    $notifications = notification_rows($conn, (int)$user['id']);
    ?>
    <button type="button" id="toggle" aria-label="Toggle dashboard navigation" aria-controls="dashboard-menu"><?= icon('menu') ?></button>
    <h1 class="top-title"><?= e($pageTitle) ?></h1>
    <input type="search" id="search" placeholder="Filter this page" aria-label="Filter this page">
    <details class="bell">
        <summary aria-label="Notifications<?= $unreadNotifications ? ', ' . $unreadNotifications . ' unread' : '' ?>">
            <?= icon('bell') ?>
            <?php if ($unreadNotifications): ?><span class="notification-count" aria-hidden="true"><?= $unreadNotifications > 99 ? '99+' : $unreadNotifications ?></span><?php endif; ?>
        </summary>
        <section class="notification-panel" aria-label="Notifications">
            <div class="notification-heading">
                <h2>Notifications</h2>
                <?php if ($unreadNotifications): ?>
                    <form method="post" action="notifications.php">
                        <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="read_all">
                        <input type="hidden" name="return_to" value="<?= e($pageFile) ?>">
                        <button type="submit">Mark all as read</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php if (!$notifications): ?>
                <p class="empty-state">You're all caught up.</p>
            <?php else: ?>
                <ul class="notification-list">
                    <?php foreach ($notifications as $notification): ?>
                        <li class="<?= $notification['read_at'] === null ? 'is-unread' : 'is-read' ?>">
                            <strong><?= e($notification['title']) ?></strong>
                            <p><?= e($notification['body']) ?></p>
                            <time datetime="<?= e(date('c', strtotime($notification['created_at']))) ?>"><?= e(date('M j, Y · g:i a', strtotime($notification['created_at']))) ?></time>
                            <div class="notification-actions">
                                <?php if ($notification['link'] !== null): ?><a href="<?= e($notification['link']) ?>">Open</a><?php endif; ?>
                                <?php if ($notification['read_at'] === null): ?>
                                    <form method="post" action="notifications.php">
                                        <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="read_one">
                                        <input type="hidden" name="notification_id" value="<?= (int)$notification['id'] ?>">
                                        <input type="hidden" name="return_to" value="<?= e($pageFile) ?>">
                                        <button type="submit">Mark as read</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </details>
    <?php profile_menu($conn, '../'); ?>
</header>
<script>
// Search hides table rows and list items that do not match
document.getElementById('search').oninput = e => {
    const word = e.target.value.toLowerCase();
    document.querySelectorAll('main tr + tr, main li').forEach(r => r.hidden = !r.textContent.toLowerCase().includes(word));
};
const navToggle = document.getElementById('toggle');
const navBackdrop = document.getElementById('sidebar-backdrop');
const sidebar = document.getElementById('dashboard-sidebar');
const mobileNavigation = window.matchMedia('(max-width: 900px)');
const navigationIsExpanded = () => mobileNavigation.matches
    ? document.body.classList.contains('toggled')
    : !document.body.classList.contains('toggled');
const setNavigationExpanded = expanded => {
    document.body.classList.toggle('toggled', mobileNavigation.matches ? expanded : !expanded);
    navToggle.setAttribute('aria-expanded', String(expanded));
    if (expanded && mobileNavigation.matches) {
        const firstLink = sidebar.querySelector('nav a');
        if (firstLink) { firstLink.focus(); }
    }
};
navToggle.setAttribute('aria-expanded', String(navigationIsExpanded()));
navToggle.onclick = () => setNavigationExpanded(!navigationIsExpanded());
navBackdrop.onclick = () => {
    setNavigationExpanded(false);
    navToggle.focus();
};
window.addEventListener('resize', () => navToggle.setAttribute('aria-expanded', String(navigationIsExpanded())));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && navigationIsExpanded() && mobileNavigation.matches) {
        setNavigationExpanded(false);
        navToggle.focus();
    }
    if (event.key === 'Escape') {
        const bell = document.querySelector('.bell');
        if (bell.open) { bell.open = false; bell.querySelector('summary').focus(); }
    }
});
document.addEventListener('click', event => {
    if (mobileNavigation.matches && navigationIsExpanded()
        && !sidebar.contains(event.target) && !navToggle.contains(event.target)) {
        setNavigationExpanded(false);
    }
    const bell = document.querySelector('.bell');
    if (bell.open && !bell.contains(event.target)) { bell.open = false; }
});
</script>
