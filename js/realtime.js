/**
 * Real-time notification badge polling.
 * Polls /api/notif_count.php every 30 seconds and updates all .bc badge elements.
 */
(function () {
  const POLL_INTERVAL = 30000; // 30 seconds

  // Determine API root relative to current page depth
  function getApiRoot() {
    const path = window.location.pathname;
    return path.includes('/admin/') ? '../api/notif_count.php' : 'api/notif_count.php';
  }

  function updateBadges(count) {
    const badges = document.querySelectorAll('.bc');
    const navLinks = document.querySelectorAll('.nb');

    badges.forEach(b => {
      b.textContent = count;
      b.style.display = count > 0 ? '' : 'none';
    });

    navLinks.forEach(link => {
      let badge = link.querySelector('.bc');
      if (count > 0) {
        if (!badge) {
          badge = document.createElement('span');
          badge.className = 'bc';
          link.appendChild(badge);
        }
        badge.textContent = count;
        badge.style.display = '';
      } else if (badge) {
        badge.style.display = 'none';
      }
    });

    // Update page title with unread count
    const base = document.title.replace(/^\(\d+\) /, '');
    document.title = count > 0 ? '(' + count + ') ' + base : base;
  }

  function poll() {
    fetch(getApiRoot(), { credentials: 'same-origin', cache: 'no-store' })
      .then(r => r.json())
      .then(data => { if (typeof data.count === 'number') updateBadges(data.count); })
      .catch(() => {}); // Silently ignore network errors
  }

  // Start polling after page is fully loaded
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => setInterval(poll, POLL_INTERVAL));
  } else {
    setInterval(poll, POLL_INTERVAL);
  }
})();
