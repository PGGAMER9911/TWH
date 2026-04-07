<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/data.php';

if (!is_user_authenticated()) {
    redirect_to_login_with_return('user/chat.php');
}

ensure_platform_extensions_schema();

if (is_admin_user()) {
    header('Location: ../admin/messages.php', true, 302);
    exit;
}

$userId = get_authenticated_user_id();
if ($userId <= 0) {
    redirect_to_login_with_return('user/chat.php');
}

$profile = get_authenticated_user_profile();
if (!is_array($profile)) {
    clear_authenticated_user();
    redirect_to_login_with_return('user/chat.php');
}

$clientName = trim(((string) ($profile['first_name'] ?? '')) . ' ' . ((string) ($profile['last_name'] ?? '')));
if ($clientName === '' || $clientName === '-') {
    $clientName = 'Client';
}

$attachmentsAllowed = (int) ($profile['chat_attachments_allowed'] ?? 1) === 1;
$csrfToken = generate_csrf_token();
$chatMessages = [];
$chatLastId = 0;
$error = '';

try {
    $pdo = get_pdo_connection();
    $chatMessagesStmt = $pdo->prepare('SELECT id, sender_role, message, file_url, file_type, created_at FROM messages WHERE user_id = ? ORDER BY id ASC LIMIT 200');
    $chatMessagesStmt->execute([$userId]);
    $chatMessages = $chatMessagesStmt->fetchAll();

    if (is_array($chatMessages)) {
        foreach ($chatMessages as $message) {
            $chatLastId = max($chatLastId, (int) ($message['id'] ?? 0));
        }
    }
} catch (Throwable $_error) {
    $error = 'Unable to load chat right now.';
}

render_page_start('Chat | The Wedding House', 'dashboard');
?>
<section class="relative overflow-hidden py-16 md:py-20">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_14%_20%,rgba(216,184,122,0.2),transparent_42%),radial-gradient(circle_at_82%_25%,rgba(83,140,122,0.24),transparent_48%)]"></div>
    <div class="relative mx-auto w-[min(1240px,94vw)]">
        <p class="mb-3 text-xs uppercase tracking-[0.3em] text-gold/90">Client Chat</p>
        <h1 class="font-display text-4xl text-cloud sm:text-5xl md:text-6xl">Chat with Admin, <?php echo htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p class="mt-4 max-w-2xl text-mist/80">Real-time conversation with WhatsApp-style chat bubbles. Auto-refresh every 2-3 seconds.</p>
    </div>
</section>

<section class="relative pb-24 md:pb-28">
    <div class="mx-auto w-[min(980px,94vw)]">
        <article class="wa-chat-window wa-chat-window-centered">
            <?php if ($error !== ''): ?>
                <p class="mb-4 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <header class="wa-chat-header">
                <h2 class="wa-chat-title">Admin Team</h2>
                <p class="wa-chat-subtitle">Attachment access: <?php echo $attachmentsAllowed ? 'allowed' : 'blocked'; ?></p>
            </header>

            <div
                data-chat-root
                data-chat-api-url="<?php echo htmlspecialchars(app_url('chat-api.php'), ENT_QUOTES, 'UTF-8'); ?>"
                data-chat-role="user"
                data-chat-last-id="<?php echo $chatLastId; ?>"
                data-chat-poll-ms="2500"
                data-chat-limit="200"
                class="wa-chat-shell"
            >
                <div data-chat-list class="wa-chat-messages">
                    <?php if (!is_array($chatMessages) || count($chatMessages) === 0): ?>
                        <p class="wa-chat-empty">No messages yet. Start conversation with admin team.</p>
                    <?php else: ?>
                        <?php foreach ($chatMessages as $message): ?>
                            <?php
                            $sender = strtolower(trim((string) ($message['sender_role'] ?? 'user')));
                            $isUserMessage = $sender === 'user';
                            $fileType = trim((string) ($message['file_type'] ?? ''));
                            $fileUrl = trim((string) ($message['file_url'] ?? ''));
                            $fileHref = $fileUrl !== '' ? app_url(ltrim($fileUrl, '/')) : '';
                            ?>
                            <div class="wa-msg-row <?php echo $isUserMessage ? 'is-me' : 'is-other'; ?>" data-message-id="<?php echo (int) ($message['id'] ?? 0); ?>">
                                <div class="wa-msg-bubble <?php echo $isUserMessage ? 'wa-bubble-me' : 'wa-bubble-other'; ?>">
                                    <?php if (trim((string) ($message['message'] ?? '')) !== ''): ?>
                                        <p class="wa-msg-text"><?php echo nl2br(htmlspecialchars((string) ($message['message'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
                                    <?php endif; ?>

                                    <?php if ($fileHref !== '' && $fileType !== ''): ?>
                                        <div class="mt-2">
                                            <?php if ($fileType === 'image'): ?>
                                                <a href="<?php echo htmlspecialchars($fileHref, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="chat-attachment-link">
                                                    <img src="<?php echo htmlspecialchars($fileHref, ENT_QUOTES, 'UTF-8'); ?>" alt="Attachment" class="chat-attachment-image">
                                                </a>
                                            <?php elseif ($fileType === 'video'): ?>
                                                <video class="chat-attachment-video" controls preload="metadata">
                                                    <source src="<?php echo htmlspecialchars($fileHref, ENT_QUOTES, 'UTF-8'); ?>">
                                                </video>
                                            <?php elseif ($fileType === 'pdf'): ?>
                                                <a href="<?php echo htmlspecialchars($fileHref, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="chat-attachment-link">Open attached PDF</a>
                                            <?php elseif ($fileType === 'zip'): ?>
                                                <a href="<?php echo htmlspecialchars($fileHref, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="chat-attachment-link" data-zip-download="true">Download attached ZIP</a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <p class="wa-msg-time"><?php echo htmlspecialchars((string) ($message['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <form data-chat-form class="wa-chat-input-row">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <textarea name="message" rows="2" class="admin-select wa-chat-input" placeholder="Type a message..."></textarea>
                    <input type="file" name="attachment" class="admin-select wa-chat-file" accept=".jpg,.jpeg,.png,.webp,.mp4,.pdf,.zip" <?php echo $attachmentsAllowed ? '' : 'disabled'; ?>>
                    <button type="submit" class="admin-action-btn wa-chat-send" data-chat-submit>Send</button>
                </form>
                <p class="mt-2 text-xs text-mist/68">Supported: jpg, jpeg, png, webp, mp4, pdf, zip. Max size <?php echo htmlspecialchars(get_platform_max_upload_label(), ENT_QUOTES, 'UTF-8'); ?>.</p>
            </div>
        </article>
    </div>
</section>

<script src="<?php echo htmlspecialchars(app_url('assets/js/chat-realtime.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
<?php render_page_end(); ?>
