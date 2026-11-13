// assets/js/validation.js  -  FORM VALIDATION HELPERS (owner: Member 1)
// Add class="needs-validation" to a <form>. Fields with the "required" attribute are checked before submit.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      var ok = true;
      form.querySelectorAll('[required]').forEach(function (f) {
        if (!f.value.trim()) { f.style.borderColor = '#e04b5a'; ok = false; } else { f.style.borderColor = ''; }
      });
      if (!ok) { ev.preventDefault(); alert('Please fill in all required fields.'); }
    });
  });
});
