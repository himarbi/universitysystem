<?php
// Public homepage and database-driven text pages (e.g. index.php?page=about)
require_once __DIR__ . '/includes/header.php';

$slug = $_GET['page'] ?? 'home';
if (!is_string($slug)) {
    $slug = 'home';
}

$stmt = mysqli_prepare($conn, "SELECT title, content FROM pages WHERE slug = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $slug);
mysqli_stmt_execute($stmt);
$page = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$page) {
    http_response_code(404);
    echo '<section class="page-empty"><span class="eyebrow">PAGE NOT FOUND</span><h2>We could not find that page</h2><p>The page may have moved or is not available yet.</p><a class="button" href="index.php">Return to homepage</a></section>';
} elseif ($slug === 'about') {
    // About page: editorial layout powered by existing database content.
    $aboutStats = [];
    foreach (['faculties' => 'Faculties', 'departments' => 'Departments'] as $table => $label) {
        $countResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM {$table}");
        $aboutStats[] = ['label' => $label, 'value' => (int)mysqli_fetch_assoc($countResult)['total']];
    }
    $aboutFacultyResult = mysqli_query($conn, "SELECT f.id, f.name, f.description, COUNT(d.id) AS department_count
        FROM faculties f LEFT JOIN departments d ON d.faculty_id = f.id AND d.status = 'active'
        WHERE f.status = 'active'
        GROUP BY f.id, f.name, f.description ORDER BY f.name LIMIT 6");
    $aboutSections = [];
    foreach (['vision', 'mission', 'values', 'history'] as $sectionSlug) {
        $sectionStmt = mysqli_prepare($conn, "SELECT title, content FROM pages WHERE slug = ? LIMIT 1");
        mysqli_stmt_bind_param($sectionStmt, 's', $sectionSlug);
        mysqli_stmt_execute($sectionStmt);
        $sectionData = mysqli_fetch_assoc(mysqli_stmt_get_result($sectionStmt));
        if ($sectionData) $aboutSections[$sectionSlug] = $sectionData;
    }
    ?>
    <div class="about-page">
        <section class="about-hero">
            <div class="about-hero-copy">
                <span class="eyebrow">GET TO KNOW US</span>
                <h2><?= e($page['title']) ?></h2>
                <p class="about-lead">Discover the academic community, learning environment and opportunities at <?= e(site_name()) ?>.</p>
                <div class="hero-actions">
                    <a class="button" href="faculties.php">Explore faculties <span aria-hidden="true">→</span></a>
                    <a class="button button-outline" href="index.php?page=admissions">Admissions information</a>
                </div>
            </div>
        </section>

        <section class="about-overview">
            <div class="about-overview-copy"><span class="eyebrow">WHO WE ARE</span><h3>A place to build knowledge and possibility</h3><div class="prose"><?php render_text($page['content']); ?></div></div>
            <div class="about-stat-grid">
                <?php foreach ($aboutStats as $stat): ?><div class="about-stat"><strong><?= number_format($stat['value']) ?></strong><span><?= e($stat['label']) ?></span></div><?php endforeach; ?>
            </div>
        </section>

        <?php if ($aboutSections): ?>
        <section class="about-principles">
            <div class="section-heading"><div><span class="eyebrow">WHAT GUIDES US</span><h2>Our principles and story</h2><p>Learn more about the ideas and commitments that shape the university.</p></div></div>
            <div class="about-principle-grid">
                <?php $principleIcons = ['vision' => '◎', 'mission' => '↗', 'values' => '✦', 'history' => '◷']; ?>
                <?php foreach ($aboutSections as $sectionKey => $section): ?>
                    <article class="about-principle-card"><span class="about-principle-icon" aria-hidden="true"><?= $principleIcons[$sectionKey] ?></span><h3><?= e($section['title']) ?></h3><div class="prose"><?php render_text($section['content']); ?></div></article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="about-faculties">
            <div class="section-heading"><div><span class="eyebrow">OUR ACADEMIC COMMUNITY</span><h2>Explore our faculties</h2><p>Discover the academic areas and departments represented in our university.</p></div><a class="text-link" href="faculties.php">All faculties <span aria-hidden="true">→</span></a></div>
            <div class="home-faculty-grid">
                <?php if (mysqli_num_rows($aboutFacultyResult) > 0): ?>
                    <?php $aboutIcons = ['⌘', '◈', '▤', '⌁', '✧', '◎']; $aboutIndex = 0; ?>
                    <?php while ($faculty = mysqli_fetch_assoc($aboutFacultyResult)): ?>
                        <article class="home-faculty-card"><div class="faculty-icon" aria-hidden="true"><?= $aboutIcons[$aboutIndex % count($aboutIcons)] ?></div><span class="card-kicker">FACULTY</span><h3><?= e($faculty['name']) ?></h3><p><?= e($faculty['description'] ?: 'Explore departments and academic opportunities within this faculty.') ?></p><div class="faculty-card-footer"><span><?= (int)$faculty['department_count'] ?> departments</span><a href="faculties.php?id=<?= (int)$faculty['id'] ?>">Explore <span aria-hidden="true">→</span></a></div></article>
                        <?php $aboutIndex++; ?>
                    <?php endwhile; ?>
                <?php else: ?><div class="empty-state">Faculty information will be added here when it is available.</div><?php endif; ?>
            </div>
        </section>
        <section class="about-cta"><div><span class="eyebrow">TAKE THE NEXT STEP</span><h2>Find your place at <?= e(site_name()) ?></h2><p>Explore academic areas and review the information available to prospective students.</p></div><a class="button" href="index.php?page=admissions">Explore admissions <span aria-hidden="true">→</span></a></section>
    </div>
    <?php
} elseif ($slug === 'admissions') {
    // Admissions content remains editable through the existing pages table.
    $admissionFacultyCount = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM faculties WHERE status = 'active'"))['total'];
    $admissionDepartmentCount = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM departments d
        JOIN faculties f ON f.id = d.faculty_id
        WHERE d.status = 'active' AND f.status = 'active'"))['total'];
    ?>
    <div class="admissions-page">
        <section class="admissions-hero">
            <div class="admissions-hero-copy">
                <span class="eyebrow">YOUR JOURNEY STARTS HERE</span>
                <h2><?= e($page['title']) ?></h2>
                <p>Explore the admissions information published by <?= e(site_name()) ?> and take the next step toward joining its academic community.</p>
                <div class="hero-actions">
                    <a class="button" href="contact.php">Contact admissions <span aria-hidden="true">→</span></a>
                    <a class="button button-outline" href="faculties.php">Explore faculties</a>
                </div>
            </div>
        </section>

        <section class="admissions-stats" aria-label="Academic overview">
            <div><strong><?= number_format($admissionFacultyCount) ?></strong><span>Faculties</span></div>
            <div><strong><?= number_format($admissionDepartmentCount) ?></strong><span>Departments</span></div>
        </section>

        <section class="admissions-content-section">
            <div class="admissions-section-heading"><span class="eyebrow">ADMISSION INFORMATION</span><h3>Everything starts with clear information</h3><p>Review the official information below. For details that are not published here, contact the university directly.</p></div>
            <article class="admissions-information-card">
                <div class="admissions-information-icon" aria-hidden="true">↗</div>
                <div class="admissions-information-copy"><h3><?= e($page['title']) ?> details</h3><div class="prose admissions-prose"><?php render_text($page['content']); ?></div></div>
            </article>
        </section>

        <section class="admissions-next-steps">
            <div><span class="eyebrow">EXPLORE YOUR OPTIONS</span><h3>Choose an academic direction</h3><p>Browse the faculties and departments currently listed in the university directory.</p></div>
            <a class="button button-light" href="faculties.php">Browse faculties <span aria-hidden="true">→</span></a>
        </section>
        <section class="admissions-contact-row"><div><span class="eyebrow">NEED MORE INFORMATION?</span><h3>Speak with the university</h3><p>Ask about application details, programmes, fees or important dates.</p></div><a class="text-link" href="contact.php">Go to Contact page <span aria-hidden="true">→</span></a></section>
    </div>
    <?php
} elseif ($slug !== 'home') {
    // Other text pages remain database-driven and editable from the dashboard.
    echo '<section class="content-page"><span class="eyebrow">CIRIBEY UNIVERSITY</span><h2>' . e($page['title']) . '</h2><div class="prose">';
    render_text($page['content']);
    echo '</div><a class="text-link" href="index.php">← Back to homepage</a></section>';
} else {
    // Homepage content is drawn from the existing pages, faculties and news tables.
    $stats = [];
    $statQueries = [
        'Faculties' => "SELECT COUNT(*) AS total FROM faculties WHERE status = 'active'",
        'Departments' => "SELECT COUNT(*) AS total FROM departments d JOIN faculties f ON f.id = d.faculty_id
            WHERE d.status = 'active' AND f.status = 'active'",
        'News & updates' => 'SELECT COUNT(*) AS total FROM news',
    ];
    foreach ($statQueries as $label => $sql) {
        $countResult = mysqli_query($conn, $sql);
        $stats[] = ['label' => $label, 'value' => (int)mysqli_fetch_assoc($countResult)['total']];
    }

    $facultyResult = mysqli_query($conn, "SELECT f.id, f.name, f.description, COUNT(d.id) AS department_count
        FROM faculties f LEFT JOIN departments d ON d.faculty_id = f.id AND d.status = 'active'
        WHERE f.status = 'active'
        GROUP BY f.id, f.name, f.description ORDER BY f.name LIMIT 3");
    $newsResult = mysqli_query($conn, "SELECT id, title, body, created_at FROM news ORDER BY created_at DESC LIMIT 3");
    $why = mysqli_fetch_assoc(mysqli_query($conn, "SELECT title, content FROM pages WHERE slug = 'why' LIMIT 1"));
    ?>
    <div class="home-page">
        <section class="home-hero">
            <div class="hero-copy">
                <span class="eyebrow">WELCOME TO CIRIBEY UNIVERSITY</span>
                <h2><?= e($page['title']) ?></h2>
                <p><?= nl2br(e($page['content'])) ?></p>
                <div class="hero-actions">
                    <a class="button" href="index.php?page=admissions">Explore admissions <span aria-hidden="true">→</span></a>
                    <a class="button button-outline" href="faculties.php">Explore faculties</a>
                </div>
                <div class="hero-note"><span class="hero-note-dot"></span> Learning, discovery and opportunity</div>
            </div>
        </section>

        <section class="home-stats" aria-label="University overview">
            <?php foreach ($stats as $stat): ?>
                <div class="stat-item"><strong><?= number_format($stat['value']) ?></strong><span><?= e($stat['label']) ?></span></div>
            <?php endforeach; ?>
        </section>

        <section class="home-section intro-section">
            <div class="section-heading">
                <div><span class="eyebrow">ABOUT CIRIBEY</span><h2>Education with purpose</h2></div>
                <a class="text-link" href="index.php?page=about">Discover our university <span aria-hidden="true">→</span></a>
            </div>
            <p class="section-lead"><?= e(site_name()) ?> brings learning and opportunity together. Explore our academic community, discover areas of study and find the information you need to take your next step.</p>
        </section>

        <section class="home-section">
            <div class="section-heading">
                <div><span class="eyebrow">ACADEMIC COMMUNITY</span><h2>Explore our faculties</h2><p>Discover the academic areas that shape our university.</p></div>
                <a class="text-link" href="faculties.php">View all faculties <span aria-hidden="true">→</span></a>
            </div>
            <div class="home-faculty-grid">
                <?php if (mysqli_num_rows($facultyResult) > 0): ?>
                    <?php $icons = ['⌘', '◈', '▤']; $i = 0; ?>
                    <?php while ($faculty = mysqli_fetch_assoc($facultyResult)): ?>
                        <article class="home-faculty-card">
                            <div class="faculty-icon" aria-hidden="true"><?= $icons[$i % count($icons)] ?></div>
                            <span class="card-kicker">FACULTY</span>
                            <h3><?= e($faculty['name']) ?></h3>
                            <p><?= e($faculty['description'] ?: 'Explore departments and academic opportunities within this faculty.') ?></p>
                            <div class="faculty-card-footer"><span><?= (int)$faculty['department_count'] ?> departments</span><a href="faculties.php?id=<?= (int)$faculty['id'] ?>" aria-label="Explore <?= e($faculty['name']) ?>">Explore <span aria-hidden="true">→</span></a></div>
                        </article>
                        <?php $i++; ?>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">Faculty information will be published here soon.</div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($why): ?>
            <section class="home-why">
                <div class="why-heading"><span class="eyebrow">THE CIRIBEY EXPERIENCE</span><h2><?= e($why['title']) ?></h2><p>Get to know the principles and opportunities that guide our university community.</p><a class="button button-light" href="index.php?page=about">Learn more about us</a></div>
                <div class="why-content prose"><?php render_text($why['content']); ?></div>
            </section>
        <?php endif; ?>

        <section class="home-section news-section">
            <div class="section-heading">
                <div><span class="eyebrow">STAY INFORMED</span><h2>Latest news & updates</h2><p>Keep up with the latest stories from <?= e(site_name()) ?>.</p></div>
                <a class="text-link" href="news.php">All news <span aria-hidden="true">→</span></a>
            </div>
            <div class="home-news-grid">
                <?php if (mysqli_num_rows($newsResult) > 0): ?>
                    <?php while ($item = mysqli_fetch_assoc($newsResult)): ?>
                        <?php $fullSummary = trim(strip_tags($item['body'])); preg_match('/^.{0,145}/us', $fullSummary, $summaryMatch); $summary = $summaryMatch[0] ?? ''; if (preg_match('/^.{146}/us', $fullSummary)) { $summary .= '…'; } ?>
                        <article class="home-news-card">
                            <span class="news-date"><?= e(date('d M Y', strtotime($item['created_at']))) ?></span>
                            <h3><?= e($item['title']) ?></h3>
                            <p><?= e($summary) ?></p>
                            <a class="text-link" href="news.php?id=<?= (int)$item['id'] ?>">Read story <span aria-hidden="true">→</span></a>
                        </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">University news and announcements will appear here.</div>
                <?php endif; ?>
            </div>
        </section>

        <section class="admissions-cta">
            <div><span class="eyebrow">YOUR NEXT CHAPTER STARTS HERE</span><h2>Ready to take the next step?</h2><p>Explore admission information and learn how to become part of the <?= e(site_name()) ?> community.</p></div>
            <a class="button" href="index.php?page=admissions">View admission information <span aria-hidden="true">→</span></a>
        </section>
    </div>
    <?php
}

require_once __DIR__ . '/includes/footer.php';
