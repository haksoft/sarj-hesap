(function (global) {
  const STYLE_ID = "esarj-site-footer-css";

  function injectStyles() {
    if (document.getElementById(STYLE_ID)) return;
    const style = document.createElement("style");
    style.id = STYLE_ID;
    style.textContent = `
      .site-footer {
        margin-top: auto;
        padding-top: 1.25rem;
        border-top: 1px solid rgba(120, 220, 255, 0.16);
        display: grid;
        gap: 0.85rem;
      }
      .site-footer__brand {
        display: flex;
        flex-direction: column;
        gap: 0.2rem;
      }
      .site-footer__brand strong {
        font-family: "Sora", sans-serif;
        font-size: 1.05rem;
        letter-spacing: -0.03em;
        background: linear-gradient(110deg, #fff 15%, #2ef2c8 55%, #5b8cff 95%);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
      }
      .site-footer__brand span {
        color: #8ba3c4;
        font-size: 0.92rem;
        line-height: 1.35;
      }
      .site-footer__toggle {
        appearance: none;
        border: 1px solid rgba(46, 242, 200, 0.28);
        background: linear-gradient(160deg, rgba(46, 242, 200, 0.1), rgba(91, 140, 255, 0.08));
        color: #f2f7ff;
        border-radius: 10px;
        padding: 0.7rem 0.9rem;
        font: inherit;
        font-size: 1rem;
        font-weight: 700;
        cursor: pointer;
        text-align: left;
        box-shadow: 0 0 14px rgba(46, 242, 200, 0.1);
      }
      .site-footer__form {
        display: none;
        grid-template-columns: 1fr;
        gap: 0.55rem;
      }
      .site-footer__form.is-open { display: grid; }
      .site-footer__form label {
        display: grid;
        gap: 0.25rem;
        color: #8fa3bc;
        font-size: 0.95rem;
        font-weight: 500;
      }
      .site-footer__form input,
      .site-footer__form textarea {
        width: 100%;
        border: 1px solid rgba(232, 238, 247, 0.12);
        background: #102038;
        color: #e8eef7;
        border-radius: 10px;
        padding: 0.65rem 0.8rem;
        font: inherit;
        font-size: 1.05rem;
        font-weight: 600;
        outline: none;
        resize: vertical;
        color-scheme: dark;
      }
      .site-footer__form input:focus,
      .site-footer__form textarea:focus {
        border-color: rgba(46, 242, 200, 0.65);
        box-shadow: 0 0 0 2px rgba(46, 242, 200, 0.18), 0 0 14px rgba(46, 242, 200, 0.18);
      }
      .site-footer__hp {
        position: absolute !important;
        left: -10000px !important;
        width: 1px !important;
        height: 1px !important;
        overflow: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
      }
      .site-footer__actions {
        display: grid;
        gap: 0.45rem;
        margin-top: 0.15rem;
      }
      .site-footer__submit {
        appearance: none;
        border: 0;
        border-radius: 10px;
        padding: 0.8rem 1rem;
        background: linear-gradient(135deg, #2ef2c8 0%, #5eead4 45%, #5b8cff 100%);
        color: #041820;
        font: inherit;
        font-size: 1.05rem;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 0 18px rgba(46, 242, 200, 0.35);
      }
      .site-footer__submit:disabled { opacity: 0.5; cursor: not-allowed; }
      .site-footer__msg {
        color: #8ba3c4;
        font-size: 0.92rem;
        line-height: 1.35;
        min-height: 1.2em;
      }
      .site-footer__msg.is-ok { color: #2ef2c8; }
      .site-footer__msg.is-err { color: #ff5e7a; }
      .site-footer__copy {
        color: #6f829a;
        font-size: 0.85rem;
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem 0.75rem;
        align-items: baseline;
      }
      .site-footer__copy a {
        color: #2ef2c8;
        text-decoration: none;
        font-weight: 700;
      }
      .site-footer__ver {
        font-variant-numeric: tabular-nums;
        font-weight: 600;
      }
    `;
    document.head.appendChild(style);
  }

  async function loadVersion() {
    try {
      const data = await SarjApi.api("/health");
      if (data && data.version) {
        return {
          version: String(data.version),
          released: data.released ? String(data.released) : "",
        };
      }
    } catch {
      /* ignore */
    }
    return { version: "1.2.1", released: "" };
  }

  function isOnHomePage() {
    const page = String(location.pathname || "").replace(/\\/g, "/").split("/").pop() || "";
    return page === "" || /^index\.html?$/i.test(page);
  }

  function currentPageKey() {
    const page = String(location.pathname || "").replace(/\\/g, "/").split("/").pop() || "";
    if (!page || /^index\.html?$/i.test(page)) return "home";
    return page.replace(/\.html?$/i, "").toLowerCase();
  }

  function goHomeHard() {
    if (isOnHomePage()) {
      location.reload();
      return;
    }
    location.href = "./";
  }

  function bindBrandHome() {
    document.querySelectorAll("a.brand[href]").forEach((el) => {
      if (el.dataset.homeBound === "1") return;
      el.dataset.homeBound = "1";
      el.addEventListener("click", (e) => {
        e.preventDefault();
        goHomeHard();
      });
    });
  }

  let priceHandler = null;
  let topNavAdmin = false;
  let topNavBound = false;

  function setPriceHandler(fn) {
    priceHandler = typeof fn === "function" ? fn : null;
  }

  function setMenuOpen(open) {
    const host = document.getElementById("topActions");
    const menuBtn = document.getElementById("menuBtn");
    const tray = document.getElementById("navTray");
    if (!host || !menuBtn || !tray) return;
    host.classList.toggle("is-open", !!open);
    menuBtn.setAttribute("aria-expanded", open ? "true" : "false");
    tray.setAttribute("aria-hidden", open ? "false" : "true");
  }

  async function defaultEditPrice() {
    if (!global.SarjUi || typeof SarjUi.prompt !== "function") {
      goHomeHard();
      return;
    }
    let current = 3.5;
    let hint = tt("unitPriceTitle", "Birim fiyat");
    try {
      const data = await SarjApi.api("/tariff?refresh=1");
      if (data.user && Number(data.user.pricePerKwh) > 0) current = Number(data.user.pricePerKwh);
      else if (data.tariff && Number(data.tariff.pricePerKwh) > 0) current = Number(data.tariff.pricePerKwh);
      if (data.tariff) {
        hint =
          (data.tariff.label || hint) +
          "\n" +
          (data.tariff.taxNote || "") +
          (data.tariff.online ? "" : "\n" + tt("onlineFail", "(Online alınamadı)"));
      }
    } catch {
      /* ignore */
    }
    const value = await SarjUi.prompt(hint, {
      title: tt("unitPriceTitle", "Birim fiyat"),
      label: tt("unitPriceLabel", "₺ / kWh"),
      type: "number",
      inputMode: "decimal",
      value: Number(current.toFixed(4)),
      min: 0.01,
      max: 100,
      step: 0.01,
      confirmText: tt("save", "Kaydet"),
      cancelText: tt("cancel", "Vazgeç"),
      tone: "ok",
    });
    if (value == null) return;
    const price = Number(String(value).replace(",", "."));
    if (!Number.isFinite(price) || price <= 0 || price > 100) {
      SarjUi.toast(tt("invalidPrice", "Geçerli birim fiyat gir."), "warn");
      return;
    }
    if (!SarjApi.isLoggedIn()) {
      try {
        localStorage.setItem(
          "sarj_guest_price",
          JSON.stringify({
            pricePerKwh: price,
            priceUpdatedAt: new Date().toISOString(),
            priceSource: "manual",
          })
        );
      } catch {
        /* ignore */
      }
      SarjUi.toast(tt("priceSaved", "Birim fiyat kaydedildi.").replace("{price}", String(price)).replace("{when}", ""), "ok");
      return;
    }
    try {
      await SarjApi.api("/settings", {
        method: "PUT",
        body: JSON.stringify({ pricePerKwh: price }),
      });
      SarjUi.toast(tt("priceSaved", "Birim fiyat kaydedildi.").replace("{price}", String(price)).replace("{when}", ""), "ok");
      document.dispatchEvent(new CustomEvent("sarj:price-changed", { detail: { price } }));
    } catch (err) {
      SarjUi.toast(err.message || tt("priceSaveFail", "Fiyat kaydedilemedi."), "danger");
    }
  }

  function onPriceClick() {
    setMenuOpen(false);
    const run = priceHandler || defaultEditPrice;
    Promise.resolve(run()).catch(() => {});
  }

  function refreshTopNav(opts) {
    if (opts && typeof opts.isAdmin === "boolean") topNavAdmin = opts.isAdmin;
    const loggedIn = !!(global.SarjApi && SarjApi.isLoggedIn());
    const menuBtn = document.getElementById("menuBtn");
    const guestPriceBtn = document.getElementById("guestPriceBtn");
    const loginBtn = document.getElementById("loginBtn");
    const logoutBtn = document.getElementById("logoutBtn");
    const inboxBtn = document.getElementById("inboxBtn");
    const usersBtn = document.getElementById("usersBtn");
    if (menuBtn) menuBtn.classList.toggle("is-hidden", !loggedIn);
    if (guestPriceBtn) guestPriceBtn.classList.toggle("is-hidden", loggedIn);
    if (loginBtn) loginBtn.classList.toggle("is-hidden", loggedIn);
    if (logoutBtn) logoutBtn.classList.toggle("is-hidden", !loggedIn);
    if (inboxBtn) inboxBtn.classList.toggle("is-hidden", !(loggedIn && topNavAdmin));
    if (usersBtn) usersBtn.classList.toggle("is-hidden", !(loggedIn && topNavAdmin));
    if (!loggedIn) setMenuOpen(false);

    const page = currentPageKey();
    document.querySelectorAll("#navTray [data-nav]").forEach((el) => {
      const key = el.getAttribute("data-nav");
      const current = key === page || (key === "home" && page === "home");
      el.classList.toggle("is-current", current);
      if (current) el.setAttribute("aria-current", "page");
      else el.removeAttribute("aria-current");
    });
  }

  async function detectAdminAndRefresh() {
    if (!(global.SarjApi && SarjApi.isLoggedIn())) {
      topNavAdmin = false;
      refreshTopNav();
      return;
    }
    try {
      const me = await SarjApi.api("/me");
      topNavAdmin = !!(me.user && me.user.isAdmin);
      if (topNavAdmin) {
        try {
          const data = await SarjApi.api("/admin/messages/unread-count");
          setInboxBadge(data.unread || 0);
        } catch {
          /* ignore */
        }
      } else {
        setInboxBadge(0);
      }
    } catch {
      topNavAdmin = false;
    }
    refreshTopNav();
  }

  function setInboxBadge(count) {
    const badge = document.getElementById("inboxBadge");
    const inboxBtn = document.getElementById("inboxBtn");
    if (!badge || !inboxBtn) return;
    const n = Number(count) || 0;
    if (n <= 0) {
      badge.textContent = "";
      badge.classList.add("is-hidden");
      inboxBtn.setAttribute("aria-label", tt("inbox", "Geri bildirimler"));
      return;
    }
    badge.textContent = n > 99 ? "99+" : String(n);
    badge.classList.remove("is-hidden");
    inboxBtn.setAttribute(
      "aria-label",
      tt("inboxUnread", "Geri bildirimler, {n} okunmamış").replace("{n}", String(n))
    );
  }

  function mountTopNav() {
    const header = document.querySelector("header.top");
    if (!header) return;
    let host = header.querySelector(".top-actions");
    if (!host) {
      host = document.createElement("div");
      host.className = "top-actions";
      header.appendChild(host);
    }
    const lang = host.querySelector(".lang-switch");
    host.id = "topActions";
    host.innerHTML = `
      <div class="nav-tray" id="navTray" aria-hidden="true">
        <button type="button" class="icon-btn" id="priceBtn" data-nav="price" data-i18n-aria="price" data-i18n-title="price" aria-label="Birim fiyat" title="Birim fiyat">
          <span class="icon-glyph" aria-hidden="true">₺</span>
        </button>
        <a class="icon-btn" id="historyBtn" href="gecmis" data-nav="gecmis" data-i18n-aria="history" data-i18n-title="history" aria-label="Şarj geçmişi" title="Geçmiş">
          <span class="icon-glyph" aria-hidden="true">↻</span>
        </a>
        <a class="icon-btn is-hidden" id="inboxBtn" href="bildirimler" data-nav="bildirimler" data-i18n-aria="inbox" data-i18n-title="inbox" aria-label="Geri bildirimler" title="Geri bildirimler">
          <span class="icon-glyph" aria-hidden="true">✉</span>
          <span class="icon-btn__badge is-hidden" id="inboxBadge" aria-hidden="true"></span>
        </a>
        <a class="icon-btn is-hidden" id="usersBtn" href="kullanicilar" data-nav="kullanicilar" data-i18n-aria="users" data-i18n-title="users" aria-label="Kullanıcılar" title="Kullanıcılar">
          <span class="icon-glyph" aria-hidden="true">👤</span>
        </a>
        <button type="button" class="icon-btn is-hidden" id="logoutBtn" data-i18n-aria="logout" data-i18n-title="logout" aria-label="Çıkış" title="Çıkış">
          <span class="icon-glyph" aria-hidden="true">⏻</span>
        </button>
      </div>
      <button type="button" class="icon-btn is-hidden" id="menuBtn" data-i18n-aria="menu" data-i18n-title="menu" aria-label="Menü" title="Menü" aria-expanded="false" aria-controls="navTray">
        <span class="icon-glyph" aria-hidden="true">☰</span>
      </button>
      <button type="button" class="icon-btn" id="guestPriceBtn" data-i18n-aria="price" data-i18n-title="price" aria-label="Birim fiyat" title="Birim fiyat">
        <span class="icon-glyph" aria-hidden="true">₺</span>
      </button>
      <a class="icon-btn" id="loginBtn" href="giris" data-nav="giris" data-i18n-aria="login" data-i18n-title="login" aria-label="Giriş" title="Giriş">
        <span class="icon-glyph" aria-hidden="true">⇢</span>
      </a>
    `;
    if (lang) host.appendChild(lang);
    else if (global.I18n && typeof I18n.mountSwitcher === "function") {
      I18n.mountSwitcher(host);
    }
    if (global.I18n && typeof I18n.apply === "function") I18n.apply(host);

    if (!topNavBound) {
      topNavBound = true;
      document.addEventListener("click", (e) => {
        const hostEl = document.getElementById("topActions");
        if (!hostEl || !hostEl.classList.contains("is-open")) return;
        if (hostEl.contains(e.target)) return;
        setMenuOpen(false);
      });
      document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") setMenuOpen(false);
      });
    }

    const menuBtn = document.getElementById("menuBtn");
    const tray = document.getElementById("navTray");
    const priceBtn = document.getElementById("priceBtn");
    const guestPriceBtn = document.getElementById("guestPriceBtn");
    const logoutBtn = document.getElementById("logoutBtn");

    if (menuBtn) {
      menuBtn.addEventListener("click", (e) => {
        e.stopPropagation();
        const hostEl = document.getElementById("topActions");
        setMenuOpen(!(hostEl && hostEl.classList.contains("is-open")));
      });
    }
    if (tray) {
      tray.addEventListener("click", (e) => {
        if (e.target.closest("a.icon-btn")) setMenuOpen(false);
      });
    }
    if (priceBtn) priceBtn.addEventListener("click", onPriceClick);
    if (guestPriceBtn) guestPriceBtn.addEventListener("click", onPriceClick);
    const historyBtn = document.getElementById("historyBtn");
    if (historyBtn) {
      historyBtn.addEventListener("click", (e) => {
        if (global.SarjApi && SarjApi.isLoggedIn()) return;
        e.preventDefault();
        location.href = "giris";
      });
    }
    if (logoutBtn) {
      logoutBtn.addEventListener("click", () => {
        setMenuOpen(false);
        if (global.SarjApi) SarjApi.logout();
        location.href = "./";
      });
    }

    refreshTopNav();
    detectAdminAndRefresh();
  }

  async function fetchChallenge(action) {
    const q = encodeURIComponent(String(action || ""));
    return SarjApi.api("/bot/challenge?action=" + q);
  }

  async function withBotPayload(fields, action) {
    const started = Date.now();
    const challenge = await fetchChallenge(action);
    const minMs = Number(challenge.minMs) > 0 ? Number(challenge.minMs) : 2000;
    const wait = Math.max(0, minMs - (Date.now() - started));
    if (wait > 0) await new Promise((r) => setTimeout(r, wait));
    const payload = Object.assign({}, fields, {
      botToken: challenge.token,
    });
    const hp = challenge.honeypot || "company_url";
    payload[hp] = "";
    return { payload, minMs };
  }

  function tt(key, fallback) {
    return global.I18n && typeof I18n.t === "function" ? I18n.t(key) : fallback;
  }

  function mountFooter(root) {
    injectStyles();
    const host = root || document.querySelector(".app") || document.body;
    if (host.querySelector(".site-footer")) return;

    const year = new Date().getFullYear();
    const footer = document.createElement("footer");
    footer.className = "site-footer";
    footer.innerHTML = `
      <div class="site-footer__brand">
        <strong>Haksoft</strong>
        <span data-i18n="footerTag">Şarj Hesap · destek ve önerileriniz için yazın.</span>
      </div>
      <button type="button" class="site-footer__toggle" id="contactToggle" data-i18n="contactForm">İletişim formu</button>
      <form class="site-footer__form" id="contactForm" autocomplete="off" novalidate>
        <label>
          <span data-i18n="yourName">Adınız</span>
          <input type="text" name="name" maxlength="80" required autocomplete="off" enterkeyhint="next" />
        </label>
        <label>
          <span data-i18n="email">E-posta</span>
          <input type="email" name="email" inputmode="email" maxlength="120" required autocomplete="off" enterkeyhint="next" />
        </label>
        <label>
          <span data-i18n="message">Mesaj</span>
          <textarea name="message" rows="3" maxlength="2000" required autocomplete="off" enterkeyhint="send"></textarea>
        </label>
        <div class="site-footer__hp" aria-hidden="true">
          <label>Şirket URL<input type="text" name="company_url" tabindex="-1" autocomplete="off" /></label>
        </div>
        <div class="site-footer__actions">
          <button type="submit" class="site-footer__submit" id="contactSubmit" data-i18n="send">Gönder</button>
          <p class="site-footer__msg" id="contactMsg" role="status"></p>
        </div>
      </form>
      <p class="site-footer__copy">
        <span>© ${year} <a href="https://haksoft.tr" target="_blank" rel="noopener noreferrer">Haksoft</a></span>
        <span class="site-footer__ver" id="appVersion">v…</span>
      </p>
    `;
    host.appendChild(footer);
    if (global.I18n) I18n.apply(footer);

    loadVersion().then((ver) => {
      const el = footer.querySelector("#appVersion");
      if (!el) return;
      el.textContent = ver.released ? `v${ver.version} · ${ver.released}` : `v${ver.version}`;
      el.title = `v${ver.version}`;
    });

    const toggle = footer.querySelector("#contactToggle");
    const form = footer.querySelector("#contactForm");
    const msg = footer.querySelector("#contactMsg");
    const submit = footer.querySelector("#contactSubmit");
    toggle.addEventListener("click", () => {
      const open = form.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      if (open) form.querySelector('input[name="name"]').focus();
    });

    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      msg.className = "site-footer__msg";
      msg.textContent = "";
      submit.disabled = true;
      try {
        const fields = {
          name: form.name.value.trim(),
          email: form.email.value.trim(),
          message: form.message.value.trim(),
          company_url: form.company_url.value,
        };
        const { payload } = await withBotPayload(fields, "contact");
        const data = await SarjApi.api("/contact", {
          method: "POST",
          body: JSON.stringify(payload),
        });
        form.reset();
        form.classList.remove("is-open");
        toggle.setAttribute("aria-expanded", "false");
        const okMsg = data.message || tt("sentOk", "Mesajınız alındı.");
        msg.className = "site-footer__msg is-ok";
        msg.textContent = okMsg;
        if (global.SarjUi && typeof SarjUi.toast === "function") {
          SarjUi.toast(okMsg, "ok");
        }
      } catch (err) {
        msg.className = "site-footer__msg is-err";
        msg.textContent = err.message || tt("sendFail", "Gönderilemedi.");
      } finally {
        submit.disabled = false;
      }
    });

    document.addEventListener("i18n:change", () => {
      if (global.I18n) I18n.apply(footer);
    });
  }

  global.SarjSite = {
    mountFooter,
    mountTopNav,
    refreshTopNav,
    setPriceHandler,
    setInboxBadge,
    setMenuOpen,
    withBotPayload,
    fetchChallenge,
    goHomeHard,
    bindBrandHome,
  };

  let siteBooted = false;
  function bootSite() {
    if (siteBooted) return;
    siteBooted = true;
    bindBrandHome();
    mountTopNav();
    mountFooter();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bootSite);
  } else {
    bootSite();
  }
})(window);
