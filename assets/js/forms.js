/* BEACON — small helpers for every form (log in, sign up, profile, Users & Roles) */
(() => {
  // Show / hide a password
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

  // Mobile numbers: digits only, shown as 912 345 6789
  document.addEventListener('input', ev => {
    const el = ev.target;
    if (!el.matches || !el.matches('[data-mobile]')) return;
    const d = el.value.replace(/\D/g, '').replace(/^(63|0)/, '').slice(0, 10);
    el.value = [d.slice(0, 3), d.slice(3, 6), d.slice(6)].filter(Boolean).join(' ');
  });

  // Clear a field's red outline once the person edits it
  document.querySelectorAll('.bcn-box.is-invalid input, .bcn-box.is-invalid select').forEach(el => {
    el.addEventListener('input', () => {
      el.closest('.bcn-box').classList.remove('is-invalid');
      const msg = el.closest('.bcn-field') && el.closest('.bcn-field').querySelector('.bcn-field-error');
      if (msg) msg.remove();
    }, { once: true });
  });
})();
