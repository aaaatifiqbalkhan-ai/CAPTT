<?php
date_default_timezone_set("Asia/Karachi");

function cap_store_path() {
    $inside = dirname(__DIR__) . "/data/store.php";
    if (is_file($inside)) {
        return $inside;
    }
    $outside = dirname(__DIR__, 2) . "/cap-private/store.php";
    if (@is_file($outside)) {
        return $outside;
    }
    return $inside;
}

function cap_blank() {
    return ["owner" => null, "jobs" => [], "applications" => [], "ticker" => [], "news" => [], "messages" => [], "articles" => []];
}

function cap_load() {
    $path = cap_store_path();
    if (!is_file($path)) {
        return cap_blank();
    }
    $fp = fopen($path, "rb");
    if (!$fp) {
        return cap_blank();
    }
    flock($fp, LOCK_SH);
    $raw = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    $mark = strpos((string) $raw, "?>");
    if ($mark !== false) {
        $raw = substr($raw, $mark + 2);
    }
    $data = json_decode($raw ?: "", true);
    if (!is_array($data)) {
        return cap_blank();
    }
    return array_merge(cap_blank(), $data);
}

function cap_save($data) {
    $dir = dirname(cap_store_path());
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return false;
    }
    $fp = fopen(cap_store_path(), "c+");
    if (!$fp) {
        return false;
    }
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    $payload = "<?php http_response_code(404); exit; ?>\n" . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $ok = fwrite($fp, $payload) !== false;
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $ok;
}

function cap_job_state($job, $now = null) {
    if (!empty($job["withdrawn"])) {
        return "hidden";
    }
    $now = $now ?? time();
    $closes = strtotime((string) ($job["closes"] ?? ""));
    if ($closes === false) {
        return "hidden";
    }
    if ($now < $closes) {
        return "open";
    }
    if ($now < $closes + 7 * 86400) {
        return "closed";
    }
    return "hidden";
}

function cap_when($stamp) {
    return date("j F Y, g:i a", $stamp) . " Pakistan time";
}

function cap_public_job($job) {
    $closes = strtotime((string) $job["closes"]);
    $state = cap_job_state($job);
    return [
        "id" => $job["id"],
        "title" => $job["title"],
        "place" => $job["place"],
        "summary" => $job["summary"],
        "detail" => $job["detail"],
        "state" => $state,
        "closes" => cap_when($closes),
        "leaves" => cap_when($closes + 7 * 86400),
        "questions" => cap_job_questions($job),
    ];
}

function cap_job_questions($job) {
    $questions = [];
    foreach ((array) ($job["questions"] ?? []) as $question) {
        $question = cap_line($question, 200);
        if ($question !== "") {
            $questions[] = $question;
        }
        if (count($questions) >= 6) {
            break;
        }
    }
    return $questions;
}

function cap_application_dir() {
    $outside = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . "cap-private" . DIRECTORY_SEPARATOR . "applications";
    $inside = dirname(__DIR__) . DIRECTORY_SEPARATOR . "data" . DIRECTORY_SEPARATOR . "applications";
    foreach ([$outside, $inside] as $dir) {
        if (is_dir($dir) && is_writable($dir)) {
            $real = realpath($dir);
            if ($real !== false) {
                return $real;
            }
        }
    }
    foreach ([$outside, $inside] as $dir) {
        $parent = dirname($dir);
        if (!is_dir($parent) || !is_writable($parent)) {
            continue;
        }
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            continue;
        }
        $guard = $dir . DIRECTORY_SEPARATOR . ".htaccess";
        if (!is_file($guard)) {
            file_put_contents($guard, "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n");
        }
        $real = realpath($dir);
        if ($real !== false) {
            return $real;
        }
    }
    return "";
}

function cap_upload_ext($upload) {
    if (!is_array($upload) || (int) ($upload["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return "";
    }
    $tmp = (string) ($upload["tmp_name"] ?? "");
    if ($tmp === "" || !is_uploaded_file($tmp)) {
        return "";
    }
    $size = (int) ($upload["size"] ?? 0);
    if ($size < 1 || $size > 5242880) {
        return "";
    }
    $ext = strtolower(pathinfo((string) ($upload["name"] ?? ""), PATHINFO_EXTENSION));
    $allowed = [
        "pdf" => ["application/pdf"],
        "doc" => ["application/msword", "application/vnd.ms-office", "application/x-ole-storage"],
        "docx" => ["application/vnd.openxmlformats-officedocument.wordprocessingml.document", "application/zip", "application/x-zip-compressed"],
    ];
    if (!isset($allowed[$ext])) {
        return "";
    }
    $mime = "";
    if (class_exists("finfo")) {
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    } elseif (function_exists("mime_content_type")) {
        $mime = (string) mime_content_type($tmp);
    }
    if ($mime !== "" && !in_array($mime, $allowed[$ext], true)) {
        return "";
    }
    $head = (string) file_get_contents($tmp, false, null, 0, 8);
    if ($ext === "pdf" && strncmp($head, "%PDF-", 5) !== 0) {
        return "";
    }
    if ($ext === "doc" && substr($head, 0, 8) !== "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1") {
        return "";
    }
    if ($ext === "docx") {
        $zip = new ZipArchive();
        if ($zip->open($tmp) !== true) {
            return "";
        }
        $ok = $zip->locateName("word/document.xml") !== false;
        $zip->close();
        if (!$ok) {
            return "";
        }
    }
    return $ext;
}

function cap_store_upload($upload, $stem) {
    $ext = cap_upload_ext($upload);
    if ($ext === "" || !preg_match("/^[a-f0-9]{16}-(cv|letter)$/", $stem)) {
        return null;
    }
    $dir = cap_application_dir();
    if ($dir === "") {
        return null;
    }
    $file = $stem . "." . $ext;
    $dest = $dir . DIRECTORY_SEPARATOR . $file;
    if (!move_uploaded_file((string) $upload["tmp_name"], $dest)) {
        return null;
    }
    $name = cap_line($upload["name"] ?? $file, 180);
    return ["file" => $file, "name" => $name !== "" ? $name : $file];
}

function cap_application_file($record, $kind) {
    if ($kind !== "cv" && $kind !== "letter") {
        return "";
    }
    $file = (string) ($record[$kind]["file"] ?? "");
    if (!preg_match("/^[a-f0-9]{16}-(cv|letter)\\.(pdf|doc|docx)$/", $file) || !str_contains($file, "-" . $kind . ".")) {
        return "";
    }
    $dir = cap_application_dir();
    if ($dir === "") {
        return "";
    }
    $full = realpath($dir . DIRECTORY_SEPARATOR . $file);
    if ($full === false || !is_file($full) || strpos($full, $dir . DIRECTORY_SEPARATOR) !== 0) {
        return "";
    }
    return $full;
}

function cap_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $dir = dirname(__DIR__) . "/data/sessions";
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $guard = $dir . "/.htaccess";
    if (is_dir($dir) && !is_file($guard)) {
        @file_put_contents($guard, "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n");
    }
    if (is_dir($dir) && is_writable($dir)) {
        session_save_path($dir);
    }
    $https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
        || (isset($_SERVER["HTTP_X_FORWARDED_PROTO"]) && $_SERVER["HTTP_X_FORWARDED_PROTO"] === "https");
    session_set_cookie_params([
        "httponly" => true,
        "samesite" => "Lax",
        "secure" => $https,
        "path" => "/",
    ]);
    session_start();
}

function cap_owner_signed_in() {
    cap_session();
    return !empty($_SESSION["cap_owner"]);
}

function cap_owner_key($owner) {
    $id = trim((string) ($owner["id"] ?? ""));
    if ($id !== "") {
        return $id;
    }
    return trim((string) ($owner["email"] ?? ""));
}

function cap_same_login($typed, $owner) {
    $typed = cap_line($typed, 80);
    if ($typed === "" || !is_array($owner)) {
        return false;
    }
    $id = trim((string) ($owner["id"] ?? ""));
    $email = trim((string) ($owner["email"] ?? ""));
    if ($id !== "" && strcasecmp($typed, $id) === 0) {
        return true;
    }
    return $email !== "" && strcasecmp($typed, $email) === 0;
}

function cap_valid_user_id($value) {
    $value = cap_line($value, 32);
    if (!preg_match("/^[A-Za-z0-9][A-Za-z0-9._-]{2,31}$/", $value)) {
        return "";
    }
    return $value;
}

function cap_origin() {
    $host = (string) ($_SERVER["HTTP_HOST"] ?? "");
    if (!preg_match("/^[A-Za-z0-9.-]+(?::\\d+)?$/", $host)) {
        $host = "capthinktankc.site.je";
    }
    $https = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    return ($https ? "https" : "http") . "://" . $host;
}

function cap_mail($to, $subject, $body) {
    $headers = implode("\r\n", [
        "MIME-Version: 1.0",
        "Content-Type: text/plain; charset=UTF-8",
        "From: Centre for Alternative Perspectives <noreply@capthinktankc.site.je>",
        "Reply-To: connect.cap3@gmail.com",
    ]);
    return @mail($to, $subject, $body, $headers);
}

function cap_locked_out() {
    cap_session();
    return (int) ($_SESSION["cap_lock"] ?? 0) > time();
}

function cap_require_owner() {
    if (!cap_owner_signed_in()) {
        header("Location: ../login.html");
        exit;
    }
}

function cap_token() {
    cap_session();
    if (empty($_SESSION["cap_token"])) {
        $_SESSION["cap_token"] = bin2hex(random_bytes(16));
    }
    return $_SESSION["cap_token"];
}

function cap_check_token() {
    cap_session();
    $sent = (string) ($_POST["token"] ?? "");
    $saved = (string) ($_SESSION["cap_token"] ?? "");
    return $sent !== "" && hash_equals($saved, $sent);
}

function cap_line($value, $max) {
    $value = str_replace(["\0", "\r", "\n"], " ", (string) $value);
    $value = trim($value);
    if (strlen($value) > $max) {
        $value = substr($value, 0, $max);
    }
    return $value;
}

function cap_text($value, $max) {
    $value = str_replace("\0", "", (string) $value);
    $value = trim($value);
    if (strlen($value) > $max) {
        $value = substr($value, 0, $max);
    }
    return $value;
}

function cap_h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function cap_site_pages() {
    return [
        "index.html" => "Home",
        "about.html" => "About",
        "people.html" => "People",
        "wings.html" => "Wings",
        "events.html" => "Events",
        "research.html" => "Research",
        "internships.html" => "Internships",
        "jobs.html" => "Jobs",
        "contact.html" => "Contact",
        "factsheet.html" => "Fact sheet",
        "founder-samreen.html" => "Dr Samreen Bari Aamir",
        "founder-sidra.html" => "Dr Sidra Ahmed",
        "founder-fatima.html" => "Dr Fatima Agha Shah",
        "founder-sundus.html" => "Dr Sundus Basharat Ahmad",
    ];
}

function cap_safe_link($value) {
    $value = cap_line($value, 240);
    if ($value === "") {
        return "";
    }
    if (preg_match("#^https://[A-Za-z0-9.-]+(?:/[^\\s]*)?$#", $value)) {
        return $value;
    }
    if (preg_match("#^[a-z0-9][a-z0-9./_-]*\\.html(?:#[A-Za-z0-9_-]+)?$#i", $value)) {
        return $value;
    }
    return "";
}

function cap_library_root() {
    return dirname(__DIR__) . "/assets";
}

function cap_library_files() {
    $root = realpath(cap_library_root());
    $files = [];
    if ($root === false || !is_dir($root)) {
        return $files;
    }
    $allowed = ["jpg", "jpeg", "png", "webp", "gif", "svg", "pdf"];
    $scan = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($scan as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $ext = strtolower($file->getExtension());
        if (!in_array($ext, $allowed, true)) {
            continue;
        }
        $full = $file->getRealPath();
        if ($full === false || strpos($full, $root) !== 0) {
            continue;
        }
        $rel = str_replace("\\", "/", substr($full, strlen($root) + 1));
        if ($rel === "" || strpos($rel, "..") !== false) {
            continue;
        }
        $files[] = [
            "path" => $rel,
            "ext" => $ext,
            "size" => $file->getSize(),
            "image" => $ext !== "pdf",
            "locked" => strpos($rel, "uploads/") !== 0,
        ];
    }
    usort($files, function ($a, $b) {
        return strcmp($a["path"], $b["path"]);
    });
    return $files;
}

function cap_library_ok($rel) {
    $rel = str_replace("\\", "/", (string) $rel);
    if (!preg_match("#^[A-Za-z0-9][A-Za-z0-9._/-]*$#", $rel) || strpos($rel, "..") !== false) {
        return "";
    }
    $root = realpath(cap_library_root());
    if ($root === false) {
        return "";
    }
    $full = realpath($root . "/" . $rel);
    if ($full === false || strpos($full, $root) !== 0 || !is_file($full)) {
        return "";
    }
    return $rel;
}

function cap_size_label($bytes) {
    $bytes = (int) $bytes;
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . " MB";
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024) . " KB";
    }
    return $bytes . " B";
}

function cap_page_file($file) {
    if (!isset(cap_site_pages()[$file])) {
        return "";
    }
    $root = realpath(dirname(__DIR__));
    if ($root === false) {
        return "";
    }
    $full = realpath($root . DIRECTORY_SEPARATOR . $file);
    if ($full === false || strpos($full, $root . DIRECTORY_SEPARATOR) !== 0 || basename($full) !== $file || !is_file($full)) {
        return "";
    }
    return $full;
}

function cap_draft_dir() {
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . "data" . DIRECTORY_SEPARATOR . "drafts";
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return "";
    }
    $guard = $dir . DIRECTORY_SEPARATOR . ".htaccess";
    if (!is_file($guard)) {
        file_put_contents($guard, "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n");
    }
    $real = realpath($dir);
    return $real === false ? "" : $real;
}

function cap_draft_path($file) {
    if (!isset(cap_site_pages()[$file])) {
        return "";
    }
    $dir = cap_draft_dir();
    if ($dir === "") {
        return "";
    }
    return $dir . DIRECTORY_SEPARATOR . $file . ".php";
}

function cap_draft_prefix() {
    return "<?php http_response_code(404); exit; /* cap-draft */ ?>\n";
}

function cap_read_draft($file) {
    $path = cap_draft_path($file);
    if ($path === "" || !is_file($path)) {
        return null;
    }
    $raw = (string) file_get_contents($path);
    $prefix = cap_draft_prefix();
    if (strncmp($raw, $prefix, strlen($prefix)) !== 0) {
        return null;
    }
    return substr($raw, strlen($prefix));
}

function cap_write_draft($file, $html) {
    $path = cap_draft_path($file);
    if ($path === "") {
        return false;
    }
    return file_put_contents($path, cap_draft_prefix() . $html, LOCK_EX) !== false;
}

function cap_editor_html($html) {
    $html = str_replace("\0", "", (string) $html);
    $html = preg_replace('/<base\b[^>]*data-cap-editor="base"[^>]*>/i', "", $html);
    $html = preg_replace('/<style\b[^>]*data-cap-editor="style"[^>]*>.*?<\/style>/is', "", $html);
    $html = preg_replace('/\sdata-cap-preview="1"/i', "", $html);
    $html = preg_replace('/\sdata-cap-armed="1"/i', "", $html);
    $html = preg_replace('/\scontenteditable="true"/i', "", $html);
    return $html;
}

function cap_preview_document($html, $editable) {
    $html = cap_editor_html($html);
    $inject = '<base href="../" data-cap-editor="base">';
    if ($editable) {
        $inject .= '<style data-cap-editor="style">[contenteditable="true"] :focus{outline:2px solid #1a8fe3;outline-offset:2px}</style>';
    }
    if (!preg_match("/<base\\b/i", $html)) {
        if (preg_match("/<head\\b[^>]*>/i", $html)) {
            $html = preg_replace("/<head\\b[^>]*>/i", '$0' . $inject, $html, 1);
        } else {
            $html = $inject . $html;
        }
    }
    if ($editable && preg_match("/<html\\b/i", $html)) {
        $html = preg_replace("/<html\\b/i", '<html data-cap-preview="1"', $html, 1);
    }
    return $html;
}

function cap_ticker_defaults() {
    return [
        ["text" => "Thinking Beyond Horizons", "mark" => "logo", "strong" => true],
        ["text" => "CGAPA · Policy", "mark" => "cgapa", "strong" => false],
        ["text" => "Global Ambassador Network", "mark" => "cgan", "strong" => false],
        ["text" => "Knowledge and Research", "mark" => "ckr", "strong" => false],
        ["text" => "Research · Dialogue · Peace", "mark" => "logo", "strong" => false],
    ];
}
