<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/data.php';

$data = get_site_data();
$stories = $data['featuredStories'];

$storiesWithReels = array_values(array_filter($stories, static function (array $story): bool {
    return !empty($story['reel']);
}));

$featuredFilms = array_slice($storiesWithReels !== [] ? $storiesWithReels : $stories, 0, 3);
$heroReel = $storiesWithReels[0]['reel'] ?? '';
$heroPoster = $featuredFilms[0]['image'] ?? '';

render_page_start('Films | The Wedding House', 'films');
?>
<section class="films-hero relative min-h-[100svh] overflow-hidden">
    <?php if ($heroReel !== ''): ?>
        <video class="films-hero-video" src="<?php echo htmlspecialchars($heroReel, ENT_QUOTES, 'UTF-8'); ?>" poster="<?php echo htmlspecialchars($heroPoster, ENT_QUOTES, 'UTF-8'); ?>" autoplay muted loop playsinline preload="metadata" aria-hidden="true"></video>
    <?php elseif ($heroPoster !== ''): ?>
        <img class="films-hero-image" src="<?php echo htmlspecialchars($heroPoster, ENT_QUOTES, 'UTF-8'); ?>" alt="Featured wedding film frame" loading="eager" decoding="async" fetchpriority="high">
    <?php endif; ?>
    <div class="films-hero-overlay absolute inset-0"></div>

    <div class="relative z-10 mx-auto flex min-h-[100svh] w-[min(1180px,92vw)] flex-col items-center justify-center text-center">
        <p class="reveal-item mb-4 text-xs uppercase tracking-[0.32em] text-gold/80" data-anim="fade-up">Films</p>
        <h1 class="split-text films-hero-title reveal-item max-w-5xl font-display text-4xl leading-tight text-white sm:text-5xl md:text-7xl" data-anim="fade-up">Not just wedding films. Stories you can feel.</h1>
        <p class="reveal-item mt-5 max-w-2xl text-sm tracking-[0.14em] text-pearl/82 md:text-base" data-anim="fade-up">Emotion-led edits crafted for modern couples who want more than highlights. They want to relive everything.</p>
        <a href="#featured-films" class="reveal-item btn-lift mt-8 inline-flex rounded-full border border-gold/55 px-6 py-3 text-xs uppercase tracking-[0.18em] text-gold hover:bg-gold hover:text-ink" data-anim="fade-up">Explore Films</a>
    </div>
</section>

<section id="featured-films" class="relative py-20 md:py-24">
    <div class="mx-auto w-[min(1180px,92vw)]">
        <div class="reveal-item mb-8" data-anim="fade-up">
            <p class="mb-2 text-xs uppercase tracking-[0.28em] text-gold/85">Featured Films</p>
            <h2 class="split-text font-display text-4xl text-white md:text-5xl">Cinematic wedding stories.</h2>
        </div>

        <?php if ($featuredFilms === []): ?>
            <div class="rounded-2xl border border-white/12 bg-white/5 p-8 text-pearl/80">No films available yet. Add reels to couples in assets/custom to publish cinematic previews.</div>
        <?php else: ?>
            <div class="space-y-8">
                <?php foreach ($featuredFilms as $index => $film): ?>
                    <article class="film-feature-card reveal-item grid gap-6 rounded-3xl border border-white/12 bg-white/5 p-4 md:grid-cols-[1.2fr_0.8fr] md:p-6" data-anim="fade-up">
                        <div class="film-feature-media-wrap relative overflow-hidden rounded-2xl <?php echo $index % 2 === 1 ? 'md:order-2' : ''; ?>">
                            <?php if (!empty($film['reel'])): ?>
                                <video class="film-feature-media" data-hover-preview data-film-src="<?php echo htmlspecialchars($film['reel'], ENT_QUOTES, 'UTF-8'); ?>" poster="<?php echo htmlspecialchars($film['image'], ENT_QUOTES, 'UTF-8'); ?>" muted loop playsinline preload="none"></video>
                            <?php else: ?>
                                <img class="film-feature-media" src="<?php echo htmlspecialchars($film['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($film['title'], ENT_QUOTES, 'UTF-8'); ?> featured frame" loading="lazy" decoding="async">
                            <?php endif; ?>
                            <div class="film-feature-overlay absolute inset-0"></div>
                            <?php if (!empty($film['reel'])): ?>
                                <button type="button" class="film-open-btn absolute bottom-4 left-4" data-film-open data-film-src="<?php echo htmlspecialchars($film['reel'], ENT_QUOTES, 'UTF-8'); ?>" data-film-title="<?php echo htmlspecialchars($film['title'], ENT_QUOTES, 'UTF-8'); ?>">Watch Film</button>
                            <?php endif; ?>
                        </div>

                        <div class="flex flex-col justify-center gap-4 <?php echo $index % 2 === 1 ? 'md:order-1' : ''; ?>">
                            <div class="flex flex-wrap gap-2 text-[0.65rem] uppercase tracking-[0.2em] text-pearl/70">
                                <span class="film-meta-chip"><?php echo htmlspecialchars($film['location'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="film-meta-chip"><?php echo htmlspecialchars($film['duration'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <h3 class="font-display text-4xl text-white md:text-5xl"><?php echo htmlspecialchars($film['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p class="text-pearl/82"><?php echo htmlspecialchars($film['tagline'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php if (!empty($film['reel'])): ?>
                                <button type="button" class="film-open-inline mt-1 w-fit rounded-full border border-gold/55 px-5 py-2 text-xs uppercase tracking-[0.16em] text-gold transition-all duration-300 hover:bg-gold hover:text-ink" data-film-open data-film-src="<?php echo htmlspecialchars($film['reel'], ENT_QUOTES, 'UTF-8'); ?>" data-film-title="<?php echo htmlspecialchars($film['title'], ENT_QUOTES, 'UTF-8'); ?>">Play Fullscreen</button>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="relative pb-20 md:pb-24">
    <div class="mx-auto w-[min(1180px,92vw)]">
        <div class="reveal-item mb-8" data-anim="fade-up">
            <p class="mb-2 text-xs uppercase tracking-[0.28em] text-gold/85">Film Library</p>
            <h2 class="split-text font-display text-4xl text-white md:text-5xl">Explore every wedding film.</h2>
        </div>

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($stories as $film): ?>
                <article class="film-grid-item reveal-item group overflow-hidden rounded-2xl border border-white/10 bg-white/5" data-anim="scale-up">
                    <div class="film-grid-media-wrap relative overflow-hidden">
                        <?php if (!empty($film['reel'])): ?>
                            <video class="film-grid-media" data-hover-preview data-film-src="<?php echo htmlspecialchars($film['reel'], ENT_QUOTES, 'UTF-8'); ?>" poster="<?php echo htmlspecialchars($film['image'], ENT_QUOTES, 'UTF-8'); ?>" muted loop playsinline preload="none"></video>
                        <?php else: ?>
                            <img class="film-grid-media" src="<?php echo htmlspecialchars($film['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($film['title'], ENT_QUOTES, 'UTF-8'); ?> thumbnail" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <div class="film-grid-overlay absolute inset-0"></div>
                    </div>

                    <div class="space-y-3 p-4">
                        <h3 class="font-display text-3xl text-white"><?php echo htmlspecialchars($film['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p class="text-sm text-pearl/80"><?php echo htmlspecialchars($film['tagline'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs uppercase tracking-[0.16em] text-pearl/65"><?php echo htmlspecialchars($film['location'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if (!empty($film['reel'])): ?>
                                <button type="button" class="film-open-inline rounded-full border border-gold/55 px-4 py-1.5 text-[0.65rem] uppercase tracking-[0.16em] text-gold transition-all duration-300 hover:bg-gold hover:text-ink" data-film-open data-film-src="<?php echo htmlspecialchars($film['reel'], ENT_QUOTES, 'UTF-8'); ?>" data-film-title="<?php echo htmlspecialchars($film['title'], ENT_QUOTES, 'UTF-8'); ?>">Open Film</button>
                            <?php else: ?>
                                <span class="text-[0.65rem] uppercase tracking-[0.16em] text-pearl/55">No reel yet</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="films-experience-section relative py-20 md:py-24">
    <div class="mx-auto w-[min(980px,90vw)] text-center">
        <p class="reveal-item mb-3 text-xs uppercase tracking-[0.28em] text-gold/85" data-anim="fade-up">Experience</p>
        <h2 class="split-text reveal-item font-display text-4xl leading-tight text-white sm:text-5xl md:text-6xl" data-anim="fade-up">Every frame is crafted to make you feel what happened, not just see it.</h2>
        <p class="reveal-item mx-auto mt-5 max-w-2xl text-pearl/78" data-anim="fade-up">Our films are paced like memory itself: quiet where it should breathe, intense where it should move, timeless where it should stay.</p>
    </div>
</section>

<section class="relative pb-24 pt-8 md:pb-28 md:pt-10">
    <div class="mx-auto w-[min(980px,90vw)] text-center">
        <p class="reveal-item mb-3 text-xs uppercase tracking-[0.28em] text-gold/85" data-anim="fade-up">Next Step</p>
        <h3 class="split-text reveal-item font-display text-5xl text-white sm:text-6xl md:text-7xl" data-anim="fade-up">Let's create your story.</h3>
        <a href="info.php#contact-section" class="reveal-item btn-lift mt-8 inline-flex rounded-full bg-gold px-7 py-3 text-sm font-semibold uppercase tracking-[0.14em] text-ink" data-anim="fade-up">Book Your Film</a>
    </div>
</section>

<div id="film-modal" class="film-modal" aria-hidden="true">
    <div class="film-modal-backdrop" data-film-close></div>
    <div class="film-modal-panel" role="dialog" aria-modal="true" aria-labelledby="film-modal-title">
        <button type="button" class="film-modal-close" data-film-close aria-label="Close video modal">Close</button>
        <p id="film-modal-title" class="film-modal-title"></p>
        <video id="film-modal-video" class="film-modal-video" controls playsinline preload="metadata"></video>
    </div>
</div>

<?php render_page_end();
