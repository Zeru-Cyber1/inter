/* Add this script to your existing index.php after the chat UI.
   Set PRESENCE_CONTACT_ID to the ID of the person whose chat is currently open.
   Put <span id="chatPresenceStatus"></span> near that contact's name. */
(function () {
  let presenceTimer = null;
  let statusTimer = null;
  let contactId = 0;

  async function updateMyPresence() {
    try {
      await fetch('api/update_presence.php', {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      });
    } catch (e) { /* Retry on next interval. */ }
  }

  async function refreshContactPresence() {
    const status = document.getElementById('chatPresenceStatus');
    if (!status || !contactId) return;
    try {
      const response = await fetch('api/get_presence.php?user_id=' + encodeURIComponent(contactId), {
        credentials: 'same-origin', headers: { 'Accept': 'application/json' }
      });
      const data = await response.json();
      if (!response.ok || !data.success) return;
      if (data.online) {
        status.textContent = 'Online';
        status.dataset.state = 'online';
      } else if (data.last_seen_at) {
        status.textContent = 'Last seen ' + data.last_seen_at;
        status.dataset.state = 'offline';
      } else {
        status.textContent = 'Offline';
        status.dataset.state = 'offline';
      }
    } catch (e) { /* Keep previous status if network temporarily fails. */ }
  }

  window.startChatPresence = function (otherUserId) {
    contactId = Number(otherUserId) || 0;
    if (presenceTimer) clearInterval(presenceTimer);
    if (statusTimer) clearInterval(statusTimer);
    updateMyPresence();
    refreshContactPresence();
    presenceTimer = setInterval(updateMyPresence, 15000);
    statusTimer = setInterval(refreshContactPresence, 15000);
  };

  window.stopChatPresence = function () {
    if (presenceTimer) clearInterval(presenceTimer);
    if (statusTimer) clearInterval(statusTimer);
    presenceTimer = statusTimer = null;
    contactId = 0;
  };

  updateMyPresence();
  presenceTimer = setInterval(updateMyPresence, 15000);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) updateMyPresence();
  });
})();
