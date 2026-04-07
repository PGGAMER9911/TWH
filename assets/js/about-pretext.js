import { prepare, prepareWithSegments, layoutWithLines } from 'https://esm.sh/@chenglou/pretext@0.0.3';

const root = document.getElementById('hero-pretext-root') || document.getElementById('about-pretext-root');
const canvas = document.getElementById('hero-pretext-canvas') || document.getElementById('about-pretext-canvas');
const fallback = document.getElementById('hero-pretext-fallback') || document.getElementById('about-pretext-fallback');
const debugNoPretext = new URLSearchParams(window.location.search).has('debugNoPretext');

if (!root || !canvas || !fallback) {
    // About pretext mount is not present on this page.
} else {
    const ctx = canvas.getContext('2d', { alpha: true });
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const mobileMedia = window.matchMedia('(max-width: 768px)');
    const coarsePointerMedia = window.matchMedia('(pointer: coarse)');
    const lines = ["We don't capture weddings...", 'We capture forever.'];
    const fontFamily = 'Georgia, Times New Roman, serif';

    let cssWidth = 0;
    let cssHeight = 0;
    let glyphs = [];
    let rafId = 0;
    let visible = true;
    let introStart = performance.now();
    let hasFirstPaint = false;
    let tapResetTimer = 0;

    const pointer = {
        x: -9999,
        y: -9999,
        active: false,
    };

    function showFallback() {
        root.classList.remove('is-ready');
        root.classList.add('is-failed');
    }

    function markReady() {
        root.classList.remove('is-failed');
        root.classList.add('is-ready');
    }

    function getFontSize(width) {
        return Math.max(44, Math.min(108, width * 0.085));
    }

    function isMobileInteractionMode() {
        return mobileMedia.matches || coarsePointerMedia.matches;
    }

    function getFont(size) {
        return `700 ${size}px ${fontFamily}`;
    }

    function splitGraphemes(text) {
        if (typeof Intl !== 'undefined' && Intl.Segmenter) {
            const segmenter = new Intl.Segmenter(undefined, { granularity: 'grapheme' });
            return Array.from(segmenter.segment(text), (entry) => entry.segment);
        }

        return Array.from(text);
    }

    function sizeCanvas() {
        const nextWidth = root.clientWidth;
        const nextHeight = root.clientHeight;
        if (!nextWidth || !nextHeight) {
            return;
        }

        cssWidth = nextWidth;
        cssHeight = nextHeight;

        const dpr = Math.min(window.devicePixelRatio || 1, 1.8);
        canvas.width = Math.floor(cssWidth * dpr);
        canvas.height = Math.floor(cssHeight * dpr);
        canvas.style.width = `${cssWidth}px`;
        canvas.style.height = `${cssHeight}px`;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function buildGlyphs() {
        if (!ctx || !cssWidth || !cssHeight) {
            glyphs = [];
            return;
        }

        const fontSize = getFontSize(cssWidth);
        const lineHeight = Math.round(fontSize * 1.08);
        const font = getFont(fontSize);
        const maxTextWidth = Math.round(cssWidth * 0.88);

        ctx.font = font;
        ctx.textBaseline = 'alphabetic';
        ctx.textAlign = 'left';

        const preparedLines = lines.map((line) => {
            prepare(line, font);
            return prepareWithSegments(line, font);
        });

        const layoutLines = [];
        preparedLines.forEach((prepared) => {
            const result = layoutWithLines(prepared, maxTextWidth, lineHeight);
            const wrapped = Array.isArray(result.lines) ? result.lines : [];
            if (!wrapped.length) {
                layoutLines.push(String(prepared.text || ''));
                return;
            }

            wrapped.forEach((entry) => {
                const lineText = String(entry.text || '');
                if (lineText.trim() !== '') {
                    layoutLines.push(lineText);
                }
            });
        });

        const blockHeight = layoutLines.length * lineHeight;
        const startY = cssHeight * 0.5 - blockHeight * 0.5 + lineHeight * 0.78;

        let glyphIndex = 0;
        const nextGlyphs = [];

        layoutLines.forEach((lineText, lineIndex) => {
            const chars = splitGraphemes(lineText);
            const widths = chars.map((char) => ctx.measureText(char).width);
            const totalWidth = widths.reduce((sum, width) => sum + width, 0);
            let x = cssWidth * 0.5 - totalWidth * 0.5;
            const y = startY + lineIndex * lineHeight;

            chars.forEach((char, charIndex) => {
                const width = widths[charIndex];
                nextGlyphs.push({
                    char,
                    baseX: x,
                    baseY: y,
                    centerX: x + width * 0.5,
                    introDelay: glyphIndex * 0.014,
                    phase: glyphIndex * 0.27,
                    repelX: 0,
                    repelY: 0,
                    targetRepelX: 0,
                    targetRepelY: 0,
                });
                x += width;
                glyphIndex += 1;
            });
        });

        glyphs = nextGlyphs;
    }

    function updateRepel() {
        const mobileMode = isMobileInteractionMode();
        const radius = mobileMode ? 138 : 150;
        const maxPush = 15;

        const activePointer = {
            x: pointer.x,
            y: pointer.y,
            active: pointer.active,
        };

        if (mobileMode && !pointer.active) {
            const t = performance.now() * 0.001;
            activePointer.active = true;
            activePointer.x = cssWidth * 0.5 + Math.sin(t * 0.9) * cssWidth * 0.16;
            activePointer.y = cssHeight * 0.48 + Math.cos(t * 0.7) * cssHeight * 0.12;
        }

        glyphs.forEach((glyph) => {
            if (!activePointer.active || reducedMotion) {
                glyph.targetRepelX = 0;
                glyph.targetRepelY = 0;
            } else {
                const dx = glyph.centerX - activePointer.x;
                const dy = glyph.baseY - activePointer.y;
                const distance = Math.hypot(dx, dy) || 0.0001;
                if (distance < radius) {
                    const force = (1 - distance / radius) * maxPush;
                    glyph.targetRepelX = (dx / distance) * force;
                    glyph.targetRepelY = (dy / distance) * force;
                } else {
                    glyph.targetRepelX = 0;
                    glyph.targetRepelY = 0;
                }
            }

            glyph.repelX += (glyph.targetRepelX - glyph.repelX) * 0.16;
            glyph.repelY += (glyph.targetRepelY - glyph.repelY) * 0.16;
        });
    }

    function draw(now) {
        ctx.clearRect(0, 0, cssWidth, cssHeight);

        const fontSize = getFontSize(cssWidth);
        ctx.font = getFont(fontSize);
        ctx.textBaseline = 'alphabetic';
        ctx.textAlign = 'left';

        glyphs.forEach((glyph) => {
            const elapsed = (now - introStart) / 1000;
            const progress = reducedMotion ? 1 : Math.min(1, Math.max(0, (elapsed - glyph.introDelay) / 0.64));
            const floatY = reducedMotion ? 0 : Math.sin(now * 0.001 + glyph.phase) * 2;
            const y = glyph.baseY + (1 - progress) * 18 + floatY + glyph.repelY;
            const x = glyph.baseX + glyph.repelX;

            ctx.shadowColor = `rgba(223, 238, 234, ${0.22 * progress})`;
            ctx.shadowBlur = 5;
            ctx.fillStyle = `rgba(255, 255, 255, ${progress})`;
            ctx.fillText(glyph.char, x, y);
        });
    }

    function tick(now) {
        try {
            if (!visible) {
                rafId = requestAnimationFrame(tick);
                return;
            }

            updateRepel();
            draw(now);

            if (!hasFirstPaint && glyphs.length > 0) {
                hasFirstPaint = true;
                markReady();
            }

            rafId = requestAnimationFrame(tick);
        } catch (_error) {
            cancelAnimationFrame(rafId);
            showFallback();
        }
    }

    function rebuild() {
        try {
            sizeCanvas();
            buildGlyphs();
        } catch (_error) {
            showFallback();
        }
    }

    function bindPointer() {
        canvas.addEventListener('pointermove', (event) => {
            const rect = canvas.getBoundingClientRect();
            pointer.x = event.clientX - rect.left;
            pointer.y = event.clientY - rect.top;
            pointer.active = true;
        }, { passive: true });

        canvas.addEventListener('pointerdown', (event) => {
            const rect = canvas.getBoundingClientRect();
            pointer.x = event.clientX - rect.left;
            pointer.y = event.clientY - rect.top;
            pointer.active = true;

            if (isMobileInteractionMode()) {
                if (tapResetTimer) {
                    window.clearTimeout(tapResetTimer);
                }

                tapResetTimer = window.setTimeout(() => {
                    pointer.active = false;
                    pointer.x = -9999;
                    pointer.y = -9999;
                }, 950);
            }
        }, { passive: true });

        canvas.addEventListener('pointerleave', () => {
            pointer.active = false;
            pointer.x = -9999;
            pointer.y = -9999;
        }, { passive: true });
    }

    function setupVisibilityObserver() {
        if (typeof IntersectionObserver === 'undefined') {
            visible = true;
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            visible = entries.some((entry) => entry.isIntersecting);
        }, { threshold: 0.05 });

        observer.observe(root);
    }

    function init() {
        if (!ctx) {
            showFallback();
            return;
        }

        showFallback();

        if (reducedMotion || debugNoPretext) {
            return;
        }

        bindPointer();
        setupVisibilityObserver();
        rebuild();

        if (typeof ResizeObserver !== 'undefined') {
            const resizeObserver = new ResizeObserver(() => {
                rebuild();
            });
            resizeObserver.observe(root);
        } else {
            window.addEventListener('resize', rebuild);
        }

        introStart = performance.now();
        if (rafId) {
            cancelAnimationFrame(rafId);
        }
        rafId = requestAnimationFrame(tick);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
}
