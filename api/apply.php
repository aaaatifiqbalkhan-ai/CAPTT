<?php
require dirname(__DIR__) . "/lib/office.php";
header("Content-Type: application/json; charset=UTF-8");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");

function cap_apply_fail($code, $error) {
    http_response_code($code);
    echo json_encode(["ok" => false, "error" => $error]);
    exit;
}

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    cap_apply_fail(405, "Send the application from the jobs page.");
}

if (trim((string) ($_POST["_honey"] ?? "")) !== "") {
    echo json_encode(["ok" => true]);
    exit;
}

if (empty($_POST) && empty($_FILES)) {
    cap_apply_fail(400, "The files were too large. Each file must be under 5 MB.");
}

$id = cap_line($_POST["job"] ?? "", 40);
$name = cap_line($_POST["name"] ?? "", 120);
$email = cap_line($_POST["email"] ?? "", 160);
$phone = cap_line($_POST["phone"] ?? "", 40);
$country = cap_line($_POST["country"] ?? "", 80);
$city = cap_line($_POST["city"] ?? "", 80);
$cover = cap_text($_POST["cover"] ?? "", 4000);
$digits = preg_replace("/\D/", "", $phone);

if ($id === "" || $name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($digits) < 7 || $country === "" || $city === "" || $cover === "") {
    cap_apply_fail(400, "Add your name, email, phone, country, city, and cover letter.");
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
    cap_apply_fail(409, "This job is no longer open for applications.");
}

$answers = [];
foreach (cap_job_questions($job) as $index => $question) {
    $answer = cap_text($_POST["answer_" . $index] ?? "", 2000);
    if ($answer === "") {
        cap_apply_fail(400, "Answer every question on this post.");
    }
    $answers[] = ["q" => $question, "a" => $answer];
}

$cv = $_FILES["cv"] ?? [];
$letter = $_FILES["letter"] ?? [];
foreach (["CV" => $cv, "cover letter" => $letter] as $label => $file) {
    $err = (int) ($file["error"] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        cap_apply_fail(400, "Add your " . $label . " as a PDF or Word file.");
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        cap_apply_fail(400, "The " . $label . " is over 5 MB.");
    }
}

$appId = bin2hex(random_bytes(8));
$cvSaved = cap_store_upload($cv, $appId . "-cv");
if (!$cvSaved) {
    cap_apply_fail(400, "The CV must be a PDF or Word file under 5 MB.");
}
$letterSaved = cap_store_upload($letter, $appId . "-letter");
if (!$letterSaved) {
    $cvPath = cap_application_file(["cv" => $cvSaved, "id" => $appId], "cv");
    if ($cvPath !== "") {
        unlink($cvPath);
    }
    cap_apply_fail(400, "The cover letter must be a PDF or Word file under 5 MB.");
}

$data["applications"][] = [
    "id" => $appId,
    "job" => $id,
    "name" => $name,
    "email" => $email,
    "phone" => $phone,
    "country" => $country,
    "city" => $city,
    "cover" => $cover,
    "note" => $cover,
    "answers" => $answers,
    "cv" => $cvSaved,
    "letter" => $letterSaved,
    "at" => date("c"),
];
if (!cap_save($data)) {
    foreach (["cv" => $cvSaved, "letter" => $letterSaved] as $kind => $saved) {
        $path = cap_application_file([$kind => $saved], $kind);
        if ($path !== "") {
            unlink($path);
        }
    }
    cap_apply_fail(500, "The application could not be saved. Write to connect.cap3@gmail.com.");
}

$lines = [
    "Job: {$job["title"]}",
    "Name: {$name}",
    "Email: {$email}",
    "Phone: {$phone}",
    "Country: {$country}",
    "City: {$city}",
    "",
    $cover,
];
foreach ($answers as $answer) {
    $lines[] = "";
    $lines[] = $answer["q"];
    $lines[] = $answer["a"];
}
$lines[] = "";
$lines[] = "The CV and cover letter file are in the office list for this post.";
$headers = implode("\r\n", [
    "MIME-Version: 1.0",
    "Content-Type: text/plain; charset=UTF-8",
    "From: Centre for Alternative Perspectives <noreply@capthinktankc.site.je>",
    "Reply-To: {$email}",
]);
@mail("connect.cap3@gmail.com", "CAP job application: " . $job["title"], implode("\n", $lines), $headers);

echo json_encode(["ok" => true]);
