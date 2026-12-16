/*
 * FILE  : assets/js/notifications.js
 * OWNER : Member 4
 * PURPOSE: Refresh the unread notification count in the shared navigation bar.
 * API    : api/notifications.php (GET)
 */
(() => {
  'use strict';

  const badge = document.getElementById('notif-count');
  const app = window.TRASHTALK;

  if (!badge || !app || !app.loggedIn) {
    return;
  }

  const endpoint = `${app.baseUrl}/api/notifications.php`;

  const refreshUnreadCount = async () => {
    try {
      const response = await fetch(endpoint, {
        method: 'GET',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
        cache: 'no-store'
      });

      if (!response.ok) {
        return;
      }

      const data = await response.json();
      const count = Math.max(0, Number.parseInt(data.count, 10) || 0);

      badge.textContent = count > 99 ? '99+' : String(count);
      badge.hidden = count === 0;
    } catch (error) {
      // Keep the last known count if the network is temporarily unavailable.
    }
  };

  refreshUnreadCount();
  window.setInterval(refreshUnreadCount, 30000);
})();
