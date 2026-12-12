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
    } catch (e) { }
  }
  check();
  setInterval(check, 10000);
})();
