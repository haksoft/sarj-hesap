(function (global) {
  const TOKEN_KEY = "sarj_hesap_token";
  const SELECTED_VEHICLE_KEY = "sarj_selected_vehicle";

  function apiBase() {
    const path = location.pathname.replace(/\\/g, "/");
    const dir = path.endsWith("/") ? path : path.replace(/\/[^/]*$/, "/");
    return dir + "api";
  }

  function getToken() {
    try {
      return localStorage.getItem(TOKEN_KEY);
    } catch {
      return null;
    }
  }

  /** JWT payload.sub — yalnızca istemci tercihi anahtarı için (doğrulama sunucuda). */
  function tokenSub(token) {
    try {
      const parts = String(token || "").split(".");
      if (parts.length !== 3) return null;
      let b64 = parts[1].replace(/-/g, "+").replace(/_/g, "/");
      const pad = b64.length % 4;
      if (pad) b64 += "=".repeat(4 - pad);
      const payload = JSON.parse(atob(b64));
      return payload && payload.sub != null ? String(payload.sub) : null;
    } catch {
      return null;
    }
  }

  function selectedStorageKey(token) {
    const sub = tokenSub(token !== undefined ? token : getToken());
    return sub ? `${SELECTED_VEHICLE_KEY}:${sub}` : SELECTED_VEHICLE_KEY;
  }

  function setToken(token) {
    const prev = getToken();
    try {
      if (token) localStorage.setItem(TOKEN_KEY, token);
      else localStorage.removeItem(TOKEN_KEY);
    } catch {
      /* ignore */
    }
    if ((token || "") !== (prev || "")) {
      try {
        // Eski global anahtar — hesaplar arası sızıntıyı kes
        localStorage.removeItem(SELECTED_VEHICLE_KEY);
      } catch {
        /* ignore */
      }
      try {
        global.dispatchEvent(
          new CustomEvent("sarj:authchange", {
            detail: { token: token || null, prev: prev || null },
          })
        );
      } catch {
        /* ignore */
      }
    }
  }

  function getSelectedVehicleId() {
    try {
      const scopedKey = selectedStorageKey();
      const scoped = localStorage.getItem(scopedKey);
      if (scoped) return scoped;
      const legacy = localStorage.getItem(SELECTED_VEHICLE_KEY);
      if (legacy && tokenSub(getToken())) {
        localStorage.setItem(scopedKey, legacy);
        localStorage.removeItem(SELECTED_VEHICLE_KEY);
        return legacy;
      }
      return legacy;
    } catch {
      return null;
    }
  }

  function setSelectedVehicleId(id) {
    try {
      const key = selectedStorageKey();
      if (id) localStorage.setItem(key, id);
      else localStorage.removeItem(key);
    } catch {
      /* ignore */
    }
  }

  function logout() {
    setSelectedVehicleId(null);
    setToken(null);
  }

  async function api(path, options = {}) {
    const headers = Object.assign({ "Content-Type": "application/json" }, options.headers || {});
    const token = getToken();
    if (token) headers.Authorization = `Bearer ${token}`;

    const res = await fetch(`${apiBase()}${path}`, Object.assign({}, options, { headers }));
    let data = null;
    try {
      data = await res.json();
    } catch {
      data = null;
    }

    if (res.status === 401) {
      logout();
      const err = new Error((data && data.error) || "Oturum gerekli.");
      err.status = 401;
      throw err;
    }

    if (
      res.status === 403 &&
      data &&
      (data.code === "BLOCKED" || data.code === "PASSIVE")
    ) {
      logout();
      const err = new Error((data && data.error) || "Hesap kullanılamıyor.");
      err.status = 403;
      err.code = data.code;
      err.payload = data;
      throw err;
    }

    if (!res.ok) {
      const err = new Error((data && data.error) || "İşlem başarısız.");
      err.status = res.status;
      err.code = data && data.code ? data.code : null;
      err.payload = data;
      throw err;
    }

    return data;
  }

  function isLoggedIn() {
    return !!getToken();
  }

  function requireAuth(redirectTo) {
    if (!getToken()) {
      location.href = redirectTo || "giris";
      return false;
    }
    return true;
  }

  function googleLoginUrl() {
    return `${apiBase()}/auth/google`;
  }

  // Başka sekmede giriş/çıkış olursa bu sekme yenilensin
  window.addEventListener("storage", (e) => {
    if (e.key !== TOKEN_KEY) return;
    try {
      global.dispatchEvent(
        new CustomEvent("sarj:authchange", {
          detail: { token: e.newValue || null, prev: e.oldValue || null, crossTab: true },
        })
      );
    } catch {
      /* ignore */
    }
  });

  global.SarjApi = {
    TOKEN_KEY,
    getToken,
    setToken,
    tokenSub,
    isLoggedIn,
    getSelectedVehicleId,
    setSelectedVehicleId,
    logout,
    api,
    requireAuth,
    googleLoginUrl,
  };
})(window);
