<?php
require dirname(__DIR__) . "/lib/office.php";

function cap_admin_head($title) {
    $token = cap_h(cap_token());
    echo '<!DOCTYPE html><html lang="en-GB"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="robots" content="noindex">';
    echo '<title>' . cap_h($title) . ' | Centre for Alternative Perspectives</title>';
    echo '<link rel="icon" href="../assets/logo.png?v=8" type="image/png">';
    echo '<link rel="stylesheet" href="../css/styles.css?v=44">';
    echo '</head><body><main class="section"><div class="wrap" style="max-width: 760px;">';
    echo '<p class="eyebrow">Centre office</p>';
    echo '<h1 style="font-family: var(--serif); font-weight: 500; letter-spacing: -0.02em;">' . cap_h($title) . '</h1>';
    return $token;
}

function cap_admin_foot() {
    echo '<p class="meta"><a class="home-link" href="../jobs.html">Jobs page</a> · <a class="home-link" href="../index.html">Home</a>';
    if (cap_owner_signed_in()) {
        echo ' · <a class="home-link" href="jobs.php">Posts</a> · <a class="home-link" href="logout.php">Log out</a>';
    }
    echo '</p></div></main></body></html>';
}

function cap_login_shell($title, $inner) {
    $theme = '<button class="theme-toggle" type="button" aria-pressed="false" aria-label="Switch to dark mode"><svg class="theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 3.2A8.4 8.4 0 1 0 20.8 16 6.6 6.6 0 0 1 16 3.2z"/></svg><svg class="theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.2v2.3M12 19.5v2.3M2.2 12h2.3M19.5 12h2.3M4.8 4.8l1.6 1.6M17.6 17.6l1.6 1.6M19.2 4.8l-1.6 1.6M6.4 17.6l-1.6 1.6"/></svg></button>';
    echo '<!DOCTYPE html><html lang="en-GB"><head><meta charset="utf-8">';
    echo '<meta http-equiv="Content-Security-Policy" content="default-src \'self\'; script-src \'self\'; style-src \'self\' \'unsafe-inline\' https://fonts.googleapis.com; font-src \'self\' https://fonts.gstatic.com; img-src \'self\'; form-action \'self\'; base-uri \'self\'; object-src \'none\'; frame-ancestors \'none\'">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="robots" content="noindex">';
    echo '<meta name="theme-color" content="#128a3e">';
    echo '<title>' . cap_h($title) . ' | Centre for Alternative Perspectives</title>';
    echo '<link rel="icon" href="../assets/logo.png?v=8" type="image/png">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,450&display=swap" rel="stylesheet">';
    echo '<script src="../js/theme.js"></script>';
    echo '<link rel="stylesheet" href="../css/styles.css?v=44">';
    echo '</head><body class="login-page">';
    echo '<header class="login-top"><a class="brand" href="../index.html"><img src="../assets/logo.png?v=8" alt=""><span class="brand-text"><strong>Centre for Alternative Perspectives</strong><span>Thinking Beyond Horizons</span></span></a><div class="login-tools"><a class="home-link" href="../index.html">Back to the site</a>' . $theme . '</div></header>';
    echo '<main class="login-main"><section class="login-card">';
    echo $inner;
    echo '</section></main>';
    echo '<script src="../js/login.js?v=3"></script></body></html>';
}

function cap_panel_open($title, $active) {
    cap_require_owner();
    $groups = [
        "Office" => [
            "dashboard" => ["Overview", "dashboard.php"],
        ],
        "Pages" => [],
        "Manage" => [
            "posts" => ["Posts", "jobs.php"],
            "applications" => ["Applications", "applications.php"],
            "ticker" => ["Ticker", "ticker.php"],
            "news" => ["News", "news.php"],
            "articles" => ["Articles", "articles.php"],
            "library" => ["Library", "library.php"],
            "messages" => ["Messages", "messages.php"],
        ],
    ];
    echo '<!DOCTYPE html><html lang="en-GB"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="robots" content="noindex">';
    echo '<meta name="theme-color" content="#128a3e">';
    echo '<title>' . cap_h($title) . ' | Centre office</title>';
    echo '<link rel="icon" href="../assets/logo.png?v=8" type="image/png">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">';
    echo '<script src="../js/theme.js"></script>';
    echo '<link rel="stylesheet" href="../css/styles.css?v=45">';
    echo '<link rel="stylesheet" href="../css/panel.css?v=5">';
    echo '</head><body class="panel">';
    echo '<div class="panel-shell">';
    echo '<aside class="panel-side" id="panel-side">';
    echo '<a class="panel-brand" href="dashboard.php"><img src="../assets/logo.png?v=8" alt=""><span><strong>Centre office</strong><small>Thinking Beyond Horizons</small></span></a>';
    foreach ($groups as $label => $links) {
        echo '<p class="panel-label">' . cap_h($label) . '</p>';
        if ($label === "Pages") {
            foreach (cap_site_pages() as $file => $name) {
                $key = "page:" . $file;
                $class = $active === $key ? " is-on" : "";
                echo '<a class="' . trim($class) . '" href="pages.php?page=' . rawurlencode($file) . '">' . cap_h($name) . '</a>';
            }
            continue;
        }
        foreach ($links as $key => $item) {
            $class = $active === $key ? " is-on" : "";
            echo '<a class="' . trim($class) . '" href="' . cap_h($item[1]) . '">' . cap_h($item[0]) . '</a>';
        }
    }
    echo '<p class="panel-label">Site</p>';
    echo '<a href="../index.html" target="_blank" rel="noopener">View the website</a>';
    echo '<a href="logout.php">Log out</a>';
    echo '</aside>';
    echo '<div class="panel-main">';
    echo '<div class="panel-top"><button class="panel-menu" type="button" aria-controls="panel-side">Menu</button>';
    echo '<h1>' . cap_h($title) . '</h1>';
    echo '<button class="theme-toggle" type="button" aria-pressed="false" aria-label="Switch to dark mode"><svg class="theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 3.2A8.4 8.4 0 1 0 20.8 16 6.6 6.6 0 0 1 16 3.2z"/></svg><svg class="theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.2v2.3M12 19.5v2.3M2.2 12h2.3M19.5 12h2.3M4.8 4.8l1.6 1.6M17.6 17.6l1.6 1.6M19.2 4.8l-1.6 1.6M6.4 17.6l-1.6 1.6"/></svg></button>';
    echo '</div>';
}

function cap_panel_close() {
    echo '</div></div><script src="../js/panel.js?v=1"></script></body></html>';
}
