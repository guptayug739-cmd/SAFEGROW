// SafeGrow - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    
    // CSRF Token for AJAX requests
    const csrfToken = document.querySelector('meta[name="csrf_token"]')?.content || '';
    
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    
    // OTP Timer
    const resendButtons = document.querySelectorAll('.resend-otp');
    resendButtons.forEach(button => {
        button.addEventListener('click', function() {
            const timer = this.closest('.otp-container').querySelector('.otp-timer');
            let seconds = 60;
            this.disabled = true;
            
            const interval = setInterval(() => {
                seconds--;
                timer.textContent = `Resend in ${seconds}s`;
                if (seconds <= 0) {
                    clearInterval(interval);
                    this.disabled = false;
                    timer.textContent = '';
                }
            }, 1000);
        });
    });
    
    // File upload preview
    const fileInputs = document.querySelectorAll('.file-upload-input');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const preview = this.closest('.file-upload').querySelector('.file-preview');
            const label = this.closest('.file-upload').querySelector('.file-label');
            
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (preview) {
                        preview.innerHTML = `<img src="${e.target.result}" class="img-fluid" style="max-height: 200px;">`;
                    }
                    if (label) {
                        label.textContent = this.files[0].name;
                    }
                }.bind(this);
                reader.readAsDataURL(this.files[0]);
            }
        });
    });
    
    // Investment amount calculator
    const amountInput = document.getElementById('investmentAmount');
    const returnRateInput = document.getElementById('returnRate');
    const monthlyReturnDisplay = document.getElementById('monthlyReturn');
    
    if (amountInput && returnRateInput && monthlyReturnDisplay) {
        const calculateReturn = () => {
            const amount = parseFloat(amountInput.value) || 0;
            const rate = parseFloat(returnRateInput.value) || 0;
            const monthlyReturn = (amount * rate / 100) / 12;
            monthlyReturnDisplay.textContent = '₹' + monthlyReturn.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };
        
        amountInput.addEventListener('input', calculateReturn);
        returnRateInput.addEventListener('input', calculateReturn);
    }
    
    // Withdrawal confirmation
    const withdrawalForm = document.getElementById('withdrawalForm');
    if (withdrawalForm) {
        withdrawalForm.addEventListener('submit', function(e) {
            const amount = parseFloat(document.getElementById('withdrawAmount').value);
            const availableBalance = parseFloat(document.getElementById('availableBalance').value);
            
            if (amount > availableBalance) {
                e.preventDefault();
                alert('Withdrawal amount exceeds available balance');
            }
        });
    }
    
    // AJAX helper
    window.ajaxRequest = function(url, data, method = 'POST') {
        return fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(data)
        }).then(response => response.json());
    };
    
    // Toast notification
    window.showToast = function(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `alert alert-${type} alert-dismissible fade show`;
        toast.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        const container = document.querySelector('.toast-container') || document.body;
        container.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 5000);
    };
    
    // Password strength indicator
    const passwordInput = document.getElementById('password');
    const strengthIndicator = document.getElementById('passwordStrength');
    
    if (passwordInput && strengthIndicator) {
        passwordInput.addEventListener('input', function() {
            const strength = calculatePasswordStrength(this.value);
            strengthIndicator.className = 'password-strength strength-' + strength.level;
            strengthIndicator.textContent = strength.message;
        });
    }
    
    function calculatePasswordStrength(password) {
        let score = 0;
        
        if (password.length >= 8) score++;
        if (password.length >= 12) score++;
        if (/[a-z]/.test(password)) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;
        if (/[^a-zA-Z0-9]/.test(password)) score++;
        
        if (score <= 2) return { level: 'weak', message: 'Weak password' };
        if (score <= 4) return { level: 'medium', message: 'Medium strength password' };
        return { level: 'strong', message: 'Strong password' };
    }
    
    // Confirm dialog for important actions
    window.confirmAction = function(message) {
        return confirm(message);
    };
    
    // Auto-hide alerts
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
    
    // Plan selection
    const planCards = document.querySelectorAll('.investment-card');
    planCards.forEach(card => {
        card.addEventListener('click', function(e) {
            if (this.classList.contains('disabled')) return;
            
            planCards.forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            
            const planId = this.dataset.planId;
            const minAmount = this.dataset.minAmount;
            
            document.getElementById('selectedPlan').value = planId;
            document.getElementById('investmentAmount').min = minAmount;
            document.getElementById('investmentAmount').value = minAmount;
            
            // Trigger calculation
            amountInput?.dispatchEvent(new Event('input'));
        });
    });
    
    // Format currency input
    const currencyInputs = document.querySelectorAll('.currency-input');
    currencyInputs.forEach(input => {
        input.addEventListener('blur', function() {
            const value = parseFloat(this.value.replace(/[^0-9.]/g, ''));
            if (!isNaN(value)) {
                this.value = value.toLocaleString('en-IN');
            }
        });
    });
    
    // Sidebar toggle for mobile
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
        });
    }
});
