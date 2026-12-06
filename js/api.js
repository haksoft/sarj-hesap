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

  function setToken(token) {
    try {
      if (token) localStorage.setItem(TOKEN_KEY, token);
      else localStorage.removeItem(TOKEN_KEY);
    } catch {
      /* ignore */
    }
  }

  function getSelectedVehicleId() {
    try {
      return localStorage.getItem(SELECTED_VEHICLE_KEY);
    } catch {
      return null;
    }
  }

  function setSelectedVehicleId(id) {
    try {
      if (id) localStorage.setItem(SELECTED_VEHICLE_KEY, id);
      else localStorage.removeItem(SELECTED_VEHICLE_KEY);
    } catch {
      /* ignore */
    }
  }

  function logout() {
    setToken(null);
    setSelectedVehicleId(null);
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

  global.SarjApi = {
    TOKEN_KEY,
    getToken,
    setToken,
    isLoggedIn,
    getSelectedVehicleId,
    setSelectedVehicleId,
    logout,
    api,
    requireAuth,
    googleLoginUrl,
  };
})(window);
