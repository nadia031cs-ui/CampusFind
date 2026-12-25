// navbadges.js: global unread indicators for the sidebar/navbar.
// Polls api/badge_counts.php and updates every badge on the page.
// Works with data-badge="messages|friends|notifications" and also with the
// older ids (navBadge, friendsBadge, profileBadge) used by existing pages.
(function () {
  "use strict";

  var POLL_MS = 15000;

  // make empty badges invisible even if a page's CSS forgot to hide them
  var style = document.createElement("style");
  style.textContent = ".nav-badge:empty{display:none !important;}";
  document.head.appendChild(style);

  function setBadge(el, n) {
    if (!el) return;
    n = Number(n) || 0;
    el.textContent = n > 0 ? (n > 99 ? "99+" : String(n)) : "";
    el.style.display = n > 0 ? "inline-block" : "none";
  }

  function apply(d) {
    var targets = {
      messages: ['[data-badge="messages"]'],
      friends: ['[data-badge="friends"]', "#friendsBadge", "#profileBadge", "#requestsTabBadge"],
      notifications: ['[data-badge="notifications"]', "#navBadge"]
    };
    Object.keys(targets).forEach(function (key) {
      document.querySelectorAll(targets[key].join(",")).forEach(function (el) {
        setBadge(el, d[key]);
      });
    });
  }

  var busy = false;
  function refresh() {
    if (busy) return Promise.resolve();
    busy = true;
    return fetch("api/badge_counts.php", { credentials: "same-origin", cache: "no-store" })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (d && d.success) {
          apply(d);
          window.dispatchEvent(new CustomEvent("badges:updated", { detail: d }));
        }
      })
      .catch(function () {})
      .then(function () { busy = false; });
  }

  window.refreshNavBadges = refresh;

  refresh();
  setInterval(function () { if (!document.hidden) refresh(); }, POLL_MS);
  document.addEventListener("visibilitychange", function () { if (!document.hidden) refresh(); });
})();
