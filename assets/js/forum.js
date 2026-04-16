/* ========================================
   NGOC RONG AS - FORUM V2.0 JAVASCRIPT
   Modern Interactive Features & Enhanced UX
   Author: Forum Team
   Version: 2.0
   ======================================== */

(function() {
    'use strict';

    // ========================================
    // CONFIGURATION & CONSTANTS
    // ======================================== */
    const CONFIG = {
        SCROLL_THRESHOLD: 300,
        TOAST_DURATION: 3500,
        AUTOSAVE_INTERVAL: 30000,
        DEBOUNCE_DELAY: 300,
        ANIMATION_DURATION: 400
    };

    // ========================================
    // UTILITY FUNCTIONS
    // ========================================
    const Utils = {
        // Debounce function for performance
        debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        // Throttle function
        throttle(func, limit) {
            let inThrottle;
            return function(...args) {
                if (!inThrottle) {
                    func.apply(this, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            };
        },

        // Local storage helper
        storage: {
            set(key, value) {
                try {
                    localStorage.setItem(key, JSON.stringify(value));
                } catch (e) {
                    console.error('Storage error:', e);
                }
            },
            get(key) {
                try {
                    const item = localStorage.getItem(key);
                    return item ? JSON.parse(item) : null;
                } catch (e) {
                    console.error('Storage error:', e);
                    return null;
                }
            },
            remove(key) {
                try {
                    localStorage.removeItem(key);
                } catch (e) {
                    console.error('Storage error:', e);
                }
            }
        },

        // Animate element
        animate(element, animation, duration = CONFIG.ANIMATION_DURATION) {
            return new Promise((resolve) => {
                element.style.animation = `${animation} ${duration}ms ease-out`;
                setTimeout(() => {
                    element.style.animation = '';
                    resolve();
                }, duration);
            });
        }
    };

    // ========================================
    // TOAST NOTIFICATION SYSTEM
    // ========================================
    class ToastManager {
        constructor() {
            this.container = this.createContainer();
        }

        createContainer() {
            const container = document.createElement('div');
            container.className = 'toast-container';
            container.style.cssText = `
                position: fixed;
                top: 2rem;
                right: 2rem;
                z-index: 10000;
                display: flex;
                flex-direction: column;
                gap: 1rem;
            `;
            document.body.appendChild(container);
            return container;
        }

        show(message, type = 'success', duration = CONFIG.TOAST_DURATION) {
            const toast = document.createElement('div');
            toast.className = `toast-notification ${type}`;
            
            const icon = type === 'success' ? '✅' : type === 'error' ? '❌' : 'ℹ️';
            
            toast.innerHTML = `
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <span style="font-size: 1.25rem;">${icon}</span>
                    <span style="color: var(--text-primary); font-weight: 500; flex: 1;">
                        ${message}
                    </span>
                    <button class="toast-close" style="
                        background: none;
                        border: none;
                        color: var(--text-muted);
                        cursor: pointer;
                        font-size: 1.25rem;
                        padding: 0;
                        width: 1.5rem;
                        height: 1.5rem;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        border-radius: 4px;
                        transition: all 0.2s ease;
                    " aria-label="Close">×</button>
                </div>
            `;
            
            this.container.appendChild(toast);

            // Close button handler
            const closeBtn = toast.querySelector('.toast-close');
            closeBtn.addEventListener('click', () => this.remove(toast));
            closeBtn.addEventListener('mouseenter', (e) => {
                e.target.style.background = 'rgba(255, 255, 255, 0.1)';
                e.target.style.color = 'var(--text-primary)';
            });
            closeBtn.addEventListener('mouseleave', (e) => {
                e.target.style.background = 'none';
                e.target.style.color = 'var(--text-muted)';
            });
            
            // Auto remove
            const timeoutId = setTimeout(() => this.remove(toast), duration);
            
            // Clear timeout on hover
            toast.addEventListener('mouseenter', () => clearTimeout(timeoutId));
            toast.addEventListener('mouseleave', () => {
                setTimeout(() => this.remove(toast), 1000);
            });
        }

        async remove(toast) {
            toast.style.animation = 'slideOutRight 0.3s ease-out forwards';
            await new Promise(resolve => setTimeout(resolve, 300));
            if (toast.parentNode) {
                toast.remove();
            }
        }
    }

    const toast = new ToastManager();

    // ========================================
    // SCROLL TO TOP BUTTON
    // ========================================
    class ScrollToTop {
        constructor() {
            this.button = this.createButton();
            this.init();
        }

        createButton() {
            const button = document.createElement('button');
            button.innerHTML = '↑';
            button.className = 'scroll-to-top';
            button.setAttribute('aria-label', 'Scroll to top');
            document.body.appendChild(button);
            return button;
        }

        init() {
            // Show/hide on scroll
            const handleScroll = Utils.throttle(() => {
                if (window.pageYOffset > CONFIG.SCROLL_THRESHOLD) {
                    this.button.classList.add('show');
                } else {
                    this.button.classList.remove('show');
                }
            }, 100);

            window.addEventListener('scroll', handleScroll, { passive: true });

            // Click handler
            this.button.addEventListener('click', () => {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        }
    }

    // ========================================
    // FORM ENHANCEMENTS
    // ========================================
    class FormEnhancer {
        constructor() {
            this.forms = document.querySelectorAll('form');
            this.init();
        }

        init() {
            this.forms.forEach(form => {
                this.enhanceTextareas(form);
                this.enhanceInputs(form);
                this.addCharacterCounters(form);
                this.addSubmitHandler(form);
                this.initAutoSave(form);
            });
        }

        enhanceTextareas(form) {
            const textareas = form.querySelectorAll('textarea');
            textareas.forEach(textarea => {
                // Auto-expand
                textarea.style.minHeight = textarea.offsetHeight + 'px';
                
                const autoExpand = () => {
                    textarea.style.height = 'auto';
                    textarea.style.height = Math.max(
                        textarea.scrollHeight,
                        parseInt(textarea.style.minHeight)
                    ) + 'px';
                };

                textarea.addEventListener('input', autoExpand);
                autoExpand();

                // Add smooth focus effect
                textarea.addEventListener('focus', () => {
                    textarea.style.transition = 'all 0.3s ease';
                });
            });
        }

        enhanceInputs(form) {
            const inputs = form.querySelectorAll('input[type="text"], input[name="title"]');
            inputs.forEach(input => {
                const minLength = 10;
                
                input.addEventListener('input', Utils.debounce(() => {
                    const length = input.value.length;
                    
                    if (length > 0 && length < minLength) {
                        input.style.borderColor = 'var(--neon-pink)';
                        input.style.boxShadow = '0 0 0 3px rgba(255, 46, 151, 0.1)';
                    } else if (length >= minLength) {
                        input.style.borderColor = 'var(--neon-green)';
                        input.style.boxShadow = '0 0 0 3px rgba(0, 255, 136, 0.1)';
                    } else {
                        input.style.borderColor = '';
                        input.style.boxShadow = '';
                    }
                }, 200));
            });
        }

        addCharacterCounters(form) {
            const textareas = form.querySelectorAll('textarea');
            textareas.forEach(textarea => {
                const minLength = textarea.getAttribute('name') === 'content' ? 20 : 0;
                const wrapper = textarea.parentElement;
                
                if (!wrapper.querySelector('.char-counter')) {
                    const counter = document.createElement('div');
                    counter.className = 'char-counter';
                    wrapper.style.position = 'relative';
                    wrapper.appendChild(counter);
                    
                    const updateCounter = () => {
                        const length = textarea.value.length;
                        counter.textContent = minLength 
                            ? `${length} / ${minLength} ký tự`
                            : `${length} ký tự`;
                        
                        if (minLength) {
                            counter.style.color = length >= minLength 
                                ? 'var(--neon-green)' 
                                : 'var(--neon-pink)';
                        }
                    };
                    
                    textarea.addEventListener('input', updateCounter);
                    updateCounter();
                }
            });
        }

        addSubmitHandler(form) {
            form.addEventListener('submit', (e) => {
                const submitBtn = form.querySelector('button[type="submit"], button[name="reply"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.disabled = true;
                    const originalHTML = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<span class="loading-spinner"></span> Đang xử lý...';
                    
                    // Re-enable on validation error
                    setTimeout(() => {
                        if (form.querySelector('.error')) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalHTML;
                        }
                    }, 100);
                }
            });
        }

        initAutoSave(form) {
            const textarea = form.querySelector('textarea[name="content"]');
            const titleInput = form.querySelector('input[name="title"]');
            
            if (!textarea) return;

            const formId = window.location.pathname;
            const storageKey = `forum_draft_${formId}`;

            // Load draft
            const draft = Utils.storage.get(storageKey);
            if (draft) {
                if (textarea.value === '' && draft.content) {
                    textarea.value = draft.content;
                    textarea.dispatchEvent(new Event('input'));
                }
                if (titleInput && titleInput.value === '' && draft.title) {
                    titleInput.value = draft.title;
                }
                
                toast.show('Đã khôi phục bản nháp', 'info', 2000);
            }

            // Auto-save
            const autoSave = Utils.debounce(() => {
                const data = {
                    content: textarea.value,
                    title: titleInput ? titleInput.value : '',
                    timestamp: Date.now()
                };
                Utils.storage.set(storageKey, data);
            }, CONFIG.AUTOSAVE_INTERVAL);

            textarea.addEventListener('input', autoSave);
            if (titleInput) {
                titleInput.addEventListener('input', autoSave);
            }

            // Clear draft on successful submit
            form.addEventListener('submit', () => {
                Utils.storage.remove(storageKey);
            });
        }
    }

    // ========================================
    // SMOOTH SCROLL FOR LINKS
    // ========================================
    function initSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href && href !== '#') {
                    const target = document.querySelector(href);
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                }
            });
        });
    }

    // ========================================
    // CATEGORY BOX INTERACTIONS
    // ========================================
    function initCategoryBoxes() {
        const categoryBoxes = document.querySelectorAll('.cat-box');
        
        categoryBoxes.forEach(box => {
            // Click to navigate
            box.addEventListener('click', function(e) {
                if (e.target.classList.contains('btn')) return;
                const link = this.querySelector('.btn');
                if (link) {
                    window.location.href = link.href;
                }
            });

            // Parallax effect on hover
            box.addEventListener('mousemove', function(e) {
                const rect = this.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                
                const rotateX = (y - centerY) / 20;
                const rotateY = (centerX - x) / 20;
                
                this.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-8px) scale(1.02)`;
            });

            box.addEventListener('mouseleave', function() {
                this.style.transform = '';
            });
        });
    }

    // ========================================
    // REPLY QUOTE FEATURE
    // ========================================
    function initReplyQuote() {
        const replies = document.querySelectorAll('.reply');
        
        replies.forEach(reply => {
            const content = reply.querySelector('.reply-content');
            const username = reply.querySelector('.reply-header strong');
            
            if (!content || !username) return;

            // Create quote button
            const quoteBtn = document.createElement('button');
            quoteBtn.className = 'quote-btn';
            quoteBtn.innerHTML = '💬';
            quoteBtn.title = 'Trích dẫn';
            quoteBtn.style.cssText = `
                position: absolute;
                top: 1rem;
                right: 1rem;
                width: 2.5rem;
                height: 2.5rem;
                background: var(--gradient-neon);
                color: white;
                border: none;
                border-radius: 50%;
                font-size: 1.125rem;
                cursor: pointer;
                opacity: 0;
                transition: all 0.3s ease;
                box-shadow: var(--shadow-md);
                display: flex;
                align-items: center;
                justify-content: center;
            `;
            
            reply.style.position = 'relative';
            reply.appendChild(quoteBtn);
            
            // Show on hover
            reply.addEventListener('mouseenter', () => {
                quoteBtn.style.opacity = '1';
            });
            
            reply.addEventListener('mouseleave', () => {
                quoteBtn.style.opacity = '0';
            });
            
            // Quote functionality
            quoteBtn.addEventListener('click', () => {
                const replyTextarea = document.querySelector('.reply-form textarea');
                if (replyTextarea) {
                    const quote = `@${username.textContent}: "${content.textContent.trim()}"\n\n`;
                    replyTextarea.value = quote + replyTextarea.value;
                    replyTextarea.focus();
                    replyTextarea.dispatchEvent(new Event('input'));
                    
                    // Scroll to form
                    replyTextarea.scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'center' 
                    });
                    
                    toast.show('Đã thêm trích dẫn', 'success', 2000);
                }
            });

            // Hover effect
            quoteBtn.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.1) rotate(15deg)';
            });
            
            quoteBtn.addEventListener('mouseleave', function() {
                this.style.transform = '';
            });
        });
    }

    // ========================================
    // KEYBOARD SHORTCUTS
    // ========================================
    function initKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + K: Focus search (if exists)
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                const searchInput = document.querySelector('input[type="search"]');
                if (searchInput) searchInput.focus();
            }

            // Escape: Clear focus
            if (e.key === 'Escape') {
                document.activeElement.blur();
            }

            // Ctrl/Cmd + Enter: Submit form
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                const form = e.target.closest('form');
                if (form) {
                    e.preventDefault();
                    form.requestSubmit();
                }
            }
        });
    }

    // ========================================
    // LAZY LOADING ANIMATIONS
    // ========================================
    function initLazyAnimations() {
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        const elements = document.querySelectorAll('.topic, .reply, .cat-box');
        elements.forEach(el => observer.observe(el));
    }

    // ========================================
    // TOPIC INTERACTIONS
    // ========================================
    function initTopicInteractions() {
        const topics = document.querySelectorAll('.topic');
        
        topics.forEach(topic => {
            // Add ripple effect on click
            topic.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.cssText = `
                    position: absolute;
                    border-radius: 50%;
                    background: rgba(0, 240, 255, 0.3);
                    width: ${size}px;
                    height: ${size}px;
                    left: ${x}px;
                    top: ${y}px;
                    pointer-events: none;
                    animation: ripple 0.6s ease-out;
                `;
                
                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);
                
                setTimeout(() => ripple.remove(), 600);
            });
        });
    }

    // ========================================
    // IMAGE PREVIEW
    // ========================================
    function initImagePreview() {
        const fileInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
        
        fileInputs.forEach(input => {
            input.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file && file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        let preview = input.parentElement.querySelector('.image-preview');
                        if (!preview) {
                            preview = document.createElement('div');
                            preview.className = 'image-preview';
                            preview.style.cssText = `
                                margin-top: 1rem;
                                border-radius: var(--radius-md);
                                overflow: hidden;
                                max-width: 300px;
                                border: 1px solid var(--border-glass);
                            `;
                            input.parentElement.appendChild(preview);
                        }
                        preview.innerHTML = `
                            <img src="${e.target.result}" 
                                 style="width: 100%; display: block;" 
                                 alt="Preview">
                        `;
                    };
                    reader.readAsDataURL(file);
                }
            });
        });
    }

    // ========================================
    // CONFIRMATION DIALOGS
    // ========================================
    function initConfirmDialogs() {
        const dangerousLinks = document.querySelectorAll('a[href*="delete"], a[href*="remove"]');
        
        dangerousLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                if (!confirm('Bạn có chắc chắn muốn thực hiện hành động này?')) {
                    e.preventDefault();
                }
            });
        });
    }

    // ========================================
    // SEARCH HIGHLIGHT
    // ========================================
    function initSearchHighlight() {
        const urlParams = new URLSearchParams(window.location.search);
        const searchTerm = urlParams.get('q') || urlParams.get('search');
        
        if (searchTerm) {
            const elements = document.querySelectorAll('.topic h3, .topic-detail h1, .reply-content');
            const regex = new RegExp(`(${searchTerm})`, 'gi');
            
            elements.forEach(el => {
                el.innerHTML = el.innerHTML.replace(
                    regex, 
                    '<mark style="background: var(--neon-yellow); color: var(--text-dark); padding: 2px 6px; border-radius: 4px; font-weight: 600;">$1</mark>'
                );
            });
        }
    }

    // ========================================
    // READING PROGRESS BAR
    // ========================================
    function initReadingProgress() {
        const progressBar = document.createElement('div');
        progressBar.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            background: var(--gradient-neon);
            width: 0%;
            z-index: 10000;
            transition: width 0.1s ease;
            box-shadow: 0 0 10px rgba(0, 240, 255, 0.5);
        `;
        document.body.appendChild(progressBar);

        const updateProgress = Utils.throttle(() => {
            const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const scrolled = (winScroll / height) * 100;
            progressBar.style.width = scrolled + '%';
        }, 50);

        window.addEventListener('scroll', updateProgress, { passive: true });
    }

    // ========================================
    // THEME PERSISTENCE
    // ========================================
    function initThemePersistence() {
        const savedTheme = Utils.storage.get('forum_theme');
        if (savedTheme) {
            document.documentElement.setAttribute('data-theme', savedTheme);
        }
    }

    // ========================================
    // PERFORMANCE MONITORING
    // ========================================
    function logPerformance() {
        if (window.performance) {
            const perfData = window.performance.timing;
            const pageLoadTime = perfData.loadEventEnd - perfData.navigationStart;
            console.log(`⚡ Page loaded in ${pageLoadTime}ms`);
        }
    }

    // ========================================
    // INITIALIZE ALL FEATURES
    // ========================================
    function init() {
        console.log('🚀 Forum V2.0 JavaScript Loading...');
        
        // Core features
        new ScrollToTop();
        new FormEnhancer();
        
        // Enhancement features
        initSmoothScroll();
        initCategoryBoxes();
        initReplyQuote();
        initKeyboardShortcuts();
        initTopicInteractions();
        initImagePreview();
        initConfirmDialogs();
        initSearchHighlight();
        initReadingProgress();
        initThemePersistence();
        
        // Lazy animations
        if ('IntersectionObserver' in window) {
            initLazyAnimations();
        }
        
        // Show success message
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('success')) {
            toast.show('Thao tác thành công! 🎉', 'success');
        }
        
        // Log performance
        window.addEventListener('load', logPerformance);
        
        console.log('✅ Forum V2.0 Ready!');
    }

    // ========================================
    // DOM READY
    // ========================================
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // ========================================
    // GLOBAL API
    // ========================================
    window.ForumV2 = {
        toast,
        utils: Utils,
        version: '2.0'
    };

    // Add ripple animation to CSS
    const style = document.createElement('style');
    style.textContent = `
        @keyframes ripple {
            to {
                transform: scale(2);
                opacity: 0;
            }
        }
        @keyframes slideOutRight {
            to {
                opacity: 0;
                transform: translateX(100px);
            }
        }
    `;
    document.head.appendChild(style);

})();

// ========================================
// SMOOTH SCROLL POLYFILL
// ========================================
if (!('scrollBehavior' in document.documentElement.style)) {
    const script = document.createElement('script');
    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/smoothscroll/1.4.10/SmoothScroll.min.js';
    script.integrity = 'sha512-HaoDYc8JGHaDAt+HBhqhXPaOuTMplYWxq9BZQsCSTfCnY0EjAxTMgLr1mhDaXKRSqQQRSPU6v6X3QME4w8j1AA==';
    script.crossOrigin = 'anonymous';
    document.head.appendChild(script);
}