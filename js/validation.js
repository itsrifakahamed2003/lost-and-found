/* validation.js — client-side form validation */

// Image preview helper
function prevImg(input, pvId, phId) {
  var f = input.files[0];
  if (!f) return;
  var allowed = ['image/jpeg','image/png','image/gif'];
  if (!allowed.includes(f.type)) { alert('Only JPG, PNG, GIF allowed.'); input.value = ''; return; }
  if (f.size > 5 * 1024 * 1024) { alert('File too large. Max 5 MB.'); input.value = ''; return; }
  var r = new FileReader();
  r.onload = function (e) {
    var p = document.getElementById(pvId);
    p.src = e.target.result; p.style.display = 'block'; p.classList.add('show');
    var ph = document.getElementById(phId);
    if (ph) ph.style.display = 'none';
  };
  r.readAsDataURL(f);
}

// Password strength meter
function initPasswordStrength(inputId, fillId, textId) {
  var pw = document.getElementById(inputId);
  var sf = document.getElementById(fillId);
  var st = document.getElementById(textId);
  if (!pw || !sf || !st) return;
  pw.addEventListener('input', function () {
    var v = this.value; var s = 0;
    if (v.length >= 6) s += 20; if (v.length >= 8) s += 20;
    if (/[a-z]/.test(v)) s += 15; if (/[A-Z]/.test(v)) s += 15;
    if (/[0-9]/.test(v)) s += 15; if (/[\W]/.test(v)) s += 15;
    s = Math.min(s, 100);
    var colors = ['#E2E8F0','#DC2626','#C084FC','#22C55E','#0077B6'];
    var labels = ['Enter a password','Weak','Fair','Good','Strong!'];
    var i = v.length === 0 ? 0 : s < 30 ? 1 : s < 60 ? 2 : s < 80 ? 3 : 4;
    sf.style.width = s + '%'; sf.style.background = colors[i];
    st.textContent = labels[i]; st.style.color = colors[i];
  });
}

// Add/Edit form validation
function validateItemForm(formId, locInputId) {
  var form = document.getElementById(formId);
  if (!form) return;
  form.addEventListener('submit', function (e) {
    var fi1 = form.querySelector('input[name="image"]');
    if (fi1 && fi1.required && !fi1.files.length) {
      e.preventDefault(); alert('Please select a primary image.'); return;
    }
    var locInput = document.getElementById(locInputId);
    if (locInput && locInput.required && !locInput.value.trim()) {
      e.preventDefault(); alert('Please set a location using the map search/click or the "manual entry" link below the map.'); return;
    }
    var contact = form.querySelector('input[name="contact"]');
    if (contact && !/^\d{10}$/.test(contact.value.trim())) {
      e.preventDefault(); alert('Contact must be exactly 10 digits.'); return;
    }
  });
}

// Unsaved changes warning
function initUnsavedWarning(formId) {
  var changed = false;
  var form = document.getElementById(formId);
  if (!form) return;
  form.querySelectorAll('input:not([type=hidden]):not([type=file]),textarea').forEach(function (el) {
    el.addEventListener('input', function () { changed = true; });
  });
  form.querySelectorAll('input[type=file]').forEach(function (el) {
    el.addEventListener('change', function () { changed = true; });
  });
  window.addEventListener('beforeunload', function (e) {
    if (changed) { e.preventDefault(); e.returnValue = ''; }
  });
  form.addEventListener('submit', function () { changed = false; });
}
