<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/data.php';

$data = get_site_data();
$couples = $data['couples'];

$aboutReels = [];
$aboutImages = [];

foreach ($couples as $couple) {
    foreach ($couple['reels'] as $reel) {
        if ($reel !== '') {
            $aboutReels[] = (string) $reel;
        }
    }

    foreach (array_slice($couple['images'], 0, 6) as $image) {
        if ($image !== '') {
            $aboutImages[] = (string) $image;
        }
    }
}

$aboutReels = array_values(array_unique($aboutReels));
$aboutImages = array_values(array_unique($aboutImages));

$initialReel = $aboutReels !== [] ? $aboutReels[array_rand($aboutReels)] : '';
$imageLoopPool = array_slice($aboutImages, 0, 14);
$reelsJson = htmlspecialchars(json_encode($aboutReels, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
$imagesJson = htmlspecialchars(json_encode($imageLoopPool, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

$visualFrames = [];
foreach ($couples as $couple) {
    $frames = array_slice($couple['images'], 0, 3);
    foreach ($frames as $frame) {
        $visualFrames[] = [
            'image' => $frame,
            'title' => $couple['title'],
        ];
    }
}

$visualFrames = array_slice($visualFrames, 0, 9);

render_page_start('About | The Wedding House', 'about');
?>
<section class="about-cinematic-hero relative min-h-[100svh] overflow-hidden">
    <?php if ($initialReel !== ''): ?>
        <div class="about-hero-video-wrap" aria-hidden="true">
            <video id="about-hero-video" class="about-hero-video" src="<?php echo htmlspecialchars($initialReel, ENT_QUOTES, 'UTF-8'); ?>" data-reels="<?php echo $reelsJson; ?>" autoplay muted playsinline preload="metadata"></video>
        </div>
    <?php elseif ($imageLoopPool !== []): ?>
        <div id="about-hero-image-loop" class="about-hero-image-loop" data-images="<?php echo $imagesJson; ?>" aria-hidden="true">
            <?php foreach ($imageLoopPool as $index => $image): ?>
                <img class="about-hero-loop-image <?php echo $index === 0 ? 'is-active' : ''; ?>" src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>" alt="" <?php echo $index === 0 ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="about-hero-overlay absolute inset-0"></div>

    <div class="relative z-10 mx-auto flex min-h-[100svh] w-[min(1180px,92vw)] flex-col items-center justify-center text-center">
        <p class="reveal-item mb-5 text-xs uppercase tracking-[0.3em] text-gold/85" data-anim="fade-up">About The Wedding House</p>
        <div id="hero-pretext-root" class="about-pretext-root w-full">
            <canvas id="hero-pretext-canvas" class="about-pretext-canvas" aria-hidden="true"></canvas>
            <div id="hero-pretext-fallback" class="about-pretext-fallback">
                <p class="font-display text-4xl leading-tight text-white sm:text-5xl md:text-6xl">We don't capture weddings...</p>
                <p class="mt-3 font-display text-4xl leading-tight text-mint sm:text-5xl md:text-6xl">We capture forever.</p>
            </div>
        </div>
        <p class="reveal-item mt-8 max-w-2xl text-sm tracking-[0.16em] text-pearl/80 md:text-base" data-anim="fade-up">Cinematic storytelling with emotional precision, documentary honesty, and timeless craft.</p>
    </div>
</section>

<section class="relative py-20 md:py-24">
    <div class="about-story-block mx-auto w-[min(960px,90vw)] space-y-7 text-center">
        <p class="about-story-line font-display text-4xl text-pearl/92 sm:text-5xl md:text-6xl">Every wedding has chaos.</p>
        <p class="about-story-line font-display text-4xl text-pearl/92 sm:text-5xl md:text-6xl">Every love has silence.</p>
        <p class="about-story-line font-display text-4xl text-pearl/92 sm:text-5xl md:text-6xl">Every story deserves to be felt.</p>
        <p class="about-story-line font-display text-4xl text-pearl/92 sm:text-5xl md:text-6xl">And every frame deserves intention.</p>
    </div>
</section>

<section class="relative pb-20 md:pb-24">
    <div class="mx-auto w-[min(1180px,92vw)]">
        <div class="reveal-item mb-7 flex items-end justify-between gap-3" data-anim="fade-up">
            <div>
                <p class="mb-2 text-xs uppercase tracking-[0.28em] text-gold/85">Visual Grid</p>
                <h2 class="font-display text-4xl text-white md:text-5xl">Real couples. Real moments.</h2>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($visualFrames as $frame): ?>
                <figure class="about-visual-card reveal-item group relative overflow-hidden rounded-2xl border border-white/10 bg-white/5" data-anim="scale-up">
                    <img class="h-[340px] w-full object-cover" src="<?php echo htmlspecialchars($frame['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($frame['title'], ENT_QUOTES, 'UTF-8'); ?> moment" loading="lazy" decoding="async">
                    <figcaption class="about-visual-caption absolute inset-x-0 bottom-0 p-4 text-sm uppercase tracking-[0.18em] text-white/88"><?php echo htmlspecialchars($frame['title'], ENT_QUOTES, 'UTF-8'); ?></figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="about-signature-section relative pb-24 pt-10 md:pb-28 md:pt-14">
    <div class="mx-auto w-[min(980px,90vw)] text-center">
        <p class="reveal-item mb-5 text-xs uppercase tracking-[0.28em] text-gold/80" data-anim="fade-up">Signature</p>
        <h2 class="split-text reveal-item font-display text-5xl leading-tight text-white sm:text-6xl md:text-7xl" data-anim="fade-up">This is not just a wedding.</h2>
        <h3 class="split-text reveal-item mt-3 font-display text-5xl leading-tight text-mint sm:text-6xl md:text-7xl" data-anim="fade-up">This is your story.</h3>
        <a href="info.php#contact-section" class="reveal-item btn-lift mt-9 inline-flex rounded-full bg-gold px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-ink" data-anim="fade-up">Start Your Inquiry</a>
    </div>
</section>

<script type="module" src="assets/js/about-pretext.js"></script>
<script src="assets/js/about-interactions.js"></script>
<?php render_page_end();
