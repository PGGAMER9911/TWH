<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/data.php';

$data = get_site_data();
$heroImages = $data['heroImages'];
$featuredStories = array_slice($data['featuredStories'], 0, 4);
$moments = array_slice($data['moments'], 0, 10);
$floatingImages = array_slice($data['moments'], 0, 8);
$testimonials = $data['testimonials'];
$heroPreload = array_slice($heroImages, 0, 2);

render_page_start('The Wedding House | Cinematic Wedding Showcase', 'home', $heroPreload);
?>
<section class="hero-stage relative min-h-[100svh] overflow-hidden">
    <div id="hero-slider" class="absolute inset-0">
        <?php foreach ($heroImages as $index => $image): ?>
            <img class="hero-slide-layer <?php echo $index === 0 ? 'is-active' : ''; ?>" src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>" alt="Wedding hero frame <?php echo (int) ($index + 1); ?>" <?php echo $index === 0 ? 'loading="eager" fetchpriority="high"' : ($index < 3 ? 'loading="eager"' : 'loading="lazy"'); ?> decoding="async">
        <?php endforeach; ?>
    </div>
    <div class="hero-dark-overlay absolute inset-0"></div>

    <div class="hero-stage-content relative z-10 mx-auto flex min-h-[100svh] w-[min(1160px,92vw)] flex-col items-center justify-center text-center">
        <p class="hero-topline hero-tagline mb-5 text-xs uppercase tracking-[0.35em] text-mist/85">Premium Cinematic Wedding Studio</p>
        <h1 class="hero-logo hero-title font-display text-4xl tracking-[0.22em] sm:text-5xl md:text-7xl" aria-label="THE WEDDING HOUSE">
            <span class="hero-title-line" style="--hero-line-delay: 0.06s;">THE WEDDING</span>
            <span class="hero-title-line" style="--hero-line-delay: 0.2s;">HOUSE</span>
        </h1>
        <p class="hero-subtitle mt-5 max-w-xl text-sm tracking-[0.18em] text-mist/90 md:text-base">We capture your precious moments</p>
        <div class="reveal-item mt-8 flex flex-wrap justify-center gap-3" data-anim="fade-up">
            <a href="#showcase" class="btn-lift rounded-full bg-mint px-6 py-3 text-sm font-semibold uppercase tracking-[0.14em] text-deep">Explore Showcase</a>
            <a href="info.php" class="btn-lift rounded-full border border-mint/55 px-6 py-3 text-sm font-semibold uppercase tracking-[0.14em] text-cloud transition-all duration-300 hover:bg-mint hover:text-deep">View Info</a>
        </div>
    </div>

    <a href="#showcase" class="scroll-indicator absolute bottom-7 left-1/2 z-10 -translate-x-1/2 text-xs uppercase tracking-[0.3em] text-mist/85">
        Scroll
        <span></span>
    </a>
</section>

<section class="floating-flow relative overflow-hidden py-8 md:py-12">
    <div class="floating-lane" data-speed="52">
        <?php foreach ([$floatingImages, $floatingImages] as $group): ?>
            <?php foreach ($group as $moment): ?>
                <img class="floating-image" src="<?php echo htmlspecialchars($moment['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Floating wedding frame" loading="lazy" decoding="async">
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
    <div class="floating-lane floating-lane-alt mt-4" data-speed="68">
        <?php foreach ([array_reverse($floatingImages), array_reverse($floatingImages)] as $group): ?>
            <?php foreach ($group as $moment): ?>
                <img class="floating-image" src="<?php echo htmlspecialchars($moment['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Floating wedding frame" loading="lazy" decoding="async">
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
</section>

<section id="showcase" class="relative py-20 md:py-28">
    <div class="mx-auto w-[min(1160px,92vw)] space-y-20 md:space-y-24">
        <?php foreach ($featuredStories as $index => $story): ?>
            <article class="cine-section grid items-center gap-8 rounded-3xl border border-white/10 bg-white/[0.035] p-5 md:grid-cols-2 md:p-8" data-direction="<?php echo $index % 2 === 0 ? 'right' : 'left'; ?>">
                <div class="cine-copy md:sticky md:top-28 md:self-start <?php echo $index % 2 === 0 ? 'md:order-1' : 'md:order-2'; ?>">
                    <p class="mb-2 text-xs uppercase tracking-[0.26em] text-mint/85"><?php echo htmlspecialchars($story['location'], ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars($story['date'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <h2 class="split-text font-display text-4xl text-cloud md:text-5xl"><?php echo htmlspecialchars($story['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                    <p class="mt-4 text-mist/82"><?php echo htmlspecialchars($story['tagline'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="mt-6 inline-flex rounded-full border border-mint/40 px-3 py-1 text-[0.65rem] uppercase tracking-[0.22em] text-mint/90"><?php echo htmlspecialchars($story['duration'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <div class="cine-media-wrap group relative overflow-hidden rounded-2xl <?php echo $index % 2 === 0 ? 'md:order-2' : 'md:order-1'; ?>">
                    <img class="cine-media w-full object-cover" src="<?php echo htmlspecialchars($story['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($story['title'], ENT_QUOTES, 'UTF-8'); ?> cinematic frame" loading="lazy" decoding="async">
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="relative py-20 md:py-24">
    <div class="mx-auto w-[min(1160px,92vw)]">
        <div class="reveal-item mb-8 flex items-end justify-between gap-4" data-anim="fade-up">
            <div>
                <p class="mb-2 text-xs uppercase tracking-[0.28em] text-mint/85">Featured Collection</p>
                <h2 class="split-text font-display text-4xl text-cloud md:text-5xl">Curated wedding stories.</h2>
            </div>
            <a href="info.php#services" class="rounded-full border border-mint/45 px-5 py-2 text-sm text-mist transition-all duration-300 hover:border-mint hover:text-mint">Services</a>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ($featuredStories as $story): ?>
                <article class="featured-card group relative overflow-hidden rounded-2xl border border-white/10">
                    <img class="featured-image h-72 w-full object-cover" src="<?php echo htmlspecialchars($story['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($story['title'], ENT_QUOTES, 'UTF-8'); ?> featured card" loading="lazy" decoding="async">
                    <div class="featured-overlay absolute inset-0 bg-gradient-to-t from-deep/95 via-deep/30 to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4">
                        <h3 class="font-display text-3xl text-cloud"><?php echo htmlspecialchars($story['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p class="mt-1 text-sm text-mist/85"><?php echo htmlspecialchars($story['location'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="relative py-20 md:py-24">
    <div class="mx-auto w-[min(1160px,92vw)]">
        <div class="reveal-item mb-8" data-anim="fade-up">
            <p class="mb-2 text-xs uppercase tracking-[0.28em] text-mint/85">Gallery</p>
            <h2 class="split-text font-display text-4xl text-cloud md:text-5xl">Moments in motion and stillness.</h2>
        </div>

        <div class="masonry-grid columns-1 gap-4 sm:columns-2 lg:columns-3">
            <?php foreach ($moments as $moment): ?>
                <figure class="gallery-item mb-4 break-inside-avoid overflow-hidden rounded-2xl border border-white/10 bg-white/[0.03]">
                    <img src="<?php echo htmlspecialchars($moment['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($moment['caption'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async" class="w-full h-auto object-cover">
                    <figcaption class="px-4 pb-4 pt-3 text-sm text-mist/82"><?php echo htmlspecialchars($moment['caption'], ENT_QUOTES, 'UTF-8'); ?></figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="relative py-20 pb-24 md:py-24 md:pb-28">
    <div class="mx-auto w-[min(1160px,92vw)]">
        <div class="testimonial-slider reveal-item overflow-hidden rounded-3xl border border-white/12 bg-white/[0.04] p-3" data-anim="fade-up">
            <div class="testimonial-track flex gap-3" id="testimonial-track">
                <?php foreach ($testimonials as $testimonial): ?>
                    <article class="testimonial-card min-w-full rounded-2xl border border-white/10 bg-pine/40 p-8 md:p-10">
                        <p class="text-xl leading-relaxed text-cloud/92 md:text-2xl">&ldquo;<?php echo htmlspecialchars($testimonial['quote'], ENT_QUOTES, 'UTF-8'); ?>&rdquo;</p>
                        <p class="mt-6 text-xs uppercase tracking-[0.24em] text-mint/90"><?php echo htmlspecialchars($testimonial['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="mt-1 text-sm text-mist/70"><?php echo htmlspecialchars($testimonial['place'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php render_page_end(); ?>
