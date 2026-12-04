<?php
require dirname(__DIR__) . "/lib/office.php";
cap_require_owner();

header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' https://i.ytimg.com; frame-src 'self' https://www.youtube-nocookie.com https://www.youtube.com; connect-src 'self' https://formsubmit.co https://www.formsubmit.co; form-action 'self' https://formsubmit.co https://www.formsubmit.co; base-uri 'self'; object-src 'none'; frame-ancestors 'self'");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");
header("Referrer-Policy: strict-origin-when-cross-origin");

if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    if (!cap_check_token()) {
        http_response_code(403);
        echo "The form expired. Go back and try again.";
        exit;
    }
    $html = cap_editor_html($_POST["html"] ?? "");
    if (trim($html) === "") {
        http_response_code(400);
        echo "Nothing to preview.";
        exit;
    }
    if (strlen($html) > 2000000) {
        http_response_code(400);
        echo "That page is too large to preview from here.";
        exit;
    }
    echo cap_preview_document($html, false);
    exit;
}

$pages = cap_site_pages();
$file = cap_line($_GET["page"] ?? "index.html", 80);
if (!isset($pages[$file]) || cap_page_file($file) === "") {
    $file = "index.html";
}
$draft = cap_read_draft($file);
$html = $draft !== null ? $draft : (string) file_get_contents(cap_page_file($file));
echo cap_preview_document($html, true);
