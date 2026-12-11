/* BEACON — resident web pages */
(function () {
  'use strict';

  // ---------- Emergency confirm modal (RW-02) ----------
  const sosModal = document.getElementById('bcnSosModal');
  if (sosModal) {
    const form = document.getElementById('bcnSosForm');
    const typeInput = document.getElementById('bcnSosType');
    const title = document.getElementById('bcnSosTitle');
    const note = document.getElementById('bcnNote');
    const photo = document.getElementById('bcnPhoto');
    const photoLabel = document.getElementById('bcnPhotoLabel');
    const photoError = document.getElementById('bcnPhotoError');
    const submit = document.getElementById('bcnSosSubmit');
    const gpsText = document.getElementById('bcnGpsText');
    const maxPhoto = 5 * 1024 * 1024;

    // Fill the modal for the button that opened it
    sosModal.addEventListener('show.bs.modal', function (event) {
      const btn = event.relatedTarget;
      if (!btn) return;
      const type = btn.dataset.sos;
      form.dataset.type = type;
      typeInput.value = type;
      title.textContent = btn.dataset.title;
      note.placeholder = btn.dataset.placeholder;
      note.value = '';
      photo.value = '';
      photoLabel.textContent = 'Add a photo (optional)';
      photoError.hidden = true;
      sosModal.querySelectorAll('[data-icon]').forEach(function (el) { el.hidden = el.dataset.icon !== type; });
      locate();
    });

    // GPS: works on http://localhost and https. Falls back to the resident's purok.
    function locate() {
      ['bcnLat', 'bcnLng', 'bcnAcc'].forEach(function (id) { document.getElementById(id).value = ''; });
      if (!('geolocation' in navigator)) { gpsText.textContent = 'GPS off · using your purok'; return; }
      gpsText.textContent = 'Finding your location…';
      navigator.geolocation.getCurrentPosition(function (pos) {
        document.getElementById('bcnLat').value = pos.coords.latitude;
        document.getElementById('bcnLng').value = pos.coords.longitude;
        document.getElementById('bcnAcc').value = Math.round(pos.coords.accuracy);
        gpsText.textContent = 'GPS on (±' + Math.round(pos.coords.accuracy) + ' m)';
      }, function () {
        gpsText.textContent = 'GPS off · using your purok';
      }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
    }

    photo.addEventListener('change', function () {
      const file = photo.files[0];
      const ok = !file || (/^image\/(jpeg|png|webp)$/.test(file.type) && file.size <= maxPhoto);
      photoError.hidden = ok;
      if (!ok) { photo.value = ''; }
      photoLabel.textContent = file && ok ? 'Photo: ' + file.name : 'Add a photo (optional)';
    });

    // Stop double sends
    form.addEventListener('submit', function () {
      submit.disabled = true;
      submit.textContent = 'Sending…';
    });
  }

  // ---------- Report sent (RW-03) ----------
  const sentModal = document.getElementById('bcnSentModal');
  if (sentModal && window.bootstrap) {
    bootstrap.Modal.getOrCreateInstance(sentModal).show();
  }

  // ---------- Notifications: mark all as read ----------
  const markRead = document.getElementById('bcnMarkRead');
  if (markRead) {
    markRead.addEventListener('click', function () {
      document.querySelectorAll('.bcn-res-notif.is-unread').forEach(function (n) { n.classList.remove('is-unread'); });
      document.querySelectorAll('.bcn-res-unread, #bcnBellDot, #bcnUnreadCount').forEach(function (n) { n.remove(); });
      markRead.disabled = true;
    });
  }
})();

/* Profile page */
(function () {
  'use strict';

  // Notification switches save straight away. Turning on browser notifications asks for permission first.
  const prefs = document.getElementById('bcnPrefsForm');
  if (prefs) {
    prefs.addEventListener('change', function (event) {
      const box = event.target;
      if (box.name === 'browser' && box.checked && 'Notification' in window && Notification.permission !== 'granted') {
        Notification.requestPermission().then(function (result) {
          if (result !== 'granted') box.checked = false;
          prefs.submit();
        });
        return;
      }
      prefs.submit();
    });
  }

  // Re-open the password dialog when the server sent back errors
  if (document.body.hasAttribute('data-open-password') && window.bootstrap) {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('bcnPasswordModal')).show();
  }
})();
