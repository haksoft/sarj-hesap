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
    return { version: "1.1.14", released: "" };
  }

  function isOnHomePage() {
    const page = String(location.pathname || "").replace(/\\/g, "/").split("/").pop() || "";
    return page === "" || /^index\.html?$/i.test(page);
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
    withBotPayload,
    fetchChallenge,
    goHomeHard,
    bindBrandHome,
  };

  function bootSite() {
    bindBrandHome();
    mountFooter();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bootSite);
  } else {
    bootSite();
  }
})(window);
