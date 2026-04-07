<?php
require_once __DIR__ . '/data.php';

function render_page_start(string $title, string $activePage, array $preloadImages = []): void
{
    $isAuthenticated = function_exists('is_user_authenticated') && is_user_authenticated();
    $isAdmin = $isAuthenticated && function_exists('is_admin_user') && is_admin_user();
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="A premium cinematic wedding studio blending minimal luxury aesthetics with emotional storytelling.">
    <script>
        window.tailwind = window.tailwind || {};
        window.tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        deep: '#0f2f2f',
                        pine: '#1f4f4f',
                        mint: '#dfeeea',
                        cloud: '#ffffff',
                        mist: '#eef6f3',
                        gold: '#d8b87a',
                        pearl: '#f5eee4',
                        ink: '#121212',
                    },
                    boxShadow: {
                        glow: '0 22px 70px rgba(0, 0, 0, 0.45)',
                    },
                    fontFamily: {
                        display: ['Georgia', 'Times New Roman', 'serif'],
                        sans: ['Manrope', 'Segoe UI', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography,aspect-ratio"></script>
    <?php foreach ($preloadImages as $image): ?>
        <link rel="preload" as="image" href="<?php echo htmlspecialchars((string) $image, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('assets/css/styles.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body data-page="<?php echo htmlspecialchars($activePage, ENT_QUOTES, 'UTF-8'); ?>" class="bg-deep text-cloud antialiased selection:bg-mint/40 selection:text-deep">
    <div id="page-transition" class="pointer-events-none fixed inset-0 z-[110] bg-deep opacity-0"></div>
    <div id="scroll-progress" class="scroll-progress" aria-hidden="true"></div>
    <div class="noise-layer" aria-hidden="true"></div>
    <div class="ambient-orb ambient-orb-a" aria-hidden="true"></div>
    <div class="ambient-orb ambient-orb-b" aria-hidden="true"></div>

    <header id="site-header" class="fixed inset-x-0 top-0 z-[90] border-b border-white/5 bg-pine/35 backdrop-blur-[6px] transition-all duration-500">
        <div class="mx-auto flex w-[min(1180px,92vw)] items-center justify-between py-4">
            <a href="<?php echo htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8'); ?>" aria-label="The Wedding House home" class="group">
                <span class="block font-display text-xl tracking-[0.18em] text-cloud">THE WEDDING HOUSE</span>
                <span class="mt-0.5 block text-[0.58rem] tracking-[0.32em] text-cloud/55 transition-colors duration-300 group-hover:text-cloud/80">WE CAPTURE YOUR PRECIOUS MOMENTS</span>
            </a>

            <nav id="primary-nav" class="nav-shell" aria-label="Primary">
                <ul class="flex flex-col gap-2 rounded-2xl border border-white/10 bg-black/70 p-4 backdrop-blur-[6px] md:flex-row md:items-center md:gap-8 md:border-0 md:bg-transparent md:p-0">
                    <li><a class="nav-link <?php echo $activePage === 'home' ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8'); ?>">Home</a></li>
                    <li><a class="nav-link <?php echo $activePage === 'about' ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('about.php'), ENT_QUOTES, 'UTF-8'); ?>">About</a></li>
                    <li><a class="nav-link <?php echo $activePage === 'films' ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('films.php'), ENT_QUOTES, 'UTF-8'); ?>">Films</a></li>
                    <li><a class="nav-link <?php echo $activePage === 'gallery' ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('gallery.php'), ENT_QUOTES, 'UTF-8'); ?>">Gallery</a></li>
                    <li><a class="nav-link <?php echo $activePage === 'info' ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('info.php'), ENT_QUOTES, 'UTF-8'); ?>">Info</a></li>
                    <?php if ($isAuthenticated): ?>
                        <?php if (!$isAdmin): ?>
                            <li><a class="nav-link <?php echo $activePage === 'dashboard' ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('dashboard.php'), ENT_QUOTES, 'UTF-8'); ?>">Dashboard</a></li>
                        <?php endif; ?>
                        <?php if ($isAdmin): ?>
                            <li><a class="nav-link" href="<?php echo htmlspecialchars(app_url('admin/dashboard.php'), ENT_QUOTES, 'UTF-8'); ?>">Admin Panel</a></li>
                        <?php endif; ?>
                        <li class="md:hidden"><a class="nav-link" href="<?php echo htmlspecialchars(app_url('logout.php'), ENT_QUOTES, 'UTF-8'); ?>">Logout</a></li>
                    <?php else: ?>
                        <li class="md:hidden"><a class="nav-link" href="<?php echo htmlspecialchars(app_url('login.php?redirect=' . rawurlencode(resolve_auth_redirect_target('info.php#contact-section', 'info.php#contact-section'))), ENT_QUOTES, 'UTF-8'); ?>">Login</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <div class="flex items-center gap-3">
                <?php if ($isAuthenticated): ?>
                    <?php if ($isAdmin): ?>
                        <a href="<?php echo htmlspecialchars(app_url('admin/dashboard.php'), ENT_QUOTES, 'UTF-8'); ?>" class="hidden rounded-full border border-gold/60 px-4 py-2 text-sm font-medium text-gold transition-all duration-300 hover:bg-gold hover:text-ink md:inline-flex">Admin Panel</a>
                    <?php endif; ?>
                    <a href="<?php echo htmlspecialchars(app_url('logout.php'), ENT_QUOTES, 'UTF-8'); ?>" class="hidden rounded-full border border-mint/65 px-4 py-2 text-sm font-medium text-mint transition-all duration-300 hover:bg-mint hover:text-deep md:inline-flex">Logout</a>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars(app_url('login.php?redirect=' . rawurlencode(resolve_auth_redirect_target('info.php#contact-section', 'info.php#contact-section'))), ENT_QUOTES, 'UTF-8'); ?>" class="hidden rounded-full border border-mint/65 px-4 py-2 text-sm font-medium text-mint transition-all duration-300 hover:bg-mint hover:text-deep md:inline-flex">Login</a>
                <?php endif; ?>
                <button id="menu-toggle" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-white/25 bg-white/5 text-cloud transition-colors duration-300 hover:bg-white/15 md:hidden" aria-label="Open menu" aria-controls="primary-nav" aria-expanded="false">
                    <span class="sr-only">Open menu</span>
                    <span class="menu-icon"></span>
                </button>
            </div>
        </div>
    </header>

    <main id="site-main" class="relative z-10 pt-24 md:pt-28">
<?php
}

function render_page_end(): void
{
    $footerContacts = [
        [
            'label' => 'Instagram',
            'handle' => 'the_wedding_house_10',
            'href' => 'https://www.instagram.com/the_wedding_house_10?igsh=cDY0cmJpN3IwaHpi',
            'icon' => 'instagram',
        ],
        [
            'label' => 'Phone',
            'handle' => '7041217847 / 9664682204',
            'href' => 'tel:+917041217847',
            'icon' => 'phone',
        ],
        [
            'label' => 'Email',
            'handle' => 'hello@theweddinghouse.in',
            'href' => 'mailto:hello@theweddinghouse.in',
            'icon' => 'mail',
        ],
        [
            'label' => 'YouTube',
            'handle' => '@theweddinghouse10',
            'href' => 'https://youtube.com/@theweddinghouse10?si=Bv95nvnF5YXLuvWs',
            'icon' => 'youtube',
        ],
    ];

    ?>
    </main>

    <footer class="relative z-10 border-t border-white/10 bg-black/30 py-10 backdrop-blur-[4px]">
        <div class="mx-auto w-[min(1180px,92vw)]">
            <div class="footer-contact-shell">
                <p class="text-center text-xs uppercase tracking-[0.24em] text-gold/85">Connect</p>
                <div class="footer-contact-grid mt-5">
                    <?php foreach ($footerContacts as $index => $item): ?>
                        <?php
                        $icon = (string) ($item['icon'] ?? '');
                        $opensNewTab = in_array($icon, ['instagram', 'youtube'], true);
                        ?>
                        <a
                            href="<?php echo htmlspecialchars((string) ($item['href'] ?? '#'), ENT_QUOTES, 'UTF-8'); ?>"
                            class="footer-contact-card"
                            style="--card-delay: <?php echo (int) $index * 90; ?>ms"
                            target="<?php echo $opensNewTab ? '_blank' : '_self'; ?>"
                            rel="<?php echo $opensNewTab ? 'noopener' : ''; ?>"
                        >
                            <span class="footer-contact-icon" aria-hidden="true">
                                <?php if ($icon === 'instagram'): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="3" width="18" height="18" rx="5" ry="5"></rect>
                                        <circle cx="12" cy="12" r="3.5"></circle>
                                        <circle cx="17.5" cy="6.5" r="1"></circle>
                                    </svg>
                                <?php elseif ($icon === 'phone'): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.3 19.3 0 0 1-6-6 19.8 19.8 0 0 1-3-8.7A2 2 0 0 1 4.2 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.6a2 2 0 0 1-.5 2.1L8.1 9.7a16 16 0 0 0 6.2 6.2l1.3-1.3a2 2 0 0 1 2.1-.5c.8.3 1.7.6 2.6.7A2 2 0 0 1 22 16.9z"></path>
                                    </svg>
                                <?php elseif ($icon === 'mail'): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="14" rx="2" ry="2"></rect>
                                        <path d="M3 7l9 6 9-6"></path>
                                    </svg>
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22.5 6.6a2.8 2.8 0 0 0-2-2C18.7 4 12 4 12 4s-6.7 0-8.5.6a2.8 2.8 0 0 0-2 2A29.7 29.7 0 0 0 1 12a29.7 29.7 0 0 0 .5 5.4 2.8 2.8 0 0 0 2 2C5.3 20 12 20 12 20s6.7 0 8.5-.6a2.8 2.8 0 0 0 2-2A29.7 29.7 0 0 0 23 12a29.7 29.7 0 0 0-.5-5.4z"></path>
                                        <path d="M10 9.5v5l5-2.5-5-2.5z"></path>
                                    </svg>
                                <?php endif; ?>
                            </span>
                            <span class="footer-contact-label"><?php echo htmlspecialchars((string) ($item['label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="footer-contact-handle"><?php echo htmlspecialchars((string) ($item['handle'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <p class="mt-6 text-center text-sm text-cloud/70">The Wedding House - cinematic wedding stories for modern romantics.</p>
            <p class="mt-1 text-center text-sm text-cloud/60">Copyright <?php echo date('Y'); ?> The Wedding House. All rights reserved.</p>
        </div>
    </footer>

    <div id="ui-popup-root" class="ui-popup" aria-hidden="true">
        <div class="ui-popup-backdrop" data-popup-close="true"></div>
        <div class="ui-popup-card" role="dialog" aria-modal="true" aria-live="polite" aria-label="Notification">
            <button type="button" class="ui-popup-close" data-popup-close="true" aria-label="Close popup">Close</button>
            <p class="ui-popup-message"></p>
            <label class="ui-popup-input-wrap" hidden>
                <span class="ui-popup-input-label"></span>
                <textarea class="ui-popup-input" rows="4" placeholder=""></textarea>
            </label>
            <div class="ui-popup-actions" hidden>
                <button type="button" class="ui-popup-btn ui-popup-btn-cancel" data-popup-cancel="true">Cancel</button>
                <button type="button" class="ui-popup-btn ui-popup-btn-confirm" data-popup-confirm="true">Confirm</button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js"></script>
    <script src="https://unpkg.com/@studio-freight/lenis@1.0.42/bundled/lenis.min.js"></script>
    <script src="<?php echo htmlspecialchars(app_url('assets/js/ui-popup.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script src="<?php echo htmlspecialchars(app_url('assets/js/main.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
</body>
</html>
<?php
}
