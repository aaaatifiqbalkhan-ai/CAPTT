<?php
require dirname(__DIR__) . "/lib/office.php";
header("Content-Type: application/json; charset=UTF-8");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    http_response_code(405);
    echo json_encode(["ok" => false, "error" => "Send the application from the jobs page."]);
    exit;
}

if (trim((string) ($_POST["_honey"] ?? "")) !== "") {
    echo json_encode(["ok" => true]);
    exit;
}

$id = cap_line($_POST["job"] ?? "", 40);
$name = cap_line($_POST["name"] ?? "", 120);
$email = cap_line($_POST["email"] ?? "", 160);
$note = cap_text($_POST["note"] ?? "", 4000);

if ($id === "" || $name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || $note === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Add your name, a real email address, and a short note."]);
    exit;
}

$data = cap_load();
$job = null;
foreach ($data["jobs"] as $item) {
    if (($item["id"] ?? "") === $id) {
        $job = $item;
        break;
    }
}
if (!$job || cap_job_state($job) !== "open") {
    http_response_code(409);
    echo json_encode(["ok" => false, "error" => "This job is no longer open for applications."]);
    exit;
}

$data["applications"][] = [
    "id" => bin2hex(random_bytes(8)),
    "job" => $id,
    "name" => $name,
    "email" => $email,
    "note" => $note,
    "at" => date("c"),
];
if (!cap_save($data)) {
    http_response_code(500);
    echo json_encode(["ok" => false, "error" => "The application could not be saved. Write to connect.cap3@gmail.com."]);
    exit;
}

$body = "Job: {$job["title"]}\nName: {$name}\nEmail: {$email}\n\n{$note}\n";
$headers = implode("\r\n", [
    "MIME-Version: 1.0",
    "Content-Type: text/plain; charset=UTF-8",
    "From: Centre for Alternative Perspectives <noreply@capthinktankc.site.je>",
    "Reply-To: {$email}",
]);
@mail("connect.cap3@gmail.com", "CAP job application: " . $job["title"], $body, $headers);

echo json_encode(["ok" => true]);
