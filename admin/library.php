<?php
require __DIR__ . "/frame.php";
cap_require_owner();

$root = realpath(cap_library_root());
$error = "";
$saved = "";

function cap_file_check($file, $ext) {
    if (!isset($file["error"]) || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return "Choose a file.";
    }
    if ($file["error"] !== UPLOAD_ERR_OK) {
        return "That file did not upload. The server limit is " . ini_get("upload_max_filesize") . ".";
    }
    if (($file["size"] ?? 0) > 20 * 1048576) {
        return "Keep the file under 20 MB.";
    }
    $allowed = [
        "jpg" => ["image/jpeg"],
        "jpeg" => ["image/jpeg"],
        "png" => ["image/png"],
        "webp" => ["image/webp"],
        "gif" => ["image/gif"],
        "pdf" => ["application/pdf"],
    ];
    if (!isset($allowed[$ext])) {
        return "Use a JPG, PNG, WEBP, GIF, or PDF.";
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
    if (!in_array($mime, $allowed[$ext], true)) {
        return "That file is not a usable image or PDF.";
    }
    return "";
}

if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    if (!cap_check_token()) {
        $error = "The form expired. Try again.";
    } else {
        $action = (string) ($_POST["action"] ?? "upload");
        $file = $_FILES["file"] ?? null;
        if ($action === "remove") {
            $rel = cap_library_ok($_POST["path"] ?? "");
            if ($rel === "" || strpos($rel, "uploads/") !== 0) {
                $error = "Only files added from this library can be removed. Built-in files can be replaced.";
            } else {
                $full = $root . "/" . $rel;
                if (!@unlink($full)) {
                    $error = "The file could not be removed.";
                } else {
                    $saved = "Removed.";
                }
            }
        } elseif ($action === "replace") {
            $rel = cap_library_ok($_POST["path"] ?? "");
            $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
            $newExt = strtolower(pathinfo((string) ($file["name"] ?? ""), PATHINFO_EXTENSION));
            $same = $ext === $newExt || ($ext === "jpg" && $newExt === "jpeg") || ($ext === "jpeg" && $newExt === "jpg");
            $check = $rel === "" ? "That file is not in the library." : ($same ? cap_file_check($file, $newExt) : "Replace it with the same kind of file.");
            if ($check !== "") {
                $error = $check;
            } elseif (!move_uploaded_file($file["tmp_name"], $root . "/" . $rel)) {
                $error = "The file could not be replaced.";
            } else {
                $saved = "Replaced. Refresh the public page to see it.";
            }
        } else {
            $ext = strtolower(pathinfo((string) ($file["name"] ?? ""), PATHINFO_EXTENSION));
            $check = cap_file_check($file, $ext);
            if ($check !== "") {
                $error = $check;
            } else {
                $dir = $root . "/uploads";
                if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                    $error = "The uploads folder could not be created.";
                } else {
                    $base = strtolower((string) pathinfo($file["name"], PATHINFO_FILENAME));
                    $base = trim(preg_replace("/[^a-z0-9]+/", "-", $base), "-");
                    if ($base === "") {
                        $base = "file";
                    }
                    $name = date("Ymd-His") . "-" . substr($base, 0, 40) . "." . $ext;
                    if (!move_uploaded_file($file["tmp_name"], $dir . "/" . $name)) {
                        $error = "The file could not be saved.";
                    } else {
                        $saved = "Added as assets/uploads/" . $name;
                    }
                }
            }
        }
    }
}

$kind = cap_line($_GET["kind"] ?? "all", 12);
$files = cap_library_files();
if ($kind === "image") {
    $files = array_values(array_filter($files, function ($item) { return $item["image"]; }));
} elseif ($kind === "pdf") {
    $files = array_values(array_filter($files, function ($item) { return !$item["image"]; }));
}

cap_panel_open("Library", "library");
echo '<p class="panel-lead">Every image and PDF on the site is here. Replace a built-in file to update the page that already uses it. New files are kept for articles and news. SVG marks are listed, and they stay as they are.</p>';
if ($error !== "") {
    echo '<p class="login-error">' . cap_h($error) . '</p>';
}
if ($saved !== "") {
    echo '<p class="form-status">' . cap_h($saved) . '</p>';
}
echo '<p class="panel-filters"><a class="home-link" href="library.php">All</a> · <a class="home-link" href="library.php?kind=image">Images</a> · <a class="home-link" href="library.php?kind=pdf">PDFs</a></p>';
echo '<form class="card" method="post" action="library.php" enctype="multipart/form-data">';
echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
echo '<input type="hidden" name="action" value="upload">';
echo '<label>Add an image or PDF<input type="file" name="file" required accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,image/jpeg,image/png,image/webp,image/gif,application/pdf"></label>';
echo '<button class="btn btn-light" type="submit">Upload</button>';
echo '</form>';
echo '<div class="library-grid">';
foreach ($files as $item) {
    $public = "assets/" . $item["path"];
    echo '<article class="card library-card">';
    if ($item["image"] && $item["ext"] !== "svg") {
        echo '<img src="../' . cap_h($public) . '" alt="">';
    } elseif ($item["ext"] === "svg") {
        echo '<img src="../' . cap_h($public) . '" alt="">';
    } else {
        echo '<p class="library-pdf">PDF</p>';
    }
    echo '<h2>' . cap_h(basename($item["path"])) . '</h2>';
    echo '<p class="quiet">' . cap_h($public) . ' · ' . cap_h(cap_size_label($item["size"])) . '</p>';
    echo '<p><a class="home-link" href="../' . cap_h($public) . '" target="_blank" rel="noopener">Open</a></p>';
    if ($item["ext"] !== "svg") {
        echo '<form method="post" action="library.php" enctype="multipart/form-data">';
        echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
        echo '<input type="hidden" name="action" value="replace">';
        echo '<input type="hidden" name="path" value="' . cap_h($item["path"]) . '">';
        echo '<label>Replace<input type="file" name="file" required></label>';
        echo '<button class="btn btn-ghost" type="submit">Replace this file</button>';
        echo '</form>';
    }
    if (!$item["locked"]) {
        echo '<form method="post" action="library.php">';
        echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
        echo '<input type="hidden" name="action" value="remove">';
        echo '<input type="hidden" name="path" value="' . cap_h($item["path"]) . '">';
        echo '<button class="btn btn-ghost" type="submit">Remove</button>';
        echo '</form>';
    }
    echo '</article>';
}
echo '</div>';
cap_panel_close();
