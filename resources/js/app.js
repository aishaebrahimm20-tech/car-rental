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
// ===== بدل onclick/onsubmit داخل الصفحات (سياسة CSP تمنع الأكواد المكتوبة داخل HTML) =====

// تأكيد قبل إرسال نموذج: <form data-confirm="متأكد؟">
// والتنقل لرابط مختار من قائمة: <form data-navigate="اسم_الحقل">
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.matches('form[data-confirm]') && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
    }

    if (form.matches('form[data-navigate]')) {
        event.preventDefault();
        const field = form.elements[form.dataset.navigate];
        if (field && field.value) {
            window.location.assign(field.value);
        }
    }
}, true);

document.addEventListener('click', (event) => {
    // تأكيد قبل الضغط على زر: <button data-confirm="متأكد؟">
    const confirmable = event.target.closest('[data-confirm]:not(form)');
    if (confirmable && !window.confirm(confirmable.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
    }

    // زر الطباعة: <button data-print>
    if (event.target.closest('[data-print]')) {
        window.print();
    }
});

// إرسال النموذج مباشرة لما تتغيّر القائمة: <select data-autosubmit>
document.addEventListener('change', (event) => {
    if (event.target.matches('select[data-autosubmit]') && event.target.form) {
        event.target.form.submit();
    }
});
