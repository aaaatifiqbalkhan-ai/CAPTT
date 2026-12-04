(function () {
  var track = document.querySelector(".marquee-track");
  var news = document.getElementById("home-news");
  var shelf = document.getElementById("office-articles");
  if (!track && !news && !shelf) return;

  function markSrc(mark) {
    var dark = document.documentElement.getAttribute("data-theme") === "dark";
    if (mark === "cgapa") return "assets/wing-cgapa.png";
    if (mark === "cgan") return "assets/wing-cgan.png";
    if (mark === "ckr") return "assets/wing-ckr.png";
    return (dark ? "assets/logo-dark.png?v=8" : "assets/logo.png?v=8");
  }

  function tick(item) {
    var span = document.createElement("span");
    span.className = "tick";
    var img = document.createElement("img");
    img.src = markSrc(item.mark);
    img.alt = "";
    span.appendChild(img);
    var label = document.createElement(item.strong ? "b" : "span");
    label.textContent = item.text || "";
    span.appendChild(label);
    return span;
  }

  fetch("api/site.php", { headers: { Accept: "application/json" } })
    .then(function (response) { return response.json(); })
    .then(function (data) {
      var lines = (data && data.ticker) || [];
      if (track && lines.length) {
        track.textContent = "";
        [0, 1].forEach(function () {
          lines.forEach(function (item) { track.appendChild(tick(item)); });
        });
      }
      var items = (data && data.news) || [];
      var grid = news ? news.querySelector("[data-news]") : null;
      if (news && grid && items.length) {
      items.forEach(function (item) {
        var card = document.createElement("article");
        card.className = "card";
        if (item.date) {
          var when = document.createElement("p");
          when.className = "eyebrow";
          when.textContent = item.date;
          card.appendChild(when);
        }
        var title = document.createElement("h3");
        title.textContent = item.title || "";
        card.appendChild(title);
        var summary = document.createElement("p");
        summary.textContent = item.summary || "";
        card.appendChild(summary);
        if (item.link) {
          var link = document.createElement("a");
          link.className = "home-link";
          link.href = item.link;
          link.textContent = "Read";
          if (item.link.indexOf("https://") === 0) {
            link.target = "_blank";
            link.rel = "noopener noreferrer";
          }
          card.appendChild(link);
        }
        grid.appendChild(card);
      });
      news.hidden = false;
      }
      var papers = (data && data.articles) || [];
      var paperGrid = shelf ? shelf.querySelector("[data-articles]") : null;
      if (shelf && paperGrid && papers.length) {
        papers.forEach(function (item) {
          var card = document.createElement("article");
          card.className = "card";
          if (item.cover) {
            var img = document.createElement("img");
            img.src = item.cover;
            img.alt = "";
            card.appendChild(img);
          }
          var kind = document.createElement("p");
          kind.className = "eyebrow";
          kind.textContent = item.kind || "Article";
          card.appendChild(kind);
          var title = document.createElement("h3");
          title.textContent = item.title || "";
          card.appendChild(title);
          var summary = document.createElement("p");
          summary.textContent = item.summary || "";
          card.appendChild(summary);
          var link = document.createElement("a");
          link.className = "home-link";
          link.href = item.pdf;
          link.target = "_blank";
          link.rel = "noopener noreferrer";
          link.textContent = "Open the PDF";
          card.appendChild(link);
          paperGrid.appendChild(card);
        });
        shelf.hidden = false;
      }
    })
    .catch(function () {});
})();
