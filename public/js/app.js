document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.querySelector('.sidebar');
  document.querySelector('.mobile-menu')?.addEventListener('click', () => sidebar?.classList.toggle('open'));
  document.addEventListener('click', event => {
    if (window.innerWidth <= 760 && sidebar?.classList.contains('open') && !sidebar.contains(event.target) && !event.target.closest('.mobile-menu')) sidebar.classList.remove('open');
  });
  document.querySelectorAll('[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    const message = form.dataset.confirm || 'Continue with this change?';
    if (!window.confirm(message)) event.preventDefault();
  }));
  document.querySelectorAll('form').forEach(form => form.addEventListener('submit', event => {
    if (event.defaultPrevented) return;
    const button = form.querySelector('button[type="submit"], button:not([type])');
    if (!button) return;
    button.disabled = true;
    button.textContent = button.dataset.submitLabel || 'Please wait…';
  }));
  document.querySelectorAll('[data-remove-row]').forEach(button => button.addEventListener('click', () => button.closest('[data-line-item]')?.remove()));
  setTimeout(() => document.querySelectorAll('.alert-success').forEach(alert => { if (window.bootstrap) bootstrap.Alert.getOrCreateInstance(alert).close(); }), 5000);
});
