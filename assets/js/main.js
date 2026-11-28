// assets/js/main.js  -  SHARED BEHAVIOUR FOR EVERY PAGE (owner: Member 1). Plain JavaScript only.
// window.TRASHTALK holds baseUrl / loggedIn / role (written by includes/footer.php).
document.addEventListener('DOMContentLoaded', function () {

  // ---- 1. Ask before dangerous actions:  <button data-confirm="Delete this report?"> ----
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      if (!confirm(el.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // ---- 2. Flash messages disappear after 6 seconds ----
  setTimeout(function () {
    document.querySelectorAll('.alert').forEach(function (a) { a.style.display = 'none'; });
  }, 6000);

  // ---- 3. Mobile menu button ----
  var toggle = document.querySelector('.nav-toggle');
  var menu = document.getElementById('main-menu');
  if (toggle && menu) {
    toggle.addEventListener('click', function () {
      var open = menu.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // ---- 4. Dropdown groups (click works on touch screens, hover works on desktop) ----
  var dropdowns = document.querySelectorAll('.dd');
  function closeDropdowns(except) {
    dropdowns.forEach(function (d) {
      if (d !== except) { d.classList.remove('open'); d.querySelector('.dd-btn').setAttribute('aria-expanded', 'false'); }
    });
  }
  dropdowns.forEach(function (d) {
    var btn = d.querySelector('.dd-btn');
    btn.addEventListener('click', function (ev) {
      ev.stopPropagation();
      var open = d.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      closeDropdowns(d);
    });
  });
  document.addEventListener('click', function () { closeDropdowns(null); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closeDropdowns(null); });

  // ---- 5. Show / hide button on every password field ----
  document.querySelectorAll('input[type="password"]').forEach(function (input) {
    var wrap = document.createElement('div');
    wrap.className = 'pw-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pw-toggle';
    btn.textContent = 'Show';
    btn.setAttribute('aria-label', 'Show or hide the password');
    btn.addEventListener('click', function () {
      var hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      btn.textContent = hidden ? 'Hide' : 'Show';
    });
    wrap.appendChild(btn);
  });

  // ---- 6. Stop double submits: the submit button is disabled once the form is really sent ----
  //         Add  data-no-lock  to a form that must not be locked.
  document.querySelectorAll('form').forEach(function (form) {
    if (form.hasAttribute('data-no-lock') || (form.method || '').toLowerCase() !== 'post') return;
    form.addEventListener('submit', function (ev) {
      setTimeout(function () {
        if (ev.defaultPrevented) return;                       // validation stopped it: keep the button usable
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (b) { b.disabled = true; });
      }, 0);
    });
  });
  window.addEventListener('pageshow', function (ev) {          // coming back with the browser Back button
    if (ev.persisted) document.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = false; });
  });
});
