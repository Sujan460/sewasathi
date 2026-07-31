// SewaSathi - shared nav auth area. Include on every page after api.js.
// Renders into <div id="navAuthArea"></div> inside the header.
//
// FIX (v3): this replaces relying on sessionStorage as the source of truth
// for "am I logged in". sessionStorage is cleared when a tab closes, which
// made it LOOK like login wasn't persisting even though the PHP session
// often still was. Every page now asks the server directly via /auth/me.php.

const DASH_BY_ROLE = { admin: "dashboard-admin.html", worker: "dashboard-worker.html", customer: "dashboard-customer.html" };

async function initNav() {
  const mount = document.getElementById("navAuthArea");
  if (!mount) return;

  const { data } = await api("/auth/me.php");

  if (!data.success) {
    mount.innerHTML = `
      <a href="login.html" class="btn btn-text">Log in</a>
      <a href="register.html" class="btn btn-primary">Register</a>
    `;
    return;
  }

  const user = data.user;
  sessionStorage.setItem("ss_user", JSON.stringify(user)); // kept only as a same-tab cache, never trusted alone

  mount.innerHTML = `
    <div class="nav-auth-area">
      <button class="notif-bell" id="notifBell" aria-label="Notifications">
        🔔<span class="notif-dot" id="notifDot" style="display:none;"></span>
      </button>
      <div class="notif-panel" id="notifPanel"></div>

      <div style="position:relative;">
        <button class="profile-btn" id="profileBtn">
          <span class="profile-avatar">${initials(user.name)}</span>
          ${user.name.split(" ")[0]}
        </button>
        <div class="profile-menu" id="profileMenu">
          <a href="${DASH_BY_ROLE[user.role] || 'dashboard-customer.html'}">Dashboard</a>
          ${user.role === "worker" ? '<a href="wallet.html">Wallet</a><a href="worker-subscription.html">Subscription</a>' : ''}
          ${user.role === "customer" ? '<a href="membership.html">Membership</a>' : ''}
          <button class="danger" id="navLogoutBtn">Log out</button>
        </div>
      </div>
    </div>
  `;

  document.getElementById("profileBtn").addEventListener("click", () => {
    document.getElementById("profileMenu").classList.toggle("open");
    document.getElementById("notifPanel").classList.remove("open");
  });
  document.getElementById("notifBell").addEventListener("click", () => {
    document.getElementById("notifPanel").classList.toggle("open");
    document.getElementById("profileMenu").classList.remove("open");
    loadNotifications();
  });
  document.addEventListener("click", (e) => {
    if (!e.target.closest(".nav-auth-area") && !e.target.closest(".profile-btn") && !e.target.closest(".profile-menu")) {
      document.getElementById("notifPanel")?.classList.remove("open");
      document.getElementById("profileMenu")?.classList.remove("open");
    }
  });
  document.getElementById("navLogoutBtn").addEventListener("click", async () => {
    await api("/auth/logout.php", { method: "POST" });
    sessionStorage.removeItem("ss_user");
    window.location.href = "login.html";
  });

  checkUnreadNotifications();
}

async function checkUnreadNotifications() {
  const { data } = await api("/notifications/list.php?unread_only=1");
  const dot = document.getElementById("notifDot");
  if (dot) dot.style.display = (data.success && data.notifications.length) ? "block" : "none";
}

async function loadNotifications() {
  const panel = document.getElementById("notifPanel");
  panel.innerHTML = `<div class="notif-empty">Loading…</div>`;
  const { data } = await api("/notifications/list.php");
  if (!data.success || !data.notifications.length) {
    panel.innerHTML = `<div class="notif-empty">No notifications yet.</div>`;
    return;
  }
  panel.innerHTML = data.notifications.map(n => `
    <div class="notif-item ${n.is_read ? '' : 'unread'}">
      <strong>${esc(n.title)}</strong>
      ${esc(n.message)}<br><span>${timeAgo(n.created_at)}</span>
    </div>
  `).join("");
  api("/notifications/mark_read.php", { method: "POST" }); // mark all read now that they've been seen
  document.getElementById("notifDot").style.display = "none";
}

function initials(name) { return name.split(" ").map(n => n[0]).join("").slice(0, 2).toUpperCase(); }
function esc(s) { const d = document.createElement("div"); d.textContent = s || ""; return d.innerHTML; }
function timeAgo(dateStr) {
  const diff = (Date.now() - new Date(dateStr.replace(" ", "T"))) / 1000;
  if (diff < 60) return "just now";
  if (diff < 3600) return Math.floor(diff / 60) + "m ago";
  if (diff < 86400) return Math.floor(diff / 3600) + "h ago";
  return Math.floor(diff / 86400) + "d ago";
}

document.addEventListener("DOMContentLoaded", initNav);
