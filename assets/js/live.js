/* BEACON — keeps open pages up to date.
 * Every 10 seconds it asks updates.php whether anything new happened for this person
 * (a new report, a status change, a new alert). If so, the page reloads,
 * unless the person is typing or has a pop-up open; then it waits.
 */
(() => {
  const URL = document.currentScript.dataset.url;
  let known = null;

  const busy = () => {
    const el = document.activeElement;
    return document.querySelector('.modal.show, .dropdown-menu.show')
      || (el && ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName) && el.value);
  };

  async function check() {
    if (document.hidden) return;
    try {
      const res = await fetch(URL, { cache: 'no-store', credentials: 'same-origin' });
      if (!res.ok) return;
      const { marker } = await res.json();
      if (known === null) { known = marker; return; }
      if (marker !== known && !busy()) location.reload();
    } catch (e) { /* offline for a moment: try again next time */ }
  }
  check();
  setInterval(check, 10000);
})();
