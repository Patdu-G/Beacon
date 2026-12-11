// BEACON — login / sign-up page
(() => {
  // ---- Tabs (no reload; links still work without JS) ----
  const panels = document.querySelectorAll('[data-panel]');
  const tabs = document.querySelectorAll('.bcn-auth-tabs [data-tab-link]');
  function show(tab) {
    document.body.dataset.tab = tab;
    panels.forEach(p => { p.hidden = p.dataset.panel !== tab; });
    tabs.forEach(t => t.setAttribute('aria-selected', t.dataset.tabLink === tab ? 'true' : 'false'));
    document.title = (tab === 'signup' ? 'Sign up' : 'Log in') + ' · BEACON';
    history.replaceState(null, '', tab === 'signup' ? 'login.php?tab=signup' : 'login.php');
  }
  document.querySelectorAll('[data-tab-link]').forEach(a => a.addEventListener('click', ev => {
    ev.preventDefault();
    show(a.dataset.tabLink);
  }));

  // ---- Password strength + match ----
  const pw = document.getElementById('signupPassword');
  const pw2 = document.getElementById('passwordConfirm');
  const bar = document.getElementById('bcnMeterBar');
  const hint = document.getElementById('bcnPwHint');
  const HINT = '8–12 characters with letters, numbers and a symbol';
  function rate(v) {
    const checks = [v.length >= 8 && v.length <= 12, /[A-Za-z]/.test(v), /\d/.test(v), /[^A-Za-z\d]/.test(v)];
    return checks.filter(Boolean).length;
  }
  function update() {
    const v = pw.value;
    const score = v ? rate(v) : 0;
    bar.style.width = (score * 25) + '%';
    bar.dataset.level = score <= 1 ? 'weak' : score < 4 ? 'fair' : 'strong';
    hint.classList.remove('text-danger');
    hint.classList.add('text-secondary-bcn');
    hint.textContent = !v ? HINT : score === 4 ? 'Strong password' : HINT;
    if (pw2.value) pw2.closest('.bcn-box').classList.toggle('is-invalid', pw2.value !== v);
  }
  if (pw) { pw.addEventListener('input', update); pw2.addEventListener('input', update); }

})();
