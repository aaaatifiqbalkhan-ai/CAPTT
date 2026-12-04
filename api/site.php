<?php
require dirname(__DIR__) . "/lib/office.php";
header("Content-Type: application/json; charset=UTF-8");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");

$data = cap_load();
$allowed = ["logo", "cgapa", "cgan", "ckr"];
$ticker = [];
foreach ($data["ticker"] as $item) {
    if (!is_array($item)) {
        continue;
    }
    $text = trim((string) ($item["text"] ?? ""));
    if ($text === "") {
        continue;
    }
    $mark = (string) ($item["mark"] ?? "logo");
    if (!in_array($mark, $allowed, true)) {
        $mark = "logo";
    }
    $ticker[] = ["text" => $text, "mark" => $mark, "strong" => !empty($item["strong"])];
}
$news = [];
foreach (array_reverse($data["news"]) as $item) {
    if (!is_array($item) || trim((string) ($item["title"] ?? "")) === "") {
        continue;
    }
    $news[] = [
        "title" => (string) $item["title"],
        "summary" => (string) ($item["summary"] ?? ""),
        "date" => (string) ($item["date"] ?? ""),
        "link" => (string) ($item["link"] ?? ""),
    ];
}
$articles = [];
foreach (array_reverse($data["articles"]) as $item) {
    if (!is_array($item)) {
        continue;
    }
    $pdf = cap_library_ok($item["pdf"] ?? "");
    if ($pdf === "" || strtolower(pathinfo($pdf, PATHINFO_EXTENSION)) !== "pdf") {
        continue;
    }
    $cover = cap_library_ok($item["cover"] ?? "");
    if ($cover !== "" && strtolower(pathinfo($cover, PATHINFO_EXTENSION)) === "pdf") {
        $cover = "";
    }
    $articles[] = [
        "title" => (string) ($item["title"] ?? ""),
        "kind" => (string) ($item["kind"] ?? "Article"),
        "date" => (string) ($item["date"] ?? ""),
        "summary" => (string) ($item["summary"] ?? ""),
        "pdf" => "assets/" . $pdf,
        "cover" => $cover === "" ? "" : "assets/" . $cover,
    ];
}
echo json_encode(["ok" => true, "ticker" => $ticker, "news" => $news, "articles" => $articles]);
