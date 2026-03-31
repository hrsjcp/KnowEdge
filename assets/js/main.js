/**
 * KnowEdge - Main JavaScript
 * Test Application JavaScript File
 */

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('KnowEdge Application Loaded');
    
    // Initialize tooltips
    initializeTooltips();
    
    // Initialize scroll animations
    initializeScrollAnimations();
    
    // Initialize navbar scroll effect
    initializeNavbarScroll();
    
    // Initialize smooth scrolling
    initializeSmoothScroll();
});

/**
 * Initialize Bootstrap Tooltips
 */
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Initialize scroll animations for elements
 */
function initializeScrollAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Observe elements that should animate on scroll
    document.querySelectorAll('.test-card, .category-card, .stat-card').forEach(el => {
        el.style.opacity = '0';
        observer.observe(el);
    });
}

/**
 * Initialize navbar scroll effect
 */
function initializeNavbarScroll() {
    const navbar = document.querySelector('.navbar');
    let lastScroll = 0;

    window.addEventListener('scroll', function() {
        const currentScroll = window.pageYOffset;

        if (currentScroll > 100) {
            navbar.classList.add('shadow');
        } else {
            navbar.classList.remove('shadow');
        }

        lastScroll = currentScroll;
    });
}

/**
 * Initialize smooth scrolling for anchor links
 */
function initializeSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href === '#') return;
            
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

/**
 * Format number with commas
 * @param {number} num - Number to format
 * @returns {string} Formatted number string
 */
function formatNumber(num) {
    return num.toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,');
}

/**
 * Show toast notification
 * @param {string} message - Toast message
 * @param {string} type - Toast type (success, error, warning, info)
 */
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
}

/**
 * Create toast container if it doesn't exist
 * @returns {HTMLElement} Toast container
 */
function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'position-fixed top-0 end-0 p-3';
    container.style.zIndex = '11';
    document.body.appendChild(container);
    return container;
}

/**
 * Confirm action with modal
 * @param {string} message - Confirmation message
 * @returns {boolean} User confirmation
 */
function confirmAction(message) {
    return confirm(message || 'Are you sure you want to perform this action?');
}

/**
 * Debounce function for search inputs
 * @param {Function} func - Function to debounce
 * @param {number} wait - Wait time in milliseconds
 * @returns {Function} Debounced function
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Handle search functionality with debounce
 */
const searchInput = document.querySelector('input[name="search"]');
if (searchInput) {
    const debouncedSearch = debounce(function(value) {
        if (value.length >= 2) {
            console.log('Searching for:', value);
            // Search logic can be added here
        }
    }, 500);

    searchInput.addEventListener('input', function(e) {
        debouncedSearch(e.target.value);
    });
}

/**
 * Preload images to improve performance
 * @param {Array} imageUrls - Array of image URLs to preload
 */
function preloadImages(imageUrls) {
    imageUrls.forEach(url => {
        const img = new Image();
        img.src = url;
    });
}

/**
 * Lazy load images when they come into viewport
 */
function initializeLazyLoading() {
    const images = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
                observer.unobserve(img);
            }
        });
    });

    images.forEach(img => imageObserver.observe(img));
}

/**
 * Copy text to clipboard
 * @param {string} text - Text to copy
 */
async function copyToClipboard(text) {
    try {
        await navigator.clipboard.writeText(text);
        showToast('Copied to clipboard!', 'success');
    } catch (err) {
        showToast('Failed to copy text', 'error');
    }
}

/**
 * Print test details
 */
function printTestDetails() {
    window.print();
}

/**
 * Share test on social media
 * @param {string} platform - Social media platform (facebook, twitter, linkedin)
 * @param {string} url - URL to share
 * @param {string} title - Title of the content
 */
function shareOnSocial(platform, url, title) {
    const shareUrls = {
        facebook: `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`,
        twitter: `https://twitter.com/intent/tweet?url=${encodeURIComponent(url)}&text=${encodeURIComponent(title)}`,
        linkedin: `https://www.linkedin.com/shareArticle?mini=true&url=${encodeURIComponent(url)}&title=${encodeURIComponent(title)}`
    };

    if (shareUrls[platform]) {
        window.open(shareUrls[platform], '_blank', 'width=600,height=400');
    }
}

/**
 * Track test view (for analytics)
 * @param {number} testId - Test ID
 */
function trackTestView(testId) {
    // Analytics tracking can be implemented here
    console.log('Tracking view for test:', testId);
}

/**
 * Handle test submission (generic placeholder)
 * @param {number} testId - Test ID
 * @param {Object} answers - User answers
 */
function handleGenericTestSubmission(testId, answers) {
    // Test submission logic can be implemented here
    console.log('Submitting test:', testId);
    console.log('Answers:', answers);
    
    showToast('Test submitted successfully!', 'success');
}

/**
 * Format time remaining
 * @param {number} seconds - Time in seconds
 * @returns {string} Formatted time string
 */
function formatTimeRemaining(seconds) {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = seconds % 60;
    
    if (hours > 0) {
        return `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
    }
    return `${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
}

/**
 * Countdown timer for tests
 * @param {number} duration - Duration in seconds
 * @param {Function} callback - Callback function when timer ends
 */
function startCountdown(duration, callback) {
    let remaining = duration;
    
    const timer = setInterval(() => {
        remaining--;
        
        // Update timer display
        const timerDisplay = document.getElementById('timer');
        if (timerDisplay) {
            timerDisplay.textContent = formatTimeRemaining(remaining);
        }
        
        // Warning when time is low
        if (remaining <= 300 && remaining % 60 === 0) {
            showToast(`${Math.floor(remaining / 60)} minutes remaining!`, 'warning');
        }
        
        if (remaining <= 0) {
            clearInterval(timer);
            if (callback) callback();
            showToast('Time is up!', 'danger');
        }
    }, 1000);
    
    return timer;
}

// Export functions for use in other scripts
window.KnowEdge = {
    showToast,
    confirmAction,
    formatNumber,
    copyToClipboard,
    printTestDetails,
    shareOnSocial,
    trackTestView,
    handleGenericTestSubmission,
    startCountdown,
    formatTimeRemaining
};