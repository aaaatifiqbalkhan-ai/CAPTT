(function () {
  var root = document.getElementById("job-list");
  if (!root) return;

  function esc(value) {
    return String(value || "").replace(/[&<>"']/g, function (ch) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch];
    });
  }

  function card(job) {
    var closed = job.state !== "open";
    var place = job.place ? " · " + esc(job.place) : "";
    var form = closed
      ? '<p class="job-closed">This job is no longer available. It stays on this page until ' + esc(job.leaves) + ", then it is removed.</p>"
      : '<form class="job-apply" data-job="' + esc(job.id) + '">'
        + '<p class="hp" aria-hidden="true"><label>Leave this empty<input name="_honey" tabindex="-1" autocomplete="off"></label></p>'
        + '<label>Name<input name="name" required maxlength="120" autocomplete="name"></label>'
        + '<label>Email<input type="email" name="email" required maxlength="160" autocomplete="email"></label>'
        + '<label>Your note<textarea name="note" required maxlength="4000"></textarea></label>'
        + '<button class="btn btn-light" type="submit">Apply</button>'
        + '<p class="form-status" hidden></p>'
        + "</form>";
    return '<article class="card job-card">'
      + '<p class="eyebrow">' + (closed ? "Closed" : "Open") + place + "</p>"
      + "<h2>" + esc(job.title) + "</h2>"
      + "<p>" + esc(job.summary) + "</p>"
      + "<p>" + esc(job.detail).replace(/\n/g, "<br>") + "</p>"
      + '<p class="quiet">' + (closed ? "Closed " : "Closes ") + esc(job.closes) + ".</p>"
      + form
      + "</article>";
  }

  fetch("api/jobs.php", { headers: { Accept: "application/json" } })
    .then(function (response) {
      if (!response.ok) throw new Error("load");
      return response.json();
    })
    .then(function (data) {
      var jobs = (data && data.jobs) || [];
      if (!jobs.length) {
        root.innerHTML = '<p class="card">There are no posts at the moment. A closed post stays here for one week, then it leaves this page.</p>';
        return;
      }
      root.innerHTML = jobs.map(card).join("");
    })
    .catch(function () {
      root.innerHTML = '<p class="card">The posts could not be loaded. They appear here when the site is running with PHP.</p>';
    });

  root.addEventListener("submit", function (event) {
    var form = event.target;
    if (!form.classList || !form.classList.contains("job-apply")) return;
    event.preventDefault();
    var status = form.querySelector(".form-status");
    var body = new FormData(form);
    body.set("job", form.getAttribute("data-job") || "");
    var button = form.querySelector("button");
    button.disabled = true;
    fetch("api/apply.php", { method: "POST", body: body })
      .then(function (response) {
        return response.json().then(function (data) {
          return { ok: response.ok, data: data };
        });
      })
      .then(function (result) {
        status.hidden = false;
        if (result.ok && result.data && result.data.ok) {
          status.textContent = "Your application is with the Centre.";
          form.reset();
        } else {
          status.textContent = (result.data && result.data.error) || "The application was not sent.";
        }
      })
      .catch(function () {
        status.hidden = false;
        status.textContent = "The application was not sent. Write to connect.cap3@gmail.com.";
      })
      .then(function () {
        button.disabled = false;
      });
  });
})();
