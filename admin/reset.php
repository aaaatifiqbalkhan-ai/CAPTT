<?php
require __DIR__ . "/frame.php";
cap_session();

$data = cap_load();
$owner = is_array($data["owner"]) ? $data["owner"] : null;
$given = cap_line($_GET["token"] ?? ($_POST["reset"] ?? ""), 80);
$reset = is_array($owner) ? ($owner["reset"] ?? null) : null;
$valid = false;
if (is_array($reset) && $given !== "" && (int) ($reset["expires"] ?? 0) >= time()) {
    $valid = hash_equals((string) ($reset["hash"] ?? ""), hash("sha256", $given));
}
$error = "";

if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST" && $valid) {
    if (!cap_check_token()) {
        $error = "The form expired. Open the link from the email again.";
    } else {
        $password = (string) ($_POST["password"] ?? "");
        $again = (string) ($_POST["again"] ?? "");
        if (strlen($password) < 8) {
            $error = "Use a password of at least 8 characters.";
        } elseif (!hash_equals($password, $again)) {
            $error = "The two passwords do not match.";
        } else {
            $data["owner"]["hash"] = password_hash($password, PASSWORD_DEFAULT);
            $data["owner"]["reset"] = null;
            if (!cap_save($data)) {
                $error = "The new password could not be saved.";
            } else {
                session_regenerate_id(true);
                $_SESSION["cap_owner"] = cap_owner_key($data["owner"]);
                $_SESSION["cap_fails"] = 0;
                $_SESSION["cap_lock"] = 0;
                header("Location: pages.php?page=index.html");
                exit;
            }
        }
    }
}

if (!$valid) {
    $inner = '<p class="eyebrow">Centre office</p><h1>This link has expired</h1>';
    $inner .= '<p class="login-lead">Ask for a new reset link. Each one lasts one hour, and it can be used once.</p>';
    $inner .= '<p><a class="btn btn-light" href="forgot.php">Forgot password</a></p>';
    cap_login_shell("Reset link", $inner);
    exit;
}

$token = cap_h(cap_token());
$inner = '<p class="eyebrow">Centre office</p><h1>Choose a new password</h1>';
$inner .= '<p class="login-lead">This replaces the owner password. You will be logged in once it is saved.</p>';
if ($error !== "") {
    $inner .= '<p class="login-error">' . cap_h($error) . '</p>';
}
$inner .= '<form method="post" action="reset.php?token=' . rawurlencode($given) . '">';
$inner .= '<input type="hidden" name="token" value="' . $token . '">';
$inner .= '<input type="hidden" name="reset" value="' . cap_h($given) . '">';
$inner .= '<label>New password<input type="password" name="password" required minlength="8" autocomplete="new-password" data-password="1"></label>';
$inner .= '<label>New password again<input type="password" name="again" required minlength="8" autocomplete="new-password" data-password="1"></label>';
$inner .= '<label class="login-show"><input type="checkbox" data-show-password> Show password</label>';
$inner .= '<button class="btn btn-light" type="submit">Save password</button>';
$inner .= '</form>';
cap_login_shell("New password", $inner);
