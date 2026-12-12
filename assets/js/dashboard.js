// BEACON — Live Dashboard: links the live list with the map, and runs the clock
(() => {
  const items = Array.from(document.querySelectorAll('#bcnFeed .bcn-feed-item'));
  const mapBox = document.getElementById('bcnMap');

  // Point at a row → show its pin on the map
  function showPin(id) {
    const api = window.bcnMaps && window.bcnMaps.bcnMap;
    const marker = api && api.markers[id];
    Object.values(api ? api.markers : {}).forEach(m => m.getElement() && m.getElement().classList.toggle('is-selected', m === marker));
    if (marker) marker.openPopup();
  }
  items.forEach(el => {
    el.addEventListener('mouseenter', () => showPin(el.dataset.pin));
    el.addEventListener('focus', () => showPin(el.dataset.pin));
  });

  // Click a pin → highlight its row in the list
  if (mapBox) mapBox.addEventListener('bcn:pin', ev => {
    items.forEach(el => el.classList.toggle('is-active', el.dataset.report === String(ev.detail)));
    const row = items.find(el => el.dataset.report === String(ev.detail));
    if (row) row.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  });

  // Start with the newest report's pin open (maps are built after this script, so wait for the page)
  window.addEventListener('load', () => {
    const active = items.find(el => el.classList.contains('is-active'));
    if (active) showPin(active.dataset.pin);
  });

  // ---- Live clock (Asia/Manila) ----
  const clock = document.getElementById('bcnClock');
  const fmt = new Intl.DateTimeFormat('en-US', {
    timeZone: 'Asia/Manila', weekday: 'long', month: 'long', day: 'numeric', year: 'numeric',
    hour: 'numeric', minute: '2-digit', hour12: true,
  });
  function tick() {
    const p = Object.fromEntries(fmt.formatToParts(new Date()).map(x => [x.type, x.value]));
    clock.textContent = `${p.weekday}, ${p.month} ${p.day}, ${p.year} · ${p.hour}:${p.minute} ${p.dayPeriod}`;
  }
  tick();
  setInterval(tick, 15000);
})();
