/* =========================================================
   XodoSoft website forms (contact page, home page contact, footer newsletter)
   - Client-side validation before sending
   - AJAX submit to api/*.php (no page reload)
   - Shows server-side validation errors next to each field
   Markup: <form data-ajax-form action="api/contact.php" method="post" novalidate> ... <div class="xodo-form-msg"></div>
   ========================================================= */
(function () {
  'use strict';

  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  var PHONE_RE = /^[0-9+()\-\s]{7,30}$/;

  function fieldLabel(field) {
    return field.getAttribute('data-label') || field.getAttribute('placeholder') || field.name;
  }

  function validateField(field) {
    var value = field.value.trim();
    var label = fieldLabel(field).replace(/\*$/, '');
    var min = parseInt(field.getAttribute('minlength') || '0', 10);
    var max = parseInt(field.getAttribute('maxlength') || '0', 10);

    if (field.required && value === '') return label + ' is required.';
    if (value === '') return '';
    if (field.type === 'email' && !EMAIL_RE.test(value)) return 'Please enter a valid email address.';
    if (field.type === 'tel' && !PHONE_RE.test(value)) return 'Please enter a valid phone number.';
    if (min && value.length < min) return label + ' must be at least ' + min + ' characters.';
    if (max && value.length > max) return label + ' must be at most ' + max + ' characters.';
    return '';
  }

  function setFieldError(field, message) {
    var holder = field.parentElement;
    var existing = holder.querySelector('.xodo-field-error[data-for="' + field.name + '"]');
    if (existing) existing.remove();
    field.classList.toggle('is-invalid', !!message);
    field.setAttribute('aria-invalid', message ? 'true' : 'false');
    if (message && !field.closest('form').hasAttribute('data-compact')) {
      var small = document.createElement('small');
      small.className = 'xodo-field-error';
      small.setAttribute('data-for', field.name);
      small.textContent = message;
      field.insertAdjacentElement('afterend', small);
    }
  }

  function showMessage(form, type, text) {
    var box = form.querySelector('.xodo-form-msg');
    if (!box) return;
    box.className = 'xodo-form-msg is-' + type;
    box.textContent = text;
    box.setAttribute('role', type === 'error' ? 'alert' : 'status');
  }

  function fields(form) {
    return Array.prototype.filter.call(form.elements, function (el) {
      return el.name && el.name !== 'website' && el.type !== 'hidden' && el.type !== 'submit' && el.tagName !== 'BUTTON';
    });
  }

  function validateForm(form) {
    var firstError = null;
    var firstInvalid = null;
    fields(form).forEach(function (field) {
      var msg = validateField(field);
      setFieldError(field, msg);
      if (msg && !firstError) { firstError = msg; firstInvalid = field; }
    });
    if (firstInvalid) firstInvalid.focus();
    return firstError;
  }

  function onSubmit(event) {
    var form = event.currentTarget;
    event.preventDefault();

    var error = validateForm(form);
    if (error) {
      showMessage(form, 'error', form.hasAttribute('data-compact') ? error : 'Please fix the highlighted fields.');
      return;
    }

    var button = form.querySelector('[type="submit"]');
    if (button) button.disabled = true;
    form.classList.add('is-sending');
    showMessage(form, 'info', 'Sending...');

    fetch(form.getAttribute('action'), {
      method: 'POST',
      body: new FormData(form),
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    })
      .then(function (res) {
        return res.json().catch(function () { return { ok: false, message: 'Unexpected server response.' }; });
      })
      .then(function (data) {
        if (data.errors) {
          Object.keys(data.errors).forEach(function (name) {
            var field = form.querySelector('[name="' + name + '"]');
            if (field) setFieldError(field, data.errors[name]);
          });
        }
        showMessage(form, data.ok ? 'success' : 'error', data.message || (data.ok ? 'Done.' : 'Something went wrong.'));
        if (data.ok) {
          form.reset();
          fields(form).forEach(function (f) { setFieldError(f, ''); });
        }
      })
      .catch(function () {
        showMessage(form, 'error', 'Network error. Please check your connection and try again.');
      })
      .finally(function () {
        if (button) button.disabled = false;
        form.classList.remove('is-sending');
      });
  }

  function init() {
    document.querySelectorAll('form[data-ajax-form]').forEach(function (form) {
      form.setAttribute('novalidate', 'novalidate');
      form.addEventListener('submit', onSubmit);
      // Re-check a field when the visitor leaves it, once it has been marked invalid
      fields(form).forEach(function (field) {
        field.addEventListener('blur', function () {
          if (field.classList.contains('is-invalid')) setFieldError(field, validateField(field));
        });
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
