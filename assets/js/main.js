// assets/js/main.js  -  SHARED JS (owner: Member 1). window.TRASHTALK holds baseUrl / loggedIn / role.
document.addEventListener('DOMContentLoaded', function () {
  // Ask before dangerous actions: add  data-confirm="Delete this report?"  to any button or link.
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      if (!confirm(el.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });
  // Hide flash messages after 6 seconds.
  setTimeout(function () {
    document.querySelectorAll('.alert').forEach(function (a) { a.style.display = 'none'; });
  }, 6000);
});
