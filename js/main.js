function mountPresence() {
  var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var bar = document.createElement("div");
  bar.className = "read-progress";
  bar.setAttribute("aria-hidden", "true");
  document.body.appendChild(bar);
  function onScroll() {
    var height = document.documentElement.scrollHeight - window.innerHeight;
    var progress = height > 0 ? Math.min(1, window.scrollY / height) : 0;
    bar.style.width = (progress * 100) + "%";
  }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  var hero = document.querySelector(".hero");
  if (hero && !reduce) {
    hero.addEventListener("pointermove", function (event) {
      var box = hero.getBoundingClientRect();
      hero.style.setProperty("--mx", (event.clientX - box.left) + "px");
      hero.style.setProperty("--my", (event.clientY - box.top) + "px");
    });
  }

  document.querySelectorAll("[data-count]").forEach(function (node) {
    var target = parseInt(node.getAttribute("data-count"), 10);
    var suffix = node.getAttribute("data-suffix") || "";
    if (!target || reduce || !("IntersectionObserver" in window)) return;
    var watch = new IntersectionObserver(function (entries) {
      if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
      watch.disconnect();
      var start = performance.now();
      function frame(now) {
        var t = Math.min(1, (now - start) / 1100);
        var eased = 1 - Math.pow(1 - t, 3);
        node.textContent = Math.round(target * eased) + suffix;
        if (t < 1) requestAnimationFrame(frame);
      }
      requestAnimationFrame(frame);
    }, { threshold: 0.6 });
    watch.observe(node);
  });

  var journey = document.querySelector(".journey");
  if (!journey || !("IntersectionObserver" in window)) return;
  var links = journey.querySelectorAll("a");
  var map = {};
  links.forEach(function (link) {
    var id = (link.getAttribute("href") || "").replace("#", "");
    if (id) map[id] = link;
  });
  var spy = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (!entry.isIntersecting || !map[entry.target.id]) return;
      links.forEach(function (link) { link.classList.remove("is-here"); });
      map[entry.target.id].classList.add("is-here");
    });
  }, { rootMargin: "-35% 0px -50% 0px", threshold: 0 });
  Object.keys(map).forEach(function (id) {
    var node = document.getElementById(id);
    if (node) spy.observe(node);
  });
}

(function () {
  document.documentElement.classList.add("js");
  mountPresence();
  document.querySelectorAll('a[href^="http://"], a[href^="https://"]').forEach(function (link) {
    var rel = (link.getAttribute("rel") || "").split(/\s+/).filter(Boolean);
    ["noopener", "noreferrer"].forEach(function (token) {
      if (rel.indexOf(token) === -1) rel.push(token);
    });
    link.setAttribute("rel", rel.join(" "));
  });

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
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute("content", dark ? "#070b16" : "#128a3e");
  }
  function switchTheme() {
    var root = document.documentElement;
    var next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
    var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce || themeBtn.dataset.busy === "1") {
      if (themeBtn.dataset.busy === "1") return;
      applyTheme(next);
      return;
    }
    themeBtn.dataset.busy = "1";
    function done() { themeBtn.dataset.busy = ""; }
    if (typeof document.startViewTransition === "function") {
      try {
        document.startViewTransition(function () { applyTheme(next); }).finished.then(done, done);
        return;
      } catch (err) {}
    }
    root.classList.add("is-switching");
    window.setTimeout(function () { applyTheme(next); }, 280);
    window.setTimeout(function () {
      root.classList.remove("is-switching");
      done();
    }, 720);
  }
  if (themeBtn) {
    applyTheme(document.documentElement.getAttribute("data-theme") || "light");
    themeBtn.addEventListener("click", switchTheme);
  }

  var toggle = document.querySelector(".nav-toggle");
  var links = document.querySelector(".nav-links");

  if (toggle && links) {
    toggle.addEventListener("click", function () {
      var open = links.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });

    links.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () {
        links.classList.remove("is-open");
        toggle.setAttribute("aria-expanded", "false");
      });
    });
  }

  var revealNodes = document.querySelectorAll(
    ".card, .person, .wing, .wing-card, .video-card, .event, .pub, .cohort, .office, .quote, .fact, .node, .org-root, .page-head"
  );
  var motion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  if (!motion && "IntersectionObserver" in window) {
    revealNodes.forEach(function (node, index) {
      node.classList.add("reveal");
      node.style.transitionDelay = (index % 4) * 70 + "ms";
    });
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-in");
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });
    revealNodes.forEach(function (node) { observer.observe(node); });
  }

  document.querySelectorAll(".play").forEach(function (button) {
    button.addEventListener("click", function () {
      var allowed = {
        "PoMxe4j3XjQ": 1,
        "f3FUHiu4a4c": 1,
        "PGlfTD4-3R4": 1,
        "vpTqFQP7yoE": 1,
        "I0PgUehcZvI": 1,
        "FkXgp73qm0o": 1,
        "aq0z_tP_x18": 1,
        "nW14IJaLJdM": 1,
        "1-rRzDgWBG8": 1,
        "OejlDj-XSwQ": 1,
        "AMZLSXGfNsU": 1
      };
      var id = button.getAttribute("data-youtube");
      if (!allowed[id]) return;
      var frame = document.createElement("iframe");
      frame.src = "https://www.youtube-nocookie.com/embed/" + id + "?autoplay=1";
      frame.title = button.getAttribute("data-title") || "CAP Think Tank on YouTube";
      frame.referrerPolicy = "strict-origin-when-cross-origin";
      frame.allow = "accelerometer; autoplay; encrypted-media; picture-in-picture";
      frame.allowFullscreen = true;
      button.replaceWith(frame);
    });
  });

  (function mountSearch() {
    var end = document.querySelector(".header-end");
    if (!end || document.getElementById("site-search")) return;
    var openBtn = document.createElement("button");
    openBtn.type = "button";
    openBtn.className = "search-open";
    openBtn.setAttribute("aria-label", "Search the site");
    openBtn.setAttribute("aria-expanded", "false");
    openBtn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"></circle><path d="M16 16l4 4"></path></svg>';
    end.insertBefore(openBtn, end.querySelector(".theme-toggle"));
    var panel = document.createElement("div");
    panel.className = "search-panel";
    panel.id = "site-search";
    panel.hidden = true;
    panel.innerHTML = '<label class="search-label">Search the site<input type="search" id="site-search-input" placeholder="People, wings, events, publications" autocomplete="off"></label><p class="search-hint" id="site-search-hint"></p><div class="search-results" id="site-search-results"></div>';
    end.appendChild(panel);
    var input = document.getElementById("site-search-input");
    var hint = document.getElementById("site-search-hint");
    var results = document.getElementById("site-search-results");
    var pages = [
      ["Home", "Page", "Karachi think tank founded 17 February 2025 Thinking Beyond Horizons", "index.html"],
      ["About the Centre", "Page", "mission values registration record founders wings", "about.html"],
      ["The record so far", "Page", "timeline anniversary magazine CGAPA CGAN", "index.html#record"],
      ["Fact sheet", "Page", "one page founders wings print", "factsheet.html"],
      ["Founding board", "People", "four founders organogram", "people.html"],
      ["Dr Samreen Bari Aamir", "People", "Chairperson Director of Research DHA Suffa", "founder-samreen.html"],
      ["Dr Sidra Ahmed", "People", "President CGAPA CGAN Bahria University Karachi", "founder-sidra.html"],
      ["Dr Fatima Agha Shah", "People", "Vice President Strategic Affairs Greenwich University", "founder-fatima.html"],
      ["Dr Sundus Basharat Ahmad", "People", "Academic Affairs editor-in-chief Bahria University Islamabad Hindutva article", "founder-sundus.html"],
      ["Hindutva and Indian democracy", "Publication", "Sundus Basharat Ahmad Muhammad Mustafa Raza Journal of Academic Research for Humanities 2026", "index.html#hindutva"],
      ["Nida Imran", "People", "Director Events", "people.html#nida-imran"],
      ["Mahwish Ahmed", "People", "Director of Communications", "people.html#mahwish-ahmed"],
      ["Wajahat Ali", "People", "Community Engagement Lahore Islamabad Sukhan", "people.html#wajahat-ali"],
      ["Luqman Ahmad Khan", "People", "CGAN Programme Director Lahore Chapter", "people.html#luqman-ahmad-khan"],
      ["Professor Dr Shaista Tabassum", "People", "Mentor advisory council", "people.html#shaista-tabassum"],
      ["Ambassador Ghulam Rasul Baloch", "People", "CGAPA advisor", "people.html#ghulam-rasul-baloch"],
      ["Dr Muhammad Mustafa Raza", "People", "Academic Advisor", "people.html#muhammad-mustafa-raza"],
      ["CGAPA", "Wing", "Council for Global Affairs and Policy Alternatives December 2025", "wings.html#cgapa"],
      ["CAP Global Ambassador Network", "Wing", "CGAN youth diplomacy July 2026", "wings.html#cgan"],
      ["Council of Knowledge and Research", "Wing", "CKR January 2027", "wings.html#ckr"],
      ["Events", "Event", "public calendar seminars", "events.html"],
      ["On YouTube", "Event", "CAP Think Tank recordings", "events.html#youtube"],
      ["Launch of the Council of Knowledge and Research", "Event", "January 2027 CKR", "events.html#ckr-launch"],
      ["7th International MSDC, Thailand", "Event", "Sundus Basharat Ahmad 2027", "events.html#msdc-thailand"],
      ["Pakistan at the MSDC Conference, Bali", "Event", "Best Presenter November 2026", "events.html#msdc-bali"],
      ["Book launch: Pakistan and India", "Event", "Wajahat Ali Sukhan 11 October 2026", "events.html#book-launch"],
      ["CGAPA inaugural policy discussion", "Event", "18 April 2026", "events.html#cgapa-discussion"],
      ["Ambassador Network, and a diplomacy webinar", "Event", "CGAN digital diplomacy July 2026", "events.html#digital-diplomacy"],
      ["First anniversary", "Event", "DHA Beachview Club 30 March 2026", "events.html#anniversary"],
      ["Inaugural seminar, University of Karachi", "Event", "24 April 2025 multilateralism", "events.html#inaugural"],
      ["Alternative Perspectives, issue 1", "Publication", "Where different minds meet January 2026", "research.html#issue-1"],
      ["Alternative Perspectives, issue 2", "Publication", "Pakistan China August 2026 friends today partners forever", "research.html#issue-2"],
      ["Policy Discussion Brief No. 1", "Publication", "Middle East CGAPA May 2026", "research.html#brief"],
      ["Understanding the Problematics of Conflict and Cooperation Between Pakistan and India Relations", "Publication", "Wajahat Ali Sukhan book", "research.html#book"],
      ["Internships", "Page", "five cohorts two programmes CGAPA", "internships.html"],
      ["Jobs", "Page", "apply on the website owner sign in closing time", "jobs.html"],
      ["Contact", "Page", "connect.cap3@gmail.com write to the Centre", "contact.html"],
      ["Members across the map", "Page", "Pakistan Karachi Islamabad membership", "contact.html#reach"]
    ];
    function render(query) {
      results.replaceChildren();
      var words = query.trim().toLowerCase().split(/\s+/).filter(Boolean);
      if (words.length === 0 || query.trim().length < 2) {
        hint.textContent = "";
        return;
      }
      var hits = pages.filter(function (item) {
        var hay = (item[0] + " " + item[1] + " " + item[2]).toLowerCase();
        return words.every(function (word) { return hay.indexOf(word) !== -1; });
      }).slice(0, 8);
      hint.textContent = hits.length ? hits.length + " found" : "Nothing matches that.";
      hits.forEach(function (item) {
        var link = document.createElement("a");
        link.href = item[3];
        var name = document.createElement("span");
        name.textContent = item[0];
        var kind = document.createElement("small");
        kind.textContent = item[1];
        link.appendChild(name);
        link.appendChild(kind);
        results.appendChild(link);
      });
    }
    function setOpen(open) {
      panel.hidden = !open;
      openBtn.setAttribute("aria-expanded", open ? "true" : "false");
      if (open) input.focus();
    }
    openBtn.addEventListener("click", function () { setOpen(panel.hidden); });
    input.addEventListener("input", function () { render(input.value); });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !panel.hidden) setOpen(false);
    });
    document.addEventListener("click", function (event) {
      if (panel.hidden) return;
      if (panel.contains(event.target) || openBtn.contains(event.target)) return;
      setOpen(false);
    });
  })();

  document.querySelectorAll(".cite-btn").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var node = btn.parentElement.querySelector(".cite-text");
      var value = node ? node.innerText.replace(/\s+/g, " ").trim() : "";
      function done() {
        btn.textContent = "Copied";
        window.setTimeout(function () { btn.textContent = "Cite this"; }, 1600);
      }
      function fallbackCopy() {
        var area = document.createElement("textarea");
        area.value = value;
        area.setAttribute("readonly", "");
        area.style.position = "fixed";
        area.style.left = "-999px";
        document.body.appendChild(area);
        area.select();
        var ok = false;
        try { ok = document.execCommand("copy"); } catch (err) {}
        area.remove();
        return ok;
      }
      function selectLine() {
        if (!node) return;
        var range = document.createRange();
        range.selectNodeContents(node);
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
        btn.textContent = "Line selected";
        window.setTimeout(function () { btn.textContent = "Cite this"; }, 1600);
      }
      function afterFail() {
        if (fallbackCopy()) done();
        else selectLine();
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(value).then(done, afterFail);
      } else {
        afterFail();
      }
    });
  });

  var eventTools = document.querySelector(".event-tools");
  if (eventTools) {
    eventTools.addEventListener("click", function (event) {
      var btn = event.target.closest("[data-event-filter]");
      if (!btn) return;
      var name = btn.getAttribute("data-event-filter");
      eventTools.querySelectorAll("button").forEach(function (item) {
        var on = item === btn;
        item.classList.toggle("is-on", on);
        item.setAttribute("aria-pressed", on ? "true" : "false");
      });
      document.querySelectorAll(".event[data-when]").forEach(function (item) {
        var show = name === "all" || name === item.getAttribute("data-when") || name === item.getAttribute("data-wing");
        item.hidden = !show;
      });
      document.querySelectorAll("[data-event-group]").forEach(function (group) {
        group.hidden = !group.querySelector(".event:not([hidden])");
      });
      var empty = document.getElementById("event-empty");
      if (empty) empty.hidden = !!document.querySelector(".event[data-when]:not([hidden])");
    });
  }

  var printSheet = document.getElementById("print-sheet");
  if (printSheet) printSheet.addEventListener("click", function () { window.print(); });

  var worldMap = document.getElementById("world-map");
  var worldFrame = [-28, -7, 1256, 521];
  var pakMap = document.getElementById("pak-map");
  var worldChips = document.getElementById("world-chips");
  var pakChips = document.getElementById("pak-chips");
  var atlasTitle = document.getElementById("atlas-title");
  var atlasCopy = document.getElementById("atlas-copy");
  var atlasKicker = document.getElementById("atlas-kicker");
  var atlasBack = document.getElementById("atlas-back");
  var atlas = document.querySelector(".atlas");
  var atlasCopyText = {
    america: "Members in America.",
    saudi: "Members in Saudi Arabia.",
    china: "Members in China.",
    fareast: "Members in the Far East.",
    russia: "Members in Russia.",
    australia: "Members in Australia.",
    malaysia: "Members in Malaysia.",
    africa: "Members across Africa.",
    india: "Members in India.",
    bangladesh: "Members in Bangladesh.",
    middleeast: "Members across the Middle East, including Saudi Arabia, Dubai, Iran, and Türkiye.",
    europe: "Members across Europe.",
    dubai: "Members in Dubai.",
    iran: "Members in Iran.",
    turkey: "Members in Türkiye.",
    pakistan: "The Centre was initiated in Karachi and Islamabad. Members are also in Lahore, Quetta, Peshawar, Gumbat, Sukkur, Multan, Swat, Ziarat, Khyber Pakhtunkhwa, and FATA."
  };
  var atlasTitles = {
    america: "America",
    saudi: "Saudi Arabia",
    china: "China",
    fareast: "Far East",
    russia: "Russia",
    australia: "Australia",
    malaysia: "Malaysia",
    africa: "Africa",
    india: "India",
    bangladesh: "Bangladesh",
    middleeast: "The Middle East",
    europe: "Europe",
    dubai: "Dubai",
    iran: "Iran",
    turkey: "Türkiye",
    pakistan: "Pakistan"
  };
  var middleEastParts = ["middleeast", "saudi", "iran", "turkey", "dubai"];

  function setHidden(el, hide) {
    if (!el) return;
    if (hide) el.setAttribute("hidden", "");
    else el.removeAttribute("hidden");
  }

  var provinceData = null;
  var zoomToken = 0;
  var svgNS = "http://www.w3.org/2000/svg";

  function paintWorld(place) {
    if (!worldMap) return;
    worldMap.querySelectorAll(".country, .region").forEach(function (node) {
      var groups = (node.getAttribute("data-groups") || node.getAttribute("data-place") || "").split(",");
      var on = place === "middleeast"
        ? groups.indexOf("middleeast") !== -1 || groups.indexOf("dubai") !== -1
        : place && groups.indexOf(place) !== -1;
      node.classList.toggle("is-on", Boolean(on));
      node.classList.toggle("is-dim", Boolean(place) && !on);
    });
    if (worldChips) {
      worldChips.querySelectorAll("button").forEach(function (button) {
        button.setAttribute("aria-pressed", button.getAttribute("data-place") === place ? "true" : "false");
      });
    }
  }

  function frameBox(box) {
    var w = Math.max(10, box[2] - box[0]);
    var h = Math.max(10, box[3] - box[1]);
    var aspect = worldFrame[2] / worldFrame[3];
    var vw = Math.max(w * 1.18, h * 1.18 * aspect);
    var vh = vw / aspect;
    var cx = (box[0] + box[2]) / 2;
    var cy = (box[1] + box[3]) / 2;
    return [cx - vw / 2, cy - vh / 2, vw, vh];
  }

  function setView(target) {
    var start = (worldMap.getAttribute("viewBox") || worldFrame.join(" ")).split(/[\s,]+/).map(Number);
    var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce) {
      worldMap.setAttribute("viewBox", target.join(" "));
      return;
    }
    var began = performance.now();
    function frame(now) {
      var p = Math.min(1, (now - began) / 460);
      var eased = 1 - Math.pow(1 - p, 3);
      var next = start.map(function (value, index) { return value + (target[index] - value) * eased; });
      worldMap.setAttribute("viewBox", next.join(" "));
      if (p < 1) requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
  }

  function clearProvinces() {
    var layer = document.getElementById("world-provinces");
    if (layer) layer.innerHTML = "";
    worldMap.classList.remove("is-zoomed");
    worldMap.querySelectorAll(".country.is-focus").forEach(function (node) { node.classList.remove("is-focus"); });
  }

  function drawProvinces(id, countryName, box) {
    var layer = document.getElementById("world-provinces");
    var rows = (provinceData && provinceData[id]) || [];
    if (!layer) return;
    layer.innerHTML = "";
    if (!rows.length) {
      if (atlasCopy) atlasCopy.textContent = countryName + " is drawn as one unit on this map.";
      return;
    }
    var frame = box && box.length === 4 ? frameBox(box) : worldFrame.slice();
    var svgWidth = worldMap.getBoundingClientRect().width || 800;
    var pxPerUnit = svgWidth / Math.max(frame[2], 1);
    var placed = [];
    function overlaps(a, b) {
      return a[0] < b[2] && a[2] > b[0] && a[1] < b[3] && a[3] > b[1];
    }
    var drawn = rows.map(function (row) {
      var group = document.createElementNS(svgNS, "g");
      group.setAttribute("class", "province");
      group.setAttribute("role", "button");
      group.setAttribute("tabindex", "0");
      var path = document.createElementNS(svgNS, "path");
      path.setAttribute("d", row.d);
      var title = document.createElementNS(svgNS, "title");
      title.textContent = row.name;
      group.appendChild(title);
      group.appendChild(path);
      function chooseProvince() {
        layer.querySelectorAll(".province").forEach(function (item) {
          item.classList.toggle("is-on", item === group);
        });
        if (atlasKicker) atlasKicker.textContent = countryName;
        if (atlasTitle) atlasTitle.textContent = row.name;
        if (atlasCopy) atlasCopy.textContent = row.name + ", " + countryName + ".";
      }
      group.addEventListener("click", function (event) {
        event.stopPropagation();
        chooseProvince();
      });
      group.addEventListener("keydown", function (event) {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          chooseProvince();
        }
      });
      layer.appendChild(group);
      var nums = row.d.match(/-?\d+\.?\d*/g) || [];
      var xs = [];
      var ys = [];
      for (var i = 0; i + 1 < nums.length; i += 2) {
        xs.push(Number(nums[i]));
        ys.push(Number(nums[i + 1]));
      }
      if (!xs.length) return null;
      var minX = Math.min.apply(null, xs);
      var maxX = Math.max.apply(null, xs);
      var minY = Math.min.apply(null, ys);
      var maxY = Math.max.apply(null, ys);
      return {
        group: group,
        name: String(row.name),
        minX: minX,
        maxX: maxX,
        minY: minY,
        maxY: maxY,
        area: (maxX - minX) * (maxY - minY)
      };
    }).filter(Boolean);
    drawn.sort(function (a, b) { return b.area - a.area; });
    drawn.forEach(function (item) {
      var width = item.maxX - item.minX;
      var height = item.maxY - item.minY;
      var screenW = width * pxPerUnit;
      var screenH = height * pxPerUnit;
      var letters = Math.max(item.name.length, 2);
      var fontPx = Math.min(12.5, screenW / (letters * 0.62), screenH * 0.42);
      if (fontPx < 8.5) return;
      var fontUser = fontPx / pxPerUnit;
      var textW = fontUser * letters * 0.56;
      var textH = fontUser * 1.2;
      if (textW > width * 0.9 || textH > height * 0.72) return;
      var cx = (item.minX + item.maxX) / 2;
      var cy = (item.minY + item.maxY) / 2;
      var pad = 3 / pxPerUnit;
      if (cx - textW / 2 < frame[0] + pad || cx + textW / 2 > frame[0] + frame[2] - pad) return;
      if (cy - textH / 2 < frame[1] + pad || cy + textH / 2 > frame[1] + frame[3] - pad) return;
      var rect = [cx - textW / 2 - pad, cy - textH / 2 - pad, cx + textW / 2 + pad, cy + textH / 2 + pad];
      if (placed.some(function (other) { return overlaps(rect, other); })) return;
      placed.push(rect);
      var text = document.createElementNS(svgNS, "text");
      text.setAttribute("x", String(Math.round(cx * 100) / 100));
      text.setAttribute("y", String(Math.round(cy * 100) / 100));
      text.setAttribute("text-anchor", "middle");
      text.setAttribute("dominant-baseline", "middle");
      text.setAttribute("font-size", String(Math.round(fontUser * 100) / 100));
      text.textContent = item.name;
      item.group.appendChild(text);
    });
    if (atlasCopy) atlasCopy.textContent = "The lines inside the border are the provinces of " + countryName + ". Select one to read its name.";
  }

  function showCountry(node) {
    var token = ++zoomToken;
    var id = node.getAttribute("data-id");
    var name = node.getAttribute("data-name") || "Country";
    var box = (node.getAttribute("data-box") || "").split(",").map(Number);
    if (atlas) atlas.classList.remove("is-pakistan");
    setHidden(worldMap, false);
    setHidden(pakMap, true);
    setHidden(worldChips, false);
    setHidden(pakChips, true);
    setHidden(atlasBack, false);
    worldMap.classList.add("is-zoomed");
    paintWorld("");
    worldMap.querySelectorAll(".country").forEach(function (item) {
      item.classList.toggle("is-focus", item === node);
      item.classList.toggle("is-dim", item !== node);
    });
    if (atlasKicker) atlasKicker.textContent = "Country";
    if (atlasTitle) atlasTitle.textContent = name;
    if (atlasCopy) atlasCopy.textContent = "Opening the provinces of " + name + ".";
    if (box.length === 4 && box.every(function (value) { return !isNaN(value); })) setView(frameBox(box));
    var layer = document.getElementById("world-provinces");
    if (layer) layer.innerHTML = "";
    var ready = provinceData ? Promise.resolve(provinceData) : fetch("assets/map/provinces.json?v=3").then(function (response) { return response.json(); });
    ready.then(function (data) {
      provinceData = data;
      if (token !== zoomToken) return;
      drawProvinces(id, name, box);
    }).catch(function () {
      if (token !== zoomToken) return;
      if (atlasCopy) atlasCopy.textContent = name + " is drawn with its border. The provinces could not be loaded.";
    });
  }

  function mountWorld(data) {
    var layer = document.getElementById("world-countries");
    if (!layer) return;
    data.countries.forEach(function (country) {
      var group = document.createElementNS(svgNS, "g");
      group.setAttribute("class", "country" + (country.groups && country.groups.length ? " is-member" : ""));
      group.setAttribute("data-id", country.id);
      group.setAttribute("data-name", country.name);
      group.setAttribute("data-groups", (country.groups || []).join(","));
      group.setAttribute("data-box", country.box.join(","));
      group.setAttribute("role", "button");
      group.setAttribute("tabindex", "0");
      var title = document.createElementNS(svgNS, "title");
      title.textContent = country.name;
      var path = document.createElementNS(svgNS, "path");
      path.setAttribute("d", country.d);
      group.appendChild(title);
      group.appendChild(path);
      function openCountry() {
        if ((country.groups || []).indexOf("pakistan") !== -1) showPakistan("");
        else showCountry(group);
      }
      group.addEventListener("click", openCountry);
      group.addEventListener("keydown", function (event) {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          openCountry();
        }
      });
      layer.appendChild(group);
    });
  }

  function showWorld(place) {
    if (!worldMap || !pakMap) return;
    zoomToken += 1;
    if (atlas) atlas.classList.remove("is-pakistan");
    setHidden(worldMap, false);
    setHidden(pakMap, true);
    setHidden(worldChips, false);
    setHidden(pakChips, true);
    setHidden(atlasBack, true);
    clearProvinces();
    setView(worldFrame.slice());
    if (atlasKicker) atlasKicker.textContent = "The world";
    if (atlasTitle) atlasTitle.textContent = place ? atlasTitles[place] : "A membership beyond one city";
    if (atlasCopy) {
      atlasCopy.textContent = place
        ? atlasCopyText[place]
        : "Members are in America, Saudi Arabia, China, the Far East, Russia, Australia, Malaysia, Africa, India, Bangladesh, the Middle East, Europe, Dubai, Iran, and Türkiye. In Pakistan the work began in Karachi and Islamabad.";
    }
    paintWorld(place || "");
  }

  function showPakistan(focus) {
    if (!worldMap || !pakMap) return;
    zoomToken += 1;
    if (atlas) atlas.classList.add("is-pakistan");
    setHidden(worldMap, true);
    setHidden(pakMap, false);
    setHidden(worldChips, true);
    setHidden(pakChips, false);
    setHidden(atlasBack, false);
    if (atlasKicker) atlasKicker.textContent = "Pakistan";
    if (atlasTitle) atlasTitle.textContent = focus ? focus.charAt(0).toUpperCase() + focus.slice(1) : "Pakistan";
    if (atlasCopy) atlasCopy.textContent = atlasCopyText.pakistan;
    pakMap.querySelectorAll(".pin, .pk-area").forEach(function (node) {
      node.classList.add("is-on");
      node.classList.toggle("is-focus", node.getAttribute("data-place") === focus);
    });
    if (pakChips) {
      pakChips.querySelectorAll("button").forEach(function (button) {
        button.setAttribute("aria-pressed", button.getAttribute("data-place") === focus ? "true" : "false");
      });
    }
    var names = { karachi: "Karachi", islamabad: "Islamabad", lahore: "Lahore", quetta: "Quetta", peshawar: "Peshawar", gumbat: "Gumbat", sukkur: "Sukkur", multan: "Multan", swat: "Swat", ziarat: "Ziarat", kpk: "Khyber Pakhtunkhwa", fata: "FATA" };
    if (focus && atlasTitle) atlasTitle.textContent = names[focus] || "Pakistan";
  }

  function choose(place) {
    if (place === "pakistan") showPakistan("");
    else showWorld(place);
  }

  if (worldMap) {
    fetch("assets/map/world.json?v=3").then(function (response) { return response.json(); }).then(mountWorld).catch(function () {});
    worldMap.querySelectorAll(".region").forEach(function (node) {
      node.addEventListener("click", function () { choose(node.getAttribute("data-place")); });
      node.addEventListener("keydown", function (event) {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          choose(node.getAttribute("data-place"));
        }
      });
    });
    if (worldChips) {
      worldChips.addEventListener("click", function (event) {
        var button = event.target.closest("button");
        if (button) choose(button.getAttribute("data-place"));
      });
    }
    if (pakChips) {
      pakChips.addEventListener("click", function (event) {
        var button = event.target.closest("button");
        if (button) showPakistan(button.getAttribute("data-place"));
      });
    }
    pakMap.querySelectorAll(".pin, .pk-area").forEach(function (node) {
      node.addEventListener("click", function () { showPakistan(node.getAttribute("data-place")); });
      node.addEventListener("keydown", function (event) {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          showPakistan(node.getAttribute("data-place"));
        }
      });
    });
    if (atlasBack) atlasBack.addEventListener("click", function () { showWorld(""); });
  }

  var board = document.querySelector("[data-questions]");
  if (board) {
    var picks = board.querySelectorAll(".question-pick");
    var panels = board.querySelectorAll(".question-panel");
    picks.forEach(function (pick) {
      pick.addEventListener("click", function () {
        var id = pick.getAttribute("data-question");
        picks.forEach(function (item) {
          var on = item === pick;
          item.classList.toggle("is-on", on);
          item.setAttribute("aria-selected", on ? "true" : "false");
        });
        panels.forEach(function (panel) {
          var show = panel.getAttribute("data-panel") === id;
          panel.classList.remove("is-fresh");
          if (show) panel.removeAttribute("hidden");
          else panel.setAttribute("hidden", "");
          if (show) {
            void panel.offsetWidth;
            panel.classList.add("is-fresh");
          }
        });
        var step = board.querySelector("[data-question-step]");
        if (step) {
          var index = Array.prototype.indexOf.call(picks, pick);
          step.textContent = (index + 1) + " of " + picks.length;
        }
      });
    });
    var nextQuestion = board.querySelector("[data-question-next]");
    if (nextQuestion) {
      nextQuestion.addEventListener("click", function () {
        var list = Array.prototype.slice.call(picks);
        var current = board.querySelector(".question-pick.is-on");
        var index = list.indexOf(current);
        list[(index + 1) % list.length].click();
      });
    }
  }

  var work = document.querySelector("[data-work]");
  if (work) {
    var workPicks = work.querySelectorAll(".work-pick");
    var workPanels = work.querySelectorAll("[data-work-panel]");
    workPicks.forEach(function (pick) {
      pick.addEventListener("click", function () {
        var id = pick.getAttribute("data-work-id");
        workPicks.forEach(function (item) {
          var on = item === pick;
          item.classList.toggle("is-on", on);
          item.setAttribute("aria-selected", on ? "true" : "false");
        });
        workPanels.forEach(function (panel) {
          var show = panel.getAttribute("data-work-panel") === id;
          panel.classList.remove("is-fresh");
          if (show) panel.removeAttribute("hidden");
          else panel.setAttribute("hidden", "");
          if (show) {
            void panel.offsetWidth;
            panel.classList.add("is-fresh");
          }
        });
      });
    });
  }

  var held = document.querySelector("[data-held]");
  if (held) {
    var heldPicks = held.querySelectorAll("[data-held-id]");
    var heldPanels = held.querySelectorAll("[data-held-panel]");
    heldPicks.forEach(function (pick) {
      pick.addEventListener("click", function () {
        var id = pick.getAttribute("data-held-id");
        heldPicks.forEach(function (item) {
          var on = item === pick;
          item.classList.toggle("is-on", on);
          item.setAttribute("aria-selected", on ? "true" : "false");
        });
        heldPanels.forEach(function (panel) {
          var show = panel.getAttribute("data-held-panel") === id;
          panel.classList.remove("is-fresh");
          if (show) panel.removeAttribute("hidden");
          else panel.setAttribute("hidden", "");
          if (show) {
            void panel.offsetWidth;
            panel.classList.add("is-fresh");
          }
        });
      });
    });
  }

  var recordOpen = document.getElementById("record-open");
  var recordSheet = document.getElementById("centre-record");
  if (recordOpen && recordSheet) {
    recordOpen.addEventListener("click", function () {
      var open = recordSheet.hasAttribute("hidden");
      if (open) recordSheet.removeAttribute("hidden");
      else recordSheet.setAttribute("hidden", "");
      recordOpen.setAttribute("aria-expanded", open ? "true" : "false");
      recordOpen.textContent = open ? "Hide the record" : "Registration and record";
    });
  }

  var form = document.querySelector(".contact-form");
  if (!form) return;

  var status = document.getElementById("form-status");
  var button = form.querySelector("button[type=submit]");
  var subjectField = form.querySelector("[name=subject]");
  var subjectDefault = subjectField ? subjectField.value : "";

  form.addEventListener("input", function () {
    if (button && button.disabled) return;
    if (status) {
      status.hidden = true;
      status.textContent = "";
    }
  });

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    var data = new FormData(form);
    if (String(data.get("_honey") || "").trim()) return;
    function oneLine(value, max) {
      return String(value || "").replace(/[\u0000\r\n]/g, " ").trim().slice(0, max);
    }
    var name = oneLine(data.get("name"), 120);
    var organisation = oneLine(data.get("organisation"), 160);
    var email = oneLine(data.get("email"), 160);
    var subject = oneLine(data.get("subject"), 160) || "Message for the Centre for Alternative Perspectives";
    var message = String(data.get("message") || "").replace(/\u0000/g, "").trim().slice(0, 4000);
    if (!name || !message || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      if (status) {
        status.hidden = false;
        status.textContent = "Please check the name, email, and message.";
      }
      return;
    }
    if (button) {
      button.disabled = true;
      button.textContent = "Sending…";
    }
    if (status) {
      status.hidden = true;
      status.textContent = "";
    }
    var fallback = document.getElementById("form-fallback");
    if (fallback) fallback.hidden = true;

    function mailHref(mailSubject, mailBody) {
      return "mailto:connect.cap3@gmail.com?subject=" + encodeURIComponent(mailSubject) + "&body=" + encodeURIComponent(mailBody);
    }
    function showFallback(mailSubject, mailBody, note) {
      var href = mailHref(mailSubject, mailBody);
      var fallback = document.getElementById("form-fallback");
      var link = document.getElementById("form-mail");
      if (link) link.setAttribute("href", href);
      if (fallback) fallback.hidden = false;
      if (status) {
        status.hidden = false;
        status.textContent = note;
      }
      window.location.href = href;
    }
    var payload = new URLSearchParams();
    payload.set("name", name);
    payload.set("email", email);
    payload.set("organisation", organisation);
    payload.set("subject", subject);
    payload.set("message", message);
    payload.set("_replyto", email);
    payload.set("_subject", subject);
    payload.set("_template", "table");
    payload.set("_captcha", "false");
    payload.set("_honey", "");

    function deliver(url) {
      return fetch(url, {
        method: "POST",
        headers: { Accept: "application/json" },
        body: payload
      }).then(function (response) {
        return response.json().then(function (body) {
          body = body || {};
          return response.ok && (body.ok === true || String(body.success) === "true");
        }, function () { return false; });
      }, function () { return false; });
    }

    deliver("contact.php").then(function (sent) {
      if (sent) return true;
      return deliver("https://formsubmit.co/ajax/connect.cap3@gmail.com");
    }).then(function (sent) {
      if (!status) return;
      status.hidden = false;
      if (sent) {
        status.textContent = "Your message has been sent to connect.cap3@gmail.com.";
        form.reset();
        if (subjectField) subjectField.value = subjectDefault;
      } else {
        showFallback(subject, [message, "", "—", name, organisation, email].filter(Boolean).join("\n"), "The page could not deliver this one. Your email app is opening with the message ready for connect.cap3@gmail.com.");
      }
    }).then(function () {
      if (!button) return;
      button.disabled = false;
      button.textContent = "Send message";
    });
  });
})();
