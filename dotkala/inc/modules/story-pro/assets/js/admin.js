/* ============================================================
   StoryPro Stories Pro — admin.js (v4.0.0)
   Color picker, shortcode copy, media uploader, analytics chart.
   ============================================================ */
(function ($) {
  "use strict";

  $(function () {
    // 1) Color pickers
    if ($.fn.wpColorPicker) {
      $(".storypro-color").wpColorPicker();
    }

    // 1b) Coupons repeater (add / remove rows)
    $(document).on("click", "[data-add-coupon]", function (e) {
      e.preventDefault();
      var $field = $(this).closest(".storypro-sp-field");
      var $box = $field.find("[data-coupons]");
      var nextIndex = parseInt($box.attr("data-next-index") || "0", 10);
      var tpl = $field.find("[data-coupon-template]").html() || "";
      $box.append(tpl.replace(/__INDEX__/g, String(nextIndex)));
      $box.attr("data-next-index", nextIndex + 1);
    });
    $(document).on("click", "[data-del-coupon]", function (e) {
      e.preventDefault();
      $(this).closest("[data-coupon-row]").remove();
    });

    // 2) Copy-to-clipboard buttons
    $(document).on("click", "[data-cc-copy]", function (e) {
      e.preventDefault();
      var $btn = $(this);
      var text = $btn.attr("data-cc-copy") || "";
      if (!text) return;
      var done = function () {
        var $label = $btn.find("span").last();
        var original = $label.length ? $label.text() : $btn.text();
        $btn.addClass("is-copied");
        if ($label.length) $label.text((window.storyproAdmin && storyproAdmin.i18n && storyproAdmin.i18n.copied) || "کپی شد");
        setTimeout(function () {
          $btn.removeClass("is-copied");
          if ($label.length) $label.text(original);
        }, 1500);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, function () { window.prompt("Copy:", text); });
      } else {
        window.prompt("Copy:", text);
      }
    });

    // 3) Story media uploader (source post / product / story meta box)
    $(document).on("click", ".cc-story-media-upload", function (e) {
      e.preventDefault();
      if (typeof wp === "undefined" || !wp.media) return;
      var $box = $(this).closest(".cc-story-source-box");
      var frame = wp.media({
        title: "انتخاب عکس مخصوص استوری",
        button: { text: "استفاده برای استوری" },
        library: { type: "image" },
        multiple: false
      });
      frame.on("select", function () {
        var a = frame.state().get("selection").first().toJSON();
        $box.find(".cc-story-image-id").val(a.id || "");
        $box.find(".cc-story-source-preview").addClass("has-image");
        $box.find(".cc-story-source-preview img").attr("src", (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url)).show();
        $box.find(".cc-story-source-placeholder").hide();
      });
      frame.open();
    });

    $(document).on("click", ".cc-story-media-remove", function (e) {
      e.preventDefault();
      var $box = $(this).closest(".cc-story-source-box");
      $box.find(".cc-story-image-id").val("");
      $box.find(".cc-story-source-preview").removeClass("has-image");
      $box.find(".cc-story-source-preview img").attr("src", "").hide();
      $box.find(".cc-story-source-placeholder").show();
    });

    // 4) Analytics chart (inline SVG, no external lib)
    var host = document.getElementById("storypro-chart");
    if (host && window.storyproAdmin && storyproAdmin.chart) {
      renderChart(host, storyproAdmin.chart);
    }
  });

  function renderChart(host, data) {
    var labels = data.labels || [];
    var views = (data.views || []).map(Number);
    var clicks = (data.clicks || []).map(Number);
    if (!labels.length) { host.innerHTML = ""; return; }

    var W = 720, H = 200, pad = 30;
    var max = Math.max(10, Math.max.apply(null, views.concat(clicks))) * 1.15;
    var n = labels.length;
    function X(i) { return n > 1 ? pad + i * ((W - pad * 2) / (n - 1)) : W / 2; }
    function Y(v) { return H - 22 - (v / max) * (H - 50); }
    function line(arr) { return arr.map(function (v, i) { return (i ? "L" : "M") + X(i).toFixed(1) + " " + Y(v).toFixed(1); }).join(" "); }
    function area(arr) { return line(arr) + " L" + X(n - 1).toFixed(1) + " " + (H - 22) + " L" + X(0).toFixed(1) + " " + (H - 22) + " Z"; }

    var s = '<svg viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">';
    s += '<defs><linearGradient id="storyproArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="rgba(255,77,94,.35)"/><stop offset="1" stop-color="rgba(255,77,94,0)"/></linearGradient></defs>';
    for (var g = 0; g < 4; g++) {
      var gy = 20 + g * ((H - 40) / 3);
      s += '<line x1="' + pad + '" y1="' + gy + '" x2="' + (W - pad) + '" y2="' + gy + '" stroke="rgba(148,163,184,.12)"/>';
    }
    s += '<path d="' + area(views) + '" fill="url(#storyproArea)"/>';
    s += '<path d="' + line(views) + '" fill="none" stroke="#ff4d5e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>';
    s += '<path d="' + line(clicks) + '" fill="none" stroke="#5b8cff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>';
    views.forEach(function (v, i) { s += '<circle cx="' + X(i).toFixed(1) + '" cy="' + Y(v).toFixed(1) + '" r="3.5" fill="#ff4d5e"/>'; });
    clicks.forEach(function (v, i) { s += '<circle cx="' + X(i).toFixed(1) + '" cy="' + Y(v).toFixed(1) + '" r="3" fill="#5b8cff"/>'; });
    labels.forEach(function (lb, i) { s += '<text x="' + X(i).toFixed(1) + '" y="' + (H - 5) + '" fill="#9fb0d4" font-size="10" text-anchor="middle">' + escapeXml(lb) + '</text>'; });
    s += '</svg>';
    host.innerHTML = s;
  }

  function escapeXml(str) {
    return String(str).replace(/[<>&]/g, function (c) { return c === "<" ? "&lt;" : c === ">" ? "&gt;" : "&amp;"; });
  }
})(jQuery);
