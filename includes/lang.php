<?php
// Language and theme. Both choices are kept in cookies for one year
foreach (['lang' => ['en', 'so'], 'theme' => ['light', 'dark']] as $name => $allowed) {
    if (isset($_GET["set_$name"]) && in_array($_GET["set_$name"], $allowed, true)) {
        setcookie($name, $_GET["set_$name"], ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        $query = $_GET;
        unset($query["set_$name"]);
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . ($query ? '?' . http_build_query($query) : ''));
        exit;
    }
}

// Runs over the finished page: translates exact interface phrases and adds the switches
function finish_page($html) {
    $lang = ($_COOKIE['lang'] ?? '') === 'so' ? 'so' : 'en';
    $dark = ($_COOKIE['theme'] ?? '') === 'dark';
    if ($lang === 'so') {
        $words = require __DIR__ . '/so.php';
        $html = preg_replace_callback('/>(\s*)([^<>]+?)(\s*)(?=<)/', fn($m) => '>' . $m[1] . ($words[$m[2]] ?? $m[2]) . $m[3], $html);
    }
    $link = fn($key, $value) => htmlspecialchars('?' . http_build_query(array_merge($_GET, ["set_$key" => $value])));
    $nextLanguage = $lang === 'so' ? 'en' : 'so';
    $languageName = $lang === 'so' ? 'English' : 'Soomaali';
    $themeName = $dark
        ? ($lang === 'so' ? 'Iftiin' : 'Light')
        : ($lang === 'so' ? 'Mugdi' : 'Dark');
    $themeIcon = $dark ? '☀' : '☾';
    $tools = '<div class="tools" role="group" aria-label="Display settings">'
           . '<a class="tool-link language-switch" href="' . $link('lang', $nextLanguage) . '" lang="' . $nextLanguage
           . '" aria-label="Switch language to ' . $languageName . '"><span class="tool-icon" aria-hidden="true">文</span>'
           . '<span>' . $languageName . '</span></a>'
           . '<a class="tool-link theme-switch" href="' . $link('theme', $dark ? 'light' : 'dark')
           . '" aria-label="Switch to ' . $themeName . ' mode"><span class="tool-icon" aria-hidden="true">'
           . $themeIcon . '</span><span>' . $themeName . '</span></a></div>';
    $html = preg_replace('#</header>#', $tools . '</header>', $html, 1);
    return str_replace('<html lang="en"', '<html lang="' . $lang . '" data-theme="' . ($dark ? 'dark' : 'light') . '"', $html);
}
ob_start('finish_page');
