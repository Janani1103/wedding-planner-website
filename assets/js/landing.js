(function() {
    'use strict';

    // Scroll-triggered animations
    var observerOptions = {
        root: null,
        rootMargin: '0px 0px -80px 0px',
        threshold: 0.1
    };

    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
            }
        });
    }, observerOptions);

    document.querySelectorAll('.about-text, .about-image, .service-card, .contact-content').forEach(function(el) {
        observer.observe(el);
    });

    // Testimonials carousel
    var track = document.querySelector('.testimonials-track');
    var slides = document.querySelectorAll('.testimonial-slide');
    var prevBtn = document.querySelector('.carousel-prev');
    var nextBtn = document.querySelector('.carousel-next');

    if (track && slides.length && prevBtn && nextBtn) {
        var current = 0;
        var total = slides.length;

        function goTo(index) {
            current = (index + total) % total;
            track.style.transform = 'translateX(-' + current * 100 + '%)';
        }

        prevBtn.addEventListener('click', function() {
            goTo(current - 1);
        });
        nextBtn.addEventListener('click', function() {
            goTo(current + 1);
        });
    }
})();
