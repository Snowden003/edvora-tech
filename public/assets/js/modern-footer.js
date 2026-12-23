// Modern Footer Interactive Features — Lightweight & Responsive
document.addEventListener("DOMContentLoaded", () => {
    initNewsletterForm();
    initSocialLinks();
});

function initNewsletterForm() {
    const form = document.querySelector(".newsletter-form");
    const input = document.querySelector(".newsletter-input");
    const button = document.querySelector(".newsletter-btn");

    if (!form || !input || !button) {
        return;
    }

    form.addEventListener("submit", (event) => {
        event.preventDefault();

        const i18n = window.EDVORA_I18N || {};
        const email = input.value.trim();
        if (validateEmail(email)) {
            button.innerHTML = '<i class="bi bi-check-circle"></i>';
            button.style.background = "#28a745";
            showNotification(i18n.newsletterSuccess || "Thank you for subscribing!", "success");

            window.setTimeout(() => {
                button.innerHTML = '<i class="bi bi-send"></i>';
                button.style.background = "";
                input.value = "";
            }, 2000);
            return;
        }

        input.style.borderColor = "#dc3545";
        showNotification(i18n.newsletterInvalid || "Please enter a valid email address", "error");

        window.setTimeout(() => {
            input.style.borderColor = "";
        }, 1500);
    });
}

function initSocialLinks() {
    const socialLinks = document.querySelectorAll(".social-link");

    socialLinks.forEach((link) => {
        link.addEventListener("click", (event) => {
            const href = link.getAttribute("href");
            if (!href || href === "#") {
                event.preventDefault();
            }
        });
    });
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function showNotification(message, type) {
    const notification = document.createElement("div");
    notification.className = `footer-notification ${type}`;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 0.85rem 1.25rem;
        border-radius: 8px;
        color: white;
        font-weight: 500;
        z-index: 9999;
        ${type === "success" ? "background: #28a745;" : "background: #dc3545;"}
    `;

    document.body.appendChild(notification);

    setTimeout(() => {
        notification.remove();
    }, 3000);
}
