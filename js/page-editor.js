(function () {
  var frame = document.getElementById("page-preview");
  var textarea = document.getElementById("page-html");
  var form = document.getElementById("page-form");
  var tabPreview = document.getElementById("tab-preview");
  var tabHtml = document.getElementById("tab-html");
  var panePreview = document.getElementById("pane-preview");
  var paneHtml = document.getElementById("pane-html");
  if (!frame || !textarea || !form || !tabPreview || !tabHtml) return;

  var previewDirty = false;
  var htmlDirty = false;

  function prepare(html) {
    var cleaned = html
      .replace(/\sdata-cap-preview="1"/gi, "")
      .replace(/\sdata-cap-armed="1"/gi, "")
      .replace(/\scontenteditable="true"/gi, "")
      .replace(/<base\b[^>]*data-cap-editor="base"[^>]*>/gi, "")
      .replace(/<style\b[^>]*data-cap-editor="style"[^>]*>[\s\S]*?<\/style>/gi, "");
    var extra = '<base href="../" data-cap-editor="base"><style data-cap-editor="style">[contenteditable="true"] :focus{outline:2px solid #1a8fe3;outline-offset:2px}</style>';
    if (/<head\b[^>]*>/i.test(cleaned)) {
      cleaned = cleaned.replace(/<head\b[^>]*>/i, function (match) { return match + extra; });
    } else {
      cleaned = extra + cleaned;
    }
    return cleaned.replace(/<html\b/i, '<html data-cap-preview="1"');
  }

  function readFrame() {
    var doc;
    try { doc = frame.contentDocument; } catch (e) { return null; }
    if (!doc || !doc.documentElement || doc.documentElement.getAttribute("data-cap-preview") !== "1") return null;
    var base = doc.querySelector('base[data-cap-editor="base"]');
    var style = doc.querySelector('style[data-cap-editor="style"]');
    if (base) base.remove();
    if (style) style.remove();
    doc.documentElement.removeAttribute("data-cap-preview");
    if (doc.body) {
      doc.body.removeAttribute("contenteditable");
      doc.body.removeAttribute("data-cap-armed");
    }
    var type = doc.doctype ? "<!DOCTYPE " + doc.doctype.name + ">\n" : "";
    var html = type + doc.documentElement.outerHTML;
    if (doc.head) {
      if (base) doc.head.insertBefore(base, doc.head.firstChild);
      if (style) {
        if (base) base.insertAdjacentElement("afterend", style);
        else doc.head.insertBefore(style, doc.head.firstChild);
      }
    }
    doc.documentElement.setAttribute("data-cap-preview", "1");
    if (doc.body) {
      doc.body.contentEditable = "true";
      doc.body.setAttribute("data-cap-armed", "1");
    }
    return html;
  }

  function arm() {
    var doc;
    try { doc = frame.contentDocument; } catch (e) { return; }
    if (!doc || !doc.body || doc.documentElement.getAttribute("data-cap-preview") !== "1") return;
    doc.body.contentEditable = "true";
    if (doc.body.getAttribute("data-cap-armed") === "1") return;
    doc.body.setAttribute("data-cap-armed", "1");
    doc.addEventListener("input", function () { previewDirty = true; htmlDirty = false; }, true);
    doc.addEventListener("click", function (e) {
      var link = e.target && e.target.closest && e.target.closest("a[href]");
      if (link) e.preventDefault();
    }, true);
    doc.addEventListener("submit", function (e) { e.preventDefault(); }, true);
  }

  function show(tab) {
    var previewOn = tab === "preview";
    if (!previewOn && previewDirty) {
      var fromFrame = readFrame();
      if (fromFrame) textarea.value = fromFrame;
      previewDirty = false;
    }
    if (previewOn && htmlDirty) {
      frame.removeAttribute("src");
      frame.srcdoc = prepare(textarea.value);
      htmlDirty = false;
    }
    panePreview.hidden = !previewOn;
    paneHtml.hidden = previewOn;
    tabPreview.classList.toggle("is-on", previewOn);
    tabHtml.classList.toggle("is-on", !previewOn);
    tabPreview.setAttribute("aria-selected", previewOn ? "true" : "false");
    tabHtml.setAttribute("aria-selected", previewOn ? "false" : "true");
  }

  frame.addEventListener("load", arm);
  textarea.addEventListener("input", function () { htmlDirty = true; previewDirty = false; });
  tabPreview.addEventListener("click", function () { show("preview"); });
  tabHtml.addEventListener("click", function () { show("html"); });
  form.addEventListener("submit", function () {
    if (previewDirty) {
      var next = readFrame();
      if (next) textarea.value = next;
    }
  });
})();
