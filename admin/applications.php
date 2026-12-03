<?php
require __DIR__ . "/frame.php";
cap_require_owner();

$data = cap_load();
$id = cap_line($_GET["job"] ?? "", 40);
$job = null;
foreach ($data["jobs"] as $item) {
    if (($item["id"] ?? "") === $id) {
        $job = $item;
        break;
    }
}

cap_admin_head($job ? $job["title"] : "Applications");
if (!$job) {
    echo '<p>That post is not on record.</p>';
    cap_admin_foot();
    exit;
}

echo '<p>' . cap_h(cap_job_state($job) === "open" ? "Open for applications." : "Not open for new applications.") . '</p>';
$found = false;
foreach ($data["applications"] as $item) {
    if (($item["job"] ?? "") !== $id) {
        continue;
    }
    $found = true;
    echo '<article class="card">';
    echo '<h2>' . cap_h($item["name"]) . '</h2>';
    echo '<p><a class="home-link" href="mailto:' . cap_h($item["email"]) . '">' . cap_h($item["email"]) . '</a></p>';
    echo '<p>' . nl2br(cap_h($item["note"])) . '</p>';
    echo '<p class="quiet">' . cap_h(cap_when(strtotime($item["at"]))) . '</p>';
    echo '</article>';
}
if (!$found) {
    echo '<p>No applications yet.</p>';
}
cap_admin_foot();
