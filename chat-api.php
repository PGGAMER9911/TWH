<?php
require_once __DIR__ . '/includes/data.php';

header('Content-Type: application/json; charset=UTF-8');

function chat_api_response(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function detect_chat_file_type(string $extension): string
{
    $extension = strtolower(trim($extension));
    $map = [
        'jpg' => 'image',
        'jpeg' => 'image',
        'png' => 'image',
        'webp' => 'image',
        'mp4' => 'video',
        'pdf' => 'pdf',
        'zip' => 'zip',
    ];

    return $map[$extension] ?? '';
}

if (!is_user_authenticated()) {
    chat_api_response(401, ['ok' => false, 'error' => 'Authentication required.']);
}

ensure_platform_extensions_schema();

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = strtolower(trim((string) ($_REQUEST['action'] ?? 'fetch')));
$isAdmin = is_admin_user();
$authUserId = get_authenticated_user_id();

$requestedUserId = (int) ($_REQUEST['user_id'] ?? 0);
$targetUserId = $isAdmin ? $requestedUserId : $authUserId;
if ($targetUserId <= 0) {
    chat_api_response(422, ['ok' => false, 'error' => 'Invalid user context.']);
}

try {
    $pdo = get_pdo_connection();

    $targetUserStmt = $pdo->prepare('SELECT id, chat_attachments_allowed FROM users WHERE id = ? LIMIT 1');
    $targetUserStmt->execute([$targetUserId]);
    $targetUser = $targetUserStmt->fetch();

    if (!is_array($targetUser)) {
        chat_api_response(404, ['ok' => false, 'error' => 'User not found for chat.']);
    }

    if ($action === 'fetch' && $method === 'GET') {
        $sinceId = max(0, (int) ($_GET['since_id'] ?? 0));
        $limit = max(1, min(200, (int) ($_GET['limit'] ?? 80)));

        $messagesStmt = $pdo->prepare(
            'SELECT id, sender_role, message, file_url, file_type, created_at '
            . 'FROM messages WHERE user_id = ? AND id > ? ORDER BY id ASC LIMIT ' . $limit
        );
        $messagesStmt->execute([$targetUserId, $sinceId]);
        $rows = $messagesStmt->fetchAll();

        $messages = [];
        $lastId = $sinceId;
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > $lastId) {
                $lastId = $id;
            }

            $rawFileUrl = trim((string) ($row['file_url'] ?? ''));
            $publicFileUrl = $rawFileUrl !== '' ? app_url(ltrim($rawFileUrl, '/')) : '';

            $messages[] = [
                'id' => $id,
                'sender_role' => (string) ($row['sender_role'] ?? 'user'),
                'message' => (string) ($row['message'] ?? ''),
                'file_url' => $publicFileUrl,
                'file_type' => (string) ($row['file_type'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
            ];
        }

        chat_api_response(200, [
            'ok' => true,
            'messages' => $messages,
            'last_id' => $lastId,
            'attachments_allowed' => (int) ($targetUser['chat_attachments_allowed'] ?? 1) === 1,
        ]);
    }

    if ($action === 'send' && $method === 'POST') {
        if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
            chat_api_response(403, ['ok' => false, 'error' => 'Invalid request token.']);
        }

        $message = trim((string) ($_POST['message'] ?? ''));
        if (strlen($message) > 2000) {
            chat_api_response(422, ['ok' => false, 'error' => 'Message is too long.']);
        }

        $fileUrl = null;
        $fileType = null;
        $maxUploadBytes = get_platform_max_upload_bytes();
        $hasAttachment = isset($_FILES['attachment']) && is_array($_FILES['attachment'])
            && (int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($hasAttachment) {
            if (!$isAdmin && (int) ($targetUser['chat_attachments_allowed'] ?? 1) !== 1) {
                chat_api_response(403, ['ok' => false, 'error' => 'Attachments are currently disabled for your account.']);
            }

            $uploadedFile = $_FILES['attachment'];
            $fileError = (int) ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE);

            if ($fileError !== UPLOAD_ERR_OK) {
                chat_api_response(422, ['ok' => false, 'error' => 'Attachment upload failed.']);
            }

            $originalName = (string) ($uploadedFile['name'] ?? '');
            $tmpPath = (string) ($uploadedFile['tmp_name'] ?? '');
            $fileSize = (int) ($uploadedFile['size'] ?? 0);
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $fileType = detect_chat_file_type($extension);

            if ($fileType === '') {
                chat_api_response(422, ['ok' => false, 'error' => 'Attachment type not supported.']);
            }

            if ($fileSize <= 0 || $tmpPath === '') {
                chat_api_response(422, ['ok' => false, 'error' => 'Attachment is invalid.']);
            }

            if ($fileSize > $maxUploadBytes) {
                chat_api_response(422, ['ok' => false, 'error' => 'Attachment is too large. Max ' . get_platform_max_upload_label() . '.']);
            }

            $uploadDirectory = __DIR__ . '/assets/uploads/chat';
            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
                chat_api_response(500, ['ok' => false, 'error' => 'Unable to prepare upload directory.']);
            }

            $safeBaseName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($originalName, PATHINFO_FILENAME)) ?? 'attachment';
            $safeBaseName = trim($safeBaseName, '-');
            if ($safeBaseName === '') {
                $safeBaseName = 'attachment';
            }

            $fileKey = bin2hex(random_bytes(6));
            $storedFileName = 'chat-' . $targetUserId . '-' . $safeBaseName . '-' . $fileKey . '.' . $extension;
            $targetPath = $uploadDirectory . '/' . $storedFileName;

            if (!move_uploaded_file($tmpPath, $targetPath)) {
                chat_api_response(500, ['ok' => false, 'error' => 'Unable to save attachment.']);
            }

            $fileUrl = 'assets/uploads/chat/' . $storedFileName;
        }

        if ($message === '' && !$hasAttachment) {
            chat_api_response(422, ['ok' => false, 'error' => 'Message or attachment is required.']);
        }

        $senderRole = $isAdmin ? 'admin' : 'user';
        $insertStmt = $pdo->prepare('INSERT INTO messages (user_id, sender_role, message, file_url, file_type) VALUES (?, ?, ?, ?, ?)');
        $insertStmt->execute([
            $targetUserId,
            $senderRole,
            $message,
            $fileUrl,
            $fileType,
        ]);

        $newId = (int) $pdo->lastInsertId();
        $latestStmt = $pdo->prepare('SELECT id, sender_role, message, file_url, file_type, created_at FROM messages WHERE id = ? LIMIT 1');
        $latestStmt->execute([$newId]);
        $newRow = $latestStmt->fetch();

        chat_api_response(200, [
            'ok' => true,
            'message' => [
                'id' => (int) ($newRow['id'] ?? 0),
                'sender_role' => (string) ($newRow['sender_role'] ?? $senderRole),
                'message' => (string) ($newRow['message'] ?? ''),
                'file_url' => trim((string) ($newRow['file_url'] ?? '')) !== '' ? app_url(ltrim((string) ($newRow['file_url'] ?? ''), '/')) : '',
                'file_type' => (string) ($newRow['file_type'] ?? ''),
                'created_at' => (string) ($newRow['created_at'] ?? ''),
            ],
        ]);
    }

    chat_api_response(405, ['ok' => false, 'error' => 'Action or method not supported.']);
} catch (Throwable $_error) {
    chat_api_response(500, ['ok' => false, 'error' => 'Unable to process chat request right now.']);
}
