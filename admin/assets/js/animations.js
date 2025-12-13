/**
 * Hotel Management System - Animations & Interactions
 * 
 * Beautiful animations and interactions for enhanced UX
 */

// Animation utility functions
const AnimationUtils = {
    // Animate statistics counters
    animateCounters: function() {
        const counters = document.querySelectorAll('.stat-value');
        
        counters.forEach(counter => {
            const target = parseInt(counter.textContent.replace(/[^0-9]/g, '')) || 0;
            const duration = 2000;
            const step = target / (duration / 16);
            let current = 0;
            
            const timer = setInterval(() => {
                current += step;
                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }
                
                // Preserve currency symbols and formatting
                const originalText = counter.textContent;
                const prefix = originalText.match(/^[^0-9]*/)[0];
                const suffix = originalText.match(/[^0-9]*$/)[0];
                
                if (originalText.includes('.')) {
                    counter.textContent = prefix + current.toLocaleString('en-US', {minimumFractionDigits: 2}) + suffix;
                } else {
                    counter.textContent = prefix + Math.floor(current).toLocaleString() + suffix;
                }
            }, 16);
        });
    },

    // Animate progress bars
    animateProgressBars: function() {
        const progressBars = document.querySelectorAll('.progress-bar');
        
        progressBars.forEach(bar => {
            const width = bar.style.width;
            bar.style.width = '0%';
            
            setTimeout(() => {
                bar.style.transition = 'width 1.5s ease-out';
                bar.style.width = width;
            }, 100);
        });
    },

    // Staggered fade-in animation for cards
    staggeredFadeIn: function(selector = '.card, .stat-card, .room-card') {
        const elements = document.querySelectorAll(selector);
        
        elements.forEach((element, index) => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(20px)';
            element.style.transition = 'all 0.6s ease-out';
            
            setTimeout(() => {
                element.style.opacity = '1';
                element.style.transform = 'translateY(0)';
            }, index * 100);
        });
    },

    // Smooth scroll to element
    scrollToElement: function(element) {
        element.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });
    },

    // Loading skeleton animation
    showLoadingSkeleton: function(container) {
        const skeleton = `
            <div class="skeleton-loader">
                <div class="skeleton-item"></div>
                <div class="skeleton-item"></div>
                <div class="skeleton-item"></div>
            </div>
        `;
        container.innerHTML = skeleton;
    },

    // Success animation
    showSuccessAnimation: function(element) {
        element.classList.add('success-pulse');
        setTimeout(() => {
            element.classList.remove('success-pulse');
        }, 1000);
    },

    // Hover effects for interactive elements
    initHoverEffects: function() {
        // Card hover effects
        document.querySelectorAll('.card, .stat-card, .room-card, .quick-action-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
                this.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.15)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '';
            });
        });

        // Button ripple effect
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function(e) {
                if (this.classList.contains('btn-loading')) return;
                
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple');
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });
    },

    // Loading state for buttons
    setButtonLoading: function(button, loading = true) {
        if (loading) {
            button.classList.add('btn-loading');
            const originalText = button.innerHTML;
            button.dataset.originalText = originalText;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
            button.disabled = true;
        } else {
            button.classList.remove('btn-loading');
            button.innerHTML = button.dataset.originalText;
            button.disabled = false;
        }
    },

    // Notification animations
    showNotification: function(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
                <button class="notification-close">×</button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.classList.add('notification-show');
        }, 100);
        
        // Auto remove
        setTimeout(() => {
            this.hideNotification(notification);
        }, 5000);
        
        // Manual close
        notification.querySelector('.notification-close').addEventListener('click', () => {
            this.hideNotification(notification);
        });
    },

    hideNotification: function(notification) {
        notification.classList.remove('notification-show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    },

    // Chart animations (for reports)
    animateCharts: function() {
        // Animate bar charts
        const chartBars = document.querySelectorAll('.chart-container > div');
        chartBars.forEach((bar, index) => {
            const originalHeight = bar.style.height;
            bar.style.height = '0px';
            
            setTimeout(() => {
                bar.style.transition = 'height 1s ease-out';
                bar.style.height = originalHeight;
            }, index * 100);
        });
    },

    // Form validation animations
    animateFormErrors: function(input, message) {
        input.classList.add('input-error');
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.textContent = message;
        
        input.parentNode.appendChild(errorDiv);
        
        setTimeout(() => {
            errorDiv.classList.add('error-show');
        }, 100);
    },

    clearFormErrors: function(form) {
        form.querySelectorAll('.input-error').forEach(input => {
            input.classList.remove('input-error');
        });
        
        form.querySelectorAll('.error-message').forEach(error => {
            error.remove();
        });
    },

    // Modal animations
    showModal: function(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        
        modal.style.display = 'flex';
        modal.classList.add('modal-fade-in');
        
        setTimeout(() => {
            modal.querySelector('.modal-content').style.transform = 'scale(1) translateY(0)';
        }, 100);
    },

    hideModal: function(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        
        modal.classList.remove('modal-fade-in');
        modal.querySelector('.modal-content').style.transform = 'scale(0.8) translateY(-20px)';
        
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    },

    // Search box animations
    initSearchAnimations: function() {
        const searchInputs = document.querySelectorAll('input[type="search"], input[name="search"]');
        
        searchInputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentNode.classList.add('search-focused');
            });
            
            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentNode.classList.remove('search-focused');
                }
            });
        });
    },

    // Table row animations
    initTableAnimations: function() {
        const tableRows = document.querySelectorAll('.table tbody tr');
        
        tableRows.forEach((row, index) => {
            row.style.opacity = '0';
            row.style.transform = 'translateX(-20px)';
            
            setTimeout(() => {
                row.style.transition = 'all 0.4s ease-out';
                row.style.opacity = '1';
                row.style.transform = 'translateX(0)';
            }, index * 50);
        });
    }
};

// Page transition effects
const PageTransitions = {
    init: function() {
        // Add loading overlay
        this.addLoadingOverlay();
        
        // Handle page navigation
        document.querySelectorAll('a[href]:not([href^="#"]):not([target="_blank"])').forEach(link => {
            link.addEventListener('click', (e) => {
                if (link.hostname === window.location.hostname) {
                    e.preventDefault();
                    this.navigateToPage(link.href);
                }
            });
        });
    },

    addLoadingOverlay: function() {
        const overlay = document.createElement('div');
        overlay.id = 'page-loading-overlay';
        overlay.innerHTML = `
            <div class="loading-spinner">
                <div class="spinner-ring"></div>
                <div class="loading-text">Loading...</div>
            </div>
        `;
        document.body.appendChild(overlay);
    },

    navigateToPage: function(url) {
        const overlay = document.getElementById('page-loading-overlay');
        overlay.classList.add('overlay-show');
        
        setTimeout(() => {
            window.location.href = url;
        }, 500);
    },

    hideLoadingOverlay: function() {
        const overlay = document.getElementById('page-loading-overlay');
        if (overlay) {
            overlay.classList.remove('overlay-show');
        }
    }
};

// Initialize animations when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Add CSS for animations
    AnimationUtils.addAnimationStyles();
    
    // Initialize page transitions
    PageTransitions.init();
    
    // Hide loading overlay
    setTimeout(() => {
        PageTransitions.hideLoadingOverlay();
    }, 500);
    
    // Initialize hover effects
    AnimationUtils.initHoverEffects();
    
    // Initialize search animations
    AnimationUtils.initSearchAnimations();
    
    // Staggered fade-in for main elements
    setTimeout(() => {
        AnimationUtils.staggeredFadeIn();
    }, 200);
    
    // Animate counters
    setTimeout(() => {
        AnimationUtils.animateCounters();
    }, 500);
    
    // Animate progress bars
    setTimeout(() => {
        AnimationUtils.animateProgressBars();
    }, 800);
    
    // Animate tables
    setTimeout(() => {
        AnimationUtils.initTableAnimations();
    }, 1000);
    
    // Animate charts if present
    setTimeout(() => {
        AnimationUtils.animateCharts();
    }, 1200);
});

// Add required CSS for animations
AnimationUtils.addAnimationStyles = function() {
    if (document.getElementById('animation-styles')) return;
    
    const styles = document.createElement('style');
    styles.id = 'animation-styles';
    styles.textContent = `
        /* Ripple effect */
        .btn {
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
            pointer-events: none;
        }
        
        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
        /* Success pulse animation */
        .success-pulse {
            animation: success-pulse 1s ease-in-out;
        }
        
        @keyframes success-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        /* Loading skeleton */
        .skeleton-loader {
            animation: skeleton-loading 1.5s ease-in-out infinite alternate;
        }
        
        .skeleton-item {
            height: 20px;
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: skeleton-shimmer 2s infinite;
            margin-bottom: 10px;
            border-radius: 4px;
        }
        
        @keyframes skeleton-shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        
        /* Notifications */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            transform: translateX(100%);
            transition: transform 0.3s ease;
        }
        
        .notification-show {
            transform: translateX(0);
        }
        
        .notification-content {
            background: var(--white);
            border: 1px solid var(--success);
            border-radius: var(--radius-lg);
            padding: var(--space-4);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: var(--space-3);
            min-width: 300px;
        }
        
        .notification-success .notification-content {
            border-color: var(--success);
            color: var(--success);
        }
        
        .notification-error .notification-content {
            border-color: var(--danger);
            color: var(--danger);
        }
        
        .notification-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            margin-left: auto;
            opacity: 0.7;
        }
        
        .notification-close:hover {
            opacity: 1;
        }
        
        /* Form error animations */
        .input-error {
            border-color: var(--danger) !important;
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .error-message {
            color: var(--danger);
            font-size: var(--font-size-sm);
            margin-top: var(--space-1);
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }
        
        .error-show {
            opacity: 1;
            transform: translateY(0);
        }
        
        /* Modal animations */
        .modal-fade-in {
            animation: modal-fade-in 0.3s ease-out;
        }
        
        @keyframes modal-fade-in {
            from {
                opacity: 0;
                background-color: rgba(0, 0, 0, 0);
            }
            to {
                opacity: 1;
                background-color: rgba(0, 0, 0, 0.5);
            }
        }
        
        .modal-content {
            transform: scale(0.8) translateY(-20px);
            transition: transform 0.3s ease-out;
        }
        
        /* Search focus animation */
        .search-focused {
            transform: scale(1.02);
        }
        
        /* Page loading overlay */
        #page-loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 99999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        #page-loading-overlay.overlay-show {
            opacity: 1;
            visibility: visible;
        }
        
        .loading-spinner {
            text-align: center;
        }
        
        .spinner-ring {
            width: 40px;
            height: 40px;
            border: 4px solid var(--gray-200);
            border-top: 4px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto var(--space-3);
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .loading-text {
            color: var(--gray-600);
            font-size: var(--font-size-sm);
        }
        
        /* Hover animations for cards */
        .card, .stat-card, .room-card, .quick-action-card {
            transition: all 0.3s ease;
        }
        
        /* Progress bar animations */
        .progress-bar {
            transition: width 0.3s ease;
        }
        
        /* Button loading state */
        .btn-loading {
            pointer-events: none;
            opacity: 0.7;
        }
        
        .btn-loading .fa-spinner {
            animation: spin 1s linear infinite;
        }
    `;
    
    document.head.appendChild(styles);
};

// Export for global use
window.AnimationUtils = AnimationUtils;
window.PageTransitions = PageTransitions;