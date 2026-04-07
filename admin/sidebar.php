<?php

function render_admin_panel_start(string $title, string $activePage, array $user = []): void
{
    $displayName = trim((string) ($user['name'] ?? 'Admin'));
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></title>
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
                    fontFamily: {
                        display: ['Georgia', 'Times New Roman', 'serif'],
                        sans: ['Manrope', 'Segoe UI', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography,aspect-ratio"></script>
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body class="admin-panel bg-deep text-cloud antialiased">
    <div class="min-h-screen bg-[radial-gradient(circle_at_12%_14%,rgba(90,150,131,0.18),transparent_38%),radial-gradient(circle_at_86%_18%,rgba(216,184,122,0.16),transparent_42%),#071917]">
        <div class="admin-shell mx-auto flex w-[min(1360px,96vw)] gap-4 py-4 md:gap-6 md:py-6">
            <aside class="admin-sidebar w-20 shrink-0 rounded-3xl border border-white/10 bg-black/28 p-3 md:w-72 md:p-6">
                <a href="../index.php" class="block">
                    <p class="font-display text-lg tracking-[0.12em] text-cloud">THE WEDDING HOUSE</p>
                    <p class="mt-1 hidden text-xs uppercase tracking-[0.2em] text-mist/65 md:block">Admin Panel</p>
                </a>

                <button type="button" class="admin-sidebar-toggle mt-4" data-admin-sidebar-toggle aria-expanded="false">Menu</button>

                <div class="mt-6 hidden rounded-2xl border border-gold/25 bg-black/20 p-4 md:block">
                    <p class="text-xs uppercase tracking-[0.18em] text-gold/85">Signed In</p>
                    <p class="mt-2 text-sm text-mint/92"><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

                <nav class="admin-sidebar-nav mt-6 space-y-2">
                    <a href="dashboard.php" class="admin-nav-item <?php echo $activePage === 'dashboard' ? 'is-active' : ''; ?>">Dashboard</a>
                    <a href="users.php" class="admin-nav-item <?php echo $activePage === 'users' ? 'is-active' : ''; ?>">Users</a>
                    <a href="requests.php" class="admin-nav-item <?php echo $activePage === 'requests' ? 'is-active' : ''; ?>">Requests</a>
                    <a href="projects.php" class="admin-nav-item <?php echo $activePage === 'projects' ? 'is-active' : ''; ?>">Projects</a>
                    <a href="messages.php" class="admin-nav-item <?php echo $activePage === 'messages' ? 'is-active' : ''; ?>">Messages</a>
                    <a href="<?php echo htmlspecialchars(app_url('logout.php?redirect=index.php'), ENT_QUOTES, 'UTF-8'); ?>" class="admin-nav-item">Logout</a>
                </nav>
            </aside>

            <main class="admin-content flex-1 rounded-3xl border border-white/10 bg-black/24 p-4 md:p-7">
<?php
}

function render_admin_panel_end(): void
{
    ?>
            </main>
        </div>
    </div>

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

    <script src="../assets/js/ui-popup.js"></script>
    <script src="../assets/js/admin-panel.js"></script>
</body>
</html>
<?php
}
