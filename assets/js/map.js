/* BEACON — maps (Leaflet + OpenStreetMap, no API key needed)
 *
 * Every <div data-map='{...}'> made by map_tag() in includes/data.php becomes a map.
 * Other scripts can use window.bcnMaps[id]:
 *   .map              the Leaflet map
 *   .markers[id]      the pin of a report
 *   .setPick(lat, lng, accuracy)   move the draggable pin (accuracy = GPS meters, or null)
 * Events on the map box: 'bcn:pin' (a report pin was clicked, detail = its id)
 *                        'bcn:pick' (the draggable pin moved, detail = {lat, lng, accuracy})
 */
(() => {
  const ICONS = document.currentScript.dataset.icons;
  const WAWA = [14.0635, 121.0790];
  const STATUS = { received: 'RECEIVED', responding: 'RESPONDING', resolved: 'RESOLVED' };
  window.bcnMaps = {};

  const pinIcon = type => L.divIcon({
    className: 'bcn-lpin',
    html: `<img src="${ICONS}pin-${type}.svg" class="bcn-pin-shape" alt=""><img src="${ICONS}pin-icon-${type}.svg" class="bcn-pin-icon" alt="">`,
    iconSize: [40, 50], iconAnchor: [20, 48], popupAnchor: [0, -44],
  });
  const homeIcon = L.divIcon({ className: 'bcn-lhome', iconSize: [18, 18] });
  const pickIcon = L.divIcon({ className: 'bcn-lpick', iconSize: [26, 26], iconAnchor: [13, 26] });

  // Meters between two points (same formula as distance_m() in the database)
  function meters(a, b) {
    const r = Math.PI / 180, dLat = (b[0] - a[0]) * r, dLng = (b[1] - a[1]) * r;
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(a[0] * r) * Math.cos(b[0] * r) * Math.sin(dLng / 2) ** 2;
    return 2 * 6371000 * Math.asin(Math.sqrt(h));
  }

  function popup(p) {
    const box = document.createElement('div');
    box.className = 'bcn-lpopup';
    const title = document.createElement(p.href ? 'a' : 'strong');
    title.textContent = p.title || '';
    if (p.href) title.href = p.href;
    box.append(title);
    if (p.meta) { const m = document.createElement('span'); m.textContent = p.meta; box.append(m); }
    if (p.status) {
      const b = document.createElement('span');
      b.className = `bcn-badge is-${p.status}`;
      b.innerHTML = '<span class="bcn-badge-dot"></span><span class="bcn-badge-text"></span>';
      b.lastChild.textContent = STATUS[p.status];
      box.append(b);
    }
    return box;
  }

  function build(el) {
    const o = JSON.parse(el.dataset.map);
    const pins = o.pins || [];
    const purokPins = o.purokPins || [];
    const center = o.start || o.home || (pins[0] && [pins[0].lat, pins[0].lng])
      || (purokPins.length && [purokPins.reduce((s, p) => s + p.lat, 0) / purokPins.length,
                               purokPins.reduce((s, p) => s + p.lng, 0) / purokPins.length])
      || WAWA;

    const map = L.map(el, { scrollWheelZoom: false }).setView(center, o.zoom || 16);
    // Free map images, no key needed.
    // Street = OpenStreetMap. Satellite = Esri World Imagery with Esri's road and place-name labels on top.
    const esri = name => `https://server.arcgisonline.com/ArcGIS/rest/services/${name}/MapServer/tile/{z}/{y}/{x}`;
    const street = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);
    const satellite = L.layerGroup([
      L.tileLayer(esri('World_Imagery'), { maxZoom: 19, attribution: 'Imagery &copy; Esri, Maxar, Earthstar Geographics' }),
      L.tileLayer(esri('Reference/World_Transportation'), { maxZoom: 19 }),
      L.tileLayer(esri('Reference/World_Boundaries_and_Places'), { maxZoom: 19 }),
    ]);
    L.control.layers({ Street: street, Satellite: satellite }, null, { position: 'topright' }).addTo(map);
    new ResizeObserver(() => map.invalidateSize()).observe(el);   // maps in tabs and pop-ups

    const api = { map, markers: {} };
    window.bcnMaps[el.id] = api;

    let bounds = null;   // what the map should zoom to show whole
    if (o.circle) {
      const circle = L.circle([o.circle.lat, o.circle.lng], {
        radius: o.circle.r, color: '#C8102E', weight: 1.5, fillOpacity: 0.08,
      }).addTo(map);
      bounds = circle.getBounds();
    }
    if (o.home) L.marker(o.home, { icon: homeIcon, title: 'Your home', keyboard: false }).addTo(map);

    pins.forEach(p => {
      const m = L.marker([p.lat, p.lng], { icon: pinIcon(p.type), title: p.title || '' }).addTo(map);
      if (p.title) m.bindPopup(() => popup(p), { closeButton: false });
      m.on('click', () => el.dispatchEvent(new CustomEvent('bcn:pin', { detail: p.id })));
      api.markers[p.id] = m;
    });
    if (o.fit && pins.length) {
      const pinBounds = L.latLngBounds(pins.map(p => [p.lat, p.lng]));
      bounds = bounds ? bounds.extend(pinBounds) : (pins.length > 1 ? pinBounds : null);
    }
    if (bounds) map.fitBounds(bounds, { padding: [24, 24], maxZoom: 17 });

    // ---- Draggable pin that fills a form (home on sign up, emergency location on SOS) ----
    if (o.pick) {
      const input = id => id && document.getElementById(id);
      const lat = input(o.pick.lat), lng = input(o.pick.lng), acc = input(o.pick.acc), purok = input(o.pick.purok);
      let purokChosenByPerson = false;
      if (purok) purok.addEventListener('change', ev => { if (ev.isTrusted) purokChosenByPerson = true; });

      const marker = L.marker(center, { icon: pickIcon, draggable: true, autoPan: true });
      if (o.start) marker.addTo(map);

      api.setPick = (la, ln, accuracy = null) => {
        marker.setLatLng([la, ln]).addTo(map);
        map.panTo([la, ln]);
        lat.value = la.toFixed(7);
        lng.value = ln.toFixed(7);
        if (acc) acc.value = accuracy === null ? '' : Math.round(accuracy);
        if (purok && purokPins.length && !purokChosenByPerson) {
          const near = purokPins.reduce((best, p) => meters([la, ln], [p.lat, p.lng]) < meters([la, ln], [best.lat, best.lng]) ? p : best);
          purok.value = near.id;
          purok.dispatchEvent(new Event('change'));
        }
        el.dispatchEvent(new CustomEvent('bcn:pick', { detail: { lat: la, lng: ln, accuracy } }));
      };
      // Moving the pin by hand means it no longer comes from GPS
      marker.on('dragend', () => { const p = marker.getLatLng(); api.setPick(p.lat, p.lng, null); });
      map.on('click', ev => api.setPick(ev.latlng.lat, ev.latlng.lng, null));
    }
  }

  document.querySelectorAll('[data-map]').forEach(build);

  // ---- "Use my current location" buttons ----
  document.querySelectorAll('[data-locate]').forEach(btn => btn.addEventListener('click', () => {
    const api = window.bcnMaps[btn.dataset.locate];
    if (!('geolocation' in navigator)) { btn.textContent = 'This browser cannot share its location'; return; }
    const label = btn.textContent;
    btn.textContent = 'Finding your location…';
    navigator.geolocation.getCurrentPosition(
      pos => { api.setPick(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy); btn.textContent = label; },
      () => { btn.textContent = 'Location is off. Drag the pin instead.'; },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
  }));

  window.bcnMeters = meters;
})();
