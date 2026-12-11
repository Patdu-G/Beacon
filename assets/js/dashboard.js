// BEACON — Live Dashboard interactions
(() => {
  const feed = document.getElementById('bcnFeed');
  const items = Array.from(feed.querySelectorAll('.bcn-feed-item'));
  const pins = Array.from(document.querySelectorAll('.bcn-pin'));
  const pulse = document.getElementById('bcnPulse');
  const popover = document.getElementById('bcnPopover');
  const popTitle = document.getElementById('bcnPopTitle');
  const popMeta = document.getElementById('bcnPopMeta');
  const popBadge = document.getElementById('bcnPopBadge');

  const STATUS_TEXT = { received: 'RECEIVED', responding: 'RESPONDING', resolved: 'RESOLVED' };

  // ---- Select an incident: highlight feed row, pin, pulse and popover ----
  function select(id) {
    const item = items.find(el => el.dataset.incident === id);
    if (!item) return;

    items.forEach(el => el.classList.toggle('is-active', el === item));
    pins.forEach(el => el.classList.toggle('is-selected', el.dataset.incident === id));

    const { typeLabel, purok, reporter, time, status, x, y } = item.dataset;
    const onMap = x !== undefined;

    pulse.hidden = !onMap;
    popover.hidden = !onMap;
    if (!onMap) return;

    pulse.className = `bcn-pulse is-${item.dataset.type}`;
    pulse.style.left = `${x}px`;
    pulse.style.top = `${y}px`;

    popTitle.textContent = `${typeLabel} · ${purok}`;
    popMeta.textContent = `${reporter} · ${time}`;
    popBadge.className = `bcn-badge is-${status}`;
    popBadge.querySelector('.bcn-badge-text').textContent = STATUS_TEXT[status];

    // Card sits to the right of the pin (Figma: +35px from tip, 94px above it).
    // Flip to the left if it would run off the map.
    const map = document.getElementById('bcnMap');
    let left = Number(x) + 35;
    if (left + popover.offsetWidth > map.clientWidth - 8) left = Number(x) - 35 - popover.offsetWidth;
    popover.style.left = `${Math.max(8, left)}px`;
    popover.style.top = `${Math.max(8, Number(y) - 94)}px`;
  }

  items.forEach(el => el.addEventListener('click', () => select(el.dataset.incident)));
  pins.forEach(el => el.addEventListener('click', () => select(el.dataset.incident)));

  const initial = items.find(el => el.classList.contains('is-active')) || items[0];
  if (initial) select(initial.dataset.incident);

  // ---- Search: filter the live feed ----
  const search = document.getElementById('bcnSearch');
  const empty = document.getElementById('bcnFeedEmpty');
  search.addEventListener('input', () => {
    const q = search.value.trim().toLowerCase();
    let shown = 0;
    items.forEach(el => {
      const hay = [el.dataset.incident, el.dataset.typeLabel, el.dataset.purok, el.dataset.reporter, el.dataset.status]
        .join(' ').toLowerCase();
      const match = !q || hay.includes(q);
      el.classList.toggle('d-none', !match);
      if (match) shown++;
    });
    empty.classList.toggle('d-none', shown > 0);
  });

  // ---- Silence the barangay hall alarm ----
  // TODO: POST to the backend (e.g. ../api/alarm.php) once it exists.
  const silenceBtn = document.getElementById('bcnSilenceBtn');
  const chip = document.getElementById('bcnAlarmChip');
  const chipText = document.getElementById('bcnAlarmText');
  silenceBtn.addEventListener('click', () => {
    chip.classList.add('is-silenced');
    chipText.textContent = 'Hall alarm silenced';
    silenceBtn.disabled = true;
    silenceBtn.querySelector('span').textContent = 'Alarm silenced';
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
