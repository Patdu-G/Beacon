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

  // ---- Show / hide password ----
  document.querySelectorAll('[data-toggle-password]').forEach(btn => {
    const input = document.getElementById(btn.dataset.togglePassword);
    const img = btn.querySelector('img');
    btn.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      img.src = img.src.replace(show ? 'auth-eye.svg' : 'auth-eye-off.svg', show ? 'auth-eye-off.svg' : 'auth-eye.svg');
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  // ---- Mobile number: digits only, formatted 912 345 6789 ----
  const mobile = document.getElementById('mobile');
  if (mobile) mobile.addEventListener('input', () => {
    const d = mobile.value.replace(/\D/g, '').replace(/^0/, '').slice(0, 10);
    mobile.value = [d.slice(0, 3), d.slice(3, 6), d.slice(6)].filter(Boolean).join(' ');
  });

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

  // Clear a field's error state once the user edits it
  document.querySelectorAll('.bcn-box.is-invalid input, .bcn-box.is-invalid select').forEach(el => {
    el.addEventListener('input', () => {
      el.closest('.bcn-box').classList.remove('is-invalid');
      const msg = el.closest('.bcn-field').querySelector('.bcn-field-error');
      if (msg) msg.remove();
    }, { once: true });
  });
})();
