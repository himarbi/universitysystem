<?php
// Reusable building blocks for the dashboards
function rows($conn, $sql) { return mysqli_fetch_all(mysqli_query($conn, $sql), MYSQLI_ASSOC); }
function total($conn, $sql) { return (int)mysqli_fetch_row(mysqli_query($conn, $sql))[0]; }
function rows_prepared($conn, $sql, $types, $values) {
    $stmt = mysqli_prepare($conn, $sql);
    $arguments = [$stmt, $types];
    foreach ($values as &$value) { $arguments[] = &$value; }
    call_user_func_array('mysqli_stmt_bind_param', $arguments);
    unset($value);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}
function total_prepared($conn, $sql, $types, $values) {
    $rows = rows_prepared($conn, $sql, $types, $values);
    return (int)($rows[0]['n'] ?? 0);
}
function chart_rows($conn, $sql, $types = '', $values = [], $reverse = false) {
    try {
        $data = $types === '' ? rows($conn, $sql) : rows_prepared($conn, $sql, $types, $values);
    } catch (mysqli_sql_exception $e) {
        error_log('Dashboard chart query failed: ' . $e->getMessage());
        return false;
    }
    return $reverse ? array_reverse($data) : $data;
}

function icon($name) {
    $p = [
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'home' => 'M3 11l9-8 9 8v10h-6v-6H9v6H3z',
        'user' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c0-8 16-8 16 0',
        'users' => 'M9 11a4 4 0 100-8 4 4 0 000 8zM2 21c0-9 14-9 14 0M16 3a4 4 0 010 8M18 14c3 1 4 3 4 7',
        'doc' => 'M5 2h10l4 4v16H5zM8 10h8M8 14h8',
        'page' => 'M6 2h9l4 4v16H6zM14 2v5h5',
        'news' => 'M3 4h15v16H3zM18 8h3v12h-3M6 8h9M6 12h9M6 16h5',
        'mail' => 'M3 5h18v14H3zM3 6l9 7 9-7',
        'bell' => 'M6 9a6 6 0 0112 0v6l2 3H4l2-3zM10 21h4',
        'grid' => 'M3 3h8v8H3zM13 3h8v8h-8zM3 13h8v8H3zM13 13h8v8h-8z',
        'inbox' => 'M3 13l3-9h12l3 9v7H3zM3 13h6l1 3h4l1-3h6',
        'book' => 'M12 6C9 3 5 4 3 5v15c3-2 6-1 9 1 3-2 6-3 9-1V5c-2-1-6-2-9 1zM12 6v15',
        'building' => 'M3 9l9-6 9 6zM5 11v8M10 11v8M14 11v8M19 11v8M3 21h18',
        'layers' => 'M12 3l9 5-9 5-9-5zM3 13l9 5 9-5',
        'list' => 'M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1',
        'link' => 'M10 14l4-4M8 11l-3 3a4 4 0 006 6l3-3M16 13l3-3a4 4 0 00-6-6l-3 3',
        'gear' => 'M12 15a3 3 0 100-6 3 3 0 000 6zM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2',
        'shield' => 'M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6zM8 12l3 3 5-6',
        'send' => 'M3 11l18-8-8 18-2-8zM11 13l10-10',
        'clock' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l4 2',
        'globe' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM3 12h18M12 3c-5 5-5 13 0 18M12 3c5 5 5 13 0 18',
    ];
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $p[$name] . '"/></svg>';
}
function stat_card($label, $value, $icon, $href = '') {
    $tag = $href ? 'a href="' . e($href) . '"' : 'div';
    echo "<$tag class=\"box stat\">" . icon($icon) . '<b>' . e($value) . '</b><span>' . e($label) . '</span></' . ($href ? 'a' : 'div') . '>';
}
// A card listing items: each is [main text, small text, link]
function panel($title, $items, $class = '') {
    echo '<section class="box ' . $class . '"><h3>' . e($title) . '</h3>';
    if (!$items) {
        echo '<p class="empty-state">Nothing to show yet.</p></section>';
        return;
    }
    echo '<ul>';
    foreach ($items as [$main, $small, $href]) {
        $main = $href ? '<a href="' . e($href) . '">' . e($main) . '</a>' : e($main);
        echo "<li>$main<small>" . e($small) . '</small></li>';
    }
    echo '</ul></section>';
}
function actions($links) {
    echo '<section class="box wide"><h3>Quick actions</h3>';
    if (!$links) {
        echo '<p class="empty-state">No quick actions are available for this account.</p></section>';
        return;
    }
    echo '<p class="actions">';
    foreach ($links as $label => $href) { echo '<a href="' . e($href) . '">' . e($label) . '</a>'; }
    echo '</p></section>';
}
// Simple bar chart drawn with CSS: rows of ['label' => ..., 'n' => ...]
function bars($title, $data) {
    echo '<section class="box half chart-card"><h3>' . e($title) . '</h3>';
    if ($data === false) {
        echo '<p class="chart-error" role="status">Chart data could not be loaded. Try again later.</p></section>';
        return;
    }
    if (!$data) {
        echo '<p class="empty-state">No data is available for this chart yet.</p></section>';
        return;
    }
    $values = array_map('intval', array_column($data, 'n'));
    $max = max(1, ...array_merge([0], $values));
    echo '<ol class="chart-bars">';
    foreach ($data as $d) {
        $value = max(0, (int)$d['n']);
        echo '<li class="chart-bar-row"><span class="chart-bar-label">' . e($d['label']) . '</span>'
            . '<meter class="chart-meter" min="0" max="' . $max . '" value="' . $value . '" aria-label="'
            . e($d['label'] . ': ' . $value) . '">' . $value . '</meter><strong>' . $value . '</strong></li>';
    }
    echo '</ol></section>';
}
function news_items($conn, $limit) {
    return array_map(fn($n) => [$n['title'], date('d M Y', strtotime($n['created_at'])) . ' · ' . short_text($n['body']), "../news.php?id={$n['id']}"],
        rows($conn, "SELECT id, title, body, created_at FROM news ORDER BY created_at DESC LIMIT " . (int)$limit));
}
// First 70 characters, without needing the mbstring extension
function short_text($text) {
    return preg_match('/^.{70}(?=.)/us', $text, $m) ? $m[0] . '…' : $text;
}
