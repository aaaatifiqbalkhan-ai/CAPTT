<?php
require __DIR__ . "/lib/office.php";
header("Content-Type: application/json; charset=UTF-8");
header("X-Content-Type-Options: nosniff");

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    http_response_code(405);
    echo json_encode(["ok" => false]);
    exit;
}

if (trim((string) ($_POST["_honey"] ?? "")) !== "") {
    echo json_encode(["ok" => true]);
    exit;
}

$name = cap_line($_POST["name"] ?? "", 120);
$organisation = cap_line($_POST["organisation"] ?? "", 160);
$email = cap_line($_POST["email"] ?? "", 160);
$subject = cap_line($_POST["subject"] ?? "", 160);
$message = str_replace("\0", "", (string) ($_POST["message"] ?? ""));
$message = trim($message);
if (strlen($message) > 4000) {
    $message = substr($message, 0, 4000);
}

if ($name === "" || $message === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["ok" => false]);
    exit;
}

if ($subject === "") {
    $subject = "Message for the Centre for Alternative Perspectives";
}

$to = "connect.cap3@gmail.com";
$body = "Name: {$name}\nEmail: {$email}\nOrganisation: {$organisation}\n\n{$message}\n";
$headers = implode("\r\n", [
    "MIME-Version: 1.0",
    "Content-Type: text/plain; charset=UTF-8",
    "From: Centre for Alternative Perspectives <noreply@capthinktankc.site.je>",
    "Reply-To: {$email}",
]);

$data = cap_load();
$data["messages"][] = [
    "id" => bin2hex(random_bytes(8)),
    "name" => $name,
    "email" => $email,
    "organisation" => $organisation,
    "subject" => $subject,
    "message" => $message,
    "at" => date("c"),
];
$stored = cap_save($data);
$sent = @mail($to, "CAP website: " . $subject, $body, $headers);
if (!$sent && !$stored) {
    http_response_code(502);
    echo json_encode(["ok" => false]);
    exit;
}

echo json_encode(["ok" => true]);
