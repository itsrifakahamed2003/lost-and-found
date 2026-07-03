/* app.js — shared initialization */
document.addEventListener('DOMContentLoaded', function () {
  // Auto-dismiss alerts after 6 seconds
  document.querySelectorAll('.alert').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity 0.5s';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 500);
    }, 6000);
  });

  // Close modals on backdrop click
  document.querySelectorAll('.modal-bg').forEach(function (bg) {
    bg.addEventListener('click', function (e) {
      if (e.target === bg) bg.classList.remove('active');
    });
  });
});

// Thumb image switcher
function switchImg(thumb, mainId) {
  document.getElementById(mainId).src = thumb.src;
  thumb.closest('.thumb-strip').querySelectorAll('img').forEach(function (t) {
    t.classList.remove('active');
  });
  thumb.classList.add('active');
}
