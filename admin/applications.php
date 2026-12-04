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

cap_panel_open("Applications", "applications");
if ($id !== "" && !$job) {
    echo '<p>That post is not on record.</p>';
    echo '<p><a class="home-link" href="applications.php">All applications</a></p>';
    cap_panel_close();
    exit;
}

if ($job) {
    echo '<p class="panel-lead">' . cap_h($job["title"]) . '. ' . cap_h(cap_job_state($job) === "open" ? "Open for applications." : "Not open for new applications.") . '</p>';
    echo '<p><a class="home-link" href="jobs.php">Back to posts</a> · <a class="home-link" href="applications.php">All applications</a></p>';
} else {
    echo '<p class="panel-lead">Everyone who has applied, with the personal details, cover letter, and files from that application.</p>';
}

$rows = [];
foreach (array_reverse($data["applications"]) as $item) {
    if ($job && ($item["job"] ?? "") !== $id) {
        continue;
    }
    $rows[] = $item;
}

if (!$rows) {
    echo '<p>No applications yet.</p>';
    cap_panel_close();
    exit;
}

echo '<div class="apply-scroll"><table class="apply-table"><thead><tr>';
if (!$job) {
    echo '<th>Post</th>';
}
echo '<th>Name</th><th>Email</th><th>Phone</th><th>Country</th><th>City</th><th>Cover letter</th><th>CV</th><th>Cover letter file</th><th>Questions</th><th>Received</th>';
echo '</tr></thead><tbody>';
foreach ($rows as $item) {
    $title = "";
    foreach ($data["jobs"] as $post) {
        if (($post["id"] ?? "") === ($item["job"] ?? "")) {
            $title = $post["title"];
            break;
        }
    }
    $cover = trim((string) ($item["cover"] ?? $item["note"] ?? ""));
    echo '<tr>';
    if (!$job) {
        echo '<td>' . ($title !== "" ? '<a class="home-link" href="applications.php?job=' . cap_h($item["job"]) . '">' . cap_h($title) . '</a>' : '—') . '</td>';
    }
    echo '<td>' . cap_h($item["name"] ?? "") . '</td>';
    echo '<td><a class="home-link" href="mailto:' . cap_h($item["email"] ?? "") . '">' . cap_h($item["email"] ?? "") . '</a></td>';
    echo '<td>' . cap_h($item["phone"] ?? "—") . '</td>';
    echo '<td>' . cap_h($item["country"] ?? "—") . '</td>';
    echo '<td>' . cap_h($item["city"] ?? "—") . '</td>';
    echo '<td class="apply-letter">' . ($cover !== "" ? nl2br(cap_h($cover)) : "—") . '</td>';
    echo '<td>' . cap_file_link($item, "cv") . '</td>';
    echo '<td>' . cap_file_link($item, "letter") . '</td>';
    echo '<td class="apply-letter">';
    $answers = is_array($item["answers"] ?? null) ? $item["answers"] : [];
    if (!$answers) {
        echo '—';
    } else {
        foreach ($answers as $answer) {
            echo '<p><strong>' . cap_h($answer["q"] ?? "") . '</strong><br>' . nl2br(cap_h($answer["a"] ?? "")) . '</p>';
        }
    }
    echo '</td>';
    echo '<td>' . cap_h(cap_when(strtotime((string) ($item["at"] ?? "")))) . '</td>';
    echo '</tr>';
}
echo '</tbody></table></div>';
cap_panel_close();

function cap_file_link($item, $kind) {
    $saved = $item[$kind] ?? null;
    if (!is_array($saved) || cap_application_file($item, $kind) === "") {
        return "—";
    }
    $label = $kind === "cv" ? "CV" : "Cover letter";
    return '<a class="home-link" href="file.php?id=' . cap_h($item["id"]) . '&amp;kind=' . $kind . '">' . $label . '</a>';
}
