<?php
date_default_timezone_set("Asia/Karachi");

function cap_store_path() {
    $outside = dirname(__DIR__, 2) . "/cap-private/store.php";
    $inside = dirname(__DIR__) . "/data/store.php";
    foreach ([$outside, $inside] as $path) {
        if (is_file($path)) {
            return $path;
        }
    }
    foreach ([$outside, $inside] as $path) {
        $dir = dirname($path);
        $parent = dirname($dir);
        if ((is_dir($dir) && is_writable($dir)) || (is_dir($parent) && is_writable($parent))) {
            return $path;
        }
    }
    return $inside;
}

function cap_blank() {
    return ["owner" => null, "jobs" => [], "applications" => []];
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
    ];
}

function cap_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    session_set_cookie_params([
        "httponly" => true,
        "samesite" => "Lax",
        "secure" => $secure,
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
