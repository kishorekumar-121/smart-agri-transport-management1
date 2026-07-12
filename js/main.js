// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\js\main.js

// Theme Toggler
function toggleTheme() {
    const chk = document.getElementById('theme-toggle-chk');
    if (chk.checked) {
        document.body.classList.add('dark-mode');
        document.documentElement.classList.add('dark-mode');
        localStorage.setItem('theme', 'dark');
    } else {
        document.body.classList.remove('dark-mode');
        document.documentElement.classList.remove('dark-mode');
        localStorage.setItem('theme', 'light');
    }
}

// Ensure theme toggle checkbox matches current state on load
document.addEventListener('DOMContentLoaded', () => {
    const activeTheme = localStorage.getItem('theme') || 'light';
    const chk = document.getElementById('theme-toggle-chk');
    if (chk) {
        chk.checked = (activeTheme === 'dark');
    }
});

// Toast System
function showToast(message, type = 'success') {
    // Check if container exists, otherwise create it
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    
    // Create toast element
    const toast = document.createElement('div');
    toast.className = 'custom-toast glass-card';
    
    // Icon based on type
    let iconClass = 'fa-check-circle text-success';
    if (type === 'error' || type === 'danger') {
        iconClass = 'fa-exclamation-circle text-danger';
        toast.style.borderLeftColor = 'var(--danger)';
    } else if (type === 'warning') {
        iconClass = 'fa-triangle-exclamation text-warning';
        toast.style.borderLeftColor = 'var(--warning)';
    } else if (type === 'info') {
        iconClass = 'fa-info-circle text-info';
        toast.style.borderLeftColor = 'var(--info)';
    }
    
    toast.innerHTML = `
        <i class="fa-solid ${iconClass} fs-4"></i>
        <div class="toast-content flex-grow-1">
            <span class="fw-semibold">${message}</span>
        </div>
        <button type="button" class="btn-close ms-2" style="font-size: 0.75rem;" onclick="this.parentElement.remove()"></button>
    `;
    
    container.appendChild(toast);
    
    // Auto remove after 4.5 seconds
    setTimeout(() => {
        toast.style.animation = 'slideIn 0.3s ease reverse forwards';
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 4500);
}

// Client Side Form Validation helper
document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                showToast("Please fill all required fields correctly.", "error");
            }
            form.classList.add('was-validated');
        }, false);
    });
});
