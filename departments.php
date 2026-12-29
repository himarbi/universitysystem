<?php
// Department directory: browse departments, filter by faculty, or view one department.
require_once __DIR__ . '/includes/header.php';

$departmentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$facultyId = filter_input(INPUT_GET, 'faculty_id', FILTER_VALIDATE_INT) ?: 0;
$search = trim((string)($_GET['q'] ?? ''));

if ($departmentId > 0) {
    $stmt = mysqli_prepare($conn, "SELECT d.id, d.name, d.code, d.faculty_id, f.name AS faculty_name
        FROM departments d INNER JOIN faculties f ON f.id = d.faculty_id
        WHERE d.id = ? AND d.status = 'active' AND f.status = 'active' LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $departmentId);
    mysqli_stmt_execute($stmt);
    $department = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    ?>
    <section class="department-page">
        <?php if ($department): ?>
            <a class="department-back-link" href="departments.php?faculty_id=<?= (int)$department['faculty_id'] ?>">← Back to departments</a>
            <div class="department-detail-hero">
                <div class="department-detail-symbol" aria-hidden="true">▦</div>
                <div>
                    <span class="eyebrow">ACADEMIC DEPARTMENT</span>
                    <h2><?= e($department['name']) ?></h2>
                    <p>Department code: <?= e($department['code']) ?></p>
                    <p>Part of <a href="faculties.php?id=<?= (int)$department['faculty_id'] ?>"><?= e($department['faculty_name']) ?></a>.</p>
                    <span class="department-detail-tag"><?= e(site_name()) ?></span>
                </div>
            </div>
            <div class="department-detail-content">
                <span class="eyebrow">ACADEMIC STRUCTURE</span>
                <h3>About this department</h3>
                <p>The current university database records this department's name and its faculty association. For programme details, courses, and study requirements, please contact the university.</p>
                <div class="department-detail-actions">
                    <a class="button" href="faculties.php?id=<?= (int)$department['faculty_id'] ?>">View faculty</a>
                    <a class="department-text-link" href="departments.php">Browse all departments →</a>
                </div>
            </div>
        <?php else: ?>
            <div class="page-empty"><h2>Department not found</h2><p>This department may have been removed or the link may be incorrect.</p><a class="button" href="departments.php">Browse departments</a></div>
        <?php endif; ?>
    </section>
    <?php
} else {
    $facultyOptions = mysqli_query($conn, "SELECT id, name FROM faculties WHERE status = 'active' ORDER BY name");
    $facultyList = mysqli_fetch_all($facultyOptions, MYSQLI_ASSOC);
    $selectedFaculty = null;
    foreach ($facultyList as $option) {
        if ((int)$option['id'] === $facultyId) { $selectedFaculty = $option; break; }
    }

    $totalResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM departments d JOIN faculties f ON f.id = d.faculty_id WHERE d.status = 'active' AND f.status = 'active'");
    $departmentTotal = (int)(mysqli_fetch_assoc($totalResult)['total'] ?? 0);
    $facultyCountResult = mysqli_query($conn, "SELECT COUNT(DISTINCT d.faculty_id) AS total FROM departments d JOIN faculties f ON f.id = d.faculty_id WHERE d.status = 'active' AND f.status = 'active'");
    $facultyCount = (int)(mysqli_fetch_assoc($facultyCountResult)['total'] ?? 0);

    $sql = "SELECT d.id, d.name, d.code, d.faculty_id, f.name AS faculty_name
        FROM departments d INNER JOIN faculties f ON f.id = d.faculty_id
        WHERE d.status = 'active' AND f.status = 'active'";
    $types = '';
    $params = [];
    if ($facultyId > 0) { $sql .= " AND d.faculty_id = ?"; $types .= 'i'; $params[] = $facultyId; }
    if ($search !== '') {
        $sql .= " AND (d.name LIKE ? OR f.name LIKE ?)";
        $like = '%' . $search . '%';
        $types .= 'ss'; $params[] = $like; $params[] = $like;
    }
    $sql .= " ORDER BY f.name, d.name";
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        $bindValues = [];
        foreach ($params as $key => &$value) { $bindValues[$key] = &$value; }
        mysqli_stmt_bind_param($stmt, $types, ...$bindValues);
        unset($value);
    }
    mysqli_stmt_execute($stmt);
    $departments = mysqli_stmt_get_result($stmt);
    ?>
    <section class="department-page">
        <div class="department-directory-hero">
            <div class="department-directory-copy">
                <span class="eyebrow">LEARN WITH PURPOSE</span>
                <h2>Explore our <span>departments.</span></h2>
                <p>Discover the academic departments at <?= e(site_name()) ?>. Browse by faculty or search for a department to learn where it belongs in our academic community.</p>
                <a class="button" href="#department-list">Explore departments ↓</a>
            </div>
        </div>

        <div class="department-directory-stats" aria-label="Department overview">
            <div><strong><?= $departmentTotal ?></strong><span>Departments</span></div>
            <div><strong><?= $facultyCount ?></strong><span>Faculties represented</span></div>
            <div><strong><?= count($facultyList) ?></strong><span>Total faculties</span></div>
        </div>

        <section id="department-list" class="department-list-section">
            <div class="faculty-section-heading">
                <div><span class="eyebrow">ACADEMIC DIRECTORY</span><h3><?= $selectedFaculty ? 'Departments in ' . e($selectedFaculty['name']) : 'Find a department' ?></h3></div>
                <p>Search by department or faculty name, or narrow the list using the faculty filter.</p>
            </div>
            <form class="department-filter-form" method="get" action="departments.php" role="search">
                <div class="department-filter-search"><label for="department-search">Search departments</label><input id="department-search" type="search" name="q" value="<?= e($search) ?>" placeholder="e.g. Computer Science"></div>
                <div class="department-filter-faculty"><label for="faculty-filter">Filter by faculty</label><select id="faculty-filter" name="faculty_id"><option value="0">All faculties</option><?php foreach ($facultyList as $option): ?><option value="<?= (int)$option['id'] ?>" <?= $facultyId === (int)$option['id'] ? 'selected' : '' ?>><?= e($option['name']) ?></option><?php endforeach; ?></select></div>
                <button type="submit">Apply filters</button>
                <?php if ($search !== '' || $facultyId > 0): ?><a class="department-clear-link" href="departments.php">Clear</a><?php endif; ?>
            </form>

            <?php if (mysqli_num_rows($departments) > 0): ?>
                <div class="department-directory-grid">
                    <?php $index = 0; while ($item = mysqli_fetch_assoc($departments)): $index++; ?>
                        <article class="department-directory-card">
                            <div class="department-card-topline"><span class="department-card-number"><?= str_pad((string)$index, 2, '0', STR_PAD_LEFT) ?></span><span class="department-card-symbol" aria-hidden="true">▦</span></div>
                            <h4><?= e($item['name']) ?></h4>
                            <p class="department-parent-label">Faculty</p>
                            <a class="department-parent-link" href="faculties.php?id=<?= (int)$item['faculty_id'] ?>"><?= e($item['faculty_name']) ?> →</a>
                            <div class="department-card-footer"><span><?= e($item['code']) ?></span><a href="departments.php?id=<?= (int)$item['id'] ?>">View details →</a></div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state department-empty-state">
                    <h3><?= ($search !== '' || $facultyId > 0) ? 'No departments match your filters' : 'Departments are coming soon' ?></h3>
                    <p><?= ($search !== '' || $facultyId > 0) ? 'Try another search term or choose a different faculty.' : 'Departments will appear here when they are added by the university administrator.' ?></p>
                    <?php if ($search !== '' || $facultyId > 0): ?><a href="departments.php">Show all departments</a><?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
        <div class="department-bottom-cta"><div><span class="eyebrow">EXPLORE MORE</span><h3>Discover the faculty behind each department.</h3><p>Learn more about our academic faculties and the areas of study they bring together.</p></div><a class="button" href="faculties.php">Browse faculties</a></div>
    </section>
    <?php
}
require_once __DIR__ . '/includes/footer.php';
