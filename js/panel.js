(function () {
  var themeBtn = document.querySelector(".theme-toggle");
  function retargetLogos(theme) {
    var dark = theme === "dark";
    document.querySelectorAll("img").forEach(function (img) {
      var src = img.getAttribute("src") || "";
      var clean = src.split("?")[0];
      if (!/logo(-dark)?\.png$/.test(clean)) return;
      var next = (dark ? clean.replace(/logo(-dark)?\.png$/, "logo-dark.png") : clean.replace(/logo(-dark)?\.png$/, "logo.png")) + "?v=8";
      if (src !== next) img.setAttribute("src", next);
    });
  }
  function applyTheme(theme) {
    document.documentElement.setAttribute("data-theme", theme);
    try { localStorage.setItem("cap-theme", theme); } catch (e) {}
    retargetLogos(theme);
    if (!themeBtn) return;
    var dark = theme === "dark";
    themeBtn.setAttribute("aria-pressed", dark ? "true" : "false");
    themeBtn.setAttribute("aria-label", dark ? "Switch to light mode" : "Switch to dark mode");
  }
  applyTheme(document.documentElement.getAttribute("data-theme") === "dark" ? "dark" : "light");
  if (themeBtn) {
    themeBtn.addEventListener("click", function () {
      applyTheme(document.documentElement.getAttribute("data-theme") === "dark" ? "light" : "dark");
    });
  }
  var menu = document.querySelector(".panel-menu");
  var side = document.getElementById("panel-side");
  if (menu && side) {
    menu.addEventListener("click", function () {
      side.classList.toggle("is-open");
    });
  }
})();
