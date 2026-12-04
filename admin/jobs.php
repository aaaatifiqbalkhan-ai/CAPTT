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
        $questions = cap_job_questions(["questions" => $_POST["question"] ?? []]);
        if ($title === "" || $summary === "" || $detail === "" || $closes === false || $closes <= time()) {
            $error = "Add a title, a summary, the full post, and a closing time that is still ahead.";
        } else {
            $data["jobs"][] = [
                "id" => bin2hex(random_bytes(8)),
                "title" => $title,
                "place" => $place,
                "summary" => $summary,
                "detail" => $detail,
                "questions" => $questions,
                "closes" => date("c", $closes),
                "created" => date("c"),
            ];
            if (!cap_save($data)) {
                $error = "The post could not be saved. The server must be allowed to write the data folder.";
            } else {
                header("Location: jobs.php?posted=1");
                exit;
            }
        }
    }
}

cap_panel_open("Posts", "posts");
if ($error !== "") {
    echo '<p class="job-closed">' . cap_h($error) . '</p>';
}
if (($_GET["posted"] ?? "") === "1") {
    echo '<p class="form-status">Posted. It is on the Jobs page now.</p>';
}
echo '<p class="panel-lead">Publishing saves the post onto the Jobs page straight away. Set the closing time in Pakistan time. After that moment the post stays on the site for one week, marked as no longer available, and then it leaves the public page. Open a post to see everyone who applied.</p>';

if (!$data["jobs"]) {
    echo '<p>No posts yet.</p>';
} else {
    echo '<div class="apply-scroll"><table class="apply-table"><thead><tr><th>Post</th><th>Closes</th><th>Status</th><th>Applications</th><th></th></tr></thead><tbody>';
    foreach (array_reverse($data["jobs"]) as $job) {
        $state = cap_job_state($job);
        $count = 0;
        foreach ($data["applications"] as $item) {
            if (($item["job"] ?? "") === $job["id"]) {
                $count++;
            }
        }
        $label = !empty($job["withdrawn"]) ? "Removed" : ($state === "open" ? "Open" : ($state === "closed" ? "No longer available" : "Hidden"));
        echo '<tr>';
        echo '<td><a class="home-link" href="applications.php?job=' . cap_h($job["id"]) . '">' . cap_h($job["title"]) . '</a></td>';
        echo '<td>' . cap_h(cap_when(strtotime($job["closes"]))) . '</td>';
        echo '<td>' . cap_h($label) . '</td>';
        echo '<td><a class="home-link" href="applications.php?job=' . cap_h($job["id"]) . '">' . (int) $count . ' in the list</a></td>';
        echo '<td>';
        if (empty($job["withdrawn"])) {
            echo '<form method="post" action="jobs.php">';
            echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
            echo '<input type="hidden" name="action" value="remove">';
            echo '<input type="hidden" name="id" value="' . cap_h($job["id"]) . '">';
            echo '<button class="btn btn-ghost" type="submit">Remove</button>';
            echo '</form>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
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
echo '<p class="quiet">Special questions, if this post needs them. Leave a line blank to skip it. They appear on Apply now.</p>';
for ($i = 1; $i <= 6; $i++) {
    echo '<label>Question ' . $i . '<input name="question[]" maxlength="200"></label>';
}
echo '<button class="btn btn-light" type="submit">Publish</button>';
echo '</form>';
cap_panel_close();
