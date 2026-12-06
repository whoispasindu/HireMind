/*
 * HireMind — assets/js/app.js
 * Small progressive enhancements only; every page works without JavaScript.
 *  - form[data-confirm]  : asks before a destructive action (suspend, remove, cancel …)
 *  - [data-dismiss]      : closes a flash message
 *  - [data-toggle-role]  : register page shows the fields for the chosen role
 * AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
(function () {
  'use strict';

  document.addEventListener('submit', function (event) {
    var form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
      event.preventDefault();
    }
  });

  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-dismiss]');
    if (button) {
      var box = button.closest('[role="status"],[role="alert"]');
      if (box) box.hidden = true;
    }
  });

  document.addEventListener('DOMContentLoaded', function () {
    var radios = document.querySelectorAll('input[data-toggle-role]');
    function sync() {
      var chosen = document.querySelector('input[data-toggle-role]:checked');
      document.querySelectorAll('[data-role-fields]').forEach(function (box) {
        var show = chosen && box.dataset.roleFields === chosen.value;
        box.hidden = !show;
        // Hidden fields must not block submit with "required".
        box.querySelectorAll('[data-required]').forEach(function (input) { input.required = show; });
      });
    }
    radios.forEach(function (r) { r.addEventListener('change', sync); });
    if (radios.length) sync();

    // Post-project page: "Add requirement" clones the last row (up to data-max rows).
    var addButton = document.querySelector('[data-add-requirement]');
    if (addButton) {
      addButton.addEventListener('click', function () {
        var list = document.querySelector('[data-requirements]');
        var rows = list.querySelectorAll('[data-requirement-row]');
        if (rows.length >= Number(addButton.dataset.max)) { addButton.disabled = true; return; }
        var i = rows.length;
        var row = rows[rows.length - 1].cloneNode(true);
        row.querySelector('[data-number]').textContent = String(i + 1);
        var text = row.querySelector('input[name^="req_text"]');
        text.name = 'req_text[' + i + ']'; text.id = 'req' + i; text.value = '';
        row.querySelector('label.sr-only').htmlFor = 'req' + i;
        row.querySelector('label.sr-only').textContent = 'Requirement ' + (i + 1);
        var box = row.querySelector('input[type="checkbox"]');
        box.name = 'req_mandatory[' + i + ']'; box.checked = true;
        list.appendChild(row);
        text.focus();
        if (i + 1 >= Number(addButton.dataset.max)) addButton.disabled = true;
      });
    }

    // Payment form: live fee preview. The rate comes from the database (fn_platform_fee) via data-fee-rate.
    var amountInput = document.querySelector('[data-fee-rate]');
    if (amountInput) {
      var rate = Number(amountInput.dataset.feeRate);
      var feeOut = document.querySelector('[data-fee-out]');
      var netOut = document.querySelector('[data-net-out]');
      var payLabel = document.querySelector('[data-pay-label]');
      var fmt = function (n) { return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
      var update = function () {
        var amount = Math.max(0, Number(amountInput.value) || 0);
        var fee = Math.round(amount * rate * 100) / 100;
        feeOut.textContent = fmt(fee);
        netOut.textContent = fmt(amount - fee);
        if (payLabel) payLabel.textContent = 'Pay ' + fmt(amount);
      };
      amountInput.addEventListener('input', update);
      update();
    }
  });
})();
