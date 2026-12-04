<?php
require __DIR__ . "/frame.php";

$data = cap_load();
$error = "";
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    if (!cap_check_token()) {
        $error = "The form expired. Try again.";
    } elseif (($_POST["action"] ?? "") === "remove") {
        $id = cap_line($_POST["id"] ?? "", 40);
        $data["news"] = array_values(array_filter($data["news"], function ($item) use ($id) {
            return ($item["id"] ?? "") !== $id;
        }));
        if (!cap_save($data)) {
            $error = "The news item could not be removed.";
        } else {
            header("Location: news.php");
            exit;
        }
    } else {
        $title = cap_line($_POST["title"] ?? "", 160);
        $summary = cap_text($_POST["summary"] ?? "", 400);
        $date = cap_line($_POST["date"] ?? "", 40);
        $link = cap_safe_link($_POST["link"] ?? "");
        if ($title === "" || $summary === "") {
            $error = "Add a headline and a short account of the news.";
        } else {
            $data["news"][] = [
                "id" => bin2hex(random_bytes(8)),
                "title" => $title,
                "summary" => $summary,
                "date" => $date,
                "link" => $link,
                "at" => date("c"),
            ];
            if (!cap_save($data)) {
                $error = "The news item could not be saved.";
            } else {
                header("Location: news.php");
                exit;
            }
        }
    }
}

cap_panel_open("News", "news");
echo '<p class="panel-lead">News you add here appears on the home page. Use a link to one of the site pages, or a full https address.</p>';
if ($error !== "") {
    echo '<p class="login-error">' . cap_h($error) . '</p>';
}
if (!$data["news"]) {
    echo '<p>No news yet.</p>';
}
foreach (array_reverse($data["news"]) as $item) {
    echo '<article class="card">';
    if (($item["date"] ?? "") !== "") {
        echo '<p class="eyebrow">' . cap_h($item["date"]) . '</p>';
    }
    echo '<h2>' . cap_h($item["title"]) . '</h2>';
    echo '<p>' . cap_h($item["summary"]) . '</p>';
    if (($item["link"] ?? "") !== "") {
        $href = strpos((string) $item["link"], "https://") === 0 ? $item["link"] : "../" . $item["link"];
        echo '<p><a class="home-link" href="' . cap_h($href) . '">' . cap_h($item["link"]) . '</a></p>';
    }
    echo '<form method="post" action="news.php">';
    echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
    echo '<input type="hidden" name="action" value="remove">';
    echo '<input type="hidden" name="id" value="' . cap_h($item["id"]) . '">';
    echo '<button class="btn btn-ghost" type="submit">Remove</button>';
    echo '</form></article>';
}
echo '<h2>New item</h2>';
echo '<form class="card" method="post" action="news.php">';
echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
echo '<label>Headline<input name="title" required maxlength="160"></label>';
echo '<label>Date<input name="date" maxlength="40" placeholder="December 2026"></label>';
echo '<label>Summary<textarea name="summary" required maxlength="400"></textarea></label>';
echo '<label>Link<input name="link" maxlength="240" placeholder="research.html or https://..."></label>';
echo '<button class="btn btn-light" type="submit">Publish news</button>';
echo '</form>';
cap_panel_close();
