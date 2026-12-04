<?php
require dirname(__DIR__) . "/lib/office.php";
cap_session();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Location: ../login.html");
    exit;
}

header("Content-Type: application/json; charset=UTF-8");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");

function cap_out($ok, $extra = []) {
    echo json_encode(array_merge(["ok" => $ok], $extra));
    exit;
}

if (!cap_check_token()) {
    http_response_code(400);
    cap_out(false, ["error" => "The form expired. Reload the page and try again."]);
}
if (cap_locked_out()) {
    http_response_code(429);
    cap_out(false, ["error" => "Too many attempts. Wait a few minutes, then try again."]);
}

$data = cap_load();
$hasOwner = is_array($data["owner"]) && !empty($data["owner"]["hash"]);
$action = cap_line($_POST["action"] ?? "login", 20);

if ($action === "create") {
    if ($hasOwner) {
        http_response_code(409);
        cap_out(false, ["error" => "The owner login already exists. Use your user ID and password."]);
    }
    $user = cap_valid_user_id($_POST["user"] ?? "");
    $email = cap_line($_POST["email"] ?? "", 160);
    $password = (string) ($_POST["password"] ?? "");
    $again = (string) ($_POST["again"] ?? "");
    if ($user === "") {
        http_response_code(400);
        cap_out(false, ["error" => "Choose a user ID of 3 to 32 letters or numbers. A full stop, hyphen, or underscore is allowed."]);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        cap_out(false, ["error" => "Add the email address that should receive a reset link."]);
    }
    if (strlen($password) < 8) {
        http_response_code(400);
        cap_out(false, ["error" => "Use a password of at least 8 characters."]);
    }
    if (!hash_equals($password, $again)) {
        http_response_code(400);
        cap_out(false, ["error" => "The two passwords do not match."]);
    }
    $data["owner"] = [
        "id" => $user,
        "email" => $email,
        "hash" => password_hash($password, PASSWORD_DEFAULT),
        "reset" => null,
    ];
    if (!cap_save($data)) {
        http_response_code(500);
        cap_out(false, ["error" => "The login could not be saved. The server must be allowed to write the data folder."]);
    }
    session_regenerate_id(true);
    $_SESSION["cap_owner"] = $user;
    $_SESSION["cap_fails"] = 0;
    $_SESSION["cap_lock"] = 0;
    cap_out(true, ["next" => "admin/pages.php?page=index.html"]);
}

if (!$hasOwner) {
    http_response_code(409);
    cap_out(false, ["error" => "Create the owner login first.", "setup" => true]);
}

$user = cap_line($_POST["user"] ?? "", 80);
$password = (string) ($_POST["password"] ?? "");
$owner = $data["owner"];
if (!cap_same_login($user, $owner) || !password_verify($password, (string) $owner["hash"])) {
    $fails = (int) ($_SESSION["cap_fails"] ?? 0) + 1;
    $_SESSION["cap_fails"] = $fails;
    if ($fails >= 8) {
        $_SESSION["cap_lock"] = time() + 600;
        $_SESSION["cap_fails"] = 0;
    }
    http_response_code(401);
    cap_out(false, ["error" => "That user ID or password is not the owner login."]);
}

session_regenerate_id(true);
$_SESSION["cap_owner"] = cap_owner_key($owner);
$_SESSION["cap_fails"] = 0;
$_SESSION["cap_lock"] = 0;
cap_out(true, ["next" => "admin/pages.php?page=index.html"]);
