(function () {
  "use strict";

  function renderCountdowns() {
    document.querySelectorAll(".countdown[data-deadline]").forEach(function (el) {
      var target = new Date(el.getAttribute("data-deadline")).getTime();
      var out = el.querySelector(".cd-text") || el;
      // Calculate remaining time from the deadline
      var diff = target - Date.now();
      if (isNaN(target)) return;
      if (diff <= 0) {
        out.textContent = "deadline passed";
        el.classList.add("expired");
        return;
      }
      var d = Math.floor(diff / 86400000);
      var h = Math.floor((diff % 86400000) / 3600000);
      var m = Math.floor((diff % 3600000) / 60000);
      var s = Math.floor((diff % 60000) / 1000);
      out.textContent = (d > 0 ? d + "d " : "") + h + "h " + m + "m " + s + "s";
      el.classList.toggle("urgent", diff < 86400000);
    });
  }
  if (document.querySelector(".countdown[data-deadline]")) {
    renderCountdowns();
    setInterval(renderCountdowns, 1000);
  }

  document.querySelectorAll("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      if (typeof HTMLDialogElement === "undefined") {
        if (!window.confirm(f.dataset.confirm)) e.preventDefault();
        return;
      }
      e.preventDefault();
      const dialog = document.createElement("dialog");
      dialog.setAttribute("aria-label", "Confirm action");
      dialog.innerHTML =
        '<h2>Confirm action</h2><p></p><form method="dialog"><button autofocus class="btn btn-ghost" value="back">Go back</button><button class="btn btn-danger" value="yes">Confirm</button></form>';
      dialog.querySelector("p").textContent = f.dataset.confirm;
      dialog.addEventListener("close", function () {
        dialog.remove();
        if (dialog.returnValue === "yes") HTMLFormElement.prototype.submit.call(f);
      });
      document.body.appendChild(dialog);
      dialog.showModal();
    });
  });

  document.querySelectorAll("select.auto-submit").forEach(function (s) {
    s.addEventListener("change", function () {
      s.form.submit();
    });
  });

  document.querySelectorAll("[data-fill]").forEach(function (b) {
    b.addEventListener("click", function () {
      var input = document.getElementById(b.getAttribute("data-fill"));
      if (input) input.value = b.getAttribute("data-value");
      var ps = document.getElementById("payment_status");
      if (ps) ps.value = "auto";
    });
  });

  var form = document.getElementById("bookingForm");
  if (!form) return;

  var price = parseFloat(form.getAttribute("data-price"));
  var maxPax = parseInt(form.getAttribute("data-max"), 10) || 20;
  var paxInput = document.getElementById("pax");
  var plan = document.getElementById("payment_plan");
  var months = document.getElementById("installment_months");
  var monthsWrap = document.getElementById("monthsWrap");
  var rows = document.getElementById("passengerRows");
  var tpl = document.getElementById("passengerTemplate");
  var peso = function (n) {
    return "₱" + n.toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };
  var round2 = function (n) {
    return Math.round(n * 100) / 100;
  };

  // Preserve existing entries when adding passengers
  function syncPassengerRows(pax) {
    var current = rows.querySelectorAll(".passenger-row");
    for (var i = current.length; i < pax; i++) {
      var html = tpl.innerHTML.replace(/999/g, String(i));
      var wrap = document.createElement("div");
      wrap.innerHTML = html;
      var row = wrap.firstElementChild;
      row.querySelector(".pnum").textContent = String(i + 1);
      rows.appendChild(row);
    }
    for (var j = current.length - 1; j >= pax; j--) {
      current[j].remove();
    }
  }

  function addCell(tr, text, cls) {
    var td = document.createElement("td");
    td.textContent = text;
    if (cls) td.className = cls;
    tr.appendChild(td);
  }

  // Preview fare, discounts and add-ons
  function update() {
    var pax = parseInt(paxInput.value, 10);
    if (isNaN(pax) || pax < 1) pax = 1;
    if (pax > maxPax) pax = maxPax;
    syncPassengerRows(pax);

    var lines = [];
    var fare = round2(price * pax);
    lines.push(["Package fare (" + pax + " × " + peso(price) + ")", fare]);
    var discount = pax >= 5 ? round2(fare * 0.1) : 0;
    if (discount) lines.push(["Group discount (10%)", -discount]);
    var addonTotal = 0;
    form.querySelectorAll('input[name="addons[]"]:checked').forEach(function (cb) {
      var qty = cb.getAttribute("data-perpax") === "1" ? pax : 1;
      var amt = round2(parseFloat(cb.getAttribute("data-price")) * qty);
      addonTotal += amt;
      lines.push([cb.getAttribute("data-name") + " × " + qty, amt]);
    });
    var total = round2(fare + addonTotal - discount);
    var p = plan.value;
    var due = total;
    var note = "";
    monthsWrap.hidden = p !== "installment";
    if (p === "downpayment") {
      due = round2(total * 0.2);
      note = "Balance of " + peso(round2(total - due)) + " is due 30 days before departure.";
    } else if (p === "installment") {
      var m = parseInt(months.value, 10);
      due = round2(total / m);
      note = m + " monthly payments of about " + peso(due) + ".";
    }

    var tbody = document.querySelector("#previewTable tbody");
    tbody.textContent = "";
    lines.forEach(function (l) {
      var tr = document.createElement("tr");
      addCell(tr, l[0]);
      addCell(tr, peso(l[1]), "num");
      tbody.appendChild(tr);
    });
    document.getElementById("pvTotal").textContent = peso(total);
    document.getElementById("pvDue").textContent = peso(due);
    document.getElementById("pvNote").textContent = note;
  }

  form.addEventListener("input", function (e) {
    if (e.target === paxInput || e.target.name === "addons[]") update();
  });
  form.addEventListener("change", update);
  update();
})();
