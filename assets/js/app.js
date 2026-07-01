// LT POS Global JavaScript
// Version: 1.0

document.addEventListener('DOMContentLoaded', function() {
    // Check if there are flash messages in session to display as toast
    // This will be useful when pages redirect with status messages
    initFlashToasts();

    // Mobile Hamburger Sidebar Toggle
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.querySelector('.sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('show');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });
    }
});

/**
 * Show a toast notification
 * 
 * @param {string} message - Notification text
 * @param {string} type - success, error, warning, info
 * @param {number} duration - Time in ms before hiding
 */
window.showToast = function(message, type = 'info', duration = 3000) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    // Icon mapping based on Bootstrap Icons
    let icon = 'bi-info-circle';
    if (type === 'success') icon = 'bi-check-circle';
    else if (type === 'error') icon = 'bi-x-circle';
    else if (type === 'warning') icon = 'bi-exclamation-triangle';
    
    toast.innerHTML = `
        <div style="display: flex; align-items: center; gap: 8px;">
            <i class="bi ${icon}"></i>
            <span>${message}</span>
        </div>
        <button class="toast-close">&times;</button>
    `;
    
    // Close button event
    const closeBtn = toast.querySelector('.toast-close');
    closeBtn.addEventListener('click', function() {
        toast.remove();
    });
    
    // Append to container
    container.appendChild(toast);
    
    // Auto-remove after duration
    if (duration > 0) {
        setTimeout(() => {
            // Check if still in DOM
            if (toast.parentNode) {
                // Add fade out animation or just remove
                toast.style.transition = 'opacity 0.3s ease';
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 3000);
            }
        }, duration);
    }
};

/**
 * Handle flash messages passed via cookie or session
 * For PHP Native redirect toasts, we can set a cookie on redirect and read/delete it here.
 */
function initFlashToasts() {
    const cookies = document.cookie.split(';');
    for (let i = 0; i < cookies.length; i++) {
        const cookie = cookies[i].trim();
        if (cookie.startsWith('flash_toast=')) {
            try {
                const toastData = JSON.parse(decodeURIComponent(cookie.substring('flash_toast='.length)));
                window.showToast(toastData.message, toastData.type);
                // Clear the cookie by setting expiry in past
                document.cookie = 'flash_toast=; path=/; expires=Thu, 01 Jan 1970 00:00:00 UTC;';
            } catch (e) {
                console.error('Error parsing flash toast cookie', e);
            }
        }
    }
}

/**
 * Set a flash toast from JS (useful for page transitions)
 */
window.setFlashToast = function(message, type = 'info') {
    const data = JSON.stringify({ message, type });
    document.cookie = `flash_toast=${encodeURIComponent(data)}; path=/; max-age=10; samesite=lax`;
};
