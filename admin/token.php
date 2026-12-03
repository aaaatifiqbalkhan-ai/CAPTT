<?php
require dirname(__DIR__) . "/lib/office.php";
header("Content-Type: application/json; charset=UTF-8");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");

$data = cap_load();
$ready = is_array($data["owner"]) && !empty($data["owner"]["hash"]);
echo json_encode([
    "ok" => true,
    "token" => cap_token(),
    "ready" => $ready,
]);
