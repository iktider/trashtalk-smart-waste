// assets/js/validation.js  -  FORM VALIDATION HELPERS (owner: Member 1). Plain JavaScript only.
// Use:  <form class="needs-validation" novalidate> ... every field needs an id ... </form>
// The browser checks first; the SERVER checks again (never trust only the browser).
//   required            field must not be empty
//   minlength / maxlength
//   min / max           for type="number"
//   type="email"        simple email shape
//   data-match="#id"    value must equal the field with that id (confirm password)
//   pattern="..."       regular expression; message from data-pattern-message="..."
//   type="file"         accept="image/*" and data-max-mb="2" check type and size
//   data-counter        on a textarea / text input with maxlength: shows "12 / 255"
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form.needs-validation').forEach(function (form) {

    function showError(field, message) {
      field.classList.add('invalid');
      var box = form.querySelector('.field-error[data-for="' + field.id + '"]');
      if (!box) {
        box = document.createElement('div');
        box.className = 'field-error';
        box.setAttribute('data-for', field.id);
        box.setAttribute('role', 'alert');
        var anchor = field.closest('.pw-wrap') || field;
        anchor.insertAdjacentElement('afterend', box);
      }
      box.textContent = message;
    }
    function clearError(field) {
      field.classList.remove('invalid');
      var box = form.querySelector('.field-error[data-for="' + field.id + '"]');
      if (box) box.remove();
    }

    function check(field) {
      var value = field.value;
      var type = (field.getAttribute('type') || '').toLowerCase();

      if (type === 'file') {
        var file = field.files && field.files[0];
        if (!file) return field.hasAttribute('required') ? 'Please choose a file.' : '';
        var accept = field.getAttribute('accept') || '';
        if (accept.indexOf('image/') === 0 && file.type.indexOf('image/') !== 0) return 'Please choose an image file.';
        var maxMb = parseFloat(field.getAttribute('data-max-mb'));
        if (maxMb && file.size > maxMb * 1024 * 1024) return 'The file must be smaller than ' + maxMb + ' MB.';
        return '';
      }
      if (field.hasAttribute('required') && value.trim() === '') return 'This field is required.';
      if (value === '') return '';

      var min = parseInt(field.getAttribute('minlength'), 10);
      if (min && value.length < min) return 'Use at least ' + min + ' characters.';
      var max = parseInt(field.getAttribute('maxlength'), 10);
      if (max && value.length > max) return 'Use at most ' + max + ' characters.';
      if (type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return 'Enter a valid email address.';
      if (type === 'number') {
        var n = parseFloat(value);
        if (isNaN(n)) return 'Enter a number.';
        if (field.hasAttribute('min') && n < parseFloat(field.getAttribute('min'))) return 'The smallest allowed value is ' + field.getAttribute('min') + '.';
        if (field.hasAttribute('max') && n > parseFloat(field.getAttribute('max'))) return 'The largest allowed value is ' + field.getAttribute('max') + '.';
      }
      var pattern = field.getAttribute('pattern');
      if (pattern && !new RegExp('^(?:' + pattern + ')$').test(value)) return field.getAttribute('data-pattern-message') || 'The value has the wrong format.';
      var match = field.getAttribute('data-match');
      if (match) {
        var other = form.querySelector(match);
        if (other && other.value !== value) return 'The two passwords do not match.';
      }
      return '';
    }

    // character counters
    form.querySelectorAll('[data-counter][maxlength]').forEach(function (field) {
      var counter = document.createElement('div');
      counter.className = 'char-counter';
      field.insertAdjacentElement('afterend', counter);
      function update() { counter.textContent = field.value.length + ' / ' + field.getAttribute('maxlength'); }
      field.addEventListener('input', update);
      update();
    });

    form.addEventListener('submit', function (ev) {
      var firstBad = null;
      form.querySelectorAll('input, select, textarea').forEach(function (field) {
        if (!field.id || field.disabled || field.type === 'hidden') return;
        var message = check(field);
        if (message) { showError(field, message); if (!firstBad) firstBad = field; }
        else { clearError(field); }
      });
      if (firstBad) { ev.preventDefault(); firstBad.focus(); }
    });
    form.addEventListener('input', function (ev) {
      var f = ev.target;
      if (f.id && f.classList.contains('invalid') && !check(f)) clearError(f);
    });
    form.addEventListener('change', function (ev) {      // file inputs fire "change", not "input"
      var f = ev.target;
      if (f.id && f.type === 'file') { var m = check(f); if (m) showError(f, m); else clearError(f); }
    });
  });
});
