<?php
require dirname(__DIR__) . "/lib/office.php";
cap_require_owner();

$id = cap_line($_GET["id"] ?? "", 40);
$kind = (string) ($_GET["kind"] ?? "");
if ($kind !== "cv" && $kind !== "letter") {
    http_response_code(404);
    exit;
}

$data = cap_load();
$found = null;
foreach ($data["applications"] as $item) {
    if (($item["id"] ?? "") === $id) {
        $found = $item;
        break;
    }
}
$path = $found ? cap_application_file($found, $kind) : "";
if ($path === "") {
    http_response_code(404);
    exit;
}

$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$types = [
    "pdf" => "application/pdf",
    "doc" => "application/msword",
    "docx" => "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
];
$name = cap_line($found[$kind]["name"] ?? basename($path), 180);
$name = str_replace(["\\", "/", ":", '"'], "-", $name);
header("Content-Type: " . ($types[$ext] ?? "application/octet-stream"));
header("X-Content-Type-Options: nosniff");
header("Content-Disposition: attachment; filename=\"" . $name . "\"");
header("Content-Length: " . (string) filesize($path));
header("Cache-Control: no-store");
readfile($path);
