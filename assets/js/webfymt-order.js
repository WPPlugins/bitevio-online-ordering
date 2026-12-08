/*!
 * bitevio order button, version 1. Paste once on any website:
 *   <script src="https://YOUR-BITEVIO-ADDRESS/embed/v1.js" data-restaurant="your-restaurant" async></script>
 * Options (all optional) on the same tag:
 *   data-text="Order online"   button text          data-lang="en|de|el|es|..."  button and ordering page language
 *   data-color="#d92d20"       button colour        data-position="bottom-right|bottom-left"
 *   data-button="none"         no floating button (use your own links instead, see below)
 *   data-size="s|m|l"  data-offset="20" (px)  data-icon="bag|cart|none"  data-devices="all|mobile|desktop"
 *   data-width="narrow|normal|wide"  ordering window width on computers
 *   data-start="pickup|delivery"  what ordering starts with   data-guest-note="off"  no note box   data-pulse="on"
 *   data-look="v2"             the WordPress plugin's look: a dark bar with a status line (data-note) and a rounder window
 *   data-origin="https://…"    only for a copy of this file served elsewhere: the bitevio address
 *   data-brand="your-brand"    several locations: opens "Choose your restaurant" (use instead of data-restaurant)
 * Turn any link or button into an "open ordering" button:
 *   <a href="#" data-webfymt-order>Order now</a>
 *   <a href="#" data-webfymt-order data-dish="DISH-ID">Order this pizza</a>   (or data-category="ID")
 * After an order, the page receives:  document.addEventListener("webfymt:order-placed", e => e.detail.code)
 * When the basket changes:  document.addEventListener("bitevio:basket", e => e.detail)  // { count: 2, total: "26,00 €" }
 * No cookies, no tracking, no other files: the ordering page only loads when someone clicks.
 * Full description: docs/API.md.
 */
(function () {
  "use strict";
  // Old names (window.WebFymt, data-webfymt-order, webfymt:order-placed) stay: pasted buttons keep working.
  if (window.WebFymt && window.WebFymt.version) return; // pasted twice: keep the first one

  var script = document.currentScript;
  if (!script || !script.src) return;
  var data = script.dataset || {};
  // Our address: where this file came from, or data-origin (the WordPress plugin's copy).
  var ORIGIN = /^https?:\/\/[A-Za-z0-9.-]+(:\d+)?$/.test(data.origin || "") ? data.origin : new URL(script.src).origin;
  var BRAND = /^[a-z0-9-]{1,80}$/.test(String(data.brand || "").toLowerCase()) ? String(data.brand).toLowerCase() : "";
  var SLUG = BRAND || String(data.restaurant || "").toLowerCase();
  if (!/^[a-z0-9-]{1,80}$/.test(SLUG)) { if (window.console) console.warn("bitevio: add data-restaurant=\"your-restaurant\" to the script tag."); return; }

  var TEXTS = {
    en: "Order online|Close|Order now",
    de: "Online bestellen|Schließen|Jetzt bestellen",
    el: "Παραγγελία online|Κλείσιμο|Παραγγελία τώρα",
    es: "Pedir en línea|Cerrar|Pedir ahora",
    fr: "Commander en ligne|Fermer|Commander",
    it: "Ordina online|Chiudi|Ordina ora",
    pt: "Encomendar online|Fechar|Encomendar agora",
    "pt-BR": "Pedir online|Fechar|Pedir agora",
    nl: "Online bestellen|Sluiten|Nu bestellen",
    pl: "Zamów online|Zamknij|Zamów teraz",
    ar: "اطلبوا عبر الإنترنت|إغلاق|اطلبوا الآن",
    sv: "Beställ online|Stäng|Beställ nu",
    da: "Bestil online|Luk|Bestil nu",
    nb: "Bestill på nett|Lukk|Bestill nå",
    fi: "Tilaa verkosta|Sulje|Tilaa nyt",
    is: "Panta á netinu|Loka|Panta núna",
    cs: "Objednat online|Zavřít|Objednat",
    sk: "Objednať online|Zavrieť|Objednať",
    hu: "Online rendelés|Bezárás|Rendelés",
    ro: "Comandă online|Închide|Comandă acum",
    bg: "Поръчай онлайн|Затвори|Поръчай сега",
    hr: "Naruči online|Zatvori|Naruči sada",
    sr: "Naruči onlajn|Zatvori|Naruči sada",
    bs: "Naruči online|Zatvori|Naruči sada",
    sl: "Naroči na spletu|Zapri|Naroči zdaj",
    sq: "Porosit online|Mbyll|Porosit tani",
    mk: "Нарачај онлајн|Затвори|Нарачај сега",
    lt: "Užsakyti internetu|Uždaryti|Užsakyti",
    lv: "Pasūtīt tiešsaistē|Aizvērt|Pasūtīt",
    et: "Telli veebis|Sulge|Telli kohe",
    ga: "Ordaigh ar líne|Dún|Ordaigh anois",
    mt: "Ordna online|Agħlaq|Ordna issa",
    tr: "Online sipariş|Kapat|Sipariş ver",
    uk: "Замовити онлайн|Закрити|Замовити",
    lb: "Online bestellen|Zoumaachen|Elo bestellen"
  };
  // Any language code; the words fall back to English.
  var LANG = /^[a-z]{2,3}(-[A-Za-z]{2,4})?$/.test(String(data.lang || "")) ? String(data.lang) : "";
  var w = (TEXTS[LANG] || TEXTS[LANG.split("-")[0]] || TEXTS.en).split("|"), t = { order: w[0], close: w[1], go: w[2] };
  var color = /^#[0-9a-fA-F]{3,8}$/.test(data.color || "") ? data.color : "#d92d20";
  var left = data.position === "bottom-left";
  // Optional looks, all with safe defaults.
  var SIZE = { s: [44, 14, 18], m: [52, 16, 22], l: [60, 18, 26] }[data.size] || [52, 16, 22];
  var OFFSET = /^\d{1,2}$/.test(data.offset || "") ? Math.min(80, Number(data.offset)) : 20;
  var ICON = data.icon === "cart" ? "<circle cx=\"9\" cy=\"20\" r=\"1.5\"/><circle cx=\"18\" cy=\"20\" r=\"1.5\"/><path d=\"M3 4h2l2.4 11h11.2L21 8H6.2\"/>"
    : data.icon === "none" ? "" : "<path d=\"M6 7h12l-1 13H7L6 7Z\"/><path d=\"M9 7a3 3 0 0 1 6 0\"/>";
  var DEVICES = data.devices === "mobile" ? "@media (min-width:700px){button{display:none!important}}"
    : data.devices === "desktop" ? "@media (max-width:699px){button{display:none!important}}" : "";
  var WIDTH = { narrow: 760, normal: 1100, wide: 1400 }[data.width] || 1100;
  // v2: the plugin's look (dark bar, status line, rounder window).
  var V2 = data.look === "v2";
  var NOTE = String(data.note || "").slice(0, 80);
  var START = data.start === "delivery" || data.start === "pickup" ? data.start : "";
  var PULSE = data.pulse === "on" ? "@keyframes wfp{0%{box-shadow:0 0 0 0 rgba(0,0,0,.28)}80%,to{box-shadow:0 0 0 14px rgba(0,0,0,0)}}button{animation:wfp 1.8s 1s 3}@media (prefers-reduced-motion:reduce){button{animation:none}}" : "";

  /* --- Messages: only ours, only from our own address, only from our own frame. --- */
  // MESSAGE-CHECK-START (used by tests/embed.test.ts)
  function accepts(event, expectedOrigin, expectedSlug, frameWindow) {
    if (!event || event.origin !== expectedOrigin) return false;
    if (frameWindow && event.source !== frameWindow) return false;
    var d = event.data;
    return !!d && typeof d === "object" && d.source === "webfymt" && d.version === 1 && d.restaurant === expectedSlug &&
      (d.type === "ready" || d.type === "close" || d.type === "order-placed" || d.type === "basket");
  }
  // MESSAGE-CHECK-END

  /* Closed shadow roots: no CSS goes in or out. */
  function host(tag, css) {
    var el = document.createElement(tag);
    for (var k in css) el.style.setProperty(k, css[k], "important");
    var root = el.attachShadow({ mode: "closed" });
    return { el: el, root: root };
  }
  var FONT = V2 ? "font-family:'WebFymt Poppins',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;" : "font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;";

  /* --- Floating button --- */
  var button = null, buttonHost = null;
  if (data.button !== "none" && V2) {
    var v = host("webfymt-order-button", { position: "fixed", bottom: OFFSET + "px", [left ? "left" : "right"]: OFFSET + "px", "z-index": "2147483000", display: "block", margin: "0", padding: "0", border: "0", "max-width": "calc(100vw - " + (OFFSET * 2) + "px)" });
    var scale = { s: 0.88, m: 1, l: 1.1 }[data.size] || 1;
    v.root.innerHTML =
      "<style>:host{all:initial}button{all:unset;" + FONT + "box-sizing:border-box;display:flex;align-items:center;gap:14px;max-width:100%;" +
      "padding:10px 10px 10px " + (ICON ? "12px" : "20px") + ";border-radius:22px;background:#1b1412;color:#fff;cursor:pointer;box-shadow:0 18px 40px rgba(35,24,21,.35);" +
      "transform:scale(" + scale + ");transform-origin:" + (left ? "left" : "right") + " bottom;transition:transform .2s}" +
      "button:hover{transform:scale(" + scale + ") translateY(-2px)}button:focus-visible{outline:3px solid " + color + ";outline-offset:3px}" +
      ".ic{width:44px;height:44px;border-radius:50%;background:" + color + ";display:grid;place-items:center;flex:none}" +
      ".tx{min-width:0;display:block;line-height:1.25}small{display:block;font-size:12px;opacity:.72;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}" +
      "b{display:block;font-size:16px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}" +
      ".go{display:inline-flex;align-items:center;gap:6px;height:44px;padding:0 18px;border-radius:999px;background:" + color + ";font-size:14.5px;font-weight:600;white-space:nowrap;flex:none}" +
      "svg{width:20px;height:20px;flex:none}.go svg{width:17px;height:17px}" +
      "@media (max-width:520px){small{display:none}.go{padding:0 14px}}" +
      "@media (min-width:900px){.tx{display:none}button{gap:10px}}.dim{opacity:.08;pointer-events:none}button{transition:transform .2s,opacity .2s}" +
      "@media (prefers-reduced-motion:reduce){button{transition:none}}" + DEVICES + PULSE + "</style>" +
      "<button type=\"button\" part=\"button\">" + (ICON ? "<span class=\"ic\"><svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\">" +
      ICON + "</svg></span>" : "") + "<span class=\"tx\"><small></small><b></b></span>" +
      "<span class=\"go\"><span></span><svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2.2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><path d=\"M5 12h14M13 6l6 6-6 6\"/></svg></span></button>";
    button = v.root.querySelector("button");
    buttonHost = v.el;
    var small = button.querySelector("small");
    if (NOTE) small.textContent = NOTE; else small.remove();
    button.querySelector("b").textContent = (data.text || t.order).slice(0, 40);
    button.querySelector(".go span").textContent = t.go;
    button.setAttribute("aria-label", (NOTE ? NOTE + ". " : "") + (data.text || t.order).slice(0, 40));
    button.addEventListener("click", function () { open({}, button); });
    (document.body || document.documentElement).appendChild(v.el);
    var spacer = document.createElement("div");
    spacer.setAttribute("aria-hidden", "true");
    spacer.style.setProperty("height", (64 * scale + OFFSET + 16) + "px", "important");
    (document.body || document.documentElement).appendChild(spacer);
    document.documentElement.style.setProperty("scroll-padding-bottom", (64 * scale + OFFSET + 16) + "px");
    // Fades while a heading is behind it.
    var heads = [], tick = 0;
    var check = function () {
      tick = 0;
      var r = button.getBoundingClientRect(), hit = false;
      for (var i = 0; i < heads.length && !hit; i++) {
        var h = heads[i].getBoundingClientRect();
        hit = h.width > 0 && h.bottom > r.top && h.top < r.bottom && h.right > r.left && h.left < r.right;
      }
      button.classList.toggle("dim", hit);
    };
    var later = function () { if (!tick) tick = requestAnimationFrame(check); };
    var find = function () { heads = [].slice.call(document.querySelectorAll("h1,h2,h3")); later(); };
    addEventListener("scroll", later, { passive: true });
    addEventListener("resize", find);
    setTimeout(find, 400);
  } else if (data.button !== "none") {
    var b = host("webfymt-order-button", { position: "fixed", bottom: OFFSET + "px", [left ? "left" : "right"]: OFFSET + "px", "z-index": "2147483000", display: "block", margin: "0", padding: "0", border: "0" });
    b.root.innerHTML =
      "<style>:host{all:initial}button{all:unset;" + FONT + "box-sizing:border-box;display:inline-flex;align-items:center;gap:10px;" +
      "min-height:" + SIZE[0] + "px;padding:0 " + SIZE[2] + "px;border-radius:999px;background:" + color + ";color:#fff;font-size:" + SIZE[1] + "px;font-weight:700;" +
      "cursor:pointer;box-shadow:0 10px 24px -8px rgba(0,0,0,.45);transition:transform .15s}" +
      "button:hover{transform:translateY(-1px)}button:focus-visible{outline:3px solid #0d1b17;outline-offset:3px}" +
      "svg{width:20px;height:20px;flex:none}@media (prefers-reduced-motion:reduce){button{transition:none}}" + DEVICES + PULSE + "</style>" +
      "<button type=\"button\" part=\"button\">" + (ICON ? "<svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\">" +
      ICON + "</svg>" : "") + "<span></span></button>";
    button = b.root.querySelector("button");
    buttonHost = b.el;
    button.querySelector("span").textContent = (data.text || t.order).slice(0, 40);
    button.addEventListener("click", function () { open({}, button); });
    (document.body || document.documentElement).appendChild(b.el);
  }

  /* --- Overlay with the ordering page, made on the first click --- */
  var overlay = null, frame = null, closeBtn = null, spinner = null, lastFocus = null, placed = false, savedOverflow = "";

  function build() {
    var o = host("webfymt-order-overlay", { position: "fixed", inset: "0", "z-index": "2147483001", display: "none", margin: "0", padding: "0", border: "0" });
    o.root.innerHTML =
      "<style>:host{all:initial}*{box-sizing:border-box}" +
      ".back{position:fixed;inset:0;background:" + (V2 ? "rgba(35,24,21,.55)" : "rgba(13,27,23,.55)") + ";animation:fade .2s ease-out}" +
      ".panel{position:fixed;inset:0;background:#fff;display:flex;flex-direction:column;animation:up .22s ease-out}" +
      "@media (min-width:700px){.panel{inset:auto;top:50%;left:50%;width:min(" + WIDTH + "px,calc(100vw - 48px));height:min(860px,calc(100vh - 48px));" +
      "transform:translate(-50%,-50%);border-radius:" + (V2 ? "28px" : "20px") + ";overflow:hidden;box-shadow:0 30px 80px -20px rgba(0,0,0,.5);animation:pop .22s ease-out}}" +
      "iframe{flex:1;width:100%;height:100%;border:0;display:block;background:#fff}" +
      ".x{all:unset;" + FONT + "position:absolute;top:10px;right:10px;width:40px;height:40px;border-radius:999px;background:" + (V2 ? "#ffe7e3" : "#fff") + ";color:" + (V2 ? color : "#0d1b17") + ";" +
      "display:grid;place-items:center;cursor:pointer;box-shadow:0 2px 10px rgba(0,0,0,.18);z-index:2}" +
      ".x:focus-visible{outline:3px solid " + color + ";outline-offset:2px}.x svg{width:20px;height:20px}" +
      ".spin{position:absolute;top:50%;left:50%;width:36px;height:36px;margin:-18px;border-radius:50%;border:3px solid #e4ebe8;border-top-color:" + color + ";animation:spin .8s linear infinite}" +
      "@keyframes spin{to{transform:rotate(360deg)}}@keyframes fade{from{opacity:0}}@keyframes up{from{transform:translateY(24px);opacity:0}}" +
      "@keyframes pop{from{opacity:0;transform:translate(-50%,-48%) scale(.98)}}" +
      "@media (prefers-reduced-motion:reduce){.back,.panel,.spin{animation:none!important}}</style>" +
      "<div class=\"back\" part=\"backdrop\"></div>" +
      "<div class=\"panel\" role=\"dialog\" aria-modal=\"true\"><div class=\"spin\" aria-hidden=\"true\"></div>" +
      "<button type=\"button\" class=\"x\"><svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2.4\" stroke-linecap=\"round\" aria-hidden=\"true\"><path d=\"M18 6 6 18M6 6l12 12\"/></svg></button>" +
      "<iframe></iframe></div>";
    closeBtn = o.root.querySelector(".x");
    closeBtn.setAttribute("aria-label", t.close);
    o.root.querySelector(".panel").setAttribute("aria-label", t.order);
    frame = o.root.querySelector("iframe");
    frame.title = t.order;
    spinner = o.root.querySelector(".spin");
    frame.addEventListener("load", function () { spinner.style.display = "none"; });
    closeBtn.addEventListener("click", close);
    o.root.querySelector(".back").addEventListener("click", close);
    (document.body || document.documentElement).appendChild(o.el);
    overlay = o.el;
  }

  function urlFor(opts) {
    var u = new URL((BRAND ? "/brand/" : "/order/") + encodeURIComponent(SLUG), ORIGIN);
    u.searchParams.set("embed", "1");
    if (LANG) u.searchParams.set("lang", LANG);
    if (START) u.searchParams.set("mode", START);
    if (data.guestNote === "off") u.searchParams.set("note", "0");
    if (opts.dish) u.searchParams.set("dish", String(opts.dish).slice(0, 64));
    else if (opts.category) u.searchParams.set("category", String(opts.category).slice(0, 64));
    return u.toString();
  }

  function open(opts, trigger) {
    if (!overlay) build();
    var want = urlFor(opts || {});
    if (placed || !frame.getAttribute("src") || (opts && (opts.dish || opts.category))) {
      spinner.style.display = "block";
      closeBtn.style.display = "grid"; // our X until the page has its own (see "ready")
      frame.setAttribute("src", want);
      placed = false;
    }
    lastFocus = trigger || document.activeElement;
    savedOverflow = document.documentElement.style.overflow;
    document.documentElement.style.overflow = "hidden";
    overlay.style.setProperty("display", "block", "important");
    if (buttonHost) buttonHost.style.setProperty("display", "none", "important");
    if (closeBtn.style.display === "none") frame.focus(); else closeBtn.focus();
  }

  function close() {
    if (!overlay || overlay.style.display === "none") return;
    overlay.style.setProperty("display", "none", "important");
    document.documentElement.style.overflow = savedOverflow;
    if (buttonHost) buttonHost.style.setProperty("display", "block", "important");
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  window.addEventListener("message", function (event) {
    if (!accepts(event, ORIGIN, SLUG, frame && frame.contentWindow)) return;
    var d = event.data;
    if (d.type === "close") close();
    else if (d.type === "ready") {
      // The page has its own close button now.
      if (spinner) spinner.style.display = "none";
      if (closeBtn) closeBtn.style.display = "none";
      if (frame && overlay && overlay.style.display === "block") frame.focus();
    }
    else if (d.type === "basket") {
      var b = d.basket || {};
      var count = Math.max(0, Math.min(999, Math.floor(Number(b.count) || 0)));
      var total = typeof b.total === "string" ? b.total.slice(0, 24) : "";
      document.dispatchEvent(new CustomEvent("bitevio:basket", { detail: { restaurant: SLUG, count: count, total: total } }));
    }
    else if (d.type === "order-placed") {
      placed = true;
      var code = d.order && typeof d.order.code === "string" ? d.order.code.slice(0, 20) : "";
      document.dispatchEvent(new CustomEvent("webfymt:order-placed", { detail: { restaurant: SLUG, code: code } }));
    }
  });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") close(); });

  /* --- Any element with data-webfymt-order opens ordering (also ones added later) --- */
  document.addEventListener("click", function (e) {
    var el = e.target && e.target.closest ? e.target.closest("[data-webfymt-order]") : null;
    if (!el) return;
    var other = el.getAttribute("data-webfymt-order");
    if (other && other !== SLUG) return; // meant for another restaurant's script on the same page
    e.preventDefault();
    open({ dish: el.getAttribute("data-dish"), category: el.getAttribute("data-category") }, el);
  });

  window.WebFymt = { version: 1, open: function (o) { open(o || {}); }, close: close };
  window.bitevio = window.WebFymt;
})();
