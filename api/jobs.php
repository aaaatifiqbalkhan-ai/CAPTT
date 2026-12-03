<?php
require dirname(__DIR__) . "/lib/office.php";
header("Content-Type: application/json; charset=UTF-8");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");

$data = cap_load();
$jobs = [];
foreach ($data["jobs"] as $job) {
    if (cap_job_state($job) === "hidden") {
        continue;
    }
    $jobs[] = cap_public_job($job);
}
usort($jobs, function ($a, $b) {
    if ($a["state"] === $b["state"]) {
        return 0;
    }
    return $a["state"] === "open" ? -1 : 1;
});
echo json_encode(["ok" => true, "jobs" => $jobs]);
