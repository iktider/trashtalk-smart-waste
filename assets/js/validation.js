// assets/js/validation.js  -  FORM VALIDATION HELPERS (owner: Member 1). Plain JavaScript only.
// Use:  <form class="needs-validation" novalidate> ... </form>
// Checks before the form is sent (the server checks again - never trust only the browser):
//   required        -> field must not be empty
//   minlength="8"   -> minimum length
//   data-match="#id"-> value must equal the field with that id (confirm password)
//   type="email"    -> simple email shape
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form.needs-validation').forEach(function (form) {
    function showError(field, message) {
      field.classList.add('invalid');
      var box = field.parentNode.querySelector('.field-error[data-for="' + field.id + '"]');
      if (!box) {
        box = document.createElement('div');
        box.className = 'field-error';
        box.setAttribute('data-for', field.id);
        field.insertAdjacentElement('afterend', box);
      }
      box.textContent = message;
    }
    function clearError(field) {
      field.classList.remove('invalid');
      var box = field.parentNode.querySelector('.field-error[data-for="' + field.id + '"]');
      if (box) box.remove();
    }
    function check(field) {
      var value = field.value;
      if (field.hasAttribute('required') && value.trim() === '') return 'This field is required.';
      var min = parseInt(field.getAttribute('minlength'), 10);
      if (min && value.length > 0 && value.length < min) return 'Use at least ' + min + ' characters.';
      if (field.type === 'email' && value !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return 'Enter a valid email address.';
      var match = field.getAttribute('data-match');
      if (match) {
        var other = form.querySelector(match);
        if (other && other.value !== value) return 'The two passwords do not match.';
      }
      return '';
    }

    form.addEventListener('submit', function (ev) {
      var firstBad = null;
      form.querySelectorAll('input, select, textarea').forEach(function (field) {
        if (!field.id) return;
        var message = check(field);
        if (message) { showError(field, message); if (!firstBad) firstBad = field; }
        else { clearError(field); }
      });
      if (firstBad) { ev.preventDefault(); firstBad.focus(); }
    });
    form.addEventListener('input', function (ev) {
      if (ev.target.id && ev.target.classList.contains('invalid') && !check(ev.target)) clearError(ev.target);
    });
  });
});
