// SewaSathi - shared payment modal. Include after api.js on any page that
// needs to collect a payment (booking, membership, worker subscription).
// Injects its own markup so pages don't need to duplicate the modal HTML.
//
// Usage: openPaymentModal({ type: "booking"|"membership"|"subscription", id, amount, allowAuto, onDone })

const PAYMENT_ENDPOINTS = {
  booking:      { manual: "/payment/submit_manual.php",     auto: "/payment/initiate.php",    idField: "booking_id" },
  membership:   { manual: "/membership/submit_manual.php",  auto: "/membership/subscribe.php", idField: "plan_id" },
  subscription: { manual: "/subscription/submit_manual.php", auto: null,                        idField: "plan_id" },
};

let _paymentCtx = null;

function _ensurePaymentModal() {
  if (document.getElementById("paymentModal")) return;

  const div = document.createElement("div");
  div.innerHTML = `
    <div class="modal-overlay" id="paymentModal">
      <div class="modal">
        <button class="modal-close" onclick="closePaymentModal()">✕</button>
        <h2 style="margin-bottom:4px;">Complete Payment</h2>
        <p class="auth-sub" id="paymentAmountLabel"></p>

        <div class="payment-tabs" id="paymentTabs">
          <button type="button" class="payment-tab active" data-tab="manual">Pay via eSewa QR</button>
          <button type="button" class="payment-tab" data-tab="auto" id="autoTabBtn">Pay via eSewa (sandbox)</button>
        </div>

        <div id="manualTabPanel">
          <img src="assets/images/esewa-qr-placeholder.png" alt="eSewa QR" style="max-width:200px;display:block;margin:0 auto 14px;border-radius:12px;">
          <p style="text-align:center;font-size:13px;color:var(--slate);margin-bottom:16px;">
            Scan with your eSewa app and pay <strong id="manualAmount"></strong> to
            <strong>9762565547 (Sujan Khanal)</strong>, then enter the transaction ID below.
          </p>
          <div class="alert" id="paymentModalAlert"></div>
          <div class="field"><label>eSewa Transaction ID / Reference</label><input type="text" id="proofReference" placeholder="e.g. 000AB1C"></div>
          <div class="field"><label>Screenshot (optional)</label><input type="file" id="proofImage" accept=".jpg,.jpeg,.png"></div>
          <button class="btn btn-primary btn-lg btn-block" id="submitManualBtn">I've Paid — Submit for Verification</button>
          <p style="font-size:12.5px;color:var(--slate);text-align:center;margin-top:10px;">An admin verifies this manually — usually within a few hours.</p>
        </div>

        <div id="autoTabPanel" style="display:none;">
          <p style="font-size:13px;color:var(--slate);margin-bottom:16px;">
            This uses eSewa's official test sandbox to demonstrate a real signed-API
            integration. In test mode it settles to eSewa's shared sandbox merchant,
            not a personal eSewa ID — use the QR option to actually pay
            9762565547 directly.
          </p>
          <button class="btn btn-outline btn-lg btn-block" id="submitAutoBtn">Continue to eSewa Sandbox</button>
        </div>
      </div>
    </div>
  `;
  document.body.appendChild(div.firstElementChild);

  document.querySelectorAll("#paymentTabs .payment-tab").forEach(tab => {
    tab.addEventListener("click", () => {
      document.querySelectorAll("#paymentTabs .payment-tab").forEach(t => t.classList.remove("active"));
      tab.classList.add("active");
      document.getElementById("manualTabPanel").style.display = tab.dataset.tab === "manual" ? "block" : "none";
      document.getElementById("autoTabPanel").style.display = tab.dataset.tab === "auto" ? "block" : "none";
    });
  });

  document.getElementById("submitManualBtn").addEventListener("click", _submitManualPayment);
  document.getElementById("submitAutoBtn").addEventListener("click", _submitAutoPayment);
}

function openPaymentModal({ type, id, amount, allowAuto = true, onDone = null }) {
  _ensurePaymentModal();
  _paymentCtx = { type, id, amount, onDone };

  document.getElementById("paymentAmountLabel").textContent = `Amount due: Rs ${Number(amount).toLocaleString()}`;
  document.getElementById("manualAmount").textContent = `Rs ${Number(amount).toLocaleString()}`;
  document.getElementById("proofReference").value = "";
  document.getElementById("proofImage").value = "";
  document.getElementById("paymentModalAlert").classList.remove("show");

  const autoAvailable = allowAuto && PAYMENT_ENDPOINTS[type].auto;
  document.getElementById("autoTabBtn").style.display = autoAvailable ? "inline-block" : "none";
  document.querySelector('#paymentTabs .payment-tab[data-tab="manual"]').click();

  document.getElementById("paymentModal").classList.add("open");
}

function closePaymentModal() {
  document.getElementById("paymentModal")?.classList.remove("open");
}

async function _submitManualPayment() {
  const alertBox = document.getElementById("paymentModalAlert");
  const reference = document.getElementById("proofReference").value.trim();
  if (!reference) { showAlert(alertBox, "Enter the eSewa transaction ID.", "error"); return; }

  const { type, id, onDone } = _paymentCtx;
  const cfg = PAYMENT_ENDPOINTS[type];

  const fd = new FormData();
  fd.append(cfg.idField, id);
  fd.append("proof_reference", reference);
  const fileInput = document.getElementById("proofImage");
  if (fileInput.files.length) fd.append("proof_image", fileInput.files[0]);

  const { data } = await apiForm(cfg.manual, fd);
  if (!data.success) { showAlert(alertBox, data.message, "error"); return; }

  showAlert(alertBox, data.message, "success");
  setTimeout(() => { closePaymentModal(); if (onDone) onDone(); }, 1400);
}

async function _submitAutoPayment() {
  const { type, id } = _paymentCtx;
  const cfg = PAYMENT_ENDPOINTS[type];
  if (!cfg.auto) return;

  const body = cfg.idField === "booking_id" ? { booking_id: id } : { plan_id: id };
  const { data } = await api(cfg.auto, { method: "POST", body });
  if (!data.success) { alert(data.message); return; }

  const form = document.createElement("form");
  form.method = "POST";
  form.action = data.form_url;
  Object.entries(data.fields).forEach(([key, value]) => {
    const input = document.createElement("input");
    input.type = "hidden"; input.name = key; input.value = value;
    form.appendChild(input);
  });
  document.body.appendChild(form);
  form.submit();
}
