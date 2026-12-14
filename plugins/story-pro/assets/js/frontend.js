/* ============================================================
   StoryPro Stories Pro — frontend.js (v4.0.0)
   Modern story viewer: flowing segmented progress, tap zones,
   hold-to-pause, swipe, keyboard, video/aparat, archive,
   image download, and view/click analytics. No jQuery.
   ============================================================ */
(function () {
  "use strict";

  function ready(fn) {
    if (document.readyState !== "loading") fn();
    else document.addEventListener("DOMContentLoaded", fn);
  }

  function initRoot(root) {
    if (root.getAttribute("data-itd-init") === "1") return;
    root.setAttribute("data-itd-init", "1");

    // Rail thumbnails: skeleton shimmer + fade-in, and reveal the real rail as soon
    // as the STORY thumbnails (not the whole page) are ready. A light CSS gate avoids
    // re-introducing FOUC on reveal, and a safety timeout guarantees it never hangs.
    (function () {
      var revealed = false;
      function reveal() {
        if (revealed) return;
        revealed = true;
        root.classList.remove("itd-sp-booting");
      }

      var cssReady = false, thumbsReady = false;
      function tryReveal() { if (cssReady && thumbsReady) reveal(); }

      var cards = root.querySelectorAll(".itd-sp-card");
      var pending = 0;
      function thumbDone(card) {
        card.classList.remove("is-loading");
        card.classList.add("is-loaded");
        if (--pending <= 0) { thumbsReady = true; tryReveal(); }
      }
      for (var i = 0; i < cards.length; i++) {
        (function (card) {
          var cv = card.querySelector(".itd-sp-cv[data-thumb]");
          if (!cv) return;
          var url = cv.getAttribute("data-thumb");
          if (!url) return;
          pending++;
          card.classList.add("is-loading");
          var done = function () { thumbDone(card); };
          var img = new Image();
          img.onload = done;
          img.onerror = done;
          img.src = url;
          if (img.complete) done();
        })(cards[i]);
      }
      if (pending === 0) thumbsReady = true;

      // CSS gate: wait until the plugin stylesheet is applied (small/local, usually
      // ready before the thumbnails). If we can't find it, assume the head CSS is ready.
      var link = document.getElementById("cc-stories-frontend-css");
      if (!link) {
        cssReady = true;
      } else {
        var loaded = false;
        try { loaded = !!(link.sheet && link.sheet.cssRules); } catch (e) { loaded = !!link.sheet; }
        if (loaded) {
          cssReady = true;
        } else {
          link.addEventListener("load", function () { cssReady = true; tryReveal(); }, { once: true });
          link.addEventListener("error", function () { cssReady = true; tryReveal(); }, { once: true });
        }
      }

      tryReveal();
      setTimeout(reveal, 4000); // safety: never keep it hidden
    })();

    var dataEl = root.querySelector("[data-stories-json]");
    if (!dataEl) return;

    var payload = {};
    try { payload = JSON.parse(dataEl.textContent || "{}"); } catch (e) { return; }

    var stories = payload.stories || [];
    var config = payload.config || {};
    if (!stories.length) return;

    var viewer       = root.querySelector("[data-viewer]");
    var archiveModal = root.querySelector("[data-archive-modal]");
    var rail         = root.querySelector("[data-stories-container]");
    if (!viewer || !rail) return;

    var backdrop   = viewer.querySelector("[data-backdrop-img]");
    var mediaArea  = viewer.querySelector("[data-media-area]");
    var mediaInner = viewer.querySelector("[data-media-inner]");
    var titleEl    = viewer.querySelector("[data-title]");
    var excerptEl  = viewer.querySelector("[data-excerpt]");
    var dateEl     = viewer.querySelector("[data-date]");
    var viewsEl    = viewer.querySelector("[data-views]");
    var likesEl    = viewer.querySelector("[data-likes]");
    var metaWrap   = viewer.querySelector("[data-meta-wrap]");
    var linkEl     = viewer.querySelector("[data-link]");
    var chipEl     = viewer.querySelector("[data-chip]");
    var extraEl    = viewer.querySelector("[data-extra]");
    var stageEl    = viewer.querySelector(".itd-sp-vstage");
    var progressW  = viewer.querySelector("[data-progress-wrap]");
    var timerText  = viewer.querySelector("[data-timer-text]");
    var timerBtn   = viewer.querySelector("[data-toggle-pause]");
    var muteBtn    = viewer.querySelector("[data-mute]");
    var dlBtn      = viewer.querySelector("[data-download]");
    var logoWrap   = viewer.querySelector("[data-logo-wrap]");
    // comments
    var cBtn        = viewer.querySelector("[data-comments-open]");
    var cCountBadge = viewer.querySelector("[data-comment-count]");
    var cSheet      = viewer.querySelector("[data-comments-sheet]");
    var cList       = viewer.querySelector("[data-comments-list]");
    var cHeadCount  = viewer.querySelector("[data-comments-count]");
    var cNameEl     = viewer.querySelector("[data-comment-name]");
    var cInputEl    = viewer.querySelector("[data-comment-input]");
    var cSendEl     = viewer.querySelector("[data-comment-send]");
    var cMsgEl      = viewer.querySelector("[data-comment-msg]");
    var cReplyBar   = viewer.querySelector("[data-reply-bar]");
    var cReplyNameEl= viewer.querySelector("[data-reply-name]");
    var cReplyCancel= viewer.querySelector("[data-reply-cancel]");
    var loadingEl  = viewer.querySelector("[data-loading]");
    var archiveGrid = archiveModal ? archiveModal.querySelector("[data-archive-grid]") : null;
    var submitModal = root.querySelector("[data-submit-modal]");

    // Move overlays to <body> so theme transforms/overflow can't trap them.
    if (viewer.parentNode !== document.body) document.body.appendChild(viewer);
    if (archiveModal && archiveModal.parentNode !== document.body) document.body.appendChild(archiveModal);
    if (submitModal && submitModal.parentNode !== document.body) document.body.appendChild(submitModal);

    var current = 0, raf = null, t0 = 0, elapsed = 0, paused = false, held = false, holdTimer = null, expanded = false;
    var baseDur = parseInt(config.timerSeconds || 7, 10);
    var curDur = baseDur;

    var SVG_MUTE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="M17 9l4 6M21 9l-4 6"/></svg>';
    var SVG_UNMUTE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="M16 8a5 5 0 010 8M19 5a9 9 0 010 14"/></svg>';
    var SVG_VIEW = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>';
    var SVG_HEART = '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 21s-7.5-4.6-10-9.3C.4 8.3 2 5 5.3 5c2 0 3.3 1.1 4.7 2.8C11.4 6.1 12.7 5 14.7 5 18 5 19.6 8.3 22 11.7 19.5 16.4 12 21 12 21z"/></svg>';
    function fmtNum(n) {
      n = Number(n) || 0;
      try { return n.toLocaleString('fa-IR'); } catch (e) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '٬'); }
    }

    // ---- visibility from settings ----
    if (timerBtn && !config.showTimer) timerBtn.style.display = "none";
    if (linkEl && !config.showCta) linkEl.style.display = "none";
    if (metaWrap && !config.showDate && !config.showViews) metaWrap.style.display = "none";
    if (excerptEl && !config.showExcerpt) excerptEl.style.display = "none";
    if (logoWrap && !config.showLogo) logoWrap.style.visibility = "hidden";
    if (dlBtn) dlBtn.hidden = !config.showDownload;

    // ---- analytics ----
    function seenKey(id) { return "itdsv_" + id; }
    function track(event, id) {
      if (!config.analytics || !config.ajaxUrl || !id) return;
      try {
        var fd = new FormData();
        fd.append("action", "storypro_story_track");
        fd.append("nonce", config.nonce || "");
        fd.append("id", id);
        fd.append("event", event);
        if (navigator.sendBeacon) {
          navigator.sendBeacon(config.ajaxUrl, fd);
        } else {
          fetch(config.ajaxUrl, { method: "POST", body: fd, credentials: "same-origin", keepalive: true });
        }
      } catch (e) {}
    }
    function trackViewOnce(id) {
      if (!id) return;
      try {
        if (sessionStorage.getItem(seenKey(id))) return;
        sessionStorage.setItem(seenKey(id), "1");
      } catch (e) {}
      track("view", id);
    }

    // ---- media ----
    function stopMedia() {
      try { var v = mediaInner.querySelector("video"); if (v) v.pause(); } catch (e) {}
      try { var f = mediaInner.querySelector("iframe"); if (f) f.src = "about:blank"; } catch (e) {}
      mediaInner.innerHTML = "";
    }

    function renderMedia(item) {
      stopMedia();
      if (muteBtn) muteBtn.hidden = true;
      mediaInner.classList.remove("is-video");
      mediaInner.classList.remove("is-portrait");

      if (item.type === "aparat" && item.aparat) {
        mediaInner.classList.add("is-video");
        var ifr = document.createElement("iframe");
        ifr.src = item.aparat;
        ifr.className = "itd-sp-main-media";
        ifr.allowFullscreen = true;
        ifr.setAttribute("loading", "lazy");
        ifr.setAttribute("allow", "autoplay; fullscreen");
        mediaInner.appendChild(ifr);
        return;
      }

      if (item.type === "video" && item.video) {
        mediaInner.classList.add("is-video");
        var video = document.createElement("video");
        video.src = item.video;
        video.className = "itd-sp-main-media" + (item.video_fit === "cover" ? "" : " itd-fit-contain");
        video.setAttribute("playsinline", "true");
        video.setAttribute("preload", "auto"); // progressive: buffer + play as bytes arrive
        video.setAttribute("controlsList", "nodownload");
        video.setAttribute("disablePictureInPicture", "true");
        // Poster = story image so the user sees a frame instead of a black box before play.
        var posterSrc = item.image || item.backdrop || item.thumb || "";
        if (posterSrc) { video.setAttribute("poster", posterSrc); }
        video.muted = !!config.videoAutoplay;
        mediaInner.appendChild(video);

        // Centered buffering loader (shows download/buffering state).
        var vloader = document.createElement("div");
        vloader.className = "itd-sp-vloader";
        vloader.innerHTML = '<span class="itd-sp-vloader-ring"></span>';
        mediaInner.appendChild(vloader);
        var hideLoader = function () { vloader.style.display = "none"; };
        var showLoader = function () { vloader.style.display = "flex"; };
        showLoader();
        video.addEventListener("loadstart", showLoader);
        video.addEventListener("waiting", showLoader);
        video.addEventListener("stalled", showLoader);
        video.addEventListener("canplay", hideLoader);
        video.addEventListener("playing", hideLoader);
        video.addEventListener("canplaythrough", hideLoader);
        video.addEventListener("error", hideLoader);

        if (muteBtn) {
          muteBtn.hidden = false;
          muteBtn.innerHTML = video.muted ? SVG_MUTE : SVG_UNMUTE;
        }

        video.addEventListener("loadedmetadata", function () {
          // Vertical videos go full-screen (cover); landscape stays in the framed box.
          if (video.videoWidth && video.videoHeight && video.videoHeight > video.videoWidth) {
            mediaInner.classList.add("is-portrait");
          } else {
            mediaInner.classList.remove("is-portrait");
          }
          if (isFinite(video.duration) && video.duration > 1) {
            curDur = Math.ceil(video.duration);
            elapsed = 0; t0 = performance.now();
          }
        });
        if (config.videoAutoplay && !paused) {
          try { video.currentTime = 0; video.play().catch(function () {}); } catch (e) {}
        }
        return;
      }

      var img = document.createElement("img");
      img.src = item.image || item.thumb || "";
      img.className = "itd-sp-main-media";
      img.loading = "eager";
      img.decoding = "async";
      img.setAttribute("crossorigin", "anonymous");
      mediaInner.appendChild(img);
    }

    // ---- progress ----
    function buildSegs() {
      if (!progressW) return;
      progressW.innerHTML = "";
      stories.forEach(function (_, i) {
        var s = document.createElement("span");
        s.className = "itd-sp-seg" + (i < current ? " is-done" : "");
        var b = document.createElement("b");
        s.appendChild(b);
        progressW.appendChild(s);
      });
    }
    function curSeg() { return progressW ? progressW.querySelectorAll(".itd-sp-seg")[current] : null; }

    function setSlide(index) {
      if (index < 0) index = 0;
      if (index >= stories.length) index = stories.length - 1;
      current = index;
      curDur = baseDur;
      var item = stories[current] || {};

      buildSegs();
      if (backdrop) backdrop.style.backgroundImage = "url('" + (item.backdrop || item.image || item.thumb || "") + "')";
      if (titleEl) titleEl.textContent = item.title || "";
      expanded = false;
      viewer.classList.remove("is-expanded");
      if (excerptEl) excerptEl.textContent = item.excerpt || "";
      if (dateEl) dateEl.textContent = (config.showDate && item.date) ? item.date : "";
      if (viewsEl) {
        var vc = item.display_views || item.views || 0;
        viewsEl.innerHTML = (config.showViews && vc) ? (SVG_VIEW + " " + fmtNum(vc)) : "";
      }
      if (likesEl) {
        likesEl.innerHTML = item.likes ? (SVG_HEART + " " + fmtNum(item.likes)) : "";
      }
      if (cCountBadge) {
        cCountBadge.textContent = item.comments ? fmtNum(item.comments) : "";
      }
      if (cSheet && !cSheet.hidden) { closeComments(); }
      if (chipEl) {
        if (item.sponsored) {
          chipEl.hidden = false;
          chipEl.className = "itd-sp-vchip spn";
          chipEl.textContent = "⚡ " + (config.sponsoredLabel || "رپورتاژ آگهی");
        } else if (item.category) {
          chipEl.hidden = false;
          chipEl.className = "itd-sp-vchip cat";
          chipEl.textContent = item.category;
        } else {
          chipEl.hidden = true;
        }
      }
      if (linkEl) {
        linkEl.href = item.link || "#";
        var cta = item.button_text || (item.sponsored ? (config.sponsoredCta || "") : "") || linkEl.getAttribute("data-default-cta") || "مشاهده کامل خبر";
        linkEl.innerHTML = "";
        linkEl.appendChild(document.createTextNode(cta + " "));
        var arrow = document.createElement("span");
        arrow.textContent = "←";
        linkEl.appendChild(arrow);
      }

      renderMedia(item);

      var card = rail.querySelector('.itd-sp-card[data-story-index="' + current + '"]');
      if (card) card.classList.add("itd-sp-seen");
      trackViewOnce(item.id);
    }

    // ---- timer (rAF flow) ----
    function tick() {
      raf = requestAnimationFrame(function (now) {
        if (!paused) elapsed = (now - t0) / 1000;
        else t0 = now - elapsed * 1000;
        var pct = curDur > 0 ? Math.min(1, elapsed / curDur) : 0;
        var seg = curSeg();
        if (seg) seg.querySelector("b").style.width = (pct * 100) + "%";
        if (timerText) timerText.textContent = String(Math.max(0, Math.ceil(curDur - elapsed)));
        if (pct >= 1) { next(); return; }
        tick();
      });
    }
    function startTimer() {
      stopTimer();
      elapsed = 0; paused = false; t0 = performance.now();
      var seg = curSeg();
      if (seg) seg.classList.add("is-active");
      if (timerText) timerText.textContent = String(curDur);
      if (config.showTimer === false) { /* still advance */ }
      tick();
    }
    function stopTimer() { if (raf) cancelAnimationFrame(raf); raf = null; }

    function setPaused(state) {
      paused = !!state;
      viewer.classList.toggle("is-paused", paused);
      var v = mediaInner.querySelector("video");
      if (v) {
        try { if (paused) v.pause(); else if (config.videoAutoplay) v.play().catch(function () {}); } catch (e) {}
      }
    }

    // ---- site blur ----
    function setSiteBlur(active) {
      var blur = parseInt(getComputedStyle(viewer).getPropertyValue("--itd-sp-site-blur") || "0", 10);
      var on = !!active && blur > 0;
      document.body.classList.toggle("itd-sp-blur-active", on);
      document.documentElement.style.setProperty("--itd-sp-active-blur", on ? blur + "px" : "0px");
    }

    // ---- open / close / nav ----
    function resetStage() {
      if (!stageEl) return;
      stageEl.classList.remove("itd-sp-anim");
      stageEl.style.transform = "";
    }
    function open(i) {
      viewer.classList.remove("is-closing", "is-expanded");
      expanded = false;
      resetStage();
      viewer.classList.add("is-open");
      viewer.setAttribute("aria-hidden", "false");
      document.body.classList.add("itd-sp-story-open");
      setSiteBlur(true);
      setSlide(i);
      startTimer();
    }
    function close() {
      viewer.classList.remove("is-open", "is-closing", "is-expanded");
      expanded = false;
      viewer.setAttribute("aria-hidden", "true");
      if (cSheet) { cSheet.classList.remove("is-open"); cSheet.hidden = true; }
      stopTimer(); stopMedia();
      resetStage();
      document.body.classList.remove("itd-sp-story-open");
      setSiteBlur(false);
    }
    function closeWithAnim() {
      if (!stageEl) { close(); return; }
      stopTimer();
      stageEl.classList.add("itd-sp-anim");
      stageEl.style.transform = "translateY(110%)";
      viewer.classList.add("is-closing");
      setTimeout(close, 280);
    }
    function next() {
      stopTimer();
      var seg = curSeg();
      if (seg) { seg.classList.remove("is-active"); seg.classList.add("is-done"); seg.querySelector("b").style.width = "100%"; }
      if (current < stories.length - 1) { setSlide(current + 1); startTimer(); }
      else close();
    }
    function prev() {
      stopTimer();
      var seg = curSeg();
      if (seg) { seg.classList.remove("is-active"); seg.querySelector("b").style.width = "0%"; }
      if (current > 0) {
        setSlide(current - 1);
        var d = progressW ? progressW.querySelectorAll(".itd-sp-seg")[current] : null;
        if (d) d.classList.remove("is-done");
        startTimer();
      } else startTimer();
    }

    // ---- expand / collapse info (swipe up) ----
    function expandInfo() {
      if (expanded) return;
      expanded = true;
      var item = stories[current] || {};
      if (excerptEl) excerptEl.textContent = item.full_excerpt || item.excerpt || "";
      if (extraEl) {
        extraEl.innerHTML = "";
        var add = function (txt) { if (!txt) return; var s = document.createElement("span"); s.textContent = txt; extraEl.appendChild(s); };
        if (item.date) add("🕐 " + item.date);
        if (item.category) add("🏷 " + item.category);
        if (item.sponsored) add("⚡ " + (config.sponsoredLabel || "رپورتاژ"));
      }
      viewer.classList.add("is-expanded");
      setPaused(true);
    }
    function collapseInfo() {
      if (!expanded) return;
      expanded = false;
      var item = stories[current] || {};
      if (excerptEl) excerptEl.textContent = item.excerpt || "";
      viewer.classList.remove("is-expanded");
      setPaused(false);
    }

    // ---- double-tap like (real like stored in post meta) ----
    var LIKED_KEY = "itdSpLiked";
    function getLiked() { try { return JSON.parse(localStorage.getItem(LIKED_KEY) || "{}"); } catch (e) { return {}; } }
    function setLiked(map) { try { localStorage.setItem(LIKED_KEY, JSON.stringify(map)); } catch (e) {} }
    function heartBurst(x, y) {
      if (!stageEl) return;
      var h = document.createElement("div");
      h.className = "itd-sp-like-pop";
      h.innerHTML = '<span class="itd-sp-like-ring"></span><svg viewBox="0 0 24 24"><defs><radialGradient id="itdHg" cx="32%" cy="26%" r="85%"><stop offset="0" stop-color="#ffd1de"/><stop offset="42%" stop-color="#ff5c86"/><stop offset="100%" stop-color="#e60c52"/></radialGradient></defs><path fill="url(#itdHg)" d="M12 21.3l-1.55-1.42C5.4 15.3 2 12.2 2 8.5 2 5.5 4.4 3.2 7.4 3.2c1.7 0 3.3.8 4.6 2.1 1.3-1.3 2.9-2.1 4.6-2.1 3 0 5.4 2.3 5.4 5.3 0 3.7-3.4 6.8-8.45 11.4L12 21.3z"/></svg>';
      var rect = stageEl.getBoundingClientRect();
      h.style.left = (x - rect.left) + "px";
      h.style.top = (y - rect.top) + "px";
      stageEl.appendChild(h);
      setTimeout(function () { if (h && h.parentNode) h.parentNode.removeChild(h); }, 950);
    }
    function likeStory(x, y) {
      heartBurst(x, y);
      var item = stories[current] || {};
      if (!item.id) return;
      var liked = getLiked();
      if (liked[item.id]) return; // already liked from this browser → just animate
      liked[item.id] = 1; setLiked(liked);
      item.likes = (item.likes || 0) + 1;
      if (likesEl) { likesEl.innerHTML = SVG_HEART + " " + fmtNum(item.likes); }
      if (config.ajaxUrl) {
        var lf = new FormData();
        lf.append("action", "storypro_story_like");
        lf.append("nonce", config.nonce || "");
        lf.append("id", item.id);
        fetch(config.ajaxUrl, { method: "POST", body: lf, credentials: "same-origin" }).catch(function () {});
      }
    }

    // ---- comments (Instagram-style bottom sheet) ----
    function cEsc(s) { var d = document.createElement("div"); d.textContent = String(s == null ? "" : s); return d.innerHTML; }
    function cColor(name) {
      var h = 0, s = String(name || "?");
      for (var i = 0; i < s.length; i++) { h = (h * 31 + s.charCodeAt(i)) >>> 0; }
      return "hsl(" + (h % 360) + ",58%,52%)";
    }
    var CLIKE_KEY = "itdSpCLiked";
    function getCLiked() { try { return JSON.parse(localStorage.getItem(CLIKE_KEY) || "{}"); } catch (e) { return {}; } }
    function setCLiked(m) { try { localStorage.setItem(CLIKE_KEY, JSON.stringify(m)); } catch (e) {} }
    var C_HEART = '<svg viewBox="0 0 24 24"><path d="M12 21s-7.5-4.6-10-9.3C.6 8.4 2.3 5 5.6 5c2 0 3.4 1.1 4.4 2.6C11 6.1 12.4 5 14.4 5c3.3 0 5 3.4 3.6 6.7C19.5 16.4 12 21 12 21z"/></svg>';

    function cRow(c, isReply) {
      var liked = getCLiked();
      var initial = (String(c.author || "?").trim().charAt(0)) || "؟";
      var isL = liked[c.id] ? " is-liked" : "";
      var likeCount = c.likes ? fmtNum(c.likes) : "";
      var replyTarget = (isReply && c.parent) ? c.parent : c.id;
      return '<div class="itd-sp-comment' + (isReply ? ' is-reply' : '') + '" data-cid="' + c.id + '">'
        + '<span class="itd-sp-cavatar" style="background:' + cColor(c.author) + '">' + cEsc(initial) + '</span>'
        + '<div class="itd-sp-cbody">'
        +   '<div class="itd-sp-cmeta"><b>' + cEsc(c.author) + '</b><time>' + cEsc(c.ago) + '</time></div>'
        +   '<div class="itd-sp-ctext">' + cEsc(c.text) + '</div>'
        +   '<div class="itd-sp-cactions"><button type="button" class="itd-sp-creply" data-reply="' + replyTarget + '" data-reply-name="' + cEsc(c.author) + '">پاسخ</button></div>'
        + '</div>'
        + '<button type="button" class="itd-sp-clike' + isL + '" data-clike="' + c.id + '" data-likes="' + (c.likes || 0) + '" aria-label="پسندیدن">' + C_HEART + '<i>' + likeCount + '</i></button>'
        + '</div>';
    }
    function cThread(c) {
      var html = cRow(c, false);
      if (c.replies && c.replies.length) {
        var reps = "";
        for (var i = 0; i < c.replies.length; i++) { reps += cRow(c.replies[i], true); }
        html += '<div class="itd-sp-cthread-replies" data-thread="' + c.id + '">'
          + '<button type="button" class="itd-sp-creplies-toggle" data-replies-toggle="' + c.id + '" data-rcount="' + c.replies.length + '"><span class="itd-sp-rline"></span><span class="itd-sp-rtxt">مشاهده ' + fmtNum(c.replies.length) + ' پاسخ</span></button>'
          + '<div class="itd-sp-creplies" data-replies="' + c.id + '" hidden>' + reps + '</div>'
          + '</div>';
      }
      return html;
    }
    function renderComments(list) {
      if (!cList) return;
      if (!list || !list.length) {
        cList.innerHTML = '<div class="itd-sp-cempty">هنوز نظری ثبت نشده؛ اولین نفر باش!</div>';
        return;
      }
      var html = "";
      for (var i = 0; i < list.length; i++) { html += cThread(list[i]); }
      cList.innerHTML = html;
    }
    function setCommentCount(n) {
      n = parseInt(n, 10) || 0;
      if (cHeadCount) cHeadCount.textContent = n ? ("(" + fmtNum(n) + ")") : "";
      if (cCountBadge) cCountBadge.textContent = n ? fmtNum(n) : "";
      var item = stories[current]; if (item) item.comments = n;
    }
    function cShowMsg(text, ok) {
      if (!cMsgEl) return;
      cMsgEl.hidden = false;
      cMsgEl.className = "itd-sp-cmsg " + (ok ? "ok" : "err");
      cMsgEl.textContent = text;
      setTimeout(function () { if (cMsgEl) cMsgEl.hidden = true; }, 2600);
    }
    function likeComment(cid, btn) {
      var liked = getCLiked();
      if (liked[cid]) return;
      liked[cid] = 1; setCLiked(liked);
      btn.classList.add("is-liked");
      var n = (parseInt(btn.getAttribute("data-likes") || "0", 10) || 0) + 1;
      btn.setAttribute("data-likes", n);
      var ic = btn.querySelector("i"); if (ic) ic.textContent = fmtNum(n);
      var f = new FormData();
      f.append("action", "storypro_story_comment_like");
      f.append("nonce", config.nonce || "");
      f.append("comment_id", cid);
      fetch(config.ajaxUrl, { method: "POST", body: f, credentials: "same-origin" }).catch(function () {});
    }
    var replyTo = null;
    function setReply(topId, name) {
      replyTo = { id: topId, name: name };
      if (cReplyBar) cReplyBar.hidden = false;
      if (cReplyNameEl) cReplyNameEl.textContent = name;
      if (cInputEl) { cInputEl.placeholder = "پاسخ به " + name + "…"; cInputEl.focus(); }
    }
    function clearReply() {
      replyTo = null;
      if (cReplyBar) cReplyBar.hidden = true;
      if (cInputEl) cInputEl.placeholder = "نظرت را بنویس…";
    }
    var cLoading = false;
    function openComments() {
      if (!cSheet) return;
      var item = stories[current] || {};
      if (!item.id) return;
      clearReply();
      cSheet.hidden = false;
      requestAnimationFrame(function () { cSheet.classList.add("is-open"); });
      setPaused(true);
      if (!config.isLoggedIn && !config.commentsGuest) {
        if (cInputEl) { cInputEl.disabled = true; cInputEl.placeholder = "برای ثبت نظر وارد شوید"; }
        if (cSendEl) { cSendEl.disabled = true; }
      }
      if (cList) { cList.innerHTML = '<div class="itd-sp-cempty">در حال بارگذاری…</div>'; }
      var f = new FormData();
      f.append("action", "storypro_story_comments");
      f.append("nonce", config.nonce || "");
      f.append("id", item.id);
      fetch(config.ajaxUrl, { method: "POST", body: f, credentials: "same-origin" })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.success && res.data) { renderComments(res.data.comments); setCommentCount(res.data.count); }
          else { renderComments([]); }
        }).catch(function () { renderComments([]); });
    }
    function closeComments() {
      if (!cSheet) return;
      cSheet.classList.remove("is-open");
      clearReply();
      setPaused(false);
      setTimeout(function () { if (cSheet && !cSheet.classList.contains("is-open")) cSheet.hidden = true; }, 280);
    }
    function insertReplyRow(c) {
      var thread = cList.querySelector('.itd-sp-cthread-replies[data-thread="' + c.parent + '"]');
      if (thread) {
        var box = thread.querySelector('[data-replies="' + c.parent + '"]');
        if (box) { box.hidden = false; box.insertAdjacentHTML("beforeend", cRow(c, true)); }
        var tog = thread.querySelector('[data-replies-toggle]');
        if (tog) {
          var n = (parseInt(tog.getAttribute("data-rcount") || "0", 10) || 0) + 1;
          tog.setAttribute("data-rcount", n);
          var tx = tog.querySelector(".itd-sp-rtxt"); if (tx) tx.textContent = "پنهان کردن پاسخ‌ها";
        }
        return;
      }
      var top = cList.querySelector('.itd-sp-comment[data-cid="' + c.parent + '"]');
      if (top) {
        var div = document.createElement("div");
        div.className = "itd-sp-cthread-replies";
        div.setAttribute("data-thread", c.parent);
        div.innerHTML = '<button type="button" class="itd-sp-creplies-toggle" data-replies-toggle="' + c.parent + '" data-rcount="1"><span class="itd-sp-rline"></span><span class="itd-sp-rtxt">پنهان کردن پاسخ‌ها</span></button>'
          + '<div class="itd-sp-creplies" data-replies="' + c.parent + '">' + cRow(c, true) + '</div>';
        top.insertAdjacentElement("afterend", div);
      }
    }
    function postComment() {
      if (cLoading) return;
      var item = stories[current] || {};
      if (!item.id) return;
      var text = cInputEl ? cInputEl.value.trim() : "";
      if (!text) { if (cInputEl) cInputEl.focus(); return; }
      var parent = replyTo ? replyTo.id : 0;
      cLoading = true; if (cSendEl) cSendEl.disabled = true;
      var f = new FormData();
      f.append("action", "storypro_story_comment");
      f.append("nonce", config.nonce || "");
      f.append("id", item.id);
      f.append("text", text);
      f.append("parent", parent);
      if (cNameEl) f.append("name", cNameEl.value.trim());
      fetch(config.ajaxUrl, { method: "POST", body: f, credentials: "same-origin" })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          cLoading = false; if (cSendEl) cSendEl.disabled = false;
          if (res && res.success && res.data && res.data.comment) {
            var c = res.data.comment;
            if (parent && c.parent) {
              insertReplyRow(c);
            } else {
              var empty = cList.querySelector(".itd-sp-cempty"); if (empty) cList.innerHTML = "";
              cList.insertAdjacentHTML("afterbegin", cThread(c));
            }
            setCommentCount(res.data.count);
            if (cInputEl) { cInputEl.value = ""; cInputEl.style.height = "auto"; }
            clearReply();
          } else {
            cShowMsg((res && res.data && res.data.message) || "ثبت نظر انجام نشد.", false);
          }
        }).catch(function () { cLoading = false; if (cSendEl) cSendEl.disabled = false; cShowMsg("خطای ارتباط؛ دوباره تلاش کنید.", false); });
    }
    if (cBtn) { cBtn.addEventListener("click", function (e) { e.preventDefault(); e.stopPropagation(); openComments(); }); }
    if (cSendEl) { cSendEl.addEventListener("click", function (e) { e.preventDefault(); postComment(); }); }
    if (cInputEl) {
      cInputEl.addEventListener("keydown", function (e) { if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); postComment(); } });
      cInputEl.addEventListener("input", function () { cInputEl.style.height = "auto"; cInputEl.style.height = Math.min(cInputEl.scrollHeight, 96) + "px"; });
    }
    if (cReplyCancel) { cReplyCancel.addEventListener("click", function (e) { e.preventDefault(); clearReply(); }); }
    if (cList) {
      cList.addEventListener("click", function (e) {
        var likeBtn = e.target.closest("[data-clike]");
        if (likeBtn) { e.preventDefault(); likeComment(likeBtn.getAttribute("data-clike"), likeBtn); return; }
        var replyBtn = e.target.closest("[data-reply]");
        if (replyBtn) { e.preventDefault(); setReply(replyBtn.getAttribute("data-reply"), replyBtn.getAttribute("data-reply-name")); return; }
        var tog = e.target.closest("[data-replies-toggle]");
        if (tog) {
          e.preventDefault();
          var id = tog.getAttribute("data-replies-toggle");
          var box = cList.querySelector('[data-replies="' + id + '"]');
          var tx = tog.querySelector(".itd-sp-rtxt");
          if (box) {
            if (box.hidden) { box.hidden = false; if (tx) tx.textContent = "پنهان کردن پاسخ‌ها"; }
            else { box.hidden = true; if (tx) tx.textContent = "مشاهده " + fmtNum(parseInt(tog.getAttribute("data-rcount") || "0", 10) || 0) + " پاسخ"; }
          }
          return;
        }
      });
    }
    var cCloseEls = viewer.querySelectorAll("[data-comments-close]");
    for (var ci = 0; ci < cCloseEls.length; ci++) {
      cCloseEls[ci].addEventListener("click", function (e) { e.preventDefault(); closeComments(); });
    }

    // ---- unified pointer gesture recognizer (on the stage) ----
    // tap by region (RTL: right 30% = prev, else next), horizontal swipe = prev/next,
    // swipe down = close (live drag + soft anim), swipe up = expand info, hold = pause.
    if (stageEl) {
      var gx = 0, gy = 0, gAxis = null, gMoved = false, gDown = false, gId = null;
      var lastTap = 0, tapTimer = null;
      stageEl.addEventListener("pointerdown", function (e) {
        if (e.target.closest("a,button")) return; // let links/buttons handle themselves
        gx = e.clientX; gy = e.clientY; gAxis = null; gMoved = false; gDown = true; gId = e.pointerId;
        held = false;
        try { stageEl.setPointerCapture(e.pointerId); } catch (err) {}
        if (stageEl) stageEl.classList.remove("itd-sp-anim");
        holdTimer = setTimeout(function () { if (!gMoved) { held = true; setPaused(true); } }, 220);
      });
      stageEl.addEventListener("pointermove", function (e) {
        if (!gDown) return;
        var dx = e.clientX - gx, dy = e.clientY - gy;
        if (!gAxis && (Math.abs(dx) > 8 || Math.abs(dy) > 8)) {
          gAxis = Math.abs(dx) > Math.abs(dy) ? "x" : "y";
          gMoved = true;
          clearTimeout(holdTimer);
          if (held) { setPaused(false); held = false; }
        }
        if (gAxis === "y" && dy > 0) {
          stageEl.style.transform = "translateY(" + dy + "px)";
          var k = Math.max(0, 1 - dy / 600);
          var bg = viewer.querySelector(".itd-sp-vbg");
          if (bg) bg.style.opacity = String(k);
        }
      });
      var endGesture = function (e) {
        if (!gDown) return;
        gDown = false;
        clearTimeout(holdTimer);
        try { stageEl.releasePointerCapture(gId); } catch (err) {}
        var bg = viewer.querySelector(".itd-sp-vbg");
        if (bg) bg.style.opacity = "";
        var dx = e.clientX - gx, dy = e.clientY - gy;

        if (held) { setPaused(false); held = false; return; }

        if (gAxis === "y") {
          if (dy > 90) { closeWithAnim(); return; }
          if (dy < -70) { stageEl.classList.add("itd-sp-anim"); stageEl.style.transform = ""; expandInfo(); return; }
          stageEl.classList.add("itd-sp-anim"); stageEl.style.transform = ""; // snap back
          return;
        }
        if (gAxis === "x") {
          if (dx > 50) prev(); else if (dx < -50) next();
          return;
        }
        // pure tap
        if (expanded) { collapseInfo(); return; }
        var nowTap = Date.now();
        if (nowTap - lastTap < 300) {
          // double tap → like
          if (tapTimer) { clearTimeout(tapTimer); tapTimer = null; }
          lastTap = 0;
          likeStory(e.clientX, e.clientY);
          return;
        }
        lastTap = nowTap;
        var rectT = stageEl.getBoundingClientRect();
        var relT = (e.clientX - rectT.left) / rectT.width; // 0 = left ... 1 = right
        var goPrev = relT > 0.7; // RTL: right side = previous
        tapTimer = setTimeout(function () {
          tapTimer = null;
          if (goPrev) { prev(); } else { next(); }
        }, 280);
      };
      stageEl.addEventListener("pointerup", endGesture);
      stageEl.addEventListener("pointercancel", function () { gDown = false; clearTimeout(holdTimer); if (held) { setPaused(false); held = false; } resetStage(); });
    }

    // ---- buttons ----
    function on(sel, ev, fn) { var el = viewer.querySelector(sel); if (el) el.addEventListener(ev, fn); }
    on("[data-close]", "click", close);
    on("[data-prev]", "click", prev);
    on("[data-next]", "click", next);
    on("[data-toggle-pause]", "click", function () { setPaused(!paused); });
    if (muteBtn) muteBtn.addEventListener("click", function () {
      var v = mediaInner.querySelector("video");
      if (!v) return;
      v.muted = !v.muted;
      muteBtn.innerHTML = v.muted ? SVG_MUTE : SVG_UNMUTE;
    });
    if (dlBtn && config.showDownload) dlBtn.addEventListener("click", capture);
    if (linkEl) linkEl.addEventListener("click", function () {
      var item = stories[current] || {};
      track("click", item.id);
    });

    // ---- keyboard ----
    if (config.enableKeyboard) {
      document.addEventListener("keydown", function (e) {
        if (!viewer.classList.contains("is-open")) return;
        // Let typing work: never hijack keys inside inputs/textareas or when comments are open.
        var t = e.target;
        if (t && t.matches && t.matches("input, textarea, select, [contenteditable], [contenteditable] *")) return;
        if (cSheet && !cSheet.hidden) return;
        if (e.key === "Escape") close();
        else if (e.key === "ArrowRight") prev();
        else if (e.key === "ArrowLeft") next();
        else if (e.key === " ") { e.preventDefault(); setPaused(!paused); }
      });
    }

    // ---- rail interactions ----
    rail.addEventListener("click", function (e) {
      var card = e.target.closest(".itd-sp-card");
      if (!card) return;
      if (card.getAttribute("data-open-archive") === "1") { openArchive(); return; }
      if (card.getAttribute("data-open-submit") === "1") { openSubmit(); return; }
      var idx = card.getAttribute("data-story-index");
      if (idx !== null) open(parseInt(idx, 10));
    });

    // ---- scroll arrows ----
    root.querySelectorAll("[data-scroll]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var dir = btn.getAttribute("data-scroll");
        rail.scrollBy({ left: dir === "left" ? -330 : 330, behavior: "smooth" });
      });
    });

    function fixRail() {
      var over = rail.scrollWidth > rail.clientWidth + 8;
      rail.classList.toggle("itd-sp-rail-overflowing", over);
      if (over) { try { rail.scrollLeft = 0; } catch (e) {} }
    }
    setTimeout(fixRail, 120);
    setTimeout(fixRail, 450);
    window.addEventListener("resize", fixRail);

    // ---- archive ----
    var railShape = root.getAttribute("data-story-shape") || "circle";
    function openArchive() {
      if (!archiveModal || !archiveGrid) return;
      if (archiveGrid.childElementCount === 0) {
        var frag = document.createDocumentFragment();
        stories.forEach(function (item, i) {
          var b = document.createElement("button");
          b.type = "button";
          b.className = "itd-sp-acard";
          b.setAttribute("data-archive-index", String(i));
          var badge = "";
          if (item.sponsored) badge = '<span class="b spn">رپورتاژ</span>';
          else if (item.type === "aparat") badge = '<span class="b">آپارات</span>';
          else if (item.type === "video") badge = '<span class="b">ویدیو</span>';
          var thumb = item.thumb || item.image || "";
          var meta = (config.showViews && item.display_views ? "👁 " + fmtNum(item.display_views) + " · " : "") + (item.date || "");
          var visual = (railShape === "circle")
            ? '<span class="itd-sp-acard-circle" style="background-image:url(\'' + thumb + '\')"><span class="ring"></span>' + badge + '</span>'
            : '<span class="itd-sp-acard-img" style="background-image:url(\'' + thumb + '\')"><span class="sh"></span>' + badge + '</span>';
          b.innerHTML = visual + '<h4>' + (item.title || "") + '</h4>' + '<span>' + meta + '</span>';
          frag.appendChild(b);
        });
        archiveGrid.appendChild(frag);
        archiveGrid.addEventListener("click", function (e) {
          var it = e.target.closest("[data-archive-index]");
          if (!it) return;
          closeArchive();
          open(parseInt(it.getAttribute("data-archive-index"), 10));
        });
      }
      archiveModal.classList.add("is-open");
      archiveModal.setAttribute("aria-hidden", "false");
      document.body.classList.add("itd-sp-story-open");
      setSiteBlur(true);
    }
    function closeArchive() {
      if (!archiveModal) return;
      archiveModal.classList.remove("is-open");
      archiveModal.setAttribute("aria-hidden", "true");
      if (!viewer.classList.contains("is-open")) {
        document.body.classList.remove("itd-sp-story-open");
        setSiteBlur(false);
      }
    }
    if (archiveModal) {
      var ac = archiveModal.querySelector("[data-close-archive]");
      if (ac) ac.addEventListener("click", closeArchive);
    }

    // ---- submit modal (in-rail "add story") ----
    function openSubmit() {
      if (!submitModal) return;
      submitModal.classList.add("is-open");
      submitModal.setAttribute("aria-hidden", "false");
      document.body.classList.add("itd-sp-story-open");
      // no site-blur here: the modal has its own backdrop blur, and a body filter
      // can interfere with site loaders / fixed overlays.
    }
    function closeSubmit() {
      if (!submitModal) return;
      submitModal.classList.remove("is-open");
      submitModal.setAttribute("aria-hidden", "true");
      if (!viewer.classList.contains("is-open") && !(archiveModal && archiveModal.classList.contains("is-open"))) {
        document.body.classList.remove("itd-sp-story-open");
      }
    }
    if (submitModal) {
      var sc = submitModal.querySelector("[data-close-submit]");
      if (sc) sc.addEventListener("click", closeSubmit);
      submitModal.addEventListener("click", function (e) { if (e.target === submitModal) closeSubmit(); });

      var sform = submitModal.querySelector("[data-submit-form]");
      var smsg  = submitModal.querySelector("[data-submit-msg]");
      var sbtn  = submitModal.querySelector("[data-submit-btn]");

      function showMsg(text, ok) {
        if (!smsg) return;
        smsg.hidden = false;
        smsg.className = "itd-sp-submit-msg " + (ok ? "success" : "error");
        smsg.innerHTML = '<span class="itd-sp-msg-ic">' + (ok ? "✓" : "!") + '</span><span class="itd-sp-msg-tx"></span>';
        var tx = smsg.querySelector(".itd-sp-msg-tx");
        if (tx) { tx.textContent = text; }
        try { smsg.scrollIntoView({ block: "nearest", behavior: "smooth" }); } catch (e) {}
      }

      if (sform) {
        // Dynamic price (express upgrade + discount coupon).
        var payBtn = submitModal.querySelector("[data-pay-btn]");
        var priceDisplay = submitModal.querySelector("[data-price-display]");
        var expressToggle = submitModal.querySelector("[data-express-toggle]");
        var couponInput = submitModal.querySelector("[data-coupon-input]");
        var couponApply = submitModal.querySelector("[data-coupon-apply]");
        var couponMsg = submitModal.querySelector("[data-coupon-msg]");
        var basePrice = parseInt(sform.getAttribute("data-base-price") || "0", 10);
        var expressFee = parseInt(sform.getAttribute("data-express-fee") || "0", 10);
        var appliedCoupon = null;

        function selectedDuration() {
          var r = submitModal.querySelector("[data-duration]:checked");
          return r ? (parseInt(r.value, 10) || 24) : 24;
        }
        function computeTotal() {
          var days = Math.max(1, Math.round(selectedDuration() / 24));
          return basePrice * days + ((expressToggle && expressToggle.checked) ? expressFee : 0);
        }
        function computeDiscount(total) {
          if (!appliedCoupon) return 0;
          if (appliedCoupon.type === "percent") return Math.floor(total * appliedCoupon.value / 100);
          return Math.min(appliedCoupon.value, total);
        }
        function updatePrice() {
          if (!payBtn && !priceDisplay) return;
          var total = computeTotal();
          var discount = computeDiscount(total);
          var finalAmount = Math.max(0, total - discount);
          var txt = fmtNum(finalAmount) + " تومان";
          if (priceDisplay) {
            if (discount > 0) {
              priceDisplay.innerHTML = '<span style="text-decoration:line-through;opacity:.55;font-weight:600">' + fmtNum(total) + '</span> ' + txt;
            } else {
              priceDisplay.textContent = txt;
            }
          }
          if (payBtn) {
            payBtn.textContent = (finalAmount < 1000) ? "ثبت رایگان استوری" : ("ادامه و پرداخت (" + txt + ")");
            payBtn.dataset.label = payBtn.textContent;
          }
        }
        function showCouponMsg(text, ok) {
          if (!couponMsg) return;
          couponMsg.hidden = false;
          couponMsg.className = "itd-sp-coupon-msg " + (ok ? "ok" : "err");
          couponMsg.textContent = text;
        }
        if (couponApply && couponInput) {
          couponApply.addEventListener("click", function () {
            var code = (couponInput.value || "").trim();
            if (!code) { showCouponMsg("کد تخفیف را وارد کنید.", false); return; }
            if (!config.ajaxUrl) return;
            couponApply.disabled = true;
            var ol = couponApply.textContent; couponApply.textContent = "...";
            var cf = new FormData();
            cf.append("action", "storypro_story_coupon");
            cf.append("nonce", config.submitNonce || "");
            cf.append("code", code);
            cf.append("express", (expressToggle && expressToggle.checked) ? "1" : "0");
            fetch(config.ajaxUrl, { method: "POST", body: cf, credentials: "same-origin" })
              .then(function (r) { return r.json(); })
              .then(function (res) {
                if (res && res.success && res.data) {
                  appliedCoupon = { code: res.data.code, type: res.data.type, value: res.data.value };
                  couponInput.value = res.data.code;
                  showCouponMsg(res.data.message || "کد تخفیف اعمال شد.", true);
                } else {
                  appliedCoupon = null;
                  showCouponMsg((res && res.data && res.data.message) || "کد تخفیف نامعتبر است.", false);
                }
                updatePrice();
              })
              .catch(function () { showCouponMsg("خطا در بررسی کد تخفیف.", false); })
              .finally(function () { couponApply.disabled = false; couponApply.textContent = ol; });
          });
          couponInput.addEventListener("input", function () {
            if (appliedCoupon && couponInput.value.trim().toUpperCase() !== appliedCoupon.code.toUpperCase()) {
              appliedCoupon = null;
              if (couponMsg) couponMsg.hidden = true;
              updatePrice();
            }
          });
        }
        if (expressToggle) { expressToggle.addEventListener("change", updatePrice); }
        var durRadios = submitModal.querySelectorAll("[data-duration]");
        for (var di = 0; di < durRadios.length; di++) {
          durRadios[di].addEventListener("change", updatePrice);
        }
        updatePrice();

        // ---- Upload progress UI ----
        var uploadBar = null;
        function fmtBytes(b) {
          if (b < 1024) return fmtNum(b) + " بایت";
          if (b < 1048576) return fmtNum(Math.round(b / 1024)) + " کیلوبایت";
          return fmtNum(Number((b / 1048576).toFixed(1))) + " مگابایت";
        }
        function ensureBar() {
          if (uploadBar) return uploadBar;
          uploadBar = document.createElement("div");
          uploadBar.className = "itd-sp-uploadbar";
          uploadBar.hidden = true;
          uploadBar.innerHTML =
            '<div class="itd-sp-uploadbar-head"><span data-up-label>در حال آماده‌سازی…</span><span data-up-pct>۰٪</span></div>' +
            '<div class="itd-sp-uploadbar-track"><div class="itd-sp-uploadbar-fill" data-up-fill></div></div>';
          var actions = sform.querySelector(".itd-sp-submit-actions");
          if (actions) { sform.insertBefore(uploadBar, actions); } else { sform.appendChild(uploadBar); }
          return uploadBar;
        }
        function setProgress(pct, loaded, total) {
          var bar = ensureBar();
          bar.hidden = false;
          var fill = bar.querySelector("[data-up-fill]");
          var pctEl = bar.querySelector("[data-up-pct]");
          var lblEl = bar.querySelector("[data-up-label]");
          if (fill) fill.style.width = pct + "%";
          if (pctEl) pctEl.textContent = fmtNum(pct) + "٪";
          if (lblEl && loaded != null && total != null) {
            lblEl.textContent = "آپلود: " + fmtBytes(loaded) + " از " + fmtBytes(total);
          }
        }
        function setProgressLabel(text) {
          var bar = ensureBar();
          bar.hidden = false;
          var lblEl = bar.querySelector("[data-up-label]");
          if (lblEl) lblEl.textContent = text;
        }
        function hideProgress() { if (uploadBar) uploadBar.hidden = true; }
        function restoreBtn() {
          if (sbtn) { sbtn.disabled = false; if (sbtn.dataset.label) sbtn.textContent = sbtn.dataset.label; }
        }
        function resetAfterSuccess() {
          sform.reset();
          appliedCoupon = null;
          if (couponMsg) couponMsg.hidden = true;
          updatePrice();
        }

        sform.addEventListener("submit", function (e) {
          e.preventDefault();
          if (!config.ajaxUrl) return;
          var fd = new FormData(sform);
          fd.append("action", "storypro_story_submit");
          fd.append("nonce", config.submitNonce || "");

          if (smsg) { smsg.hidden = true; }
          if (sbtn) { sbtn.disabled = true; sbtn.dataset.label = sbtn.textContent; sbtn.textContent = "در حال ارسال…"; }
          setProgress(0);
          setProgressLabel("شروع آپلود…");

          var xhr = new XMLHttpRequest();
          xhr.open("POST", config.ajaxUrl, true);
          xhr.withCredentials = true;

          xhr.upload.onprogress = function (ev) {
            if (ev.lengthComputable) {
              var pct = Math.round((ev.loaded / ev.total) * 100);
              if (pct >= 100) {
                setProgress(100);
                setProgressLabel("در حال پردازش روی سرور…");
              } else {
                setProgress(pct, ev.loaded, ev.total);
              }
            }
          };
          xhr.upload.onload = function () {
            setProgress(100);
            setProgressLabel("در حال پردازش روی سرور…");
          };
          xhr.onerror = function () {
            hideProgress();
            showMsg("خطا در ارتباط با سرور. اتصال اینترنت را بررسی و دوباره تلاش کنید.", false);
            restoreBtn();
          };
          xhr.ontimeout = function () {
            hideProgress();
            showMsg("ارسال بیش از حد طول کشید. اینترنت را بررسی و دوباره تلاش کنید.", false);
            restoreBtn();
          };
          xhr.onload = function () {
            var res = null;
            try { res = JSON.parse(xhr.responseText); } catch (_) { res = null; }

            if (xhr.status >= 200 && xhr.status < 300 && res && res.success) {
              if (res.data && res.data.redirect) {
                setProgress(100);
                setProgressLabel("در حال انتقال به درگاه پرداخت…");
                showMsg(res.data.message || "در حال انتقال به درگاه پرداخت…", true);
                window.location.href = res.data.redirect;
                return;
              }
              hideProgress();
              var m;
              if (res.data && res.data.published) {
                m = "استوری شما با موفقیت ثبت و منتشر شد. سپاس!";
              } else {
                m = (res.data && res.data.message) || "استوری شما با موفقیت ارسال شد و پس از تأیید نمایش داده می‌شود.";
              }
              showMsg(m, true);
              restoreBtn();
              resetAfterSuccess();
              setTimeout(closeSubmit, config.submitSuccessKeep || 3600);
            } else {
              hideProgress();
              var err = (res && res.data && res.data.message) || "ارسال استوری ناموفق بود. لطفاً دوباره تلاش کنید.";
              showMsg(err, false);
              restoreBtn();
            }
          };

          xhr.send(fd);
        });
      }
    }

    // ---- download (html2canvas) ----
    function loadH2C() {
      return new Promise(function (resolve, reject) {
        if (window.html2canvas) return resolve(true);
        var list = config.html2Candidates || [], i = 0;
        (function tryNext() {
          if (i >= list.length) return reject(new Error("no html2canvas"));
          var src = list[i++];
          if (!src) return tryNext();
          var s = document.createElement("script");
          s.src = src; s.defer = true;
          s.onload = function () { window.html2canvas ? resolve(true) : tryNext(); };
          s.onerror = tryNext;
          document.head.appendChild(s);
        })();
      });
    }
    function capture() {
      var item = stories[current] || {};
      var wasPaused = paused;
      setPaused(true);
      if (loadingEl) loadingEl.classList.add("is-active");
      var noCaps = viewer.querySelectorAll(".no-capture");
      noCaps.forEach(function (el) { el.style.opacity = "0"; });
      var original = mediaInner.innerHTML;
      if (item.type !== "image") {
        mediaInner.innerHTML = "";
        var img = document.createElement("img");
        img.src = item.image || item.thumb || "";
        img.className = "itd-sp-main-media";
        mediaInner.appendChild(img);
      }
      var theme = viewer.getAttribute("data-theme");
      var bg = theme === "glass-light" ? "#0c1020" : (theme === "glass-red" ? "#1b0810" : "#04070f");
      loadH2C().then(function () {
        return window.html2canvas(viewer, {
          useCORS: true, scale: 2, backgroundColor: bg,
          ignoreElements: function (el) {
            return el.classList && (el.classList.contains("no-capture") || el.getAttribute("data-loading") === "1");
          }
        });
      }).then(function (canvas) {
        var a = document.createElement("a");
        a.download = "storypro-story-" + (current + 1) + ".png";
        a.href = canvas.toDataURL("image/png");
        a.click();
      }).catch(function () {
        alert("برای دانلود، فایل html2canvas باید روی هاست شما موجود باشد.");
      }).finally(function () {
        if (loadingEl) loadingEl.classList.remove("is-active");
        noCaps.forEach(function (el) { el.style.opacity = "1"; });
        mediaInner.innerHTML = original;
        setSlide(current);
        setPaused(wasPaused);
      });
    }
  }

  ready(function () {
    document.querySelectorAll(".storypro-stories-pro").forEach(initRoot);
  });
})();
