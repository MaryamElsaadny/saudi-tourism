// =============================================
// Smart Tourism KSA - Main JavaScript
// =============================================

document.addEventListener('DOMContentLoaded', function () {

    // ---- Mobile Nav Toggle ----
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            const icon = navToggle.querySelector('i');
            icon.classList.toggle('fa-bars');
            icon.classList.toggle('fa-times');
        });

        // Close menu on link click
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    navMenu.classList.remove('active');
                }
            });
        });
    }

    // ---- Mobile Dropdown Toggle ----
    document.querySelectorAll('.nav-dropdown > a').forEach(trigger => {
        trigger.addEventListener('click', function (e) {
            if (window.innerWidth <= 768) {
                e.preventDefault();
                this.parentElement.classList.toggle('open');
            }
        });
    });

    // ---- Hero Slider ----
    const slides = document.querySelectorAll('.hero-slide');
    if (slides.length > 1) {
        let currentSlide = 0;
        setInterval(() => {
            slides[currentSlide].classList.remove('active');
            currentSlide = (currentSlide + 1) % slides.length;
            slides[currentSlide].classList.add('active');
        }, 5000);
    }

    // ---- Form Tab Switcher ----
    const formTabs = document.querySelectorAll('.form-tab');
    formTabs.forEach(tab => {
        tab.addEventListener('click', function () {
            const targetId = this.dataset.tab;

            // Remove active from all tabs and contents
            formTabs.forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));

            // Activate clicked tab and content
            this.classList.add('active');
            const target = document.getElementById(targetId);
            if (target) target.classList.add('active');
        });
    });

    // ---- Image Preview ----
    document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
        input.addEventListener('change', function () {
            const previewId = this.dataset.preview;
            const preview = document.getElementById(previewId);
            if (preview && this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });

    // ---- Flash Message Auto-dismiss ----
    const flashMessages = document.querySelectorAll('.flash-message');
    flashMessages.forEach(msg => {
        setTimeout(() => {
            msg.style.opacity = '0';
            msg.style.transform = 'translateY(-10px)';
            setTimeout(() => msg.remove(), 300);
        }, 4000);
    });

    // ---- Chat Scroll to Bottom ----
    const chatMessages = document.querySelector('.chat-messages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    // ---- Confirm Delete ----
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', function (e) {
            const message = this.dataset.confirm || 'Are you sure you want to delete this?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // ---- Form Validation ----
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', function (e) {
            let valid = true;
            this.querySelectorAll('[required]').forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.style.borderColor = '#c0392b';
                    field.addEventListener('input', function () {
                        this.style.borderColor = '';
                    }, { once: true });
                }
            });
            if (!valid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
    });

    // ---- RTL Layout Enforcer ----
    const htmlEl = document.documentElement;
    if (htmlEl.getAttribute('dir') === 'rtl') {
        // Flip navbar container
        const navContainer = document.querySelector('.nav-container');
        if (navContainer) {
            navContainer.style.flexDirection = 'row-reverse';
        }

        // Flip nav menu (items flow right-to-left)
        const navMenu = document.querySelector('.nav-menu');
        if (navMenu) {
            navMenu.style.flexDirection = 'row-reverse';
        }

        // Flip dropdowns: align to rightside of trigger
        document.querySelectorAll('.nav-dropdown .dropdown-menu').forEach(menu => {
            menu.style.left = 'auto';
            menu.style.right = '0';
        });

        // Flip the lang-switcher dropdown to the opposite side
        const langMenu = document.querySelector('.dropdown-menu-lang');
        if (langMenu) {
            langMenu.style.right = 'auto';
            langMenu.style.left = '0';
        }

        // Flip nav-logo
        const navLogo = document.querySelector('.nav-logo');
        if (navLogo) {
            navLogo.style.flexDirection = 'row-reverse';
        }
    }

});
