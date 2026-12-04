<?php
require __DIR__ . "/frame.php";
cap_require_owner();

$pages = cap_site_pages();
$file = cap_line($_POST["page"] ?? ($_GET["page"] ?? "index.html"), 80);
if (!isset($pages[$file]) || cap_page_file($file) === "") {
    $file = "index.html";
}
$full = cap_page_file($file);

$error = "";
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    $action = (string) ($_POST["action"] ?? "");
    if (!cap_check_token()) {
        $error = "The form expired. Try again.";
    } elseif ($action !== "draft" && $action !== "post") {
        $error = "Choose Save and draft or Save and post.";
    } else {
        $html = cap_editor_html($_POST["html"] ?? "");
        if (trim($html) === "") {
            $error = "The page was empty, so nothing was saved.";
        } elseif (strlen($html) > 2000000) {
            $error = "That page is too large to save from here.";
        } elseif ($action === "draft") {
            if (!cap_write_draft($file, $html)) {
                $error = "The draft could not be saved.";
            } else {
                header("Location: pages.php?page=" . rawurlencode($file) . "&saved=draft");
                exit;
            }
        } elseif (file_put_contents($full, $html, LOCK_EX) === false) {
            $error = "The page could not be posted.";
        } else {
            $draft = cap_draft_path($file);
            if ($draft !== "" && is_file($draft)) {
                unlink($draft);
            }
            header("Location: pages.php?page=" . rawurlencode($file) . "&saved=post");
            exit;
        }
    }
}

$draftHtml = cap_read_draft($file);
$hasDraft = $draftHtml !== null;
$html = $hasDraft ? $draftHtml : (string) file_get_contents($full);
if ($error !== "" && isset($_POST["html"])) {
    $html = cap_editor_html($_POST["html"]);
}
$saved = (string) ($_GET["saved"] ?? "");
$notice = "";
if ($saved === "draft") {
    $notice = "Saved as a draft. Visitors still see the posted page.";
} elseif ($saved === "post") {
    $notice = "Posted. Visitors can see this page now.";
} elseif ($hasDraft) {
    $notice = "You are editing a draft. Visitors still see the posted page until you save and post.";
}

cap_panel_open($pages[$file], "page:" . $file);
echo '<p class="panel-lead">Preview is this page as visitors see it. Click the wording to change it. HTML is the source.</p>';
if ($error !== "") {
    echo '<p class="login-error">' . cap_h($error) . '</p>';
}
if ($notice !== "") {
    echo '<p class="form-status">' . cap_h($notice) . '</p>';
}
echo '<div class="edit-tabs" role="tablist">';
echo '<button class="edit-tab is-on" id="tab-preview" type="button" role="tab" aria-selected="true" aria-controls="pane-preview">Preview</button>';
echo '<button class="edit-tab" id="tab-html" type="button" role="tab" aria-selected="false" aria-controls="pane-html">HTML</button>';
echo '</div>';
echo '<form id="page-form" method="post" action="pages.php?page=' . rawurlencode($file) . '">';
echo '<input type="hidden" name="token" value="' . cap_h(cap_token()) . '">';
echo '<input type="hidden" name="page" value="' . cap_h($file) . '">';
echo '<div class="edit-pane" id="pane-preview" role="tabpanel">';
echo '<iframe class="panel-frame" id="page-preview" title="Preview" src="preview.php?page=' . rawurlencode($file) . '"></iframe>';
echo '</div>';
echo '<div class="edit-pane" id="pane-html" role="tabpanel" hidden>';
echo '<textarea class="html-editor" id="page-html" name="html" spellcheck="false">' . cap_h($html) . '</textarea>';
echo '</div>';
echo '<div class="edit-actions">';
echo '<button class="btn btn-ghost" type="submit" name="action" value="draft">Save and draft</button>';
echo '<button class="btn btn-light" type="submit" name="action" value="post">Save and post</button>';
echo '<button class="btn btn-ghost" type="submit" name="action" value="preview" formaction="preview.php" formtarget="_blank">Preview</button>';
echo '</div>';
echo '</form>';
echo '<script src="../js/page-editor.js?v=1"></script>';
cap_panel_close();
