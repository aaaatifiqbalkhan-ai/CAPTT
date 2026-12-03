<?php
require __DIR__ . "/frame.php";
cap_require_owner();

$data = cap_load();
$error = "";

if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    if (!cap_check_token()) {
        $error = "The form expired. Try again.";
    } elseif (($_POST["action"] ?? "") === "remove") {
        $id = cap_line($_POST["id"] ?? "", 40);
        foreach ($data["jobs"] as $index => $job) {
            if (($job["id"] ?? "") === $id) {
                $data["jobs"][$index]["withdrawn"] = true;
            }
        }
        if (!cap_save($data)) {
            $error = "The post could not be removed.";
        } else {
            header("Location: jobs.php");
            exit;
        }
    } else {
        $title = cap_line($_POST["title"] ?? "", 160);
        $place = cap_line($_POST["place"] ?? "", 120);
        $summary = cap_text($_POST["summary"] ?? "", 400);
        $detail = cap_text($_POST["detail"] ?? "", 4000);
        $closesRaw = cap_line($_POST["closes"] ?? "", 40);
        $closes = strtotime($closesRaw);
        if ($title === "" || $summary === "" || $detail === "" || $closes === false || $closes <= time()) {
            $error = "Add a title, a summary, the full post, and a closing time that is still ahead.";
        } else {
            $data["jobs"][] = [
                "id" => bin2hex(random_bytes(8)),
                "title" => $title,
                "place" => $place,
                "summary" => $summary,
                "detail" => $detail,
                "closes" => date("c", $closes),
                "created" => date("c"),
            ];
            if (!cap_save($data)) {
                $error = "The post could not be saved. The server must be allowed to write the data folder.";
            } else {
                header("Location: jobs.php");
                exit;
            }
        }
    }
}

cap_admin_head("Job posts");
if ($error !== "") {
    echo '<p class="job-closed">' . cap_h($error) . '</p>';
}
echo '<p>Set the closing time in Pakistan time. After that moment the post stays on the site for one week, marked as no longer available, and then it leaves the public page. Applications stay here.</p>';

if (!$data["jobs"]) {
    echo '<p>No posts yet.</p>';
}
foreach (array_reverse($data["jobs"]) as $job) {
    $state = cap_job_state($job);
    $count = 0;
    foreach ($data["applications"] as $item) {
        if (($item["job"] ?? "") === $job["id"]) {
            $count++;
        }
    }
    $label = !empty($job["withdrawn"]) ? "Removed from the public page" : ($state === "open" ? "Open" : ($state === "closed" ? "No longer available, still showing" : "Hidden from the public page"));
    echo '<article class="card">';
    echo '<p class="eyebrow">' . cap_h($label) . '</p>';
    echo '<h2>' . cap_h($job["title"]) . '</h2>';
    echo '<p>Closes ' . cap_h(cap_when(strtotime($job["closes"]))) . '. ' . (int) $count . ' application' . ($count === 1 ? '' : 's') . '.</p>';
    echo '<p><a class="home-link" href="applications.php?job=' . cap_h($job["id"]) . '">Read applications</a></p>';
    if (empty($job["withdrawn"])) {
        echo '<form method="post" action="jobs.php">';
        echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
        echo '<input type="hidden" name="action" value="remove">';
        echo '<input type="hidden" name="id" value="' . cap_h($job["id"]) . '">';
        echo '<button class="btn btn-ghost" type="submit">Remove this post</button>';
        echo '</form>';
    }
    echo '</article>';
}

echo '<h2>New post</h2>';
echo '<form class="card" method="post" action="jobs.php">';
echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
echo '<label>Title<input name="title" required maxlength="160"></label>';
echo '<label>Place<input name="place" maxlength="120" placeholder="Karachi, or remote"></label>';
echo '<label>Summary<textarea name="summary" required maxlength="400"></textarea></label>';
echo '<label>The post<textarea name="detail" required maxlength="4000"></textarea></label>';
echo '<label>Closes<input type="datetime-local" name="closes" required></label>';
echo '<p class="quiet">Pakistan time. One week after this, the public page drops the post.</p>';
echo '<button class="btn btn-light" type="submit">Publish</button>';
echo '</form>';
cap_admin_foot();
