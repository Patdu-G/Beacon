(function () {
  'use strict';

  const sosModal = document.getElementById('bcnSosModal');
  if (sosModal) {
    const form = document.getElementById('bcnSosForm');
    const typeInput = document.getElementById('bcnSosType');
    const title = document.getElementById('bcnSosTitle');
    const note = document.getElementById('bcnNote');
    const photo = document.getElementById('bcnPhoto');
    const photoLabel = document.getElementById('bcnPhotoLabel');
    const photoError = document.getElementById('bcnPhotoError');
    const photoRemove = document.getElementById('bcnPhotoRemove');
    const submit = document.getElementById('bcnSosSubmit');
    const gpsText = document.getElementById('bcnGpsText');
    const maxPhoto = 5 * 1024 * 1024;

    sosModal.addEventListener('show.bs.modal', function (event) {
      const btn = event.relatedTarget;
      if (!btn) return;
      const type = btn.dataset.sos;
      form.dataset.type = type;
      typeInput.value = type;
      title.textContent = btn.dataset.title;
      note.placeholder = btn.dataset.placeholder;
      note.value = '';
      clearPhoto();
      photoError.hidden = true;
      sosModal.querySelectorAll('[data-icon]').forEach(function (el) { el.hidden = el.dataset.icon !== type; });
      locate();
    });

    const sosMap = document.getElementById('bcnSosMap');
    function locate() {
      const map = window.bcnMaps && window.bcnMaps.bcnSosMap;
      if (!map) return;
      const home = JSON.parse(sosMap.dataset.map).start;
      const useHome = function () {
        if (home) map.setPick(home[0], home[1], null);
        gpsText.textContent = 'GPS off · drag the pin to the emergency';
      };
      if (!('geolocation' in navigator)) return useHome();
      gpsText.textContent = 'Finding your location…';
      submit.disabled = true;
      navigator.geolocation.getCurrentPosition(function (pos) {
        map.setPick(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy);
        gpsText.textContent = 'GPS on (±' + Math.round(pos.coords.accuracy) + ' m) · drag the pin if needed';
        submit.disabled = false;
      }, function () {
        useHome();
        submit.disabled = false;
      }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
    }
    sosMap.addEventListener('bcn:pick', function (ev) {
      if (ev.detail.accuracy === null) gpsText.textContent = 'Pin placed by you';
    });

    // Choosing a photo shows its name and a "Remove photo" button; removing it sends the report without one
    function clearPhoto() {
      photo.value = '';
      photoLabel.textContent = 'Add a photo (optional)';
      photoRemove.hidden = true;
    }
    photo.addEventListener('change', function () {
      const file = photo.files[0];
      const ok = !file || (/^image\/(jpeg|png|webp)$/.test(file.type) && file.size <= maxPhoto);
      photoError.hidden = ok;
      if (!file || !ok) return clearPhoto();
      photoLabel.textContent = 'Photo: ' + file.name;
      photoRemove.hidden = false;
    });
    photoRemove.addEventListener('click', function () {
      clearPhoto();
      photoError.hidden = true;
    });

    form.addEventListener('submit', function () {
      submit.disabled = true;
      submit.textContent = 'Sending…';
    });
  }

  const sentModal = document.getElementById('bcnSentModal');
  if (sentModal && window.bootstrap) {
    bootstrap.Modal.getOrCreateInstance(sentModal).show();
  }

  const markRead = document.getElementById('bcnMarkRead');
  if (markRead) {
    markRead.addEventListener('click', function () {
      document.querySelectorAll('.bcn-res-notif.is-unread').forEach(function (n) { n.classList.remove('is-unread'); });
      document.querySelectorAll('.bcn-res-unread, #bcnBellDot, #bcnUnreadCount').forEach(function (n) { n.remove(); });
      markRead.disabled = true;
      const body = new FormData();
      body.append('csrf', markRead.dataset.csrf);
      fetch(markRead.dataset.url, { method: 'POST', body: body, credentials: 'same-origin' });
    });
  }
})();

(function () {
  'use strict';

  if (document.body.hasAttribute('data-open-password') && window.bootstrap) {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('bcnPasswordModal')).show();
  }
})();
