// =============================================
// STYLEHUB - MAIN JAVASCRIPT
// Student: Bilal Aurangzeb | FA23-BSE-034
// =============================================

// Auto-hide alerts after 4 seconds
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });
});

// Add to cart button feedback
function showCartFeedback(button) {
    const original = button.innerHTML;
    button.innerHTML = '<i class="bi bi-check2"></i> Added!';
    button.style.background = '#28a745';
    setTimeout(() => {
        button.innerHTML = original;
        button.style.background = '';
    }, 1800);
}