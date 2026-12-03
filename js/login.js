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
      var next = document.documentElement.getAttribute("data-theme") === "dark" ? "light" : "dark";
      applyTheme(next);
    });
  }

  document.querySelectorAll("[data-show-password]").forEach(function (box) {
    box.addEventListener("change", function () {
      var form = box.closest("form");
      if (!form) return;
      form.querySelectorAll("[data-password]").forEach(function (input) {
        input.type = box.checked ? "text" : "password";
      });
    });
  });

  var loginPanel = document.getElementById("login-panel");
  var createPanel = document.getElementById("create");
  function showCreate(show) {
    if (!loginPanel || !createPanel) return;
    loginPanel.hidden = show;
    createPanel.hidden = !show;
  }
  document.querySelectorAll("[data-show-setup]").forEach(function (link) {
    link.addEventListener("click", function (event) {
      event.preventDefault();
      showCreate(true);
    });
  });
  document.querySelectorAll("[data-show-login]").forEach(function (link) {
    link.addEventListener("click", function (event) {
      event.preventDefault();
      showCreate(false);
    });
  });

  var tokenUrl = "admin/token.php";
  fetch(tokenUrl, { headers: { Accept: "application/json" }, credentials: "same-origin" })
    .then(function (response) { return response.text(); })
    .then(function (text) {
      if (!text || text.trim().charAt(0) !== "{") return;
      var data = JSON.parse(text);
      document.querySelectorAll('input[name="token"]').forEach(function (input) {
        input.value = data.token || "";
      });
      if (data.ready === false) showCreate(true);
    })
    .catch(function () {});

  document.querySelectorAll("form[data-auth]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      event.preventDefault();
      var card = form.closest(".login-card");
      var error = card ? card.querySelector("[data-auth-error]") : null;
      var ok = card ? card.querySelector("[data-auth-ok]") : null;
      var button = form.querySelector("button");
      if (error) error.hidden = true;
      if (button) button.disabled = true;
      fetch(form.getAttribute("action"), {
        method: "POST",
        body: new FormData(form),
        headers: { Accept: "application/json" },
        credentials: "same-origin"
      })
        .then(function (response) { return response.text(); })
        .then(function (text) {
          var trimmed = (text || "").trim();
          if (!trimmed || trimmed.charAt(0) === "<") {
            throw new Error("preview");
          }
          var data = JSON.parse(trimmed);
          if (data.ok && data.next) {
            window.location.href = data.next;
            return;
          }
          if (data.ok && data.sent) {
            if (ok) ok.hidden = false;
            form.hidden = true;
            return;
          }
          if (data.setup) showCreate(true);
          if (error) {
            error.hidden = false;
            error.textContent = data.error || "The login was not accepted.";
          }
        })
        .catch(function () {
          if (error) {
            error.hidden = false;
            error.textContent = "This page is open, but the sign-in itself runs only after the site is uploaded. On this computer the server cannot keep a password.";
          }
        })
        .then(function () {
          if (button) button.disabled = false;
        });
    });
  });
})();
