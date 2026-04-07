<?php
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/sidebar.php';

require_admin_access('admin/messages.php', '../dashboard.php');
ensure_platform_extensions_schema();

$adminProfile = get_authenticated_user_profile();
$adminUser = [
    'name' => trim(((string) ($adminProfile['first_name'] ?? '')) . ' ' . ((string) ($adminProfile['last_name'] ?? ''))),
];
if ($adminUser['name'] === '' || $adminUser['name'] === '-') {
    $adminUser['name'] = 'Admin';
}

$csrfToken = generate_csrf_token();
$error = '';
$selectedUserId = (int) ($_GET['user'] ?? 0);

$users = [];
$conversation = [];
$selectedUser = null;
$chatLastId = 0;

try {
    $pdo = get_pdo_connection();

    $usersStmt = $pdo->prepare(
        'SELECT u.id, u.first_name, u.last_name, u.email, u.chat_attachments_allowed, u.created_at, '
        . '(SELECT m.message FROM messages m WHERE m.user_id = u.id ORDER BY m.id DESC LIMIT 1) AS last_message, '
        . '(SELECT m.created_at FROM messages m WHERE m.user_id = u.id ORDER BY m.id DESC LIMIT 1) AS last_message_at, '
        . '(SELECT COUNT(*) FROM messages m WHERE m.user_id = u.id) AS total_messages '
        . 'FROM users u '
        . 'ORDER BY (SELECT MAX(m.id) FROM messages m WHERE m.user_id = u.id) DESC, u.created_at DESC'
    );
    $usersStmt->execute();
    $users = $usersStmt->fetchAll();

    if ($selectedUserId <= 0 && is_array($users) && count($users) > 0) {
        $selectedUserId = (int) ($users[0]['id'] ?? 0);
    }

    if ($selectedUserId > 0) {
        $selectedUserStmt = $pdo->prepare('SELECT id, first_name, last_name, email, chat_attachments_allowed FROM users WHERE id = ? LIMIT 1');
        $selectedUserStmt->execute([$selectedUserId]);
        $selectedUser = $selectedUserStmt->fetch();

        if (is_array($selectedUser)) {
            $conversationStmt = $pdo->prepare('SELECT id, sender_role, message, file_url, file_type, created_at FROM messages WHERE user_id = ? ORDER BY id ASC LIMIT 200');
            $conversationStmt->execute([$selectedUserId]);
            $conversation = $conversationStmt->fetchAll();
            foreach ($conversation as $item) {
                $chatLastId = max($chatLastId, (int) ($item['id'] ?? 0));
            }
        }
    }
} catch (Throwable $_error) {
    $error = 'Unable to load messages right now.';
}

$selectedName = '';
$selectedEmail = '';
$selectedAttachmentState = 'allowed';
if (is_array($selectedUser)) {
    $selectedName = trim(((string) ($selectedUser['first_name'] ?? '')) . ' ' . ((string) ($selectedUser['last_name'] ?? '')));
    if ($selectedName === '') {
        $selectedName = 'User';
    }
    $selectedEmail = (string) ($selectedUser['email'] ?? '');
    $selectedAttachmentState = (int) ($selectedUser['chat_attachments_allowed'] ?? 1) === 1 ? 'allowed' : 'blocked';
}

render_admin_panel_start('Admin Messages | The Wedding House', 'messages', $adminUser);
?>
<section>
    <p class="text-xs uppercase tracking-[0.26em] text-gold/85">Admin Communication</p>
    <h1 class="mt-2 font-display text-4xl text-cloud md:text-5xl">WhatsApp-Style Client Chat</h1>
    <p class="mt-3 max-w-3xl text-sm text-mist/78">Select a user on the left. Conversation updates live every 2-3 seconds without a page reload.</p>
</section>

<?php if ($error !== ''): ?>
    <p class="mt-6 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<section class="mt-6 wa-chat-layout" data-admin-chat-shell>
    <aside class="wa-chat-users-panel">
        <div class="wa-chat-users-header">
            <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Users</p>
            <input type="search" class="admin-select mt-3 w-full" placeholder="Search users..." data-chat-user-search>
        </div>

        <div class="wa-user-list" data-chat-user-list>
            <?php if (!is_array($users) || count($users) === 0): ?>
                <p class="wa-chat-empty">No users found.</p>
            <?php else: ?>
                <?php foreach ($users as $user): ?>
                    <?php
                    $uid = (int) ($user['id'] ?? 0);
                    $name = trim(((string) ($user['first_name'] ?? '')) . ' ' . ((string) ($user['last_name'] ?? '')));
                    if ($name === '') {
                        $name = 'User';
                    }
                    $lastMessage = trim((string) ($user['last_message'] ?? ''));
                    if ($lastMessage === '') {
                        $lastMessage = 'No messages yet';
                    }
                    if (strlen($lastMessage) > 56) {
                        $lastMessage = substr($lastMessage, 0, 56) . '...';
                    }
                    $lastMessageAt = trim((string) ($user['last_message_at'] ?? ''));
                    if ($lastMessageAt === '') {
                        $lastMessageAt = '-';
                    }
                    ?>
                    <button
                        type="button"
                        class="wa-user-item <?php echo $uid === $selectedUserId ? 'is-active' : ''; ?>"
                        data-chat-user-item
                        data-chat-user-id="<?php echo $uid; ?>"
                        data-chat-user-name="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                        data-chat-user-email="<?php echo htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                    >
                        <div class="wa-user-row">
                            <p class="wa-user-name"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="wa-user-time"><?php echo htmlspecialchars($lastMessageAt, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <p class="wa-user-last"><?php echo htmlspecialchars($lastMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                    </button>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>

    <article class="wa-chat-window">
        <?php if (!is_array($selectedUser)): ?>
            <div class="wa-chat-empty-wrap">
                <p class="wa-chat-empty">Select a user conversation to start chatting.</p>
            </div>
        <?php else: ?>
            <header class="wa-chat-header">
                <button type="button" class="wa-chat-back" data-chat-back>Back</button>
                <h2 class="wa-chat-title" data-chat-user-name><?php echo htmlspecialchars($selectedName, ENT_QUOTES, 'UTF-8'); ?></h2>
                <p class="wa-chat-subtitle" data-chat-user-meta>
                    <?php echo htmlspecialchars($selectedEmail, ENT_QUOTES, 'UTF-8'); ?>
                    <span class="wa-dot">•</span>
                    Attachments: <?php echo htmlspecialchars($selectedAttachmentState, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </header>

            <div
                data-chat-root
                data-chat-api-url="<?php echo htmlspecialchars(app_url('chat-api.php'), ENT_QUOTES, 'UTF-8'); ?>"
                data-chat-role="admin"
                data-chat-user-id="<?php echo (int) ($selectedUser['id'] ?? 0); ?>"
                data-chat-last-id="<?php echo $chatLastId; ?>"
                data-chat-poll-ms="2500"
                data-chat-limit="200"
                class="wa-chat-shell"
            >
                <div data-chat-list class="wa-chat-messages">
                    <?php if (!is_array($conversation) || count($conversation) === 0): ?>
                        <p class="wa-chat-empty">No messages yet.</p>
                    <?php else: ?>
                        <?php foreach ($conversation as $message): ?>
                            <?php
                            $sender = strtolower(trim((string) ($message['sender_role'] ?? 'user')));
                            $isAdminMessage = $sender === 'admin';
                            $fileType = trim((string) ($message['file_type'] ?? ''));
                            $fileUrl = trim((string) ($message['file_url'] ?? ''));
                            $fileHref = $fileUrl !== '' ? app_url(ltrim($fileUrl, '/')) : '';
                            ?>
                            <div class="wa-msg-row <?php echo $isAdminMessage ? 'is-me' : 'is-other'; ?>" data-message-id="<?php echo (int) ($message['id'] ?? 0); ?>">
                                <div class="wa-msg-bubble <?php echo $isAdminMessage ? 'wa-bubble-me' : 'wa-bubble-other'; ?>">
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
                    <input type="file" name="attachment" class="admin-select wa-chat-file" accept=".jpg,.jpeg,.png,.webp,.mp4,.pdf,.zip">
                    <button type="submit" class="admin-action-btn wa-chat-send" data-chat-submit>Send</button>
                </form>
                <p class="mt-2 text-xs text-mist/68">Supported: jpg, jpeg, png, webp, mp4, pdf, zip. Max size <?php echo htmlspecialchars(get_platform_max_upload_label(), ENT_QUOTES, 'UTF-8'); ?>.</p>
            </div>
        <?php endif; ?>
    </article>
</section>

<script src="<?php echo htmlspecialchars(app_url('assets/js/chat-realtime.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
<script src="<?php echo htmlspecialchars(app_url('assets/js/admin-chat-switch.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
<?php render_admin_panel_end(); ?>
