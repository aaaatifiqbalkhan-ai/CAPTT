<?php
require __DIR__ . "/frame.php";
cap_require_owner();

$data = cap_load();
$error = "";
$files = cap_library_files();
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    if (!cap_check_token()) {
        $error = "The form expired. Try again.";
    } elseif (($_POST["action"] ?? "") === "remove") {
        $id = cap_line($_POST["id"] ?? "", 40);
        $data["articles"] = array_values(array_filter($data["articles"], function ($item) use ($id) {
            return ($item["id"] ?? "") !== $id;
        }));
        if (!cap_save($data)) {
            $error = "The article could not be removed.";
        } else {
            header("Location: articles.php");
            exit;
        }
    } else {
        $title = cap_line($_POST["title"] ?? "", 180);
        $kind = cap_line($_POST["kind"] ?? "", 40);
        $date = cap_line($_POST["date"] ?? "", 40);
        $summary = cap_text($_POST["summary"] ?? "", 500);
        $pdf = cap_library_ok($_POST["pdf"] ?? "");
        $cover = cap_library_ok($_POST["cover"] ?? "");
        $kinds = ["Magazine", "Article", "Brief", "Book", "Paper"];
        if (!in_array($kind, $kinds, true)) {
            $kind = "Article";
        }
        if ($cover !== "" && pathinfo($cover, PATHINFO_EXTENSION) === "pdf") {
            $cover = "";
        }
        if ($title === "" || $summary === "" || $pdf === "") {
            $error = "Add a title, a short account, and a PDF from the library.";
        } else {
            $data["articles"][] = [
                "id" => bin2hex(random_bytes(8)),
                "title" => $title,
                "kind" => $kind,
                "date" => $date,
                "summary" => $summary,
                "pdf" => $pdf,
                "cover" => $cover,
                "at" => date("c"),
            ];
            if (!cap_save($data)) {
                $error = "The article could not be saved.";
            } else {
                header("Location: articles.php");
                exit;
            }
        }
    }
}

cap_panel_open("Articles", "articles");
echo '<p class="panel-lead">An article here is a PDF already in the library, with a title and a short account. It is added to the research page. The two magazine issues already on that page stay where they are.</p>';
if ($error !== "") {
    echo '<p class="login-error">' . cap_h($error) . '</p>';
}
if (!$data["articles"]) {
    echo '<p>No extra articles yet.</p>';
}
foreach (array_reverse($data["articles"]) as $item) {
    echo '<article class="card">';
    echo '<p class="eyebrow">' . cap_h($item["kind"] ?? "Article") . '</p>';
    echo '<h2>' . cap_h($item["title"]) . '</h2>';
    echo '<p>' . cap_h($item["summary"]) . '</p>';
    echo '<p><a class="home-link" href="../assets/' . cap_h($item["pdf"]) . '" target="_blank" rel="noopener">Open the PDF</a></p>';
    echo '<form method="post" action="articles.php">';
    echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
    echo '<input type="hidden" name="action" value="remove">';
    echo '<input type="hidden" name="id" value="' . cap_h($item["id"]) . '">';
    echo '<button class="btn btn-ghost" type="submit">Remove from the research page</button>';
    echo '</form></article>';
}
echo '<h2>Add an article</h2>';
echo '<form class="card" method="post" action="articles.php">';
echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
echo '<label>Title<input name="title" required maxlength="180"></label>';
echo '<label>Kind<select name="kind">';
foreach (["Magazine", "Article", "Brief", "Book", "Paper"] as $kind) {
    echo '<option>' . cap_h($kind) . '</option>';
}
echo '</select></label>';
echo '<label>Date<input name="date" maxlength="40" placeholder="August 2026"></label>';
echo '<label>Summary<textarea name="summary" required maxlength="500"></textarea></label>';
echo '<label>PDF<select name="pdf" required><option value="">Choose a PDF</option>';
foreach ($files as $item) {
    if ($item["image"]) {
        continue;
    }
    echo '<option value="' . cap_h($item["path"]) . '">' . cap_h($item["path"]) . '</option>';
}
echo '</select></label>';
echo '<label>Cover image<select name="cover"><option value="">No cover</option>';
foreach ($files as $item) {
    if (!$item["image"] || $item["ext"] === "svg") {
        continue;
    }
    echo '<option value="' . cap_h($item["path"]) . '">' . cap_h($item["path"]) . '</option>';
}
echo '</select></label>';
echo '<button class="btn btn-light" type="submit">Publish on the research page</button>';
echo '</form>';
cap_panel_close();
