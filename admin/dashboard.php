<?php
require __DIR__ . "/frame.php";

$data = cap_load();
$open = 0;
foreach ($data["jobs"] as $job) {
    if (cap_job_state($job) === "open") {
        $open++;
    }
}
cap_panel_open("Overview", "dashboard");
echo '<p class="panel-lead">Handle the public site from here. The left side lists every page. Posts, the ticker, news, articles, the library, applications, and messages are the parts you can change.</p>';
echo '<div class="panel-stats">';
$stats = [
    ["Pages", count(cap_site_pages()), "pages.php?page=index.html"],
    ["Open posts", $open, "jobs.php"],
    ["Applications", count($data["applications"]), "applications.php"],
    ["Ticker lines", count($data["ticker"]), "ticker.php"],
    ["News", count($data["news"]), "news.php"],
    ["Articles", count($data["articles"]), "articles.php"],
    ["Files", count(cap_library_files()), "library.php"],
    ["Messages", count($data["messages"]), "messages.php"],
];
foreach ($stats as $stat) {
    echo '<a class="panel-stat" href="' . cap_h($stat[2]) . '"><b>' . (int) $stat[1] . '</b><span>' . cap_h($stat[0]) . '</span></a>';
}
echo '</div>';
echo '<section class="card"><h2>Signed in</h2><p>You are in the Centre office as <strong>' . cap_h($_SESSION["cap_owner"] ?? "owner") . '</strong>.</p>';
echo '<p><a class="btn btn-light" href="../index.html" target="_blank" rel="noopener">View the website</a></p></section>';
cap_panel_close();
