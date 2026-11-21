// مكتبة Bootstrap (القوائم المنسدلة، النوافذ المنبثقة، ...)
import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;

// زر إظهار/إخفاء كلمة المرور (أي زر فيه data-toggle-password)
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-toggle-password]');
    if (!button) return;

    const input = document.getElementById(button.dataset.togglePassword);
    const icon = button.querySelector('i');
    const show = input.type === 'password';

    input.type = show ? 'text' : 'password';
    icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    button.setAttribute('aria-label', show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
});