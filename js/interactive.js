/**
 * First Mobile Clinic - Interactive Features
 * Includes: Scroll Animations, Smooth Scrolling, Floating Action Buttons
 */

// ============================================
// 1. SCROLL ANIMATIONS
// ============================================

// Intersection Observer for scroll animations
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('animate-in');
            // Optional: Stop observing after animation
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

// Initialize scroll animations when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    
    // Add animation classes to elements
    const animatedElements = document.querySelectorAll(`
        .service-item,
        .industry-card,
        .service-card,
        .stat-card,
        .section-header,
        .hero-content,
        .cta-content
    `);

    animatedElements.forEach((el, index) => {
        // Add base animation class
        el.classList.add('scroll-animate');
        // Add stagger delay
        el.style.transitionDelay = `${index * 0.1}s`;
        // Observe element
        observer.observe(el);
    });

    // ============================================
    // 2. SMOOTH SCROLLING NAVIGATION
    // ============================================
    
    const smoothScrollLinks = document.querySelectorAll('a[href^="#"]');
    
    smoothScrollLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            
            // Skip if it's just "#" or "#!"
            if (href === '#' || href === '#!') {
                return;
            }
            
            const target = document.querySelector(href);
            
            if (target) {
                e.preventDefault();
                
                // Calculate offset for fixed navbar
                const navbarHeight = document.querySelector('.navbar')?.offsetHeight || 0;
                const targetPosition = target.getBoundingClientRect().top + window.pageYOffset - navbarHeight;
                
                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
                
                // Close mobile menu if open
                const navbarCollapse = document.querySelector('.navbar-collapse');
                if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                    navbarCollapse.classList.remove('show');
                }
            }
        });
    });

    // ============================================
    // 3. NAVBAR SCROLL EFFECT
    // ============================================
    
    const navbar = document.querySelector('.navbar');
    let lastScroll = 0;

    window.addEventListener('scroll', () => {
        const currentScroll = window.pageYOffset;
        
        // Add shadow on scroll
        if (currentScroll > 50) {
            navbar?.parentElement.classList.add('scrolled');
        } else {
            navbar?.parentElement.classList.remove('scrolled');
        }
        
        lastScroll = currentScroll;
    });

    // ============================================
    // 4. BACK TO TOP BUTTON
    // ============================================
    
    const backToTop = document.querySelector('.back-to-top');
    
    if (backToTop) {
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                backToTop.style.display = 'block';
                setTimeout(() => backToTop.style.opacity = '1', 10);
            } else {
                backToTop.style.opacity = '0';
                setTimeout(() => backToTop.style.display = 'none', 300);
            }
        });
        
        backToTop.addEventListener('click', (e) => {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }

    // ============================================
    // 5. FLOATING ACTION BUTTONS INITIALIZATION
    // ============================================
    
    createFloatingButtons();
});

// ============================================
// FLOATING CONTACT BUTTONS
// ============================================

function createFloatingButtons() {
    // Check if buttons already exist
    if (document.querySelector('.floating-buttons')) {
        return;
    }

    // Create container
    const container = document.createElement('div');
    container.className = 'floating-buttons';
    
    // WhatsApp Button
    const whatsappBtn = document.createElement('a');
    whatsappBtn.href = 'https://wa.me/2348000000000'; // Replace with actual number
    whatsappBtn.className = 'floating-btn whatsapp-btn';
    whatsappBtn.target = '_blank';
    whatsappBtn.rel = 'noopener noreferrer';
    whatsappBtn.innerHTML = '<i class="fab fa-whatsapp"></i>';
    whatsappBtn.title = 'Chat on WhatsApp';
    
    // Call Button
    const callBtn = document.createElement('a');
    callBtn.href = 'tel:+2348000000000'; // Replace with actual number
    callBtn.className = 'floating-btn call-btn';
    callBtn.innerHTML = '<i class="fas fa-phone-alt"></i>';
    callBtn.title = 'Call Us';
    
    // Append buttons
    container.appendChild(whatsappBtn);
    container.appendChild(callBtn);
    
    // Add to body
    document.body.appendChild(container);
    
    // Animate in after a short delay
    setTimeout(() => {
        container.classList.add('show');
    }, 1000);
}

// ============================================
// UTILITY FUNCTIONS
// ============================================

// Lazy load images for better performance
function initLazyLoading() {
    const images = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
                imageObserver.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
}

// Initialize lazy loading if needed
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLazyLoading);
} else {
    initLazyLoading();
}

console.log('✅ Interactive features loaded successfully!');
