// assets/js/script.js - small front-end helpers
document.addEventListener('DOMContentLoaded', function () {

  // Ask before dangerous actions: <form data-confirm="Are you sure?">
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // Checkout: show only the fields for the selected payment method
  var radios = document.querySelectorAll('input[name="payment_method"]');
  function togglePayFields() {
    var chosen = document.querySelector('input[name="payment_method"]:checked');
    document.querySelectorAll('.pay-fields').forEach(function (box) {
      var show = chosen && box.getAttribute('data-method') === chosen.value;
      box.classList.toggle('d-none', !show);
      box.querySelectorAll('input').forEach(function (i) { i.required = !!show; });
    });
  }
  radios.forEach(function (r) { r.addEventListener('change', togglePayFields); });
  if (radios.length) togglePayFields();

  // Stop double-clicking the Place Order button
  var order = document.getElementById('orderForm');
  if (order) {
    order.addEventListener('submit', function () {
      var b = order.querySelector('button[type=submit]');
      if (b) { b.disabled = true; b.innerHTML = 'Processing...'; }
    });
  }

  // Print / save invoice as PDF
  document.querySelectorAll('.js-print').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });
});
