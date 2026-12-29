<?php
// Faculty directory: searchable faculty list and individual faculty details.
require_once __DIR__ . '/includes/header.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$search = trim((string)($_GET['q'] ?? ''));

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT f.id, f.name, f.description, f.code, COUNT(d.id) AS department_count
        FROM faculties f LEFT JOIN departments d ON d.faculty_id = f.id AND d.status = 'active'
        WHERE f.id = ? AND f.status = 'active' GROUP BY f.id, f.name, f.description, f.code");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $faculty = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    ?>
    <section class="faculty-detail-page">
        <?php if ($faculty): ?>
            <a class="faculty-back-link" href="faculties.php">← All faculties</a> <a class="faculty-back-link" href="departments.php?faculty_id=<?= (int)$id ?>">Browse all departments →</a>
            <div class="faculty-detail-hero">
                <div class="faculty-detail-symbol" aria-hidden="true">⌂</div>
                <div>
                    <span class="eyebrow">ACADEMIC FACULTY</span>
                    <h2><?= e($faculty['name']) ?></h2>
                    <p>Faculty code: <?= e($faculty['code']) ?></p>
                    <p><?= e($faculty['description'] ?: 'Explore the academic departments and study areas within this faculty.') ?></p>
                    <span class="faculty-count-pill"><?= (int)$faculty['department_count'] ?> <?= (int)$faculty['department_count'] === 1 ? 'department' : 'departments' ?></span>
                </div>
            </div>

            <section class="faculty-departments-section">
                <div class="faculty-section-heading">
                    <div><span class="eyebrow">STUDY AREAS</span><h3>Departments</h3></div>
                    <p>Explore the departments available under this faculty.</p>
                </div>
                <?php
                $deptStmt = mysqli_prepare($conn, "SELECT id, name, code FROM departments WHERE faculty_id = ? AND status = 'active' ORDER BY name");
                mysqli_stmt_bind_param($deptStmt, 'i', $id);
                mysqli_stmt_execute($deptStmt);
                $departments = mysqli_stmt_get_result($deptStmt);
                ?>
                <?php if (mysqli_num_rows($departments) > 0): ?>
                    <div class="faculty-department-grid">
                        <?php while ($department = mysqli_fetch_assoc($departments)): ?>
                            <article class="faculty-department-card">
                                <span class="department-card-icon" aria-hidden="true">▦</span>
                                <div><h4><a href="departments.php?id=<?= (int)$department['id'] ?>"><?= e($department['name']) ?></a></h4><p><?= e($department['code']) ?> · Academic department</p></div>
                            </article>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">No departments have been added to this faculty yet.</div>
                <?php endif; ?>
            </section>
            <div class="faculty-detail-cta">
                <div><h3>Interested in studying with us?</h3><p>Find out more about the admission process and requirements.</p></div>
                <a class="button" href="index.php?page=admissions">Explore admissions</a>
            </div>
        <?php else: ?>
            <div class="page-empty"><h2>Faculty not found</h2><p>The faculty may have been removed or the link may be incorrect.</p><a class="button" href="faculties.php">Browse all faculties</a></div>
        <?php endif; ?>
    </section>
    <?php
} else {
    $countResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM faculties WHERE status = 'active'");
    $facultyTotal = (int)(mysqli_fetch_assoc($countResult)['total'] ?? 0);
    $deptResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM departments d JOIN faculties f ON f.id = d.faculty_id WHERE d.status = 'active' AND f.status = 'active'");
    $departmentTotal = (int)(mysqli_fetch_assoc($deptResult)['total'] ?? 0);

    if ($search !== '') {
        $like = '%' . $search . '%';
        $stmt = mysqli_prepare($conn, "SELECT f.id, f.name, f.description, COUNT(d.id) AS department_count
            FROM faculties f LEFT JOIN departments d ON d.faculty_id = f.id AND d.status = 'active'
            WHERE f.status = 'active' AND (f.name LIKE ? OR f.description LIKE ?)
            GROUP BY f.id, f.name, f.description ORDER BY f.name");
        mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
        mysqli_stmt_execute($stmt);
        $faculties = mysqli_stmt_get_result($stmt);
    } else {
        $faculties = mysqli_query($conn, "SELECT f.id, f.name, f.description, COUNT(d.id) AS department_count
            FROM faculties f LEFT JOIN departments d ON d.faculty_id = f.id AND d.status = 'active'
            WHERE f.status = 'active'
            GROUP BY f.id, f.name, f.description ORDER BY f.name");
    }
    ?>
    <section class="faculty-directory-page">
        <div class="faculty-directory-hero">
            <div class="faculty-directory-copy">
                <span class="eyebrow">ACADEMIC EXCELLENCE</span>
                <h2>Find your field.<br><span>Shape your future.</span></h2>
                <p>Discover the academic faculties at <?= e(site_name()) ?> and explore the departments that match your interests and ambitions.</p>
                <a class="button" href="#faculty-list">Explore faculties <span aria-hidden="true">↓</span></a>
            </div>
        </div>

        <div class="faculty-directory-stats" aria-label="Academic overview">
            <div><strong><?= $facultyTotal ?></strong><span>Faculties</span></div>
            <div><strong><?= $departmentTotal ?></strong><span>Departments</span></div>
        </div>

        <section class="faculty-list-section" id="faculty-list">
            <div class="faculty-section-heading">
                <div><span class="eyebrow">OUR ACADEMICS</span><h3>Explore our faculties</h3></div>
                <p>Choose a faculty to see its departments and study areas.</p>
            </div>
            <form class="faculty-search" method="get" action="faculties.php" role="search">
                <label for="faculty-search-input">Search faculties</label>
                <div class="faculty-search-row">
                    <input id="faculty-search-input" type="search" name="q" value="<?= e($search) ?>" placeholder="Search by faculty name or description...">
                    <button type="submit">Search</button>
                    <?php if ($search !== ''): ?><a class="faculty-clear-search" href="faculties.php">Clear</a><?php endif; ?>
                </div>
            </form>

            <?php if (mysqli_num_rows($faculties) > 0): ?>
                <div class="faculty-directory-grid">
                    <?php $cardIndex = 0; while ($faculty = mysqli_fetch_assoc($faculties)): $cardIndex++; ?>
                        <article class="faculty-directory-card">
                            <div class="faculty-card-topline"><span class="faculty-card-number"><?= str_pad((string)$cardIndex, 2, '0', STR_PAD_LEFT) ?></span><span class="faculty-card-mark" aria-hidden="true">✦</span></div>
                            <h4><?= e($faculty['name']) ?></h4>
                            <p><?= e($faculty['description'] ?: 'Explore the programs and departments available in this academic faculty.') ?></p>
                            <div class="faculty-card-footer">
                                <span><?= (int)$faculty['department_count'] ?> <?= (int)$faculty['department_count'] === 1 ? 'department' : 'departments' ?></span>
                                <a href="faculties.php?id=<?= (int)$faculty['id'] ?>">View faculty <span aria-hidden="true">→</span></a>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state faculty-no-results">
                    <h3><?= $search !== '' ? 'No matching faculties found' : 'Faculties are coming soon' ?></h3>
                    <p><?= $search !== '' ? 'Try another search term or clear your search to see all faculties.' : 'Academic faculties will appear here once they have been added by the university administrator.' ?></p>
                    <?php if ($search !== ''): ?><a href="faculties.php">View all faculties</a><?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
        <div class="faculty-bottom-cta"><div><span class="eyebrow">YOUR NEXT CHAPTER</span><h3>Ready to take the next step?</h3><p>Learn about the application process and start planning your university journey.</p></div><a class="button" href="index.php?page=admissions">Admissions information</a></div>
    </section>
    <?php
}
require_once __DIR__ . '/includes/footer.php';
