<?php
require dirname(__DIR__) . "/lib/office.php";
cap_session();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Location: ../forgot.html");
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

$data = cap_load();
$hasOwner = is_array($data["owner"]) && !empty($data["owner"]["hash"]);
if (!$hasOwner) {
    cap_out(true, ["sent" => true]);
}

$user = cap_line($_POST["user"] ?? "", 80);
$owner = $data["owner"];
$recent = (int) ($owner["reset"]["sent"] ?? 0);
if (!cap_same_login($user, $owner) || $recent >= time() - 120) {
    cap_out(true, ["sent" => true]);
}

$email = trim((string) ($owner["email"] ?? ""));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(500);
    cap_out(false, ["error" => "This account has no email for a reset. Write to connect.cap3@gmail.com."]);
}

$token = bin2hex(random_bytes(32));
$data["owner"]["reset"] = [
    "hash" => hash("sha256", $token),
    "expires" => time() + 3600,
    "sent" => time(),
];
$link = cap_origin() . "/admin/reset.php?token=" . rawurlencode($token);
$body = "A new password was requested for the Centre for Alternative Perspectives owner login.\n\n";
$body .= "Open this link within one hour:\n{$link}\n\n";
$body .= "If you did not ask for this, ignore the message. The password stays as it is.\n";
if (!cap_save($data) || !cap_mail($email, "Reset the CAP owner password", $body)) {
    $data["owner"]["reset"] = null;
    cap_save($data);
    http_response_code(500);
    cap_out(false, ["error" => "The reset email could not be sent. Write to connect.cap3@gmail.com."]);
}

cap_out(true, ["sent" => true]);
