<?php
require __DIR__ . "/frame.php";

$data = cap_load();
$error = "";
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    if (!cap_check_token()) {
        $error = "The form expired. Try again.";
    } else {
        $id = cap_line($_POST["id"] ?? "", 40);
        $data["messages"] = array_values(array_filter($data["messages"], function ($item) use ($id) {
            return ($item["id"] ?? "") !== $id;
        }));
        if (!cap_save($data)) {
            $error = "The message could not be removed.";
        } else {
            header("Location: messages.php");
            exit;
        }
    }
}

cap_panel_open("Messages", "messages");
echo '<p class="panel-lead">Messages sent from the contact page are kept here, as well as being mailed to connect.cap3@gmail.com when the host can send mail.</p>';
if ($error !== "") {
    echo '<p class="login-error">' . cap_h($error) . '</p>';
}
if (!$data["messages"]) {
    echo '<p>No messages yet.</p>';
}
foreach (array_reverse($data["messages"]) as $item) {
    echo '<article class="card">';
    echo '<h2>' . cap_h($item["name"] ?? "") . '</h2>';
    echo '<p><a class="home-link" href="mailto:' . cap_h($item["email"] ?? "") . '">' . cap_h($item["email"] ?? "") . '</a>';
    if (($item["organisation"] ?? "") !== "") {
        echo ' · ' . cap_h($item["organisation"]);
    }
    echo '</p>';
    if (($item["subject"] ?? "") !== "") {
        echo '<p><strong>' . cap_h($item["subject"]) . '</strong></p>';
    }
    echo '<p>' . nl2br(cap_h($item["message"] ?? "")) . '</p>';
    echo '<p class="quiet">' . cap_h(cap_when(strtotime($item["at"] ?? ""))) . '</p>';
    echo '<form method="post" action="messages.php">';
    echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
    echo '<input type="hidden" name="id" value="' . cap_h($item["id"] ?? "") . '">';
    echo '<button class="btn btn-ghost" type="submit">Remove</button>';
    echo '</form></article>';
}
cap_panel_close();
