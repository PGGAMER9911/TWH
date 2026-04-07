<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/data.php';

$data = get_site_data();
$couples = $data['couples'];

$heroSlides = [];
$galleryItems = [];
$categoryKeys = ['haldi', 'mehndi', 'wedding', 'reception', 'couple'];

foreach ($couples as $couple) {
    foreach ($couple['images'] as $index => $image) {
        if (count($heroSlides) < 14) {
            $heroSlides[] = (string) $image;
        }

        if (count($galleryItems) >= 54) {
            break 2;
        }

        $categoryIndex = abs((int) crc32($couple['id'] . '-' . $index)) % count($categoryKeys);
        $category = $categoryKeys[$categoryIndex];

        $galleryItems[] = [
            'id' => $couple['id'] . '-' . $index,
            'image' => (string) $image,
            'category' => $category,
            'categoryLabel' => ucfirst($category),
            'title' => (string) $couple['title'],
            'caption' => ucfirst($category) . ' moments - ' . $couple['title'],
        ];
    }
}

$heroSlides = array_values(array_unique($heroSlides));
$heroSlides = array_slice($heroSlides, 0, 10);

$galleryPayload = ['items' => $galleryItems];

$heroPreload = array_slice($heroSlides, 0, 3);

render_page_start('Gallery | The Wedding House', 'gallery', $heroPreload);
?>
<section class="gallery-hero relative min-h-[100svh] overflow-hidden">
    <?php if ($heroSlides !== []): ?>
        <div id="gallery-hero-slider" class="absolute inset-0" aria-hidden="true">
            <?php foreach ($heroSlides as $index => $frame): ?>
                <img class="hero-slide-layer gallery-hero-slide <?php echo $index === 0 ? 'is-active' : ''; ?>" src="<?php echo htmlspecialchars($frame, ENT_QUOTES, 'UTF-8'); ?>" alt="" <?php echo $index === 0 ? 'loading="eager" fetchpriority="high"' : ($index < 3 ? 'loading="eager"' : 'loading="lazy"'); ?> decoding="async">
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="gallery-hero-overlay absolute inset-0"></div>

    <div class="relative z-10 mx-auto flex min-h-[100svh] w-[min(1180px,92vw)] flex-col items-center justify-center text-center">
        <p class="reveal-item mb-4 text-xs uppercase tracking-[0.3em] text-gold/82" data-anim="fade-up">Gallery</p>
        <h1 class="split-text reveal-item max-w-5xl font-display text-4xl text-white sm:text-5xl md:text-7xl" data-anim="fade-up">Every frame tells a story.</h1>
        <p class="reveal-item mt-5 max-w-2xl text-sm tracking-[0.16em] text-pearl/80 md:text-base" data-anim="fade-up">An immersive visual journal across rituals, laughter, quiet glances, and unforgettable energy.</p>
    </div>
</section>

<section class="relative py-14 md:py-16">
    <div class="mx-auto w-[min(1180px,92vw)]">
        <div id="gallery-category-filters" class="reveal-item mb-8 flex flex-wrap gap-2" data-anim="fade-up">
            <button type="button" class="gallery-filter-chip is-active" data-category="all">All</button>
            <button type="button" class="gallery-filter-chip" data-category="haldi">Haldi</button>
            <button type="button" class="gallery-filter-chip" data-category="mehndi">Mehndi</button>
            <button type="button" class="gallery-filter-chip" data-category="wedding">Wedding</button>
            <button type="button" class="gallery-filter-chip" data-category="reception">Reception</button>
            <button type="button" class="gallery-filter-chip" data-category="couple">Couple</button>
        </div>

        <div id="gallery-cinematic-grid" class="gallery-cinematic-masonry columns-1 gap-4 lg:columns-3"></div>
        <script id="gallery-cinematic-data" type="application/json"><?php echo json_encode($galleryPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    </div>
</section>

<section class="gallery-emotion-section relative pb-24 pt-10 md:pb-28 md:pt-14">
    <div class="mx-auto w-[min(980px,90vw)] text-center">
        <p class="reveal-item mb-3 text-xs uppercase tracking-[0.28em] text-gold/82" data-anim="fade-up">Emotion</p>
        <h2 class="split-text reveal-item font-display text-4xl leading-tight text-white sm:text-5xl md:text-6xl" data-anim="fade-up">These aren't just pictures. These are memories you'll feel forever.</h2>
    </div>
</section>

<div id="gallery-lightbox" class="gallery-lightbox" aria-hidden="true">
    <div class="gallery-lightbox-backdrop" data-gallery-close></div>
    <div class="gallery-lightbox-panel" role="dialog" aria-modal="true" aria-labelledby="gallery-lightbox-title">
        <button type="button" class="gallery-lightbox-close" data-gallery-close aria-label="Close lightbox">Close</button>
        <button type="button" class="gallery-lightbox-nav gallery-lightbox-prev" data-gallery-nav="prev" aria-label="Previous image">Prev</button>
        <button type="button" class="gallery-lightbox-nav gallery-lightbox-next" data-gallery-nav="next" aria-label="Next image">Next</button>

        <div class="gallery-lightbox-frame">
            <img id="gallery-lightbox-image" class="gallery-lightbox-image" src="" alt="">
        </div>
        <p id="gallery-lightbox-title" class="gallery-lightbox-title"></p>
    </div>
</div>

<?php render_page_end();
