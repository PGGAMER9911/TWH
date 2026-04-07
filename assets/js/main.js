(function () {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const debugNoGsap = new URLSearchParams(window.location.search).has('debugNoGsap');
    const siteHeader = document.getElementById('site-header');
    const menuToggle = document.getElementById('menu-toggle');
    const navShell = document.getElementById('primary-nav');
    const pageTransition = document.getElementById('page-transition');
    const scrollProgress = document.getElementById('scroll-progress');

    function initScrollProgress() {
        if (!scrollProgress) {
            return;
        }

        const updateProgress = () => {
            const doc = document.documentElement;
            const scrollable = Math.max(1, doc.scrollHeight - window.innerHeight);
            const progress = Math.min(1, Math.max(0, window.scrollY / scrollable));
            scrollProgress.style.transform = `scaleX(${progress})`;
            scrollProgress.classList.toggle('is-visible', progress > 0.01);
        };

        updateProgress();
        window.addEventListener('scroll', updateProgress, { passive: true });
        window.addEventListener('resize', updateProgress);
    }

    function initHeader() {
        if (!siteHeader) {
            return;
        }

        const updateHeaderState = () => {
            siteHeader.classList.toggle('is-scrolled', window.scrollY > 18);
        };

        updateHeaderState();
        window.addEventListener('scroll', updateHeaderState, { passive: true });
    }

    function closeMenu() {
        if (!menuToggle || !navShell) {
            return;
        }

        navShell.classList.remove('is-open');
        menuToggle.classList.remove('is-open');
        menuToggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('nav-open');
    }

    function initMobileMenu() {
        if (!menuToggle || !navShell) {
            return;
        }

        menuToggle.addEventListener('click', () => {
            const isOpen = navShell.classList.contains('is-open');
            navShell.classList.toggle('is-open', !isOpen);
            menuToggle.classList.toggle('is-open', !isOpen);
            menuToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            document.body.classList.toggle('nav-open', !isOpen);
        });

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Node)) {
                return;
            }

            if (!navShell.contains(event.target) && !menuToggle.contains(event.target)) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeMenu();
            }
        });

        navShell.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', closeMenu);
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                closeMenu();
            }
        });
    }

    function initLenis() {
        if (reducedMotion || typeof window.Lenis === 'undefined') {
            return null;
        }

        const lenis = new window.Lenis({
            duration: 1.12,
            smoothWheel: true,
            wheelMultiplier: 0.95,
            touchMultiplier: 1.05,
            lerp: 0.09,
        });

        if (typeof window.gsap !== 'undefined' && typeof window.ScrollTrigger !== 'undefined') {
            lenis.on('scroll', window.ScrollTrigger.update);
            window.gsap.ticker.add((time) => {
                lenis.raf(time * 1000);
            });
            window.gsap.ticker.lagSmoothing(0);
        } else {
            const raf = (time) => {
                lenis.raf(time);
                requestAnimationFrame(raf);
            };
            requestAnimationFrame(raf);
        }

        return lenis;
    }

    function splitText() {
        document.querySelectorAll('.split-text').forEach((element) => {
            if (element.dataset.splitReady === 'true') {
                return;
            }

            const text = element.textContent || '';
            const fragment = document.createDocumentFragment();

            text.split(/(\s+)/).forEach((token) => {
                if (/^\s+$/.test(token)) {
                    fragment.appendChild(document.createTextNode(token));
                    return;
                }

                const word = document.createElement('span');
                word.className = 'split-word';

                for (const char of token) {
                    const span = document.createElement('span');
                    span.className = 'split-char';
                    span.textContent = char;
                    word.appendChild(span);
                }

                fragment.appendChild(word);
            });

            element.textContent = '';
            element.appendChild(fragment);
            element.dataset.splitReady = 'true';
        });
    }

    function startHeroAnimation() {
        const heroStage = document.querySelector('.hero-stage');
        if (!heroStage || heroStage.dataset.heroAnimated === 'true') {
            document.body.classList.add('hero-ready');
            return;
        }

        const heroNodes = Array.from(
            heroStage.querySelectorAll('.hero-tagline, .hero-title, .hero-subtitle')
        );
        const heroTitle = heroStage.querySelector('.hero-title');
        const secondaryNodes = heroNodes.filter((node) => node !== heroTitle);

        if (!heroNodes.length) {
            return;
        }

        heroStage.dataset.heroAnimated = 'true';

        if (reducedMotion || typeof window.gsap === 'undefined') {
            heroNodes.forEach((node) => {
                node.style.opacity = '1';
                node.style.transform = 'none';
                node.style.filter = 'none';
            });
            document.body.classList.add('hero-ready');
            return;
        }

        window.gsap.set(heroNodes, { opacity: 0, y: 20, filter: 'blur(8px)' });

        const timeline = window.gsap.timeline({ defaults: { ease: 'power3.out' } });

        if (secondaryNodes.length > 0) {
            timeline.to(secondaryNodes, {
                opacity: 1,
                y: 0,
                filter: 'blur(0px)',
                duration: 0.9,
                stagger: 0.12,
            }, 0);
        }

        if (heroTitle instanceof HTMLElement) {
            timeline.to(heroTitle, {
                opacity: 1,
                y: 0,
                filter: 'blur(0px)',
                duration: 1.08,
                ease: 'power4.out',
            }, 0.08);
        }

        timeline.add(() => {
            document.body.classList.add('hero-ready');
        });
    }

    function initHeroSlider() {
        const slides = Array.from(document.querySelectorAll('.hero-slide-layer'));
        if (!slides.length) {
            return;
        }

        let active = slides.findIndex((slide) => slide.classList.contains('is-active'));
        if (active < 0) {
            active = 0;
            slides[0].classList.add('is-active');
        }

        if (slides.length < 2 || reducedMotion) {
            return;
        }

        const waitForImage = (slide) => new Promise((resolve) => {
            if (!(slide instanceof HTMLImageElement)) {
                resolve();
                return;
            }

            if (slide.complete && slide.naturalWidth > 0) {
                if (typeof slide.decode === 'function') {
                    slide.decode().catch(() => undefined).finally(resolve);
                } else {
                    resolve();
                }
                return;
            }

            const done = () => resolve();
            slide.addEventListener('load', done, { once: true });
            slide.addEventListener('error', done, { once: true });
        });

        let isTransitioning = false;

        const goTo = async (index) => {
            if (isTransitioning) {
                return;
            }

            const current = slides[active];
            const next = slides[index];
            if (!current || !next || current === next) {
                return;
            }

            isTransitioning = true;
            await waitForImage(next);

            if (typeof window.gsap !== 'undefined') {
                window.gsap.killTweensOf([current, next]);
                window.gsap.set(next, { opacity: 0, filter: 'blur(5px)', scale: 1 });

                window.gsap.timeline({
                    defaults: { ease: 'power2.inOut', overwrite: true },
                    onComplete: () => {
                        current.classList.remove('is-active');
                        next.classList.add('is-active');
                        active = index;
                        isTransitioning = false;
                    },
                })
                    .to(current, {
                        opacity: 0,
                        filter: 'blur(5px)',
                        scale: 1,
                        duration: 1.6,
                    }, 0)
                    .to(next, {
                        opacity: 1,
                        filter: 'blur(0px)',
                        scale: 1.08,
                        duration: 2,
                    }, 0);
                return;
            }

            current.classList.remove('is-active');
            next.classList.add('is-active');
            active = index;
            isTransitioning = false;
        };

        Promise.all(slides.map(waitForImage)).finally(() => {
            window.setInterval(() => {
                goTo((active + 1) % slides.length);
            }, 6200);
        });
    }

    function initSmoothAnchorScroll(lenis) {
        const anchorLinks = Array.from(document.querySelectorAll('a[href^="#"]')).filter((link) => {
            const href = link.getAttribute('href') || '';
            return href.length > 1;
        });

        anchorLinks.forEach((link) => {
            link.addEventListener('click', (event) => {
                const href = link.getAttribute('href') || '';
                const target = document.querySelector(href);
                if (!target) {
                    return;
                }

                event.preventDefault();

                if (lenis && typeof lenis.scrollTo === 'function') {
                    lenis.scrollTo(target, {
                        duration: 1.2,
                        easing: (t) => 1 - Math.pow(1 - t, 3),
                    });
                    return;
                }

                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    }

    function initAboutHeroMedia() {
        const shuffleArray = (source) => {
            const next = [...source];
            for (let i = next.length - 1; i > 0; i -= 1) {
                const j = Math.floor(Math.random() * (i + 1));
                [next[i], next[j]] = [next[j], next[i]];
            }
            return next;
        };

        const aboutVideo = document.getElementById('about-hero-video');
        if (aboutVideo) {
            let reels = [];
            try {
                const parsed = JSON.parse(aboutVideo.dataset.reels || '[]');
                reels = Array.isArray(parsed) ? parsed.filter(Boolean) : [];
            } catch (_error) {
                reels = [];
            }

            if (reels.length) {
                let currentSrc = aboutVideo.getAttribute('src') || reels[0];
                let queue = [];

                const refillQueue = () => {
                    const withoutCurrent = reels.filter((reel) => reel !== currentSrc);
                    queue = shuffleArray(withoutCurrent.length ? withoutCurrent : reels);
                };

                if (reels.length > 1 && !reducedMotion) {
                    aboutVideo.removeAttribute('loop');
                    refillQueue();

                    aboutVideo.addEventListener('ended', () => {
                        if (!queue.length) {
                            refillQueue();
                        }

                        const nextSrc = queue.shift();
                        if (!nextSrc) {
                            return;
                        }

                        currentSrc = nextSrc;
                        aboutVideo.src = nextSrc;
                        aboutVideo.load();
                        const playPromise = aboutVideo.play();
                        if (playPromise && typeof playPromise.catch === 'function') {
                            playPromise.catch(() => undefined);
                        }
                    });
                } else {
                    aboutVideo.setAttribute('loop', '');
                }

                const playPromise = aboutVideo.play();
                if (playPromise && typeof playPromise.catch === 'function') {
                    playPromise.catch(() => undefined);
                }
            }

            return;
        }

        const imageLoop = document.getElementById('about-hero-image-loop');
        if (!imageLoop || reducedMotion) {
            return;
        }

        const imageNodes = Array.from(imageLoop.querySelectorAll('.about-hero-loop-image'));
        if (imageNodes.length < 2) {
            return;
        }

        const preload = imageNodes.map((image) => {
            if (image.complete && image.naturalWidth > 0) {
                if (typeof image.decode === 'function') {
                    return image.decode().catch(() => undefined);
                }
                return Promise.resolve();
            }

            return new Promise((resolve) => {
                const done = () => resolve();
                image.addEventListener('load', done, { once: true });
                image.addEventListener('error', done, { once: true });
            });
        });

        let activeIndex = imageNodes.findIndex((image) => image.classList.contains('is-active'));
        if (activeIndex < 0) {
            activeIndex = 0;
            imageNodes[0].classList.add('is-active');
        }

        let queue = [];
        const refill = () => {
            const pool = imageNodes.map((_, index) => index).filter((index) => index !== activeIndex);
            queue = shuffleArray(pool.length ? pool : imageNodes.map((_, index) => index));
        };

        Promise.all(preload).finally(() => {
            refill();
            window.setInterval(() => {
                if (!queue.length) {
                    refill();
                }

                const nextIndex = queue.shift();
                if (typeof nextIndex !== 'number' || nextIndex === activeIndex) {
                    return;
                }

                imageNodes[activeIndex].classList.remove('is-active');
                imageNodes[nextIndex].classList.add('is-active');
                activeIndex = nextIndex;
            }, 5200);
        });
    }

    function initFloatingLanes() {
        if (reducedMotion || typeof window.gsap === 'undefined') {
            return;
        }

        document.querySelectorAll('.floating-lane').forEach((lane) => {
            const speed = Number(lane.getAttribute('data-speed')) || 58;
            const distance = lane.scrollWidth / 2;
            if (distance <= 0) {
                return;
            }

            window.gsap.fromTo(
                lane,
                { x: 0 },
                {
                    x: -distance,
                    duration: speed,
                    ease: 'none',
                    repeat: -1,
                    overwrite: 'auto',
                }
            );
        });
    }

    function initPageTransition() {
        if (!pageTransition) {
            return;
        }

        const links = Array.from(document.querySelectorAll('a[href]')).filter((link) => {
            const href = link.getAttribute('href') || '';
            return href !== '' && !href.startsWith('#') && link.target !== '_blank';
        });

        links.forEach((link) => {
            link.addEventListener('click', (event) => {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }

                const href = link.getAttribute('href');
                if (!href) {
                    return;
                }

                const destination = new URL(href, window.location.href);
                const current = new URL(window.location.href);
                const isSameDocument = destination.pathname === current.pathname && destination.search === current.search;

                if (isSameDocument) {
                    return;
                }

                event.preventDefault();
                pageTransition.classList.add('is-active');
                window.setTimeout(() => {
                    window.location.href = destination.href;
                }, 360);
            });
        });

        window.addEventListener('pageshow', () => {
            pageTransition.classList.remove('is-active');
        });
    }

    function initTestimonialSlider() {
        if (reducedMotion) {
            return;
        }

        const tracks = document.querySelectorAll('.testimonial-track');
        tracks.forEach((track) => {
            const cards = Array.from(track.querySelectorAll('.testimonial-card'));
            if (cards.length < 2) {
                return;
            }

            let active = 0;
            window.setInterval(() => {
                active = (active + 1) % cards.length;
                if (typeof window.gsap !== 'undefined') {
                    window.gsap.to(track, {
                        xPercent: -(active * 100),
                        duration: 1,
                        ease: 'power3.inOut',
                        overwrite: true,
                    });
                } else {
                    track.style.transform = `translateX(-${active * 100}%)`;
                }
            }, 4600);
        });
    }

    function applyRevealAnimation(scope) {
        const items = Array.from(scope.querySelectorAll('.reveal-item')).filter((item) => (
            item.dataset.revealReady !== 'true' &&
            !item.matches('.hero-tagline, .hero-title, .hero-subtitle')
        ));
        if (!items.length) {
            return;
        }

        if (reducedMotion || typeof window.gsap === 'undefined') {
            items.forEach((item) => {
                item.style.opacity = '1';
                item.style.transform = 'none';
                item.dataset.revealReady = 'true';
            });
            return;
        }

        items.forEach((item) => {
            item.dataset.revealReady = 'true';
            const anim = item.dataset.anim || 'fade-up';
            const fromState = anim === 'scale-up'
                ? { opacity: 0, y: 22, scale: 0.96 }
                : { opacity: 0, y: 28, scale: 1 };

            const toState = {
                opacity: 1,
                y: 0,
                scale: 1,
                duration: 0.9,
                ease: 'power3.out',
            };

            if (typeof window.ScrollTrigger !== 'undefined') {
                toState.scrollTrigger = {
                    trigger: item,
                    start: 'top 86%',
                    once: true,
                };
            }

            window.gsap.fromTo(item, fromState, toState);
        });
    }

    function animateSplitChars() {
        if (reducedMotion || typeof window.gsap === 'undefined') {
            document.querySelectorAll('.split-char').forEach((char) => {
                char.style.opacity = '1';
                char.style.transform = 'none';
            });
            return;
        }

        document.querySelectorAll('.split-text').forEach((element) => {
            if (element.dataset.splitAnimated === 'true') {
                return;
            }

            if (element.classList.contains('hero-title')) {
                return;
            }

            const chars = element.querySelectorAll('.split-char');
            if (!chars.length) {
                return;
            }

            element.dataset.splitAnimated = 'true';

            const toState = {
                yPercent: 0,
                opacity: 1,
                duration: 0.92,
                ease: 'power3.out',
                stagger: 0.01,
            };

            if (typeof window.ScrollTrigger !== 'undefined') {
                toState.scrollTrigger = {
                    trigger: element,
                    start: 'top 88%',
                    once: true,
                };
            }

            window.gsap.fromTo(
                chars,
                { yPercent: 110, opacity: 0 },
                toState
            );
        });
    }

    function initGSAP() {
        if (debugNoGsap) {
            document.querySelectorAll('.reveal-item').forEach((item) => {
                item.style.opacity = '1';
                item.style.transform = 'none';
            });

            document.querySelectorAll('.about-story-line').forEach((line) => {
                line.classList.remove('is-pending');
                line.style.opacity = '1';
                line.style.transform = 'none';
                line.style.filter = 'blur(0px)';
            });
            return;
        }

        if (typeof window.gsap !== 'undefined' && typeof window.ScrollTrigger !== 'undefined') {
            window.gsap.registerPlugin(window.ScrollTrigger);
        }

        applyRevealAnimation(document);
        animateSplitChars();

        if (reducedMotion || typeof window.gsap === 'undefined') {
            return;
        }

        document.querySelectorAll('.cine-section').forEach((section) => {
            const direction = section.dataset.direction === 'left' ? -120 : 120;
            const media = section.querySelector('.cine-media-wrap');
            const copy = section.querySelector('.cine-copy');

            if (media) {
                const mediaConfig = {
                    x: 0,
                    opacity: 1,
                    duration: 1.18,
                    ease: 'power3.out',
                };

                if (typeof window.ScrollTrigger !== 'undefined') {
                    mediaConfig.scrollTrigger = {
                        trigger: section,
                        start: 'top 78%',
                        once: true,
                    };
                }

                window.gsap.fromTo(media, { x: direction, opacity: 0 }, mediaConfig);
            }

            if (copy) {
                const copyConfig = {
                    y: 0,
                    opacity: 1,
                    duration: 1,
                    ease: 'power3.out',
                    delay: 0.08,
                };

                if (typeof window.ScrollTrigger !== 'undefined') {
                    copyConfig.scrollTrigger = {
                        trigger: section,
                        start: 'top 80%',
                        once: true,
                    };
                }

                window.gsap.fromTo(copy, { y: 30, opacity: 0 }, copyConfig);
            }
        });

        const aboutLines = document.querySelectorAll('.about-story-line');
        if (aboutLines.length && typeof window.ScrollTrigger !== 'undefined') {
            if (!reducedMotion) {
                aboutLines.forEach((line) => line.classList.add('is-pending'));
            }

            window.gsap.fromTo(
                aboutLines,
                { opacity: 0, y: 38, filter: 'blur(8px)' },
                {
                    opacity: 1,
                    y: 0,
                    filter: 'blur(0px)',
                    duration: 1,
                    ease: 'power3.out',
                    stagger: 0.2,
                    clearProps: 'opacity,transform,filter,willChange',
                    onComplete: () => {
                        aboutLines.forEach((line) => line.classList.remove('is-pending'));
                    },
                    scrollTrigger: {
                        trigger: aboutLines[0].closest('.about-story-block') || aboutLines[0],
                        start: 'top 75%',
                        once: true,
                    },
                }
            );
        }
    }

    function initDynamicGallery() {
        const dataScript = document.getElementById('gallery-cinematic-data');
        const filters = document.getElementById('gallery-category-filters');
        const grid = document.getElementById('gallery-cinematic-grid');
        const lightbox = document.getElementById('gallery-lightbox');
        const lightboxImage = document.getElementById('gallery-lightbox-image');
        const lightboxTitle = document.getElementById('gallery-lightbox-title');
        if (!dataScript || !filters || !grid || !lightbox || !(lightboxImage instanceof HTMLImageElement) || !lightboxTitle) {
            return;
        }

        const escapeHtml = (value) => String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');

        let parsed;
        try {
            parsed = JSON.parse(dataScript.textContent || '{}');
        } catch (_error) {
            return;
        }

        const allItems = Array.isArray(parsed.items) ? parsed.items : [];
        if (!allItems.length) {
            return;
        }

        let activeCategory = 'all';
        let visibleItems = allItems;
        let activeLightboxIndex = 0;

        const renderItems = () => {
            visibleItems = allItems.filter((item) => activeCategory === 'all' || item.category === activeCategory);

            if (!visibleItems.length) {
                grid.innerHTML = '<p class="rounded-2xl border border-white/10 bg-white/5 p-6 text-pearl/80">No moments available in this category.</p>';
                return;
            }

            grid.innerHTML = visibleItems.map((item, index) => (
                `<article class="gallery-cinematic-item reveal-item" data-anim="scale-up">` +
                    `<button type="button" class="gallery-cinematic-trigger" data-gallery-open="${index}">` +
                        `<div class="gallery-cinematic-media-wrap">` +
                            `<img class="gallery-cinematic-media" src="${escapeHtml(item.image)}" alt="${escapeHtml(item.caption)}" loading="lazy" decoding="async">` +
                            `<div class="gallery-cinematic-overlay"></div>` +
                        '</div>' +
                        '<div class="gallery-cinematic-caption">' +
                            `<p>${escapeHtml(item.categoryLabel || item.category || 'Moment')}</p>` +
                            `<h3>${escapeHtml(item.title || 'Wedding Story')}</h3>` +
                        '</div>' +
                    '</button>' +
                '</article>'
            )).join('');

            applyRevealAnimation(grid);
            if (typeof window.ScrollTrigger !== 'undefined') {
                window.ScrollTrigger.refresh();
            }

            grid.querySelectorAll('[data-gallery-open]').forEach((button) => {
                button.addEventListener('click', () => {
                    const index = Number(button.getAttribute('data-gallery-open') || '0');
                    openLightbox(index);
                });
            });
        };

        const showLightboxItem = (index) => {
            if (!visibleItems.length) {
                return;
            }

            const normalizedIndex = (index + visibleItems.length) % visibleItems.length;
            const item = visibleItems[normalizedIndex];
            activeLightboxIndex = normalizedIndex;

            lightboxImage.classList.remove('is-visible');
            lightboxImage.src = item.image;
            lightboxImage.alt = item.caption || item.title || 'Gallery moment';
            lightboxTitle.textContent = `${item.categoryLabel || item.category || 'Moment'} - ${item.title || 'Wedding Story'}`;

            const onDone = () => {
                lightboxImage.classList.add('is-visible');
            };

            if (lightboxImage.complete && lightboxImage.naturalWidth > 0) {
                onDone();
            } else {
                lightboxImage.addEventListener('load', onDone, { once: true });
                lightboxImage.addEventListener('error', onDone, { once: true });
            }
        };

        const closeLightbox = () => {
            lightbox.classList.remove('is-open');
            lightbox.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('gallery-lightbox-open');
        };

        const openLightbox = (index) => {
            if (!visibleItems.length) {
                return;
            }

            showLightboxItem(index);
            lightbox.classList.add('is-open');
            lightbox.setAttribute('aria-hidden', 'false');
            document.body.classList.add('gallery-lightbox-open');
        };

        filters.querySelectorAll('.gallery-filter-chip').forEach((button) => {
            button.addEventListener('click', () => {
                activeCategory = button.getAttribute('data-category') || 'all';
                filters.querySelectorAll('.gallery-filter-chip').forEach((chip) => {
                    chip.classList.toggle('is-active', chip === button);
                });
                renderItems();
            });
        });

        lightbox.querySelectorAll('[data-gallery-close]').forEach((button) => {
            button.addEventListener('click', closeLightbox);
        });

        lightbox.querySelectorAll('[data-gallery-nav]').forEach((button) => {
            button.addEventListener('click', () => {
                const direction = button.getAttribute('data-gallery-nav') === 'prev' ? -1 : 1;
                showLightboxItem(activeLightboxIndex + direction);
            });
        });

        document.addEventListener('keydown', (event) => {
            if (!lightbox.classList.contains('is-open')) {
                return;
            }

            if (event.key === 'Escape') {
                closeLightbox();
                return;
            }

            if (event.key === 'ArrowLeft') {
                showLightboxItem(activeLightboxIndex - 1);
            }

            if (event.key === 'ArrowRight') {
                showLightboxItem(activeLightboxIndex + 1);
            }
        });

        renderItems();
    }

    function initFilmHoverPreviews() {
        const supportsHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
        const previews = Array.from(document.querySelectorAll('[data-hover-preview]')).filter((node) => node instanceof HTMLVideoElement);
        if (!supportsHover || reducedMotion || !previews.length) {
            return;
        }

        previews.forEach((video) => {
            const startPreview = () => {
                const playPromise = video.play();
                if (playPromise && typeof playPromise.catch === 'function') {
                    playPromise.catch(() => undefined);
                }
            };

            const stopPreview = () => {
                video.pause();
                if (video.currentTime > 0.18) {
                    video.currentTime = 0;
                }
            };

            video.addEventListener('pointerenter', startPreview);
            video.addEventListener('pointerleave', stopPreview);
            video.addEventListener('focusin', startPreview);
            video.addEventListener('focusout', stopPreview);
        });
    }

    function initFilmModal() {
        const modal = document.getElementById('film-modal');
        const modalVideo = document.getElementById('film-modal-video');
        const modalTitle = document.getElementById('film-modal-title');
        if (!modal || !(modalVideo instanceof HTMLVideoElement) || !modalTitle) {
            return;
        }

        const openButtons = Array.from(document.querySelectorAll('[data-film-open]'));
        const closeTargets = Array.from(modal.querySelectorAll('[data-film-close]'));

        const closeModal = () => {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('film-modal-open');

            modalVideo.pause();
            modalVideo.removeAttribute('src');
            modalVideo.load();
            modalTitle.textContent = '';
        };

        const openModal = (src, title) => {
            if (!src) {
                return;
            }

            modalTitle.textContent = title || 'Wedding Film';
            modalVideo.src = src;
            modalVideo.load();

            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('film-modal-open');

            const playPromise = modalVideo.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(() => undefined);
            }
        };

        openButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const src = button.getAttribute('data-film-src') || '';
                const title = button.getAttribute('data-film-title') || 'Wedding Film';
                openModal(src, title);
            });
        });

        closeTargets.forEach((target) => {
            target.addEventListener('click', closeModal);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal();
            }
        });
    }

    function init() {
        startHeroAnimation();
        initScrollProgress();
        initHeader();
        initMobileMenu();
        const lenis = initLenis();
        splitText();
        initHeroSlider();
        initAboutHeroMedia();
        initSmoothAnchorScroll(lenis);
        initFloatingLanes();
        initPageTransition();
        initTestimonialSlider();
        initFilmHoverPreviews();
        initFilmModal();
        initGSAP();
        initDynamicGallery();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
