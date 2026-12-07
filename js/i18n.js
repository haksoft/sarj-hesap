(function (global) {
  const KEY = "sarj_lang";
  const dict = {
    tr: {
      appName: "Şarj Hesap",
      price: "Birim fiyat",
      history: "Geçmiş",
      inbox: "Geri bildirimler",
      inboxUnread: "Geri bildirimler, {n} okunmamış",
      users: "Kullanıcılar",
      menu: "Menü",
      login: "Giriş",
      logout: "Çıkış",
      chargeSetup: "Şarj ayarı",
      duration: "Süre",
      total: "Toplam",
      emptyVehicles: "Hesabına en az bir araç ekle. Sonra seçerek şarj kaydı tutabilirsin.",
      addVehicle: "Araç ekle",
      vehicle: "Araç",
      selectVehicle: "Araç seç",
      edit: "Düzenle",
      odometer: "Kilometre",
      odometerPh: "Opsiyonel · örn. 45230",
      odometerLastPh: "Son · {km}",
      costPer100: "₺/100km",
      kwhPer100: "kWh/100km",
      battery: "Batarya (kWh)",
      cancel: "Vazgeç",
      delete: "Sil",
      save: "Kaydet",
      phase: "Faz",
      phaseSelect: "Faz seçimi",
      singlePhase: "Monofaze",
      threePhase: "Trifaze",
      currentSoc: "Mevcut",
      targetSoc: "Hedef",
      amps: "Amper",
      charge: "Şarj et",
      chargeLogin: "Kayıt için giriş yap",
      guestMode: "Misafir modu",
      noRecords: "kayıt tutulmaz",
      backHome: "Hesaba dön",
      lang: "Dil",
      footerTag: "Şarj Hesap · destek ve önerileriniz için yazın.",
      contactForm: "İletişim formu",
      yourName: "Adınız",
      email: "E-posta",
      message: "Mesaj",
      send: "Gönder",
      sentOk: "Mesajınız alındı.",
      sendFail: "Gönderilemedi.",
      authLead: "Hesap olmadan da hesap yapabilirsin; kayıt tutmak için giriş yap. Gmail veya e-posta/cep + şifre.",
      googleContinue: "Gmail ile devam et",
      or: "veya",
      mode: "Mod",
      signIn: "Giriş",
      signUp: "Kaydol",
      identifier: "E-posta veya cep no",
      identifierPh: "ornek@mail.com veya 05xx...",
      password: "Şifre",
      passwordPh: "En az 8 karakter",
      doLogin: "Giriş yap",
      doRegister: "Kaydol",
      failGeneric: "İşlem başarısız.",
      historyTitle: "Şarj Geçmişi",
      back: "Geri",
      vehicleFilter: "Araç filtresi",
      allVehicles: "Tüm araçlar",
      lastCharges: "Son 10 şarj",
      noCharges: "Henüz şarj kaydı yok.",
      clearHistory: "Geçmişi temizle",
      days: "gün",
      avgDay: "Ort/gün",
      records: "Kayıt",
      noKm: "Km bilgisi yok",
      needTwo: "2 kayıt gerekir",
      pickVehicleKm: "Km özeti için bir araç seç",
      distance: "Mesafe",
      lastKm: "Son km",
      inboxTitle: "Geri bildirimler",
      loading: "Yükleniyor…",
      markAllRead: "Tümünü okundu",
      noFeedback: "Henüz geri bildirim yok.",
      messagesCount: "{n} mesaj",
      messagesUnread: "{n} mesaj · {u} okunmamış",
      newBadge: "yeni",
      markRead: "Okundu",
      deleteMsg: "Sil",
      allRead: "Tümü okundu.",
      adminOnly: "Bu sayfa yalnızca yönetici için.",
      loadFail: "Yüklenemedi.",
      deleteMsgQ: "Bu mesaj silinsin mi?",
      deleted: "Silindi.",
      unitPriceTitle: "Birim fiyat",
      unitPriceLabel: "₺ / kWh",
      priceHint: "Üç zamanlı gece (22:00–06:00) birim fiyatı.\nVergiler dahil tahmini tutar kullanılır.\nSon güncelleme: {when}",
      lastUpdate: "Son güncelleme: {when}",
      source: "Kaynak",
      onlineFail: "(Online alınamadı; son güncel fiyat)",
      invalidPrice: "Geçerli birim fiyat gir.",
      priceSaved: "Birim fiyat: {price} ₺/kWh · {when}",
      priceSaveFail: "Fiyat kaydedilemedi.",
      invalidKm: "Geçerli bir km gir.",
      dupTitle: "Mükerrer kayıt",
      dupBody: "Bu saatte bu araç için zaten bir şarj kaydı var.\n\nMükerreri önlemek için önce Geçmiş’ten o kaydı silmen gerekir.\n\nYine de eklemek istiyor musun?",
      dupConfirm: "Yine de ekle",
      charged: "Şarj eklendi.",
      chargeFail: "Kayıt başarısız.",
      delVehicleTitle: "Araç silinsin mi?",
      delVehicleBody: "Bu araç ve ona ait şarj kayıtları silinecek.",
      vehicleDeleted: "Araç silindi.",
      deleteFail: "Silinemedi.",
      guestVehicleSaved: "Araç ayarı kaydedildi (yalnızca bu cihazda).",
      saveFail: "Kaydedilemedi.",
      vehiclesFail: "Araçlar yüklenemedi.",
      ampLimit: "32 A sınır: süre {time} yapıldı.",
      tooLong: "~{time} gerekir; üst sınır 12s.",
      minShort: "d",
      min: "dk",
      hour: "sa",
      hourCompact: "s",
      never: "henüz yok",
      info: "Bilgi",
      warn: "Dikkat",
      danger: "Uyarı",
      ok: "Tamam",
      clearHistoryQ: "Tüm şarj geçmişi silinsin mi?",
      clearHistoryTitle: "Geçmiş temizlensin mi?",
      clearHistoryBody: "Tüm şarj geçmişin silinecek. Bu işlem geri alınamaz.",
      clearConfirm: "Temizle",
      historyCleared: "Geçmiş temizlendi.",
      clearFail: "Temizlenemedi.",
      historyLoadFail: "Geçmiş yüklenemedi.",
      defaultVehicle: "Araç",
      lastChargesN: "Son {n} şarj",
      lastChargesTotal: "Son {n} şarj · toplam {total}",
      delChargeTitle: "Kayıt silinsin mi?",
      delChargeBody: "Bu şarj kaydı silinecek.",
      chargeDeleted: "Kayıt silindi.",
      delRecord: "Kaydı sil",
      confirmYes: "Evet",
      promptTitle: "Giriş",
      confirmTitle: "Onay",
      phase1Lower: "monofaze",
      phase3Lower: "trifaze",
      avgShort: "ort.",
      lastShort: "son",
      titleHome: "Şarj Hesap",
      titleLogin: "Giriş · Şarj Hesap",
      titleHistory: "Şarj Geçmişi",
      titleInbox: "Geri bildirimler",
      titleUsers: "Kullanıcılar",
      usersTitle: "Kullanıcılar",
      noUsers: "Henüz kullanıcı yok.",
      usersCount: "{n} kullanıcı",
      statusActive: "Aktif",
      statusPassive: "Pasif",
      statusBlocked: "Engelli",
      setActive: "Aktif",
      setPassive: "Pasif",
      setBlocked: "Engelle",
      vehicles: "Araç",
      adminBadge: "Yönetici",
      adminProtected: "Ana yönetici korunur",
      selfProtected: "Kendi hesabınız",
      userUpdated: "Kullanıcı güncellendi.",
      userDeleted: "Kullanıcı silindi.",
      delUserTitle: "Kullanıcı silinsin mi?",
      delUserBody: "{who} ve tüm kayıtları silinecek.",
      home: "Ana sayfa",
    },
    en: {
      appName: "Charge Calc",
      price: "Unit price",
      history: "History",
      inbox: "Feedback",
      inboxUnread: "Feedback, {n} unread",
      users: "Users",
      menu: "Menu",
      login: "Sign in",
      logout: "Sign out",
      chargeSetup: "Charge setup",
      duration: "Duration",
      total: "Total",
      emptyVehicles: "Add at least one vehicle to your account, then select it to log charges.",
      addVehicle: "Add vehicle",
      vehicle: "Vehicle",
      selectVehicle: "Select vehicle",
      edit: "Edit",
      odometer: "Odometer",
      odometerPh: "Optional · e.g. 45230",
      odometerLastPh: "Last · {km}",
      costPer100: "₺/100km",
      kwhPer100: "kWh/100km",
      battery: "Battery (kWh)",
      cancel: "Cancel",
      delete: "Delete",
      save: "Save",
      phase: "Phase",
      phaseSelect: "Phase select",
      singlePhase: "Single-phase",
      threePhase: "Three-phase",
      currentSoc: "Current",
      targetSoc: "Target",
      amps: "Amps",
      charge: "Log charge",
      chargeLogin: "Sign in to save",
      guestMode: "Guest mode",
      noRecords: "not saved",
      backHome: "Back to calculator",
      lang: "Language",
      footerTag: "Charge Calc · write to us for support or ideas.",
      contactForm: "Contact form",
      yourName: "Your name",
      email: "Email",
      message: "Message",
      send: "Send",
      sentOk: "Your message was received.",
      sendFail: "Could not send.",
      authLead: "You can calculate without an account; sign in to save history. Gmail or email/phone + password.",
      googleContinue: "Continue with Gmail",
      or: "or",
      mode: "Mode",
      signIn: "Sign in",
      signUp: "Sign up",
      identifier: "Email or mobile",
      identifierPh: "name@mail.com or +90…",
      password: "Password",
      passwordPh: "At least 8 characters",
      doLogin: "Sign in",
      doRegister: "Sign up",
      failGeneric: "Something went wrong.",
      historyTitle: "Charge history",
      back: "Back",
      vehicleFilter: "Vehicle filter",
      allVehicles: "All vehicles",
      lastCharges: "Last 10 charges",
      noCharges: "No charge records yet.",
      clearHistory: "Clear history",
      days: "days",
      avgDay: "Avg/day",
      records: "Records",
      noKm: "No km data",
      needTwo: "2 records needed",
      pickVehicleKm: "Pick a vehicle for km stats",
      distance: "Distance",
      lastKm: "Last km",
      inboxTitle: "Feedback",
      loading: "Loading…",
      markAllRead: "Mark all read",
      noFeedback: "No feedback yet.",
      messagesCount: "{n} messages",
      messagesUnread: "{n} messages · {u} unread",
      newBadge: "new",
      markRead: "Read",
      deleteMsg: "Delete",
      allRead: "All marked read.",
      adminOnly: "Admins only.",
      loadFail: "Could not load.",
      deleteMsgQ: "Delete this message?",
      deleted: "Deleted.",
      unitPriceTitle: "Unit price",
      unitPriceLabel: "₺ / kWh",
      priceHint: "Three-rate night (22:00–06:00) unit price.\nEstimated amount including taxes.\nLast update: {when}",
      lastUpdate: "Last update: {when}",
      source: "Source",
      onlineFail: "(Online fetch failed; using last price)",
      invalidPrice: "Enter a valid unit price.",
      priceSaved: "Unit price: {price} ₺/kWh · {when}",
      priceSaveFail: "Could not save price.",
      invalidKm: "Enter a valid km value.",
      dupTitle: "Duplicate entry",
      dupBody: "This vehicle already has a charge in this hour.\n\nTo avoid duplicates, delete that entry in History first.\n\nAdd anyway?",
      dupConfirm: "Add anyway",
      charged: "Charge logged.",
      chargeFail: "Could not save.",
      delVehicleTitle: "Delete vehicle?",
      delVehicleBody: "This vehicle and its charge records will be deleted.",
      vehicleDeleted: "Vehicle deleted.",
      deleteFail: "Could not delete.",
      guestVehicleSaved: "Vehicle settings saved (this device only).",
      saveFail: "Could not save.",
      vehiclesFail: "Could not load vehicles.",
      ampLimit: "32 A limit: duration set to {time}.",
      tooLong: "~{time} needed; max is 12h.",
      minShort: "m",
      min: "min",
      hour: "h",
      hourCompact: "h",
      never: "not yet",
      info: "Info",
      warn: "Notice",
      danger: "Warning",
      ok: "OK",
      clearHistoryQ: "Delete all charge history?",
      clearHistoryTitle: "Clear history?",
      clearHistoryBody: "All charge history will be deleted. This cannot be undone.",
      clearConfirm: "Clear",
      historyCleared: "History cleared.",
      clearFail: "Could not clear.",
      historyLoadFail: "Could not load history.",
      defaultVehicle: "Vehicle",
      lastChargesN: "Last {n} charges",
      lastChargesTotal: "Last {n} charges · total {total}",
      delChargeTitle: "Delete record?",
      delChargeBody: "This charge record will be deleted.",
      chargeDeleted: "Record deleted.",
      delRecord: "Delete record",
      confirmYes: "Yes",
      promptTitle: "Input",
      confirmTitle: "Confirm",
      phase1Lower: "single-phase",
      phase3Lower: "three-phase",
      avgShort: "avg",
      lastShort: "last",
      titleHome: "Charge Calc",
      titleLogin: "Sign in · Charge Calc",
      titleHistory: "Charge history",
      titleInbox: "Feedback",
      titleUsers: "Users",
      usersTitle: "Users",
      noUsers: "No users yet.",
      usersCount: "{n} users",
      statusActive: "Active",
      statusPassive: "Passive",
      statusBlocked: "Blocked",
      setActive: "Activate",
      setPassive: "Passive",
      setBlocked: "Block",
      vehicles: "Vehicles",
      adminBadge: "Admin",
      adminProtected: "Primary admin is protected",
      selfProtected: "Your own account",
      userUpdated: "User updated.",
      userDeleted: "User deleted.",
      delUserTitle: "Delete user?",
      delUserBody: "{who} and all their records will be deleted.",
      home: "Home",
    },
  };

  let lang = "tr";

  function detect() {
    try {
      const saved = localStorage.getItem(KEY);
      if (saved === "tr" || saved === "en") return saved;
    } catch {
      /* ignore */
    }
    const nav = String((navigator.language || "tr")).toLowerCase();
    return nav.startsWith("en") ? "en" : "tr";
  }

  function translate(key, vars) {
    const table = dict[lang] || dict.tr;
    let s = table[key] != null ? table[key] : (dict.tr[key] != null ? dict.tr[key] : key);
    if (vars && typeof vars === "object") {
      Object.keys(vars).forEach((k) => {
        s = s.replace(new RegExp("\\{" + k + "\\}", "g"), String(vars[k]));
      });
    }
    return s;
  }

  function apply(root) {
    const scope = root || document;
    scope.querySelectorAll("[data-i18n]").forEach((el) => {
      el.textContent = translate(el.getAttribute("data-i18n"));
    });
    scope.querySelectorAll("[data-i18n-html]").forEach((el) => {
      el.innerHTML = translate(el.getAttribute("data-i18n-html"));
    });
    scope.querySelectorAll("[data-i18n-placeholder]").forEach((el) => {
      el.setAttribute("placeholder", translate(el.getAttribute("data-i18n-placeholder")));
    });
    scope.querySelectorAll("[data-i18n-aria]").forEach((el) => {
      el.setAttribute("aria-label", translate(el.getAttribute("data-i18n-aria")));
    });
    scope.querySelectorAll("[data-i18n-title]").forEach((el) => {
      el.setAttribute("title", translate(el.getAttribute("data-i18n-title")));
    });
    document.documentElement.lang = lang;
    const titleEl = document.querySelector("title[data-i18n]");
    if (titleEl) document.title = translate(titleEl.getAttribute("data-i18n"));
    syncSwitcher();
  }

  function setLang(next) {
    if (next !== "tr" && next !== "en") return;
    lang = next;
    try {
      localStorage.setItem(KEY, lang);
    } catch {
      /* ignore */
    }
    apply();
    document.dispatchEvent(new CustomEvent("i18n:change", { detail: { lang } }));
  }

  function syncSwitcher() {
    document.querySelectorAll(".lang-switch [data-lang-toggle]").forEach((btn) => {
      btn.textContent = lang.toUpperCase();
      btn.setAttribute("aria-label", lang === "tr" ? "Türkçe · English" : "English · Türkçe");
      btn.title = lang === "tr" ? "English" : "Türkçe";
    });
  }

  function mountSwitcher(host) {
    if (!host || host.querySelector(".lang-switch")) return;
    const wrap = document.createElement("div");
    wrap.className = "lang-switch";
    wrap.innerHTML = '<button type="button" data-lang-toggle>' + lang.toUpperCase() + "</button>";
    wrap.addEventListener("click", (e) => {
      if (!e.target.closest("[data-lang-toggle]")) return;
      setLang(lang === "tr" ? "en" : "tr");
    });
    host.appendChild(wrap);
    syncSwitcher();
  }

  function injectCss() {
    if (document.getElementById("esarj-i18n-css")) return;
    const style = document.createElement("style");
    style.id = "esarj-i18n-css";
    style.textContent = `
      .lang-switch {
        display: inline-flex;
        flex-shrink: 0;
      }
      .lang-switch button {
        appearance: none;
        box-sizing: border-box;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.25rem;
        height: 2.25rem;
        padding: 0;
        border: 1px solid rgba(46, 242, 200, 0.35);
        border-radius: 10px;
        background: linear-gradient(145deg, rgba(46, 242, 200, 0.22), rgba(91, 140, 255, 0.16));
        color: #2ef2c8;
        font: inherit;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        cursor: pointer;
        box-shadow: 0 0 12px rgba(46, 242, 200, 0.2);
      }
    `;
    document.head.appendChild(style);
  }

  lang = detect();

  global.I18n = {
    t: translate,
    apply,
    setLang,
    getLang: () => lang,
    mountSwitcher,
    injectCss,
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => {
      injectCss();
      const actions = document.querySelector(".top-actions") || document.querySelector(".app");
      if (actions) mountSwitcher(actions);
      apply();
    });
  } else {
    injectCss();
    const actions = document.querySelector(".top-actions") || document.querySelector(".app");
    if (actions) mountSwitcher(actions);
    apply();
  }
})(window);
