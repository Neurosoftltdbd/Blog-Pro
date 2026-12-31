/* Blog Pro — minimal vanilla JS, no dependencies. */
(function () {
  "use strict";

  // Main mobile menu toggle
  var menuToggle = document.querySelector(".nav-toggle");
  var mobileMenu = document.querySelector("#mobile-menu");

  if (menuToggle && mobileMenu) {
    menuToggle.addEventListener("click", function () {
      var isHidden = mobileMenu.classList.toggle("hidden");
      menuToggle.setAttribute("aria-expanded", String(!isHidden));
    });

    // Escape closes and returns focus to the toggle.
    document.addEventListener("keydown", function (event) {
      if (event.key !== "Escape" || mobileMenu.classList.contains("hidden")) return;
      mobileMenu.classList.add("hidden");
      menuToggle.setAttribute("aria-expanded", "false");
      menuToggle.focus();
    });

    // Close when the viewport grows to desktop (menu is md+ hidden,
    // but aria-expanded would otherwise stay stale).
    var desktopMq = window.matchMedia("(min-width: 768px)");
    var closeOnDesktop = function (event) {
      if (!event.matches) return;
      mobileMenu.classList.add("hidden");
      menuToggle.setAttribute("aria-expanded", "false");
    };
    if (desktopMq.addEventListener) {
      desktopMq.addEventListener("change", closeOnDesktop);
    } else if (desktopMq.addListener) {
      desktopMq.addListener(closeOnDesktop);
    }
  }

  // Mobile submenu toggles
  var submenuToggles = document.querySelectorAll('.mobile-nav .submenu-toggle');

  submenuToggles.forEach(function(toggle) {
    var subMenu = toggle.closest('.menu-item-has-children').querySelector('.sub-menu');

    if (subMenu) {
      toggle.addEventListener('click', function() {
        var isExpanded = this.getAttribute('aria-expanded') === 'true';
        this.setAttribute('aria-expanded', String(!isExpanded));
        subMenu.classList.toggle('hidden');

        var iconSvg = this.querySelector('svg');
        if (iconSvg) {
          iconSvg.style.transform = !isExpanded ? 'rotate(180deg)' : 'rotate(0deg)';
        }
      });
    }
  });

  // Social share links open in a small popup window.
  // mailto: links (email share) must NOT be intercepted — open them normally
  // via the default anchor behavior, so we bail before preventDefault().
  document.querySelectorAll("[data-share-popup]").forEach(function (link) {
    link.addEventListener("click", function (event) {
      var url = link.getAttribute("href");
      if (!url || url.indexOf("mailto:") === 0) {
        return; // mailto and missing URLs open normally
      }
      event.preventDefault();
      window.open(
        url,
        "share-" + (link.getAttribute("data-share-platform") || "share"),
        "width=600,height=540,left=" + ((window.screen.width - 600) / 2) + ",top=" + ((window.screen.height - 540) / 2) + ",noopener,noreferrer"
      );
    });
  });

  // Copy link button with fallback + toast feedback
  var copyButton = document.querySelector("[data-share-copy]");
  if (copyButton) {
    var toastTimer = null;
    var toast = null;

    var showToast = function (message) {
      if (!toast) {
        toast = document.createElement("div");
        toast.className = "share-toast";
        toast.setAttribute("role", "status");
        document.body.appendChild(toast);
      }
      toast.textContent = message;
      toast.classList.add("is-visible");
      clearTimeout(toastTimer);
      toastTimer = setTimeout(function () {
        toast.classList.remove("is-visible");
      }, 2500);
    };

    copyButton.addEventListener("click", function () {
      var msg = copyButton.getAttribute("data-copy-msg") || "Link copied!";
      var failMsg = copyButton.getAttribute("data-copy-fail") || "Could not copy link";
      var done = function () {
        showToast(msg);
      };
      var fail = function () {
        showToast(failMsg);
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(window.location.href).then(done, fail);
      } else {
        // Legacy fallback: hidden textarea + execCommand
        var ta = document.createElement("textarea");
        ta.value = window.location.href;
        ta.setAttribute("readonly", "");
        ta.style.position = "fixed";
        ta.style.opacity = "0";
        document.body.appendChild(ta);
        ta.select();
        try {
          document.execCommand("copy") ? done() : fail();
        } catch (e) {
          fail();
        }
        document.body.removeChild(ta);
      }
    });
  }

  /* ------------------------------------------------------------------
   * Back-to-top + reading progress bar (markup in footer.php).
   * Both start hidden; a single passive scroll listener (rAF-throttled)
   * drives them. Smooth scroll is skipped under prefers-reduced-motion.
   * ---------------------------------------------------------------- */
  var backTop = document.getElementById("blogpro-back-top");
  var progressWrap = document.getElementById("blogpro-scroll-progress");
  var progressBar = document.getElementById("blogpro-scroll-progress-bar");

  if (backTop || progressBar) {
    var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var ticking = false;

    var onScroll = function () {
      ticking = false;
      var doc = document.documentElement;
      var top = window.scrollY || doc.scrollTop || 0;
      var total = doc.scrollHeight - window.innerHeight;

      if (backTop) {
        var show = top > 600 && total > 200;
        if (show === backTop.hidden) {
          backTop.hidden = !show;
          backTop.tabIndex = show ? 0 : -1;
        }
        if (show) {
          backTop.classList.remove("opacity-0", "pointer-events-none", "translate-y-2");
        } else {
          backTop.classList.add("opacity-0", "pointer-events-none", "translate-y-2");
        }
      }

      if (progressWrap && progressBar) {
        var pct = total > 0 ? Math.min(100, Math.max(0, (top / total) * 100)) : 0;
        if (pct > 2 && progressWrap.hidden) {
          progressWrap.hidden = false;
        } else if (pct <= 2 && !progressWrap.hidden) {
          progressWrap.hidden = true;
        }
        progressBar.style.width = pct + "%";
      }
    };

    window.addEventListener(
      "scroll",
      function () {
        if (!ticking) {
          ticking = true;
          window.requestAnimationFrame(onScroll);
        }
      },
      { passive: true }
    );
    if ((window.scrollY || document.documentElement.scrollTop || 0) > 0) {
      window.requestAnimationFrame(onScroll);
    }

    if (backTop) {
      backTop.addEventListener("click", function (e) {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: reduceMotion ? "auto" : "smooth" });
        // Return focus to the skip-link target for keyboard users.
        var main = document.getElementById("main");
        if (main) {
          main.setAttribute("tabindex", "-1");
          main.focus({ preventScroll: true });
        }
        if (history.replaceState) {
          history.replaceState(null, "", window.location.pathname + window.location.search);
        }
      });
    }
  }

  /* Form submit-pending state: disable submit buttons on submit so a
   * slow connection can't produce double posts (contact + comments).
   * The page reloads after submit, so no re-enable path is needed. */
  document.addEventListener("submit", function (event) {
    var form = event.target;
    if (!form || form.tagName !== "FORM") return;
    var isContact = form.classList.contains("blogpro-contact-form") || !!form.querySelector('[name="blogpro_contact_nonce"]');
    var isComment = form.id === "commentform";
    if (!isContact && !isComment) return;
    form.setAttribute("aria-busy", "true");
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
      btn.disabled = true;
    });
  });

  /* Header search panel toggle (site-wide search form). */
  var searchToggle = document.querySelector(".header-search-toggle");
  var headerSearch = document.getElementById("header-search");
  var searchCfg = window.BlogPro || {};
  if (searchToggle && headerSearch) {
    searchToggle.addEventListener("click", function () {
      var willOpen = headerSearch.classList.contains("hidden");
      headerSearch.classList.toggle("hidden", !willOpen);
      searchToggle.setAttribute("aria-expanded", String(willOpen));
      searchToggle.setAttribute(
        "aria-label",
        willOpen ? searchCfg.searchClose || "Close search" : searchCfg.searchOpen || "Open search"
      );
      if (willOpen) {
        var field = headerSearch.querySelector('input[type="search"]');
        if (field) window.setTimeout(function () { field.focus(); }, 30);
      }
    });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !headerSearch.classList.contains("hidden")) {
        headerSearch.classList.add("hidden");
        searchToggle.setAttribute("aria-expanded", "false");
        searchToggle.focus();
      }
    });
  }

  /* ------------------------------------------------------------------
   * Copy deep-link buttons on article headings.
   * Headings already carry IDs from the PHP annotation pass; this only
   * adds a small "copy link" control. No-JS: headings/anchors unaffected.
   * ---------------------------------------------------------------- */
  function bpCopyToClipboard(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      var ta = document.createElement("textarea");
      ta.value = text;
      ta.setAttribute("readonly", "");
      ta.style.position = "fixed";
      ta.style.opacity = "0";
      document.body.appendChild(ta);
      ta.select();
      try {
        if (document.execCommand("copy")) {
          resolve();
        } else {
          reject(new Error("copy failed"));
        }
      } catch (e) {
        reject(e);
      }
      document.body.removeChild(ta);
    });
  }

  (function initHeadingAnchorButtons() {
    var content = document.querySelector(".entry-content");
    if (!content) return;

    var heads = content.querySelectorAll("h2[id], h3[id]");
    if (!heads.length) return;

    var cfg = window.BlogPro || {};
    var label = cfg.copySection || "Copy link to this section";
    var doneLabel = cfg.copied || "Section link copied";
    var iconLink =
      '<svg viewBox="0 0 24 24" width="0.82em" height="0.82em" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>';
    var iconCheck =
      '<svg viewBox="0 0 24 24" width="0.82em" height="0.82em" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>';

    Array.prototype.forEach.call(heads, function (heading) {
      if (heading.querySelector(".bp-heading-anchor")) return;

      var button = document.createElement("button");
      button.type = "button";
      button.className = "bp-heading-anchor";
      button.innerHTML = iconLink;
      button.setAttribute("aria-label", label + ": " + (heading.textContent || "").trim());

      button.addEventListener("click", function () {
        var url = window.location.origin + window.location.pathname + "#" + heading.id;
        bpCopyToClipboard(url)
          .then(function () {
            button.classList.add("is-copied");
            button.innerHTML = iconCheck;
            button.setAttribute("aria-label", doneLabel);
            window.setTimeout(function () {
              button.classList.remove("is-copied");
              button.innerHTML = iconLink;
              button.setAttribute("aria-label", label);
            }, 1600);
          })
          .catch(function () {});
      });

      heading.appendChild(button);
    });
  })();

  /* ------------------------------------------------------------------
   * Live search suggestions (core REST search endpoint).
   * Progressive enhancement: the form still does a full GET search with
   * no JS. Implements a small accessible listbox with arrow-key support.
   * ---------------------------------------------------------------- */
  (function initLiveSearch() {
    var cfg = window.BlogPro || {};
    var endpoint = cfg.restSearch || "";
    if (!endpoint) return;

    var minChars = parseInt(cfg.searchMin, 10) || 2;

    function decodeEntities(value) {
      var ta = document.createElement("textarea");
      ta.innerHTML = value || "";
      return ta.value;
    }

    function typeLabel(subtype) {
      var map = { post: "Post", page: "Page", product: "Product" };
      return map[subtype] || (subtype ? subtype.charAt(0).toUpperCase() + subtype.slice(1) : "");
    }

    document.querySelectorAll('form[role="search"]').forEach(function (form) {
      var input = form.querySelector('input[name="s"]');
      if (!input || form.querySelector(".bp-search-panel")) return;

      form.classList.add("bp-search-form");

      var panel = document.createElement("div");
      panel.className = "bp-search-panel";

      var status = document.createElement("div");
      status.className = "bp-search-status";
      status.setAttribute("aria-live", "polite");
      status.hidden = true;

      var list = document.createElement("ul");
      list.className = "bp-search-list";
      list.setAttribute("role", "listbox");
      list.id = "bp-search-list-" + Math.random().toString(36).slice(2, 9);

      var allButton = document.createElement("button");
      allButton.type = "submit";
      allButton.className = "bp-search-all";
      allButton.hidden = true;

      panel.appendChild(status);
      panel.appendChild(list);
      panel.appendChild(allButton);
      panel.hidden = true;
      form.appendChild(panel);

      input.setAttribute("aria-autocomplete", "list");
      input.setAttribute("aria-controls", list.id);
      input.setAttribute("aria-expanded", "false");

      var rows = [];
      var active = -1;
      var debounceTimer = null;
      var controller = null;
      var requestId = 0;
      var blurTimer = null;

      function openPanel() {
        panel.hidden = false;
        input.setAttribute("aria-expanded", "true");
      }

      function closePanel() {
        panel.hidden = true;
        input.setAttribute("aria-expanded", "false");
        input.removeAttribute("aria-activedescendant");
        active = -1;
        Array.prototype.forEach.call(list.children, function (el) {
          el.setAttribute("aria-selected", "false");
        });
      }

      function setActive(index) {
        var options = list.querySelectorAll(".bp-search-option");
        active = index;
        Array.prototype.forEach.call(options, function (el, i) {
          if (i === index) {
            el.setAttribute("aria-selected", "true");
            input.setAttribute("aria-activedescendant", el.id);
            if (el.scrollIntoView) el.scrollIntoView({ block: "nearest" });
          } else {
            el.setAttribute("aria-selected", "false");
          }
        });
      }

      function showStatus(message) {
        list.innerHTML = "";
        list.hidden = true;
        status.hidden = false;
        status.textContent = message;
        allButton.hidden = true;
        openPanel();
      }

      function renderResults(data, query) {
        rows = (data || []).map(function (item) {
          return {
            title: decodeEntities(item.title && item.title.rendered),
            url: item.url,
            subtype: item.subtype,
          };
        });

        list.innerHTML = "";
        status.hidden = true;
        list.hidden = false;

        if (!rows.length) {
          status.hidden = false;
          status.textContent = cfg.noSuggest || "No quick matches.";
        } else {
          rows.forEach(function (row, i) {
            var li = document.createElement("li");
            li.setAttribute("role", "option");
            li.id = list.id + "-opt-" + i;
            li.className = "bp-search-option";
            li.setAttribute("aria-selected", "false");

            var type = document.createElement("span");
            type.className = "bp-search-option__type";
            type.textContent = typeLabel(row.subtype);

            var title = document.createElement("span");
            title.className = "bp-search-option__title";
            title.textContent = row.title || row.url;

            li.appendChild(type);
            li.appendChild(title);

            // mousedown fires before the input blur that closes the panel.
            li.addEventListener("mousedown", function (event) {
              event.preventDefault();
              window.location.href = row.url;
            });
            li.addEventListener("mouseenter", function () {
              setActive(i);
            });

            list.appendChild(li);
          });
        }

        allButton.textContent = (cfg.allResults || "See all results") + " \u2192";
        allButton.hidden = false;
        allButton.setAttribute("aria-label", (cfg.allResults || "See all results") + ": " + query);
        openPanel();
      }

      function runSearch() {
        var query = input.value.trim();
        if (query.length < minChars) {
          closePanel();
          return;
        }

        if (controller && controller.abort) controller.abort();
        if (window.AbortController) controller = new AbortController();
        var myRequest = ++requestId;

        showStatus(cfg.searching || "Searching…");

        var url =
          endpoint +
          "?search=" +
          encodeURIComponent(query) +
          "&per_page=6&type=post&_fields=id,title,url,subtype";

        fetch(url, {
          method: "GET",
          headers: { Accept: "application/json" },
          signal: controller ? controller.signal : undefined,
        })
          .then(function (response) {
            if (!response.ok) throw new Error("search failed");
            return response.json();
          })
          .then(function (data) {
            if (myRequest !== requestId) return;
            renderResults(data, query);
          })
          .catch(function (error) {
            if (error && error.name === "AbortError") return;
            if (myRequest === requestId) closePanel();
          });
      }

      input.addEventListener("input", function () {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(runSearch, 180);
      });

      input.addEventListener("focus", function () {
        window.clearTimeout(blurTimer);
        if (input.value.trim().length >= minChars && (list.children.length || !status.hidden)) {
          openPanel();
        }
      });

      input.addEventListener("blur", function () {
        blurTimer = window.setTimeout(closePanel, 160);
      });

      input.addEventListener("keydown", function (event) {
        var optionCount = list.querySelectorAll(".bp-search-option").length;

        if (event.key === "ArrowDown" && optionCount) {
          event.preventDefault();
          if (panel.hidden) openPanel();
          setActive(active < optionCount - 1 ? active + 1 : 0);
        } else if (event.key === "ArrowUp" && optionCount) {
          event.preventDefault();
          if (panel.hidden) openPanel();
          setActive(active > 0 ? active - 1 : optionCount - 1);
        } else if (event.key === "Enter" && active >= 0 && rows[active]) {
          event.preventDefault();
          window.location.href = rows[active].url;
        } else if (event.key === "Escape") {
          closePanel();
        }
      });

      // Clicking the "all results" button submits the form natively.
      allButton.addEventListener("click", function (event) {
        event.preventDefault();
        if (typeof form.requestSubmit === "function") {
          form.requestSubmit();
        } else {
          form.submit();
        }
      });
    });
  })();
})();
