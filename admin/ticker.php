<?php
require __DIR__ . "/frame.php";

$data = cap_load();
$error = "";
$saved = false;
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    if (!cap_check_token()) {
        $error = "The form expired. Try again.";
    } else {
        $texts = $_POST["text"] ?? [];
        $marks = $_POST["mark"] ?? [];
        $strong = $_POST["strong"] ?? [];
        $allowed = ["logo", "cgapa", "cgan", "ckr"];
        $rows = [];
        if (is_array($texts)) {
            foreach ($texts as $index => $text) {
                $text = cap_line($text, 120);
                if ($text === "") {
                    continue;
                }
                $mark = is_array($marks) ? (string) ($marks[$index] ?? "logo") : "logo";
                if (!in_array($mark, $allowed, true)) {
                    $mark = "logo";
                }
                $rows[] = [
                    "text" => $text,
                    "mark" => $mark,
                    "strong" => is_array($strong) && !empty($strong[$index]),
                ];
            }
        }
        $data["ticker"] = $rows;
        if (!cap_save($data)) {
            $error = "The ticker could not be saved.";
        } else {
            $saved = true;
        }
    }
}

$rows = $data["ticker"];
if (!$rows) {
    $rows = cap_ticker_defaults();
}
while (count($rows) < 8) {
    $rows[] = ["text" => "", "mark" => "logo", "strong" => false];
}

cap_panel_open("Ticker", "ticker");
echo '<p class="panel-lead">These lines move across the home page. Leave a line blank to drop it. Save, then refresh the home page.</p>';
if ($error !== "") {
    echo '<p class="login-error">' . cap_h($error) . '</p>';
}
if ($saved) {
    echo '<p class="form-status">The ticker is updated.</p>';
}
echo '<form class="card" method="post" action="ticker.php">';
echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
foreach ($rows as $index => $row) {
    $mark = (string) ($row["mark"] ?? "logo");
    echo '<div class="ticker-row">';
    echo '<label>Line ' . ((int) $index + 1) . '<input name="text[' . (int) $index . ']" maxlength="120" value="' . cap_h($row["text"] ?? "") . '"></label>';
    echo '<label>Mark<select name="mark[' . (int) $index . ']">';
    foreach (["logo" => "Centre mark", "cgapa" => "CGAPA", "cgan" => "CGAN", "ckr" => "CKR"] as $value => $label) {
        $selected = $mark === $value ? " selected" : "";
        echo '<option value="' . $value . '"' . $selected . '>' . cap_h($label) . '</option>';
    }
    echo '</select></label>';
    $checked = !empty($row["strong"]) ? " checked" : "";
    echo '<label class="login-show"><input type="checkbox" name="strong[' . (int) $index . ']" value="1"' . $checked . '> Emphasise</label>';
    echo '</div>';
}
echo '<button class="btn btn-light" type="submit">Save ticker</button>';
echo '</form>';
cap_panel_close();
