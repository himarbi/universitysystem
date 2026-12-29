<?php
// News directory and individual article view. Uses the existing news table.
require_once __DIR__ . '/includes/header.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$perPage = 6;

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT id, title, body, created_at FROM news WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $article = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($article) {
        $date = strtotime($article['created_at']);
        ?>
        <div class="news-page news-article-page">
            <a class="news-back-link" href="news.php">&larr; Back to all news</a>
            <article class="news-article-shell">
                <div class="news-article-content">
                    <p class="news-eyebrow">UNIVERSITY NEWS</p>
                    <h2><?= e($article['title']) ?></h2>
                    <p class="news-meta"><span aria-hidden="true">&#128197;</span> <?= e($date ? date('F j, Y', $date) : $article['created_at']) ?></p>
                    <div class="news-article-body"><?php render_text($article['body']); ?></div>
                    <div class="news-article-footer"><a class="news-action-link" href="news.php">Explore more announcements &rarr;</a></div>
                </div>
            </article>
        </div>
        <?php
    } else {
        ?>
        <section class="news-empty-state">
            <span class="news-empty-icon" aria-hidden="true">!</span>
            <h2>Article not found</h2>
            <p>This news article may have been removed or the link may be incorrect.</p>
            <a class="button" href="news.php">Browse all news</a>
        </section>
        <?php
    }
} else {
    $like = '%' . addcslashes($q, '%_\\') . '%';

    $countStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM news WHERE title LIKE ? OR body LIKE ?");
    mysqli_stmt_bind_param($countStmt, 'ss', $like, $like);
    mysqli_stmt_execute($countStmt);
    $total = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'] ?? 0);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT) ?: 1;
    $page = min($pages, max(1, $page));
    $offset = ($page - 1) * $perPage;

    $statsResult = mysqli_query($conn, "SELECT COUNT(*) AS total, MAX(created_at) AS latest FROM news");
    $stats = mysqli_fetch_assoc($statsResult) ?: ['total' => 0, 'latest' => null];
    ?>
    <div class="news-page">
        <section class="news-directory-hero">
            <div class="news-hero-copy">
                <p class="news-eyebrow">WHAT'S HAPPENING AT CIRIBEY</p>
                <h2>News, stories &amp; <span>announcements.</span></h2>
                <p>Stay informed about university updates, campus activities, opportunities and the achievements of our community.</p>
                <a class="news-hero-link" href="#news-list">Explore latest news <span aria-hidden="true">&darr;</span></a>
            </div>
        </section>

        <div class="news-overview-stats">
            <div><strong><?= number_format((int)$stats['total']) ?></strong><span>Published updates</span></div>
            <div><strong><?= $stats['latest'] ? e(date('d M Y', strtotime($stats['latest']))) : '—' ?></strong><span>Latest publication</span></div>
            <div><strong><?= $total === (int)$stats['total'] ? 'All' : number_format($total) ?></strong><span><?= $q !== '' ? 'Search matches' : 'Available articles' ?></span></div>
        </div>

        <section class="news-list-section" id="news-list">
            <div class="news-section-heading">
                <div><p class="news-eyebrow">FROM OUR COMMUNITY</p><h3><?= $q !== '' ? 'Search results' : 'Latest news' ?></h3><p><?= $q !== '' ? 'Showing updates that match your search.' : 'Discover the latest updates from across ' . e(site_name()) . '.' ?></p></div>
            </div>
            <form class="news-search-form" method="get" action="news.php">
                <label for="news-search">Search articles</label>
                <div class="news-search-controls">
                    <input type="search" id="news-search" name="q" value="<?= e($q) ?>" placeholder="Search by title or keyword...">
                    <button type="submit">Search news</button>
                    <?php if ($q !== ''): ?><a href="news.php" class="news-clear-link">Clear</a><?php endif; ?>
                </div>
            </form>

            <?php
            $listStmt = mysqli_prepare($conn, "SELECT id, title, body, created_at FROM news
                WHERE title LIKE ? OR body LIKE ? ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?");
            mysqli_stmt_bind_param($listStmt, 'ssii', $like, $like, $perPage, $offset);
            mysqli_stmt_execute($listStmt);
            $articles = mysqli_fetch_all(mysqli_stmt_get_result($listStmt), MYSQLI_ASSOC);
            ?>
            <?php if ($articles): ?>
                <div class="news-card-grid">
                    <?php foreach ($articles as $item):
                        $timestamp = strtotime($item['created_at']);
                        $bodyText = trim(preg_replace('/\s+/', ' ', strip_tags($item['body'])));
                        $excerpt = function_exists('mb_substr') ? mb_substr($bodyText, 0, 145, 'UTF-8') : substr($bodyText, 0, 145);
                        if (strlen($bodyText) > 145) { $excerpt .= '…'; }
                    ?>
                        <article class="news-directory-card">
                            <div class="news-card-content">
                            <p class="news-card-category">UNIVERSITY NEWS</p>
                                <p class="news-card-date"><?= e($timestamp ? date('d M Y', $timestamp) : $item['created_at']) ?></p>
                                <h4><?= e($item['title']) ?></h4>
                                <p class="news-card-excerpt"><?= e($excerpt !== '' ? $excerpt : 'Read the full university announcement for more information.') ?></p>
                                <a href="news.php?id=<?= (int)$item['id'] ?>" class="news-read-link">Read full story <span aria-hidden="true">&rarr;</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if ($pages > 1): ?>
                    <nav class="news-pagination" aria-label="News pages">
                        <?php if ($page > 1): ?><a href="news.php?p=<?= $page - 1 ?>&amp;q=<?= urlencode($q) ?>" aria-label="Previous page">&larr; Previous</a><?php endif; ?>
                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <?php if ($i === $page): ?><span class="current" aria-current="page"><?= $i ?></span><?php else: ?><a href="news.php?p=<?= $i ?>&amp;q=<?= urlencode($q) ?>"><?= $i ?></a><?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $pages): ?><a href="news.php?p=<?= $page + 1 ?>&amp;q=<?= urlencode($q) ?>" aria-label="Next page">Next &rarr;</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="news-empty-state news-no-results">
                    <span class="news-empty-icon" aria-hidden="true">⌕</span>
                    <h4><?= $q !== '' ? 'No matching articles' : 'No news published yet' ?></h4>
                    <p><?= $q !== '' ? 'Try another keyword or clear your search to see all university updates.' : 'New announcements and stories will appear here when they are published.' ?></p>
                    <?php if ($q !== ''): ?><a class="button" href="news.php">Show all news</a><?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
        <section class="news-bottom-cta"><div><p class="news-eyebrow">STAY CONNECTED</p><h3>Be part of the <?= e(site_name()) ?> story.</h3><p>Explore our academic community and discover what comes next.</p></div><a class="button" href="faculties.php">Explore faculties <span aria-hidden="true">&rarr;</span></a></section>
    </div>
    <?php
}
require_once __DIR__ . '/includes/footer.php';
