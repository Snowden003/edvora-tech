/**
 * Auth Pages Interactive Scripts - Edvora Tech
 * Smooth, calm animations only - no mouse-reactive effects
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Password Visibility Toggles
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#password');
    const icon = document.querySelector('#togglePasswordIcon');

    if (togglePassword && password) {
        togglePassword.addEventListener('click', function () {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            if (icon) {
                icon.classList.toggle('bi-eye');
                icon.classList.toggle('bi-eye-slash');
            }
        });
    }

    const toggleConfirmPassword = document.querySelector('#toggleConfirmPassword');
    const confirmPassword = document.querySelector('#password_confirmation');
    const confirmIcon = document.querySelector('#toggleConfirmPasswordIcon');

    if (toggleConfirmPassword && confirmPassword) {
        toggleConfirmPassword.addEventListener('click', function () {
            const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPassword.setAttribute('type', type);
            if (confirmIcon) {
                confirmIcon.classList.toggle('bi-eye');
                confirmIcon.classList.toggle('bi-eye-slash');
            }
        });
    }

    // 2. Smooth Entrance Animation for Glass Card
    const card = document.getElementById('glassCard');
    if (card) {
        // Initial state for entrance animation
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px) scale(0.98)';
        card.style.transition = 'opacity 0.8s cubic-bezier(0.2, 0.8, 0.2, 1), transform 0.8s cubic-bezier(0.2, 0.8, 0.2, 1)';
        
        // Trigger entrance animation
        requestAnimationFrame(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0) scale(1)';
        });

        // Subtle floating animation after entrance
        setTimeout(() => {
            card.classList.add('gentle-float');
        }, 800);
    }

    // 3. Staggered entrance for form elements
    const formGroups = document.querySelectorAll('.auth-input-group, .z-group');
    formGroups.forEach((el, index) => {
        const delay = 0.1 + index * 0.05;
        el.style.opacity = '0';
        el.style.transform = 'translateY(15px)';
        el.style.transition = 'opacity 0.5s cubic-bezier(0.2, 0.8, 0.2, 1) ' + delay + 's, transform 0.5s cubic-bezier(0.2, 0.8, 0.2, 1) ' + delay + 's';
        
        requestAnimationFrame(() => {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        });
    });

    // 4. Subtle focus animations for inputs
    const inputs = document.querySelectorAll('.form-control');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transition = 'transform 0.3s ease';
            this.parentElement.style.transform = 'translateX(4px)';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'translateX(0)';
        });
    });

    // 5. Smooth button hover/tap feedback
    const buttons = document.querySelectorAll('.btn-login, .btn-google');
    buttons.forEach(btn => {
        btn.addEventListener('mousedown', function() {
            this.style.transition = 'transform 0.1s ease';
            this.style.transform = 'scale(0.98)';
        });
        
        btn.addEventListener('mouseup', function() {
            this.style.transition = 'transform 0.2s cubic-bezier(0.2, 0.8, 0.2, 1)';
            this.style.transform = 'scale(1)';
        });
        
        btn.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
});
