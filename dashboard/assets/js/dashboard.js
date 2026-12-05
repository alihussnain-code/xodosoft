/* =========================================================
   XodoSoft Admin Dashboard scripts
   - Client-side form validation (Bootstrap style) + custom checks
   - Auto slug from title/name
   - Image preview + type/size check before upload
   - Delete confirmations
   - Character counters
   - Rich text editor (Summernote Lite) on the blog form
   - Mobile sidebar
   ========================================================= */
(function () {
  'use strict';

  var ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
  var SLUG_RE = /^[a-z0-9]+(-[a-z0-9]+)*$/;

  function slugify(text) {
    return String(text).toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
  }

  function setFeedback(input, message) {
    input.setCustomValidity(message || '');
    var feedback = input.parentElement.querySelector('.invalid-feedback');
    if (feedback && message) feedback.textContent = message;
  }

  // ---- Auto slug ----------------------------------------------------------------
  document.querySelectorAll('[data-slug-source]').forEach(function (source) {
    var target = document.querySelector(source.getAttribute('data-slug-source'));
    if (!target) return;
    var auto = target.getAttribute('data-auto-slug') === '1' || target.value === '';
    target.addEventListener('input', function () {
      auto = target.value === '';
      target.value = target.value.toLowerCase().replace(/\s+/g, '-');
    });
    source.addEventListener('input', function () {
      if (auto) target.value = slugify(source.value);
    });
  });

  // ---- Image inputs: type/size check + preview --------------------------------------
  document.querySelectorAll('input[type="file"][data-max-bytes]').forEach(function (input) {
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      var preview = document.querySelector('[data-preview-for="' + input.name + '"]');
      setFeedback(input, '');
      if (!file) return;

      var max = parseInt(input.getAttribute('data-max-bytes'), 10);
      if (ALLOWED_IMAGE_TYPES.indexOf(file.type) === -1) {
        setFeedback(input, 'Only JPG, PNG or WEBP images are allowed.');
      } else if (file.size > max) {
        setFeedback(input, 'The image must be ' + Math.round(max / 1048576) + ' MB or smaller (this one is ' + (file.size / 1048576).toFixed(1) + ' MB).');
      }
      input.classList.toggle('is-invalid', !input.checkValidity());

      if (preview && input.checkValidity()) {
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
      }
    });
  });

  // ---- Character counters -------------------------------------------------------------
  document.querySelectorAll('[data-counter][maxlength]').forEach(function (field) {
    var counter = document.createElement('span');
    counter.className = 'dash-counter';
    var label = field.id ? document.querySelector('label[for="' + field.id + '"]') : null;
    (label || field.parentElement).appendChild(counter);
    var update = function () {
      var max = parseInt(field.getAttribute('maxlength'), 10);
      counter.textContent = field.value.length + ' / ' + max;
      counter.classList.toggle('is-over', field.value.length > max);
    };
    field.addEventListener('input', update);
    update();
  });

  // ---- Rich text editor ---------------------------------------------------------------
  // In-article images are stored as "images/uploads/..." (correct for the website pages).
  // Inside the dashboard (one folder deeper) they need "../" to display, so convert both ways.
  function toDashboardPaths(html) {
    return String(html).replace(/src="images\/uploads\//g, 'src="../images/uploads/');
  }
  function toSitePaths(html) {
    return String(html).replace(/src="(\.\.\/)+images\/uploads\//g, 'src="images/uploads/');
  }

  function uploadEditorImage(textarea, file) {
    var form = textarea.closest('form');
    var token = form ? form.querySelector('input[name="csrf_token"]').value : '';
    var max = parseInt(textarea.getAttribute('data-max-bytes') || '2097152', 10);
    var notice = textarea.parentElement.querySelector('[data-editor-upload-msg]');
    var say = function (text, isError) {
      if (!notice) return;
      notice.textContent = text || '';
      notice.className = 'small mt-1 ' + (isError ? 'text-danger' : 'text-secondary');
    };

    if (ALLOWED_IMAGE_TYPES.indexOf(file.type) === -1) { say('"' + file.name + '": only JPG, PNG or WEBP images are allowed.', true); return; }
    if (file.size > max) { say('"' + file.name + '" is larger than ' + Math.round(max / 1048576) + ' MB.', true); return; }

    var data = new FormData();
    data.append('image', file);
    say('Uploading "' + file.name + '"...');

    fetch(textarea.getAttribute('data-upload-url'), {
      method: 'POST',
      body: data,
      headers: { 'X-CSRF-Token': token, 'Accept': 'application/json' },
      credentials: 'same-origin'
    })
      .then(function (res) { return res.json().catch(function () { return { ok: false, message: 'Unexpected server response.' }; }); })
      .then(function (json) {
        if (!json.ok) { say(json.message || 'The image could not be uploaded.', true); return; }
        var alt = file.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ');
        jQuery(textarea).summernote('insertImage', json.url, function ($img) { $img.attr('alt', alt); });
        say('Image added. Tip: put the cursor where you want an image before uploading.');
      })
      .catch(function () { say('Network error while uploading the image.', true); });
  }

  var editors = [];
  if (window.jQuery && jQuery.fn.summernote) {
    document.querySelectorAll('textarea.js-editor').forEach(function (textarea) {
      textarea.value = toDashboardPaths(textarea.value);
      jQuery(textarea).summernote({
        height: 360,
        placeholder: 'Write the article here...',
        toolbar: [
          ['style', ['style']],
          ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
          ['para', ['ul', 'ol']],
          ['insert', ['link', 'picture', 'hr']],
          ['view', ['codeview', 'help']]
        ],
        styleTags: ['p', 'blockquote', 'h2', 'h3', 'h4'],
        popover: {
          image: [['remove', ['removeMedia']]],
          link: [['link', ['linkDialogShow', 'unlink']]]
        },
        callbacks: {
          // Picture button, drag & drop and paste all upload to the server (no base64 images)
          onImageUpload: function (files) {
            Array.prototype.forEach.call(files, function (file) { uploadEditorImage(textarea, file); });
          }
        }
      });
      editors.push(textarea);
    });
  }

  function syncEditors() {
    editors.forEach(function (textarea) {
      textarea.value = toSitePaths(jQuery(textarea).summernote('code'));
    });
  }

  function editorTextLength(textarea) {
    var div = document.createElement('div');
    div.innerHTML = window.jQuery ? jQuery(textarea).summernote('code') : textarea.value;
    return (div.textContent || '').replace(/\s+/g, ' ').trim().length;
  }

  function validateEditors() {
    var ok = true;
    editors.forEach(function (textarea) {
      var min = parseInt(textarea.getAttribute('data-min-text') || '0', 10);
      var valid = editorTextLength(textarea) >= min;
      var frame = textarea.parentElement.querySelector('.note-editor');
      var feedback = textarea.parentElement.querySelector('[data-editor-feedback]');
      if (frame) frame.classList.toggle('is-invalid', !valid);
      if (feedback) feedback.classList.toggle('d-block', !valid);
      if (!valid) ok = false;
    });
    return ok;
  }

  // ---- Bootstrap validation on submit -------------------------------------------------
  document.querySelectorAll('form.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      // Custom pattern message for slug fields
      form.querySelectorAll('input[pattern]').forEach(function (input) {
        if (input.value !== '' && !SLUG_RE.test(input.value)) {
          setFeedback(input, 'Use lowercase letters, numbers and single dashes only.');
        } else if (!input.validity.customError || SLUG_RE.test(input.value) || input.value === '') {
          input.setCustomValidity('');
        }
      });

      var editorsOk = validateEditors();
      if (editorsOk) syncEditors();
      if (!form.checkValidity() || !editorsOk) {
        event.preventDefault();
        event.stopPropagation();
        var firstInvalid = form.querySelector(':invalid') || form.querySelector('.note-editor.is-invalid');
        if (firstInvalid && firstInvalid.focus) firstInvalid.focus();
      } else {
        var submit = form.querySelector('[type="submit"]');
        if (submit) {
          submit.disabled = true;
          submit.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>');
        }
      }
      form.classList.add('was-validated');
    });
  });

  // ---- Confirm before destructive actions ---------------------------------------------
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
        event.stopImmediatePropagation();
      }
    });
  });

  // ---- Mobile sidebar ---------------------------------------------------------------
  var sidebar = document.getElementById('dashSidebar');
  document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () { sidebar.classList.toggle('is-open'); });
  });
  document.querySelectorAll('[data-sidebar-close]').forEach(function (el) {
    el.addEventListener('click', function () { sidebar.classList.remove('is-open'); });
  });
})();
