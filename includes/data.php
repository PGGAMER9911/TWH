<?php
require_once __DIR__ . '/db.php';

const PLATFORM_MAX_UPLOAD_BYTES = 53687091200;
const PLATFORM_MAX_UPLOAD_LABEL = '50GB';

function apply_runtime_upload_limits(): void
{
    @ini_set('upload_max_filesize', '50G');
    @ini_set('post_max_size', '50G');
    @ini_set('max_execution_time', '7200');
    @ini_set('max_input_time', '7200');
    @set_time_limit(7200);
}

function get_platform_max_upload_bytes(): int
{
    return PLATFORM_MAX_UPLOAD_BYTES;
}

function get_platform_max_upload_label(): string
{
    return PLATFORM_MAX_UPLOAD_LABEL;
}

apply_runtime_upload_limits();

function schema_column_exists(PDO $pdo, string $tableName, string $columnName): bool
{
    try {
        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $statement->execute([$tableName, $columnName]);
        return (int) $statement->fetchColumn() > 0;
    } catch (Throwable $_error) {
        return false;
    }
}

function ensure_platform_extensions_schema(): void
{
    static $hasRun = false;
    if ($hasRun) {
        return;
    }

    $hasRun = true;

    try {
        $pdo = get_pdo_connection();

        if (!schema_column_exists($pdo, 'contact_requests', 'status')) {
            $pdo->exec("ALTER TABLE contact_requests ADD COLUMN status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending'");
        }

        if (!schema_column_exists($pdo, 'contact_requests', 'reject_reason')) {
            $pdo->exec('ALTER TABLE contact_requests ADD COLUMN reject_reason TEXT NULL');
        }

        if (!schema_column_exists($pdo, 'contact_requests', 'status_updated_at')) {
            $pdo->exec('ALTER TABLE contact_requests ADD COLUMN status_updated_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP');
        }

        if (!schema_column_exists($pdo, 'users', 'chat_attachments_allowed')) {
            $pdo->exec('ALTER TABLE users ADD COLUMN chat_attachments_allowed TINYINT(1) NOT NULL DEFAULT 1');
        }

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS messages (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                sender_role ENUM('admin','user') NOT NULL,
                message TEXT NOT NULL,
                file_url VARCHAR(255) NULL,
                file_type VARCHAR(40) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_messages_user_id (user_id),
                KEY idx_messages_created_at (created_at),
                CONSTRAINT fk_messages_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB"
        );

        if (!schema_column_exists($pdo, 'messages', 'file_url')) {
            $pdo->exec('ALTER TABLE messages ADD COLUMN file_url VARCHAR(255) NULL');
        }

        if (!schema_column_exists($pdo, 'messages', 'file_type')) {
            $pdo->exec('ALTER TABLE messages ADD COLUMN file_type VARCHAR(40) NULL');
        }
    } catch (Throwable $_error) {
        // Do not fail request lifecycle if schema migration cannot run.
    }
}

function ensure_session_started(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function app_base_path(): string
{
    static $basePath = null;

    if (is_string($basePath)) {
        return $basePath;
    }

    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $projectRoot = realpath(__DIR__ . '/..');

    if ($documentRoot === false || $projectRoot === false) {
        $basePath = '';
        return $basePath;
    }

    $documentRootNormalized = rtrim(str_replace('\\', '/', $documentRoot), '/');
    $projectRootNormalized = rtrim(str_replace('\\', '/', $projectRoot), '/');

    if (!str_starts_with($projectRootNormalized, $documentRootNormalized)) {
        $basePath = '';
        return $basePath;
    }

    $relative = trim(substr($projectRootNormalized, strlen($documentRootNormalized)), '/');
    $basePath = $relative === '' ? '' : '/' . $relative;

    return $basePath;
}

function app_url(string $path = ''): string
{
    $basePath = app_base_path();
    $cleanPath = ltrim($path, '/');

    if ($cleanPath === '') {
        return $basePath === '' ? '/' : $basePath;
    }

    return ($basePath === '' ? '' : $basePath) . '/' . $cleanPath;
}

function app_origin(): string
{
    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return '';
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
    $scheme = $isHttps ? 'https' : 'http';

    return $scheme . '://' . $host;
}

function app_absolute_url(string $path = ''): string
{
    $origin = app_origin();
    $relative = app_url($path);

    if ($origin === '') {
        return $relative;
    }

    return rtrim($origin, '/') . $relative;
}

function generate_csrf_token(): string
{
    ensure_session_started();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(string $token): bool
{
    ensure_session_started();

    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function resolve_auth_redirect_target(?string $target, string $fallback = 'index.php'): string
{
    $target = trim((string) $target);
    if ($target === '') {
        return $fallback;
    }

    if (preg_match('/^\w+:\/\//i', $target) === 1 || str_starts_with($target, '//')) {
        return $fallback;
    }

    $parsed = parse_url($target);
    if ($parsed === false) {
        return $fallback;
    }

    $path = (string) ($parsed['path'] ?? '');
    if ($path === '' || str_contains($path, '..')) {
        return $fallback;
    }

    $trimmedPath = ltrim($path, '/');
    if (preg_match('/^[a-zA-Z0-9_\/-]+\.php$/', $trimmedPath) !== 1) {
        return $fallback;
    }

    $safePath = preg_replace('/[^a-zA-Z0-9_\/.-]/', '', $trimmedPath) ?? '';
    if ($safePath === '') {
        return $fallback;
    }

    $query = '';
    if (isset($parsed['query']) && $parsed['query'] !== '') {
        $query = '?' . preg_replace('/[^a-zA-Z0-9_\-=&]/', '', (string) $parsed['query']);
    }

    $fragment = '';
    if (isset($parsed['fragment']) && $parsed['fragment'] !== '') {
        $safeFragment = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $parsed['fragment']) ?? '';
        if ($safeFragment !== '') {
            $fragment = '#' . $safeFragment;
        }
    }

    return $safePath . $query . $fragment;
}

function is_user_authenticated(): bool
{
    ensure_session_started();
    return isset($_SESSION['auth_user']['id']) && (int) $_SESSION['auth_user']['id'] > 0;
}

function get_authenticated_user_id(): int
{
    ensure_session_started();
    return (int) ($_SESSION['auth_user']['id'] ?? 0);
}

function normalize_user_role(?string $role): string
{
    $role = strtolower(trim((string) $role));
    return $role === 'admin' ? 'admin' : 'user';
}

function map_role_for_storage(string $role): string
{
    return normalize_user_role($role) === 'admin' ? 'admin' : 'client';
}

function map_project_status_for_storage(string $status): string
{
    $status = strtolower(trim($status));
    $map = [
        'pending' => 'planning',
        'approved' => 'review',
        'working' => 'editing',
        'completed' => 'delivered',
    ];

    return $map[$status] ?? 'planning';
}

function map_project_status_for_display(?string $status): string
{
    $status = strtolower(trim((string) $status));
    $map = [
        'planning' => 'pending',
        'pending' => 'pending',
        'review' => 'approved',
        'approved' => 'approved',
        'editing' => 'working',
        'shooting' => 'working',
        'working' => 'working',
        'delivered' => 'completed',
        'completed' => 'completed',
    ];

    return $map[$status] ?? 'pending';
}

function get_authenticated_user_role(): string
{
    ensure_session_started();
    if (isset($_SESSION['auth_user']['role'])) {
        return normalize_user_role((string) $_SESSION['auth_user']['role']);
    }

    $profile = get_authenticated_user_profile();
    if (!is_array($profile)) {
        return 'user';
    }

    return normalize_user_role((string) ($profile['role'] ?? ''));
}

function is_admin_user(): bool
{
    return get_authenticated_user_role() === 'admin';
}

function require_admin_access(string $returnTo = 'admin/dashboard.php', string $nonAdminTarget = '../dashboard.php'): void
{
    if (!is_user_authenticated()) {
        redirect_to_login_with_return($returnTo);
    }

    if (!is_admin_user()) {
        header('Location: ' . $nonAdminTarget, true, 302);
        exit;
    }
}

function set_authenticated_user(array $user): void
{
    ensure_session_started();
    session_regenerate_id(true);

    $userId = (int) ($user['id'] ?? 0);
    if ($userId <= 0) {
        return;
    }

    $_SESSION['auth_user'] = [
        'id' => $userId,
        'name' => trim((string) ($user['name'] ?? 'Client')),
        'email' => trim((string) ($user['email'] ?? '')),
        'role' => map_role_for_storage((string) ($user['role'] ?? 'user')),
        'session_id' => session_id(),
        'logged_in_at' => time(),
    ];
}

function clear_authenticated_user(): void
{
    ensure_session_started();
    unset($_SESSION['auth_user']);
}

function split_full_name(string $name): array
{
    $clean = trim(preg_replace('/\s+/', ' ', $name) ?? '');
    if ($clean === '') {
        return ['first_name' => '', 'last_name' => ''];
    }

    $parts = explode(' ', $clean);
    $firstName = array_shift($parts) ?: '';
    $lastName = trim(implode(' ', $parts));

    if ($lastName === '') {
        $lastName = '-';
    }

    return [
        'first_name' => substr($firstName, 0, 80),
        'last_name' => substr($lastName, 0, 80),
    ];
}

function record_login_attempt(string $email, bool $success): void
{
    try {
        $pdo = get_pdo_connection();
        $statement = $pdo->prepare('INSERT INTO login_attempts (email, ip_address, user_agent, success) VALUES (?, ?, ?, ?)');
        $statement->execute([
            substr(trim($email), 0, 190),
            substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            $success ? 1 : 0,
        ]);
    } catch (Throwable $_error) {
        // Ignore logging failures to avoid blocking authentication.
    }
}

function persist_user_session(int $userId): void
{
    if ($userId <= 0) {
        return;
    }

    try {
        $pdo = get_pdo_connection();
        $statement = $pdo->prepare(
            'INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))'
        );
        $statement->execute([
            $userId,
            session_id(),
            substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $_error) {
        // Ignore persistence failures to avoid blocking authentication.
    }
}

function revoke_current_user_session(): void
{
    ensure_session_started();
    $currentSessionId = session_id();
    if ($currentSessionId === '') {
        return;
    }

    try {
        $pdo = get_pdo_connection();
        $statement = $pdo->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE session_id = ?');
        $statement->execute([$currentSessionId]);
    } catch (Throwable $_error) {
        // Ignore revoke failures to avoid blocking logout.
    }
}

function get_authenticated_user_profile(): ?array
{
    $userId = get_authenticated_user_id();
    if ($userId <= 0) {
        return null;
    }

    try {
        $pdo = get_pdo_connection();
        $statement = $pdo->prepare('SELECT id, first_name, last_name, email, role, is_active, chat_attachments_allowed FROM users WHERE id = ? LIMIT 1');
        $statement->execute([$userId]);
        $row = $statement->fetch();

        if (!is_array($row) || (int) ($row['is_active'] ?? 0) !== 1) {
            return null;
        }

        return $row;
    } catch (Throwable $_error) {
        return null;
    }
}

function redirect_to_login_with_return(string $returnTo = 'info.php#contact-section'): void
{
    $safeReturn = resolve_auth_redirect_target($returnTo, 'info.php#contact-section');
    header('Location: login.php?redirect=' . rawurlencode($safeReturn), true, 302);
    exit;
}

function slugify_value(string $value): string
{
    $slug = strtolower(trim($value));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-');
}

function get_public_path(string $absolutePath): string
{
    $projectRoot = realpath(__DIR__ . '/..');
    $realPath = realpath($absolutePath);

    if ($projectRoot === false || $realPath === false) {
        return '';
    }

    $relativePath = str_replace($projectRoot, '', $realPath);
    return str_replace('\\', '/', ltrim($relativePath, '\\'));
}

function folder_to_title(string $folderName): string
{
    $normalized = str_replace(['_', '-'], ' ', trim($folderName));
    $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
    $normalized = preg_replace('/\s+and\s+/i', ' & ', $normalized) ?? $normalized;

    if (!str_contains($normalized, '&')) {
        $parts = explode(' ', trim($normalized));
        if (count($parts) === 2) {
            $normalized = $parts[0] . ' & ' . $parts[1];
        }
    }

    return ucwords($normalized);
}

function scan_couple_media(): array
{
    $customRoot = __DIR__ . '/../assets/custom';
    if (!is_dir($customRoot)) {
        return [];
    }

    $directories = glob($customRoot . '/*', GLOB_ONLYDIR) ?: [];
    natcasesort($directories);

    $imageExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    $videoExtensions = ['mp4', 'webm', 'mov'];
    $couples = [];

    foreach ($directories as $directory) {
        $folderName = basename($directory);
        $allFiles = glob($directory . '/*') ?: [];

        $images = [];
        $videos = [];

        foreach ($allFiles as $file) {
            if (!is_file($file)) {
                continue;
            }

            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($extension, $imageExtensions, true)) {
                $images[] = get_public_path($file);
                continue;
            }

            if (in_array($extension, $videoExtensions, true)) {
                $videos[] = get_public_path($file);
            }
        }

        natcasesort($images);
        natcasesort($videos);
        $images = array_values($images);
        $videos = array_values($videos);

        if (empty($images) && empty($videos)) {
            continue;
        }

        $title = folder_to_title($folderName);
        $coupleId = slugify_value($folderName);
        $coverImage = $images[0] ?? '';
        $primaryReel = $videos[0] ?? '';

        $galleryItems = [];
        foreach ($images as $index => $imagePath) {
            $variant = '';
            if ($index % 6 === 0) {
                $variant = 'tall';
            } elseif ($index % 5 === 0) {
                $variant = 'wide';
            }

            $galleryItems[] = [
                'caption' => $title . ' - Frame ' . ($index + 1),
                'class' => $variant,
                'image' => $imagePath,
                'coupleId' => $coupleId,
                'coupleTitle' => $title,
            ];
        }

        $couples[] = [
            'id' => $coupleId,
            'title' => $title,
            'tagline' => 'A cinematic wedding story captured with intentional emotion and detail.',
            'location' => 'India',
            'date' => '2026',
            'coverImage' => $coverImage,
            'heroImage' => $coverImage,
            'images' => $images,
            'reels' => $videos,
            'primaryReel' => $primaryReel,
            'galleryItems' => $galleryItems,
            'counts' => [
                'images' => count($images),
                'videos' => count($videos),
            ],
        ];
    }

    return $couples;
}

function build_featured_stories(array $couples): array
{
    $stories = [];

    foreach ($couples as $couple) {
        if ($couple['coverImage'] === '') {
            continue;
        }

        $stories[] = [
            'id' => $couple['id'],
            'title' => $couple['title'],
            'tagline' => $couple['tagline'],
            'location' => $couple['location'],
            'date' => $couple['date'],
            'duration' => $couple['primaryReel'] !== '' ? 'Highlight Reel' : 'Photo Story',
            'image' => $couple['coverImage'],
            'reel' => $couple['primaryReel'],
            'imageCount' => $couple['counts']['images'],
            'videoCount' => $couple['counts']['videos'],
        ];
    }

    return $stories;
}

function build_moments(array $couples): array
{
    $moments = [];

    foreach ($couples as $couple) {
        foreach ($couple['galleryItems'] as $item) {
            $moments[] = $item;
        }
    }

    return $moments;
}

function build_testimonials(array $couples): array
{
    $defaultTestimonials = [
        [
            'quote' => 'The coverage felt effortless and deeply personal. Every frame reflects our energy exactly as it happened.',
            'name' => 'Wedding Couple',
            'place' => 'India',
        ],
        [
            'quote' => 'Elegant visuals, emotional pacing, and clear communication throughout. The final film feels timeless.',
            'name' => 'Wedding Couple',
            'place' => 'India',
        ],
        [
            'quote' => 'From rituals to dance floor chaos, they captured every beat with cinematic clarity.',
            'name' => 'Wedding Couple',
            'place' => 'India',
        ],
    ];

    if (empty($couples)) {
        return $defaultTestimonials;
    }

    $testimonials = [];
    foreach (array_slice($couples, 0, 3) as $couple) {
        $testimonials[] = [
            'quote' => 'Working with The Wedding House was calm and premium. Our story now lives in frames we will revisit forever.',
            'name' => $couple['title'],
            'place' => 'India',
        ];
    }

    return $testimonials;
}

function get_site_data(): array
{
    $couples = scan_couple_media();
    $heroImages = array_values(array_filter(array_map(static function (array $couple): string {
        return $couple['heroImage'];
    }, $couples)));

    $featuredStories = build_featured_stories($couples);
    $moments = build_moments($couples);

    $services = [
        [
            'title' => 'Cinematic Wedding Films',
            'description' => 'Narrative-led wedding films crafted with intentional pacing, cinematic color, and emotional depth.',
        ],
        [
            'title' => 'Editorial Photography',
            'description' => 'Elegant portrait direction blended with documentary observation for timeless wedding frames.',
        ],
        [
            'title' => 'Multi-Day Coverage',
            'description' => 'Haldi, mehendi, sangeet, ceremony, and reception captured as one cohesive cinematic experience.',
        ],
    ];

    return [
        'heroImages' => $heroImages,
        'featuredStories' => $featuredStories,
        'moments' => $moments,
        'testimonials' => build_testimonials($couples),
        'services' => $services,
        'couples' => $couples,
    ];
}

function process_contact_form(): array
{
    $errors = [];
    $successMessage = '';
    $csrfToken = generate_csrf_token();
    $formData = [
        'first_name' => '',
        'last_name' => '',
        'email' => '',
        'phone' => '',
        'event_date' => '',
        'location' => '',
        'guest_count' => '',
        'services' => '',
        'message' => '',
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_user_authenticated()) {
            redirect_to_login_with_return('info.php#contact-section');
        }

        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $errors['csrf'] = 'Invalid form submission. Please try again.';
            return [
                'errors' => $errors,
                'successMessage' => '',
                'formData' => $formData,
                'csrfToken' => $csrfToken,
            ];
        }

        foreach ($formData as $key => $_) {
            $formData[$key] = trim($_POST[$key] ?? '');
        }

        if ($formData['first_name'] === '') {
            $errors['first_name'] = 'First name is required.';
        }

        if ($formData['last_name'] === '') {
            $errors['last_name'] = 'Last name is required.';
        }

        if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'A valid email is required.';
        }

        if ($formData['message'] === '') {
            $errors['message'] = 'Please share a few details about your celebration.';
        }

        if (empty($errors)) {
            $userId = get_authenticated_user_id();
            if ($userId > 0) {
                try {
                    $pdo = get_pdo_connection();
                    $insertContact = $pdo->prepare(
                        'INSERT INTO contact_requests (user_id, first_name, last_name, email, phone, event_date, location, guest_count, services, message) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );

                    $insertContact->execute([
                        $userId,
                        substr($formData['first_name'], 0, 80),
                        substr($formData['last_name'], 0, 80),
                        substr($formData['email'], 0, 190),
                        $formData['phone'] !== '' ? substr($formData['phone'], 0, 30) : null,
                        $formData['event_date'] !== '' ? $formData['event_date'] : null,
                        $formData['location'] !== '' ? substr($formData['location'], 0, 190) : null,
                        $formData['guest_count'] !== '' ? (int) $formData['guest_count'] : null,
                        $formData['services'] !== '' ? $formData['services'] : null,
                        $formData['message'],
                    ]);
                } catch (Throwable $_error) {
                    // Keep form success response even if persistence fails.
                }
            }

            $successMessage = 'Thanks for reaching out. We will connect with you within 24 hours.';
            foreach ($formData as $key => $_) {
                $formData[$key] = '';
            }
        }
    }

    return [
        'errors' => $errors,
        'successMessage' => $successMessage,
        'formData' => $formData,
        'csrfToken' => $csrfToken,
    ];
}
