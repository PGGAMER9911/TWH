<?php
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/sidebar.php';

require_admin_access('admin/project-view.php', '../dashboard.php');
ensure_platform_extensions_schema();

$adminProfile = get_authenticated_user_profile();
$adminUser = [
    'name' => trim(((string) ($adminProfile['first_name'] ?? '')) . ' ' . ((string) ($adminProfile['last_name'] ?? ''))),
];
if ($adminUser['name'] === '' || $adminUser['name'] === '-') {
    $adminUser['name'] = 'Admin';
}

$projectId = (int) ($_GET['id'] ?? $_POST['project_id'] ?? 0);
if ($projectId <= 0) {
    header('Location: projects.php?msg=' . rawurlencode('Invalid project ID.'), true, 302);
    exit;
}

$csrfToken = generate_csrf_token();
$flash = trim((string) ($_GET['msg'] ?? ''));
$error = '';
$allowedStatuses = ['planning', 'shooting', 'editing', 'review', 'delivered'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        try {
            $pdo = get_pdo_connection();

            if ($action === 'update_project') {
                $status = strtolower(trim((string) ($_POST['status'] ?? 'planning')));
                $progress = max(0, min(100, (int) ($_POST['progress'] ?? 0)));
                $adminNote = trim((string) ($_POST['admin_note'] ?? ''));

                if (!in_array($status, $allowedStatuses, true)) {
                    $error = 'Invalid project status.';
                } else {
                    $existingProjectStmt = $pdo->prepare('SELECT status, progress_percent FROM client_projects WHERE id = ? LIMIT 1');
                    $existingProjectStmt->execute([$projectId]);
                    $existingProject = $existingProjectStmt->fetch();

                    $updateProjectStmt = $pdo->prepare('UPDATE client_projects SET status = ?, progress_percent = ?, updated_at = NOW() WHERE id = ? LIMIT 1');
                    $updateProjectStmt->execute([$status, $progress, $projectId]);

                    if (is_array($existingProject)) {
                        $oldStatus = strtolower(trim((string) ($existingProject['status'] ?? '')));
                        $oldProgress = (int) ($existingProject['progress_percent'] ?? 0);

                        if ($oldStatus !== $status || $oldProgress !== $progress) {
                            $statusUpdateStmt = $pdo->prepare('INSERT INTO project_updates (project_id, title, body) VALUES (?, ?, ?)');
                            $statusUpdateStmt->execute([
                                $projectId,
                                'Project Progress Updated',
                                'Status: ' . $oldStatus . ' -> ' . $status . '. Progress: ' . $oldProgress . '% -> ' . $progress . '%.',
                            ]);
                        }
                    }

                    if ($adminNote !== '') {
                        $insertNoteStmt = $pdo->prepare('INSERT INTO project_updates (project_id, title, body) VALUES (?, ?, ?)');
                        $insertNoteStmt->execute([$projectId, 'Admin Note', $adminNote]);
                    }

                    header('Location: project-view.php?id=' . $projectId . '&msg=' . rawurlencode('Project updated successfully.'), true, 302);
                    exit;
                }
            }

            if ($action === 'upload_delivery') {
                if (!isset($_FILES['delivery_file']) || !is_array($_FILES['delivery_file'])) {
                    $error = 'Please select a file to upload.';
                } else {
                    $uploadedFile = $_FILES['delivery_file'];
                    $fileError = (int) ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE);

                    if ($fileError !== UPLOAD_ERR_OK) {
                        $error = 'File upload failed. Please try again.';
                    } else {
                        $originalName = (string) ($uploadedFile['name'] ?? '');
                        $fileSize = (int) ($uploadedFile['size'] ?? 0);
                        $tmpPath = (string) ($uploadedFile['tmp_name'] ?? '');
                        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                        $maxUploadBytes = get_platform_max_upload_bytes();
                        $allowedExtensions = ['zip', 'rar', 'pdf', 'jpg', 'jpeg', 'png', 'webp', 'mp4', 'mov', 'webm'];

                        if ($fileSize <= 0 || $tmpPath === '') {
                            $error = 'Uploaded file is invalid.';
                        } elseif ($fileSize > $maxUploadBytes) {
                            $error = 'File is too large. Maximum allowed size is ' . get_platform_max_upload_label() . '.';
                        } elseif (!in_array($extension, $allowedExtensions, true)) {
                            $error = 'File type not supported.';
                        } else {
                            $uploadDirectory = __DIR__ . '/../assets/uploads/delivery';
                            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
                                $error = 'Unable to prepare upload directory.';
                            } else {
                                $safeBaseName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($originalName, PATHINFO_FILENAME)) ?? 'delivery-file';
                                $safeBaseName = trim($safeBaseName, '-');
                                if ($safeBaseName === '') {
                                    $safeBaseName = 'delivery-file';
                                }

                                $fileKey = bin2hex(random_bytes(6));
                                $storedFileName = 'project-' . $projectId . '-' . $safeBaseName . '-' . $fileKey . '.' . $extension;
                                $targetPath = $uploadDirectory . '/' . $storedFileName;

                                if (!move_uploaded_file($tmpPath, $targetPath)) {
                                    $error = 'Unable to save uploaded file.';
                                } else {
                                    $isDownloadable = isset($_POST['is_downloadable']) ? 1 : 0;
                                    $publicUrl = 'assets/uploads/delivery/' . $storedFileName;

                                    $insertDeliveryStmt = $pdo->prepare('INSERT INTO delivery_files (project_id, file_name, file_url, is_downloadable) VALUES (?, ?, ?, ?)');
                                    $insertDeliveryStmt->execute([
                                        $projectId,
                                        substr($originalName, 0, 255),
                                        $publicUrl,
                                        $isDownloadable,
                                    ]);

                                    $insertUpdateStmt = $pdo->prepare('INSERT INTO project_updates (project_id, title, body) VALUES (?, ?, ?)');
                                    $insertUpdateStmt->execute([
                                        $projectId,
                                        'Delivery Uploaded',
                                        'New delivery file uploaded: ' . substr($originalName, 0, 160),
                                    ]);

                                    header('Location: project-view.php?id=' . $projectId . '&msg=' . rawurlencode('Delivery file uploaded successfully.'), true, 302);
                                    exit;
                                }
                            }
                        }
                    }
                }
            }
        } catch (Throwable $_error) {
            $error = 'Unable to process this action right now.';
        }
    }
}

$project = null;
$latestInquiry = null;
$updates = [];
$deliveryFiles = [];

try {
    $pdo = get_pdo_connection();

    $projectStmt = $pdo->prepare(
        'SELECT p.id, p.user_id, p.title, p.status, p.progress_percent, p.created_at, p.updated_at, '
        . 'u.first_name, u.last_name, u.email '
        . 'FROM client_projects p '
        . 'JOIN users u ON u.id = p.user_id '
        . 'WHERE p.id = ? LIMIT 1'
    );
    $projectStmt->execute([$projectId]);
    $project = $projectStmt->fetch();

    if (!is_array($project)) {
        header('Location: projects.php?msg=' . rawurlencode('Project not found.'), true, 302);
        exit;
    }

    $inquiryStmt = $pdo->prepare('SELECT event_date, location, guest_count, services, message, created_at FROM contact_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 1');
    $inquiryStmt->execute([(int) $project['user_id']]);
    $latestInquiry = $inquiryStmt->fetch();

    $updatesStmt = $pdo->prepare('SELECT title, body, created_at FROM project_updates WHERE project_id = ? ORDER BY created_at DESC LIMIT 12');
    $updatesStmt->execute([$projectId]);
    $updates = $updatesStmt->fetchAll();

    $deliveryStmt = $pdo->prepare('SELECT id, file_name, file_url, is_downloadable, created_at FROM delivery_files WHERE project_id = ? ORDER BY created_at DESC LIMIT 20');
    $deliveryStmt->execute([$projectId]);
    $deliveryFiles = $deliveryStmt->fetchAll();
} catch (Throwable $_error) {
    $error = $error !== '' ? $error : 'Unable to load project details.';
}

$statusForSelect = strtolower(trim((string) ($project['status'] ?? 'planning')));
if (!in_array($statusForSelect, $allowedStatuses, true)) {
    $statusForSelect = 'planning';
}
$userName = trim(((string) ($project['first_name'] ?? '')) . ' ' . ((string) ($project['last_name'] ?? '')));

render_admin_panel_start('Admin Project View | The Wedding House', 'projects', $adminUser);
?>
<section class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-xs uppercase tracking-[0.26em] text-gold/85">Project Details</p>
        <h1 class="mt-2 font-display text-4xl text-cloud md:text-5xl"><?php echo htmlspecialchars((string) ($project['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h1>
    </div>
    <a href="projects.php" class="admin-action-btn">Back to Projects</a>
</section>

<?php if ($flash !== ''): ?>
    <p class="mt-6 rounded-xl border border-emerald-300/35 bg-emerald-300/12 px-4 py-3 text-sm text-emerald-100"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="mt-6 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<section class="mt-6 grid gap-6 lg:grid-cols-[1.1fr_0.9fr]">
    <article class="rounded-2xl border border-white/12 bg-black/22 p-5">
        <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Client and Request</p>
        <div class="mt-4 grid gap-2 text-sm text-mist/82">
            <p><span class="text-mint/85">Client:</span> <?php echo htmlspecialchars($userName === '' ? 'User' : $userName, ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Email:</span> <?php echo htmlspecialchars((string) ($project['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Status:</span> <?php echo htmlspecialchars((string) ($project['status'] ?? 'planning'), ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Progress:</span> <?php echo (int) ($project['progress_percent'] ?? 0); ?>%</p>
            <p><span class="text-mint/85">Created:</span> <?php echo htmlspecialchars((string) ($project['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Updated:</span> <?php echo htmlspecialchars((string) ($project['updated_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>

        <?php if (is_array($latestInquiry)): ?>
            <div class="mt-5 rounded-xl border border-white/10 bg-black/24 p-4 text-sm text-mist/80">
                <p class="text-xs uppercase tracking-[0.16em] text-gold/85">Latest Inquiry</p>
                <p class="mt-2"><span class="text-mint/85">Service:</span> <?php echo htmlspecialchars((string) ($latestInquiry['services'] ?? 'not specified'), ENT_QUOTES, 'UTF-8'); ?></p>
                <p><span class="text-mint/85">Event Date:</span> <?php echo htmlspecialchars((string) ($latestInquiry['event_date'] ?? 'pending'), ENT_QUOTES, 'UTF-8'); ?></p>
                <p><span class="text-mint/85">Location:</span> <?php echo htmlspecialchars((string) ($latestInquiry['location'] ?? 'not specified'), ENT_QUOTES, 'UTF-8'); ?></p>
                <p><span class="text-mint/85">Guests:</span> <?php echo htmlspecialchars((string) ($latestInquiry['guest_count'] ?? 'not specified'), ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="mt-2 text-mist/72"><?php echo nl2br(htmlspecialchars((string) ($latestInquiry['message'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
            </div>
        <?php endif; ?>
    </article>

    <article class="rounded-2xl border border-white/12 bg-black/22 p-5">
        <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Update Project</p>
        <form method="post" action="project-view.php?id=<?php echo $projectId; ?>" class="mt-4 grid gap-4" data-confirm-message="Save project updates and notes?" data-confirm-text="Save" data-cancel-text="Cancel">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="project_id" value="<?php echo $projectId; ?>">
            <input type="hidden" name="action" value="update_project">

            <label>
                Status
                <select name="status" class="admin-select mt-1 w-full">
                    <option value="planning" <?php echo $statusForSelect === 'planning' ? 'selected' : ''; ?>>planning</option>
                    <option value="shooting" <?php echo $statusForSelect === 'shooting' ? 'selected' : ''; ?>>shooting</option>
                    <option value="editing" <?php echo $statusForSelect === 'editing' ? 'selected' : ''; ?>>editing</option>
                    <option value="review" <?php echo $statusForSelect === 'review' ? 'selected' : ''; ?>>review</option>
                    <option value="delivered" <?php echo $statusForSelect === 'delivered' ? 'selected' : ''; ?>>delivered</option>
                </select>
            </label>

            <label>
                Progress (%)
                <input type="number" min="0" max="100" name="progress" class="admin-select mt-1 w-full" value="<?php echo (int) ($project['progress_percent'] ?? 0); ?>">
            </label>

            <label>
                Admin Notes
                <textarea name="admin_note" rows="5" class="admin-select mt-1 w-full" placeholder="Write internal note for this project..."></textarea>
            </label>

            <button type="submit" class="admin-action-btn w-fit">Save Changes</button>
        </form>
    </article>
</section>

<section class="mt-6 grid gap-6 lg:grid-cols-[0.95fr_1.05fr]">
    <article class="rounded-2xl border border-white/12 bg-black/22 p-5">
        <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Upload Delivery File</p>
        <form method="post" action="project-view.php?id=<?php echo $projectId; ?>" enctype="multipart/form-data" class="mt-4 grid gap-4" data-confirm-message="Upload selected delivery file?" data-confirm-text="Upload" data-cancel-text="Cancel">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="project_id" value="<?php echo $projectId; ?>">
            <input type="hidden" name="action" value="upload_delivery">

            <label>
                Select File
                <input type="file" name="delivery_file" class="admin-select mt-1 w-full" required>
            </label>

            <label class="inline-flex items-center gap-2 text-sm text-mist/85">
                <input type="checkbox" name="is_downloadable" value="1" checked>
                Mark as downloadable for client
            </label>

            <button type="submit" class="admin-action-btn w-fit">Upload Delivery</button>
        </form>

        <p class="mt-4 text-xs text-mist/65">Allowed: zip, rar, pdf, jpg, jpeg, png, webp, mp4, mov, webm. Max size <?php echo htmlspecialchars(get_platform_max_upload_label(), ENT_QUOTES, 'UTF-8'); ?>.</p>
    </article>

    <article class="rounded-2xl border border-white/12 bg-black/22 p-5">
        <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Delivery Files</p>
        <div class="mt-4 grid gap-3">
            <?php if (!is_array($deliveryFiles) || count($deliveryFiles) === 0): ?>
                <p class="text-sm text-mist/75">No delivery files uploaded yet.</p>
            <?php else: ?>
                <?php foreach ($deliveryFiles as $file): ?>
                    <article class="rounded-xl border border-white/10 bg-black/24 p-4">
                        <p class="text-sm uppercase tracking-[0.14em] text-cloud"><?php echo htmlspecialchars((string) ($file['file_name'] ?? 'Delivery File'), ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="mt-1 text-xs text-mist/70">Status: <?php echo ((int) ($file['is_downloadable'] ?? 0) === 1) ? 'Ready' : 'Processing'; ?></p>
                        <p class="mt-1 text-xs text-mist/60">Uploaded: <?php echo htmlspecialchars((string) ($file['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                        <a class="mt-2 inline-flex text-xs text-gold underline decoration-gold/35 underline-offset-4" href="../<?php echo htmlspecialchars((string) ($file['file_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Open file</a>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </article>
</section>

<section class="mt-6 rounded-2xl border border-white/12 bg-black/22 p-5">
    <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Timeline and Updates</p>
    <div class="mt-4 grid gap-3">
        <?php if (!is_array($updates) || count($updates) === 0): ?>
            <p class="text-sm text-mist/75">No updates available yet.</p>
        <?php else: ?>
            <?php foreach ($updates as $update): ?>
                <article class="rounded-xl border border-white/10 bg-black/24 p-4">
                    <p class="text-xs uppercase tracking-[0.16em] text-mint/88"><?php echo htmlspecialchars((string) ($update['title'] ?? 'Update'), ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="mt-2 text-sm text-mist/78"><?php echo nl2br(htmlspecialchars((string) ($update['body'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
                    <p class="mt-2 text-xs text-mist/60"><?php echo htmlspecialchars((string) ($update['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php render_admin_panel_end(); ?>
