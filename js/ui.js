(function (global) {
  const STYLE_ID = "sarj-ui-style";

  function ensureDom() {
    if (document.getElementById(STYLE_ID)) return;

    const style = document.createElement("style");
    style.id = STYLE_ID;
    style.textContent = `
      .sarj-toast {
        position: fixed;
        left: 50%;
        bottom: calc(1.25rem + env(safe-area-inset-bottom, 0px));
        transform: translateX(-50%) translateY(120%);
        z-index: 60;
        width: min(420px, calc(100% - 2rem));
        padding: 0.95rem 1rem;
        border-radius: 12px;
        font: 700 1rem/1.35 "Manrope", sans-serif;
        text-align: center;
        color: #e8eef7;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
        opacity: 0;
        pointer-events: none;
        transition: transform 0.25s ease, opacity 0.25s ease;
      }
      .sarj-toast.is-on {
        transform: translateX(-50%) translateY(0);
        opacity: 1;
      }
      .sarj-toast.ok {
        background: #0a2422;
        border: 1px solid rgba(46, 242, 200, 0.6);
        color: #7dffef;
        box-shadow: 0 0 22px rgba(46, 242, 200, 0.25);
      }
      .sarj-toast.warn {
        background: #2a220d;
        border: 1px solid rgba(255, 193, 77, 0.55);
        color: #ffd27a;
        box-shadow: 0 0 18px rgba(255, 193, 77, 0.2);
      }
      .sarj-toast.danger {
        background: #2a1215;
        border: 1px solid rgba(255, 94, 122, 0.55);
        color: #ffb0b0;
        box-shadow: 0 0 18px rgba(255, 94, 122, 0.2);
      }
      .sarj-modal {
        position: fixed;
        inset: 0;
        z-index: 70;
        display: grid;
        place-items: center;
        padding: 1rem;
        background: rgba(4, 10, 18, 0.72);
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.18s ease;
      }
      .sarj-modal.is-on {
        opacity: 1;
        pointer-events: auto;
      }
      .sarj-modal__card {
        width: min(420px, 100%);
        border-radius: 16px;
        padding: 1.1rem 1.1rem 1rem;
        border: 1px solid rgba(232, 238, 247, 0.12);
        background: linear-gradient(180deg, #12233a 0%, #0b1626 100%);
        box-shadow: 0 18px 48px rgba(0, 0, 0, 0.45);
        display: grid;
        gap: 0.85rem;
      }
      .sarj-modal__card.ok { border-color: rgba(46, 242, 200, 0.5); box-shadow: 0 0 28px rgba(46, 242, 200, 0.18); }
      .sarj-modal__card.warn { border-color: rgba(255, 193, 77, 0.5); box-shadow: 0 0 24px rgba(255, 193, 77, 0.14); }
      .sarj-modal__card.danger { border-color: rgba(255, 94, 122, 0.5); box-shadow: 0 0 24px rgba(255, 94, 122, 0.14); }
      .sarj-modal__badge {
        display: inline-flex;
        align-items: center;
        width: fit-content;
        border-radius: 999px;
        padding: 0.25rem 0.65rem;
        font: 700 0.78rem/1 "Manrope", sans-serif;
        letter-spacing: 0.02em;
        text-transform: uppercase;
      }
      .sarj-modal__card.ok .sarj-modal__badge {
        background: rgba(46, 242, 200, 0.18);
        color: #2ef2c8;
      }
      .sarj-modal__card.warn .sarj-modal__badge {
        background: rgba(255, 193, 77, 0.16);
        color: #ffc14d;
      }
      .sarj-modal__card.danger .sarj-modal__badge {
        background: rgba(255, 94, 122, 0.16);
        color: #ff5e7a;
      }
      .sarj-modal__title {
        font: 700 1.15rem/1.2 "Sora", sans-serif;
        letter-spacing: -0.02em;
        color: #e8eef7;
      }
      .sarj-modal__text {
        color: #8fa3bc;
        font: 500 1rem/1.45 "Manrope", sans-serif;
        white-space: pre-line;
      }
      .sarj-modal__field {
        display: grid;
        gap: 0.35rem;
      }
      .sarj-modal__field label {
        color: #8fa3bc;
        font: 600 0.92rem/1.2 "Manrope", sans-serif;
      }
      .sarj-modal__field input {
        width: 100%;
        border: 1px solid rgba(232, 238, 247, 0.14);
        background: #102038;
        color: #e8eef7;
        border-radius: 10px;
        padding: 0.75rem 0.85rem;
        font: 700 1.1rem/1.2 "Manrope", sans-serif;
        outline: none;
        color-scheme: dark;
      }
      .sarj-modal__field input:focus {
        border-color: rgba(46, 242, 200, 0.65);
        box-shadow: 0 0 0 2px rgba(46, 242, 200, 0.18), 0 0 14px rgba(46, 242, 200, 0.18);
      }
      .sarj-modal__actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
        margin-top: 0.15rem;
      }
      .sarj-modal__actions.single { grid-template-columns: 1fr; }
      .sarj-modal__btn {
        border: 0;
        border-radius: 10px;
        padding: 0.8rem 0.9rem;
        font: 700 1rem/1 "Manrope", sans-serif;
        cursor: pointer;
      }
      .sarj-modal__btn.ghost {
        background: transparent;
        color: #8fa3bc;
        border: 1px solid rgba(232, 238, 247, 0.14);
      }
      .sarj-modal__btn.ok {
        background: linear-gradient(135deg, #2ef2c8, #5b8cff);
        color: #041820;
        box-shadow: 0 0 16px rgba(46, 242, 200, 0.35);
      }
      .sarj-modal__btn.warn { background: #ffc14d; color: #1f1502; }
      .sarj-modal__btn.danger { background: #ff5e7a; color: #2a0b0b; }
      .is-hidden { display: none !important; }
    `;
    document.head.appendChild(style);

    const toast = document.createElement("div");
    toast.id = "sarjToast";
    toast.className = "sarj-toast";
    toast.setAttribute("role", "status");
    toast.setAttribute("aria-live", "polite");
    document.body.appendChild(toast);

    const modal = document.createElement("div");
    modal.id = "sarjModal";
    modal.className = "sarj-modal";
    modal.setAttribute("role", "dialog");
    modal.setAttribute("aria-modal", "true");
    modal.innerHTML = `
      <div class="sarj-modal__card" id="sarjModalCard">
        <span class="sarj-modal__badge" id="sarjModalBadge"></span>
        <h2 class="sarj-modal__title" id="sarjModalTitle"></h2>
        <p class="sarj-modal__text" id="sarjModalText"></p>
        <div class="sarj-modal__field is-hidden" id="sarjModalField">
          <label id="sarjModalInputLabel" for="sarjModalInput"></label>
          <input id="sarjModalInput" type="text" autocomplete="off" />
        </div>
        <div class="sarj-modal__actions" id="sarjModalActions"></div>
      </div>
    `;
    document.body.appendChild(modal);
  }

  let toastTimer = null;
  let modalResolver = null;

  function tt(key, fallback) {
    return global.I18n && typeof I18n.t === "function" ? I18n.t(key) : fallback;
  }

  function toneLabel(tone) {
    if (tone === "danger") return tt("danger", "Uyarı");
    if (tone === "warn") return tt("warn", "Dikkat");
    return tt("info", "Bilgi");
  }

  function showToast(text, tone = "ok") {
    ensureDom();
    const el = document.getElementById("sarjToast");
    el.className = `sarj-toast ${tone} is-on`;
    el.textContent = text;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove("is-on"), 2600);
  }

  function closeModal(result) {
    const modal = document.getElementById("sarjModal");
    if (!modal) return;
    modal.classList.remove("is-on");
    const resolve = modalResolver;
    modalResolver = null;
    if (resolve) resolve(result);
  }

  function openModal({
    title,
    text,
    tone = "ok",
    confirmText,
    cancelText = null,
    input = null,
  }) {
    if (confirmText == null) confirmText = tt("ok", "Tamam");
    ensureDom();
    return new Promise((resolve) => {
      if (modalResolver) closeModal(null);

      modalResolver = resolve;
      const modal = document.getElementById("sarjModal");
      const card = document.getElementById("sarjModalCard");
      const badge = document.getElementById("sarjModalBadge");
      const titleEl = document.getElementById("sarjModalTitle");
      const textEl = document.getElementById("sarjModalText");
      const field = document.getElementById("sarjModalField");
      const inputEl = document.getElementById("sarjModalInput");
      const inputLabel = document.getElementById("sarjModalInputLabel");
      const actions = document.getElementById("sarjModalActions");

      card.className = `sarj-modal__card ${tone}`;
      badge.textContent = toneLabel(tone);
      titleEl.textContent = title;
      textEl.textContent = text || "";
      textEl.style.display = text ? "" : "none";

      if (input) {
        field.classList.remove("is-hidden");
        inputLabel.textContent = input.label || "";
        const wantsNumber = input.type === "number";
        const mode =
          input.inputMode ||
          (wantsNumber
            ? (input.step != null && Number(input.step) >= 1 && !String(input.step).includes(".")
              ? "numeric"
              : "decimal")
            : "");
        // type=number mobilde tutarsız; text + inputmode daha güvenilir numerik klavye verir
        inputEl.type = wantsNumber ? "text" : (input.type || "text");
        inputEl.inputMode = mode;
        inputEl.pattern = mode === "numeric" ? "[0-9]*" : "";
        inputEl.enterKeyHint = "done";
        inputEl.autocomplete = "off";
        inputEl.value = input.value != null ? String(input.value) : "";
        inputEl.placeholder = input.placeholder || "";
        inputEl.min = wantsNumber ? "" : (input.min != null ? String(input.min) : "");
        inputEl.max = wantsNumber ? "" : (input.max != null ? String(input.max) : "");
        inputEl.step = wantsNumber ? "" : (input.step != null ? String(input.step) : "");
      } else {
        field.classList.add("is-hidden");
        inputEl.value = "";
        inputEl.inputMode = "";
        inputEl.pattern = "";
      }

      actions.className = cancelText ? "sarj-modal__actions" : "sarj-modal__actions single";
      actions.innerHTML = "";

      if (cancelText) {
        const cancelBtn = document.createElement("button");
        cancelBtn.type = "button";
        cancelBtn.className = "sarj-modal__btn ghost";
        cancelBtn.textContent = cancelText;
        cancelBtn.addEventListener("click", () => closeModal(input ? null : false));
        actions.appendChild(cancelBtn);
      }

      const okBtn = document.createElement("button");
      okBtn.type = "button";
      okBtn.className = `sarj-modal__btn ${tone}`;
      okBtn.textContent = confirmText;
      okBtn.addEventListener("click", () => {
        if (input) closeModal(inputEl.value);
        else closeModal(true);
      });
      actions.appendChild(okBtn);

      if (input) {
        inputEl.onkeydown = (e) => {
          if (e.key === "Enter") {
            e.preventDefault();
            okBtn.click();
          }
        };
      }

      modal.classList.add("is-on");
      if (input) {
        inputEl.focus();
        inputEl.select();
      } else {
        okBtn.focus();
      }
    });
  }

  function alertBox(text, opts = {}) {
    return openModal({
      title: opts.title || tt("info", "Bilgi"),
      text,
      tone: opts.tone || "ok",
      confirmText: opts.confirmText || tt("ok", "Tamam"),
      cancelText: null,
    });
  }

  function confirmBox(text, opts = {}) {
    return openModal({
      title: opts.title || tt("confirmTitle", "Onay"),
      text,
      tone: opts.tone || "warn",
      confirmText: opts.confirmText || tt("confirmYes", "Evet"),
      cancelText: opts.cancelText || tt("cancel", "Vazgeç"),
    });
  }

  function promptBox(text, opts = {}) {
    return openModal({
      title: opts.title || tt("promptTitle", "Giriş"),
      text,
      tone: opts.tone || "ok",
      confirmText: opts.confirmText || tt("save", "Kaydet"),
      cancelText: opts.cancelText || tt("cancel", "Vazgeç"),
      input: {
        label: opts.label || "",
        type: opts.type || "text",
        value: opts.value,
        placeholder: opts.placeholder || "",
        min: opts.min,
        max: opts.max,
        step: opts.step,
        inputMode: opts.inputMode,
      },
    });
  }

  global.SarjUi = {
    toast: showToast,
    alert: alertBox,
    confirm: confirmBox,
    prompt: promptBox,
  };
})(window);
