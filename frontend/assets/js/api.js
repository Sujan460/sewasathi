// SewaSathi - shared API helper. Every dashboard/form page loads this.

const API_BASE = "/sewasathi/api"; // MUST match your WAMP folder name exactly — check your address bar

async function api(path, { method = "GET", body = null } = {}) {
  const opts = { method, headers: {}, credentials: "same-origin" };
  if (body) {
    opts.headers["Content-Type"] = "application/json";
    opts.body = JSON.stringify(body);
  }
  const res = await fetch(`${API_BASE}${path}`, opts);
  let data;
  try { data = await res.json(); }
  catch { data = { success: false, message: "Unexpected server response." }; }
  return { ok: res.ok, status: res.status, data };
}

async function apiForm(path, formData) {
  const res = await fetch(`${API_BASE}${path}`, { method: "POST", body: formData, credentials: "same-origin" });
  let data;
  try { data = await res.json(); }
  catch { data = { success: false, message: "Unexpected server response." }; }
  return { ok: res.ok, status: res.status, data };
}

function showAlert(el, message, type = "error") {
  el.textContent = message;
  el.className = `alert alert-${type} show`;
}

function badge(status) {
  const label = status.replace(/_/g, " ");
  return `<span class="badge badge-${status}">${label}</span>`;
}

// Fast, client-cached check — fine for in-page convenience checks (e.g. "can
// this button open a booking modal") where a stale cache just means the next
// API call fails with 401 and the user tries again. NOT safe as the only
// gate on a whole page — see requireAuthServer below for that.
function requireAuth(allowedRoles) {
  const user = JSON.parse(sessionStorage.getItem("ss_user") || "null");
  if (!user || (allowedRoles && !allowedRoles.includes(user.role))) {
    window.location.href = "login.html";
    return null;
  }
  return user;
}

// The real fix for "navigating pages logs me out": this asks the SERVER
// (via the actual PHP session cookie) who's logged in, instead of trusting
// a client-side cache that can go stale or get cleared independently of the
// real session. Every dashboard-style page should gate on this, not on
// requireAuth() above. Returns the user object once confirmed, or redirects
// to login.html and returns null.
async function requireAuthServer(allowedRoles) {
  const { data } = await api("/auth/me.php");
  if (!data.success || (allowedRoles && !allowedRoles.includes(data.user.role))) {
    window.location.href = "login.html";
    return null;
  }
  sessionStorage.setItem("ss_user", JSON.stringify(data.user));
  return data.user;
}
