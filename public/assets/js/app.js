document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[action*="action=cancel"]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm('Are you sure you want to cancel this prescription?')) {
                e.preventDefault();
            }
        });
    });
});