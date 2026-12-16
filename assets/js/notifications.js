// assets/js/notifications.js | OWNER: Member 4
// Every 30 seconds asks api/notifications.php for the unread number and updates #notif-count in the menu.
(function () {
  'use strict';
  var badge = document.getElementById('notif-count');
  if (!badge || !window.TRASHTALK || !window.TRASHTALK.loggedIn) return;

  var timer = setInterval(function () {
    if (document.hidden) return;                                   // no requests from a background tab
    fetch(window.TRASHTALK.baseUrl + '/api/notifications.php', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        badge.textContent = data.count;
        badge.hidden = data.count === 0;
      })
      .catch(function () { clearInterval(timer); });               // logged out in another tab, or the server is down
  }, 30000);
})();
