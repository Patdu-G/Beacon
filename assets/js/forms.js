(() => {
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

  document.addEventListener('input', ev => {
    const el = ev.target;
    if (!el.matches) return;
    if (el.matches('[data-digits]')) { el.value = el.value.replace(/\D/g, '').slice(0, el.maxLength > 0 ? el.maxLength : undefined); return; }
    if (!el.matches('[data-mobile]')) return;
    const d = el.value.replace(/\D/g, '').replace(/^(63|0)/, '').slice(0, 10);
    el.value = [d.slice(0, 3), d.slice(3, 6), d.slice(6)].filter(Boolean).join(' ');
  });

  document.querySelectorAll('.bcn-box.is-invalid input, .bcn-box.is-invalid select').forEach(el => {
    el.addEventListener('input', () => {
      el.closest('.bcn-box').classList.remove('is-invalid');
      const msg = el.closest('.bcn-field') && el.closest('.bcn-field').querySelector('.bcn-field-error');
      if (msg) msg.remove();
    }, { once: true });
  });
})();
