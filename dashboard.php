<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/data.php';

if (!is_user_authenticated()) {
    redirect_to_login_with_return('dashboard.php');
}

ensure_platform_extensions_schema();

if (is_admin_user()) {
    header('Location: admin/dashboard.php', true, 302);
    exit;
}

$userId = get_authenticated_user_id();
if ($userId <= 0) {
    redirect_to_login_with_return('dashboard.php');
}

$profile = get_authenticated_user_profile();
if (!is_array($profile)) {
    clear_authenticated_user();
    redirect_to_login_with_return('dashboard.php');
}

$clientName = trim(((string) ($profile['first_name'] ?? '')) . ' ' . ((string) ($profile['last_name'] ?? '')));
if ($clientName === '' || $clientName === '-') {
    $clientName = 'Client';
}

$profileEmail = (string) ($profile['email'] ?? '');
$attachmentsAllowed = (int) ($profile['chat_attachments_allowed'] ?? 1) === 1;

$project = [
    'title' => 'No active project assigned yet',
    'status' => 'Planning',
    'progress' => 0,
    'timeline' => [
        ['step' => 'Account Created', 'date' => 'Just now', 'state' => 'done'],
        ['step' => 'Project Allocation', 'date' => 'Pending', 'state' => 'next'],
    ],
    'updates' => [
        ['title' => 'No updates yet', 'body' => 'Updates will appear once your project is created by the team.'],
    ],
    'deliveries' => [
        ['label' => 'Delivery Folder', 'status' => 'Pending', 'url' => ''],
    ],
];

$chatMessages = [];
$chatLastId = 0;
$requests = [];
$activityFeed = [];

try {
    $pdo = get_pdo_connection();

    $projectStatement = $pdo->prepare('SELECT id, title, status, progress_percent FROM client_projects WHERE user_id = ? ORDER BY updated_at DESC LIMIT 1');
    $projectStatement->execute([$userId]);
    $projectRow = $projectStatement->fetch();

    if (is_array($projectRow)) {
        $projectId = (int) ($projectRow['id'] ?? 0);
        $project['title'] = (string) ($projectRow['title'] ?? $project['title']);
        $project['status'] = ucwords(str_replace('_', ' ', (string) ($projectRow['status'] ?? $project['status'])));
        $project['progress'] = max(0, min(100, (int) ($projectRow['progress_percent'] ?? 0)));

        $timelineStatement = $pdo->prepare('SELECT title, created_at FROM project_updates WHERE project_id = ? ORDER BY created_at ASC LIMIT 8');
        $timelineStatement->execute([$projectId]);
        $timelineRows = $timelineStatement->fetchAll();

        if (is_array($timelineRows) && count($timelineRows) > 0) {
            $project['timeline'] = [];
            $lastIndex = count($timelineRows) - 1;
            foreach ($timelineRows as $index => $timelineRow) {
                $project['timeline'][] = [
                    'step' => (string) ($timelineRow['title'] ?? 'Project Update'),
                    'date' => date('Y-m-d', strtotime((string) ($timelineRow['created_at'] ?? 'now'))),
                    'state' => $index < $lastIndex ? 'done' : 'current',
                ];
            }
        }

        $updatesStatement = $pdo->prepare('SELECT title, body, created_at FROM project_updates WHERE project_id = ? ORDER BY created_at DESC LIMIT 4');
        $updatesStatement->execute([$projectId]);
        $updateRows = $updatesStatement->fetchAll();

        if (is_array($updateRows) && count($updateRows) > 0) {
            $project['updates'] = [];
            foreach ($updateRows as $updateRow) {
                $title = (string) ($updateRow['title'] ?? 'Project Update');
                $body = (string) ($updateRow['body'] ?? '');
                $project['updates'][] = [
                    'title' => $title,
                    'body' => $body,
                ];

                $activityFeed[] = [
                    'type' => 'project',
                    'title' => 'Project update: ' . $title,
                    'body' => $body,
                    'time' => (string) ($updateRow['created_at'] ?? ''),
                ];
            }
        }

        $deliveryStatement = $pdo->prepare('SELECT file_name, file_url, is_downloadable, created_at FROM delivery_files WHERE project_id = ? ORDER BY created_at DESC LIMIT 5');
        $deliveryStatement->execute([$projectId]);
        $deliveryRows = $deliveryStatement->fetchAll();

        if (is_array($deliveryRows) && count($deliveryRows) > 0) {
            $project['deliveries'] = [];
            foreach ($deliveryRows as $deliveryRow) {
                $fileName = (string) ($deliveryRow['file_name'] ?? 'Delivery File');
                $fileUrl = (string) ($deliveryRow['file_url'] ?? '');
                $project['deliveries'][] = [
                    'label' => $fileName,
                    'status' => ((int) ($deliveryRow['is_downloadable'] ?? 0) === 1) ? 'Ready' : 'Processing',
                    'url' => $fileUrl,
                ];

                $activityFeed[] = [
                    'type' => 'file',
                    'title' => 'File uploaded',
                    'body' => $fileName,
                    'time' => (string) ($deliveryRow['created_at'] ?? ''),
                ];
            }
        }
    }

    $requestsStatement = $pdo->prepare(
        'SELECT id, services, status, reject_reason, created_at, status_updated_at '
        . 'FROM contact_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 12'
    );
    $requestsStatement->execute([$userId]);
    $requests = $requestsStatement->fetchAll();

    if (is_array($requests)) {
        foreach ($requests as $requestRow) {
            $status = strtolower(trim((string) ($requestRow['status'] ?? 'pending')));
            if (!in_array($status, ['pending', 'accepted', 'rejected'], true)) {
                $status = 'pending';
            }

            $reason = trim((string) ($requestRow['reject_reason'] ?? ''));
            if ($status === 'rejected' && $reason === '') {
                $reason = 'No reason provided';
            }

            $activityBody = 'Status: ' . $status;
            if ($status === 'rejected') {
                $activityBody .= '. Reason: ' . $reason;
            }

            $activityFeed[] = [
                'type' => 'request',
                'title' => 'Request ' . $status,
                'body' => $activityBody,
                'time' => (string) ($requestRow['status_updated_at'] ?? $requestRow['created_at'] ?? ''),
            ];
        }
    }

    $chatMessagesStmt = $pdo->prepare('SELECT id, sender_role, message, file_url, file_type, created_at FROM messages WHERE user_id = ? ORDER BY id ASC LIMIT 150');
    $chatMessagesStmt->execute([$userId]);
    $chatMessages = $chatMessagesStmt->fetchAll();

    if (is_array($chatMessages)) {
        foreach ($chatMessages as $chatMessageRow) {
            $chatLastId = max($chatLastId, (int) ($chatMessageRow['id'] ?? 0));
            if (strtolower(trim((string) ($chatMessageRow['sender_role'] ?? ''))) === 'admin') {
                $activityFeed[] = [
                    'type' => 'message',
                    'title' => 'New message from admin',
                    'body' => trim((string) ($chatMessageRow['message'] ?? '')),
                    'time' => (string) ($chatMessageRow['created_at'] ?? ''),
                ];
            }
        }
    }
} catch (Throwable $_error) {
    // Keep fallback dashboard content when DB read fails.
}

usort($activityFeed, static function (array $a, array $b): int {
    return strtotime((string) ($b['time'] ?? '1970-01-01 00:00:00')) <=> strtotime((string) ($a['time'] ?? '1970-01-01 00:00:00'));
});
$activityFeed = array_slice($activityFeed, 0, 12);

render_page_start('Dashboard | The Wedding House', 'dashboard');
?>
<section class="relative overflow-hidden py-16 md:py-20">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_14%_20%,rgba(216,184,122,0.2),transparent_42%),radial-gradient(circle_at_82%_25%,rgba(83,140,122,0.24),transparent_48%)]"></div>
    <div class="relative mx-auto w-[min(1240px,94vw)]">
        <p class="mb-3 text-xs uppercase tracking-[0.3em] text-gold/90">Client Dashboard</p>
        <h1 class="font-display text-4xl text-cloud sm:text-5xl md:text-6xl">Welcome, <?php echo htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p class="mt-2 text-sm text-mint/88"><?php echo htmlspecialchars($profileEmail, ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="mt-4 max-w-2xl text-mist/80">Track project progress, request status, updates, files, and real-time communication in one place.</p>
    </div>
</section>

<section class="relative pb-24 md:pb-28">
    <div class="mx-auto grid w-[min(1240px,94vw)] gap-6 lg:grid-cols-[0.24fr_0.76fr]">
        <aside class="rounded-3xl border border-white/12 bg-white/[0.04] p-4 md:p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Dashboard</p>
            <nav class="mt-4 grid gap-2">
                <a href="dashboard.php" class="dashboard-side-link is-active">Dashboard</a>
                <a href="user/requests.php" class="dashboard-side-link">My Requests</a>
                <a href="user/chat.php" class="dashboard-side-link">Chat</a>
            </nav>
            <div class="mt-5 rounded-2xl border border-mint/25 bg-black/25 p-3">
                <p class="text-xs uppercase tracking-[0.13em] text-mint/82">Attachment Access</p>
                <p class="mt-1 text-sm text-mist/80"><?php echo $attachmentsAllowed ? 'Allowed by admin' : 'Currently blocked by admin'; ?></p>
            </div>
        </aside>

        <div class="grid gap-6">
            <article class="rounded-3xl border border-white/12 bg-white/[0.04] p-6 md:p-8">
                <p class="text-xs uppercase tracking-[0.25em] text-gold/85">Project Status</p>
                <h2 class="mt-2 font-display text-4xl text-cloud"><?php echo htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                <p class="mt-3 text-mist/78">Current stage: <?php echo htmlspecialchars($project['status'], ENT_QUOTES, 'UTF-8'); ?></p>

                <div class="mt-6">
                    <div class="dashboard-progress-track">
                        <div class="dashboard-progress-fill" style="width: <?php echo (int) $project['progress']; ?>%;"></div>
                    </div>
                    <p class="mt-2 text-sm text-mist/78"><?php echo (int) $project['progress']; ?>% complete</p>
                </div>

                <div class="mt-8 grid gap-3 md:grid-cols-2">
                    <?php foreach ($project['timeline'] as $item): ?>
                        <div class="dashboard-timeline-item dashboard-timeline-<?php echo htmlspecialchars($item['state'], ENT_QUOTES, 'UTF-8'); ?> rounded-2xl border border-white/10 bg-black/22 px-4 py-3">
                            <p class="text-sm uppercase tracking-[0.15em] text-mint/88"><?php echo htmlspecialchars($item['step'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="mt-1 text-xs text-mist/70"><?php echo htmlspecialchars($item['date'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>

            <section class="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">
                <article class="rounded-3xl border border-white/12 bg-white/[0.04] p-6 md:p-7">
                    <p class="text-xs uppercase tracking-[0.25em] text-gold/85">Request Status</p>
                    <div class="mt-4 grid gap-3">
                        <?php if (!is_array($requests) || count($requests) === 0): ?>
                            <p class="text-sm text-mist/75">No requests yet. Submit a request from the Info page.</p>
                        <?php else: ?>
                            <?php foreach (array_slice($requests, 0, 3) as $request): ?>
                                <?php
                                $status = strtolower(trim((string) ($request['status'] ?? 'pending')));
                                if (!in_array($status, ['pending', 'accepted', 'rejected'], true)) {
                                    $status = 'pending';
                                }
                                $rejectReason = trim((string) ($request['reject_reason'] ?? ''));
                                if ($status === 'rejected' && $rejectReason === '') {
                                    $rejectReason = 'No reason provided';
                                }
                                ?>
                                <article class="rounded-2xl border border-white/10 bg-black/24 p-4 request-status-card request-status-<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
                                    <p class="text-xs uppercase tracking-[0.14em] text-mint/88">Service: <?php echo htmlspecialchars((string) ($request['services'] ?? 'not specified'), ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="mt-2 text-sm text-cloud">Status: <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="mt-1 text-xs text-mist/70">Date: <?php echo htmlspecialchars((string) ($request['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                                    <?php if ($status === 'rejected'): ?>
                                        <p class="mt-2 text-sm text-rose-200/90">Reason: <?php echo htmlspecialchars($rejectReason, ENT_QUOTES, 'UTF-8'); ?></p>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <a href="user/requests.php" class="admin-action-btn mt-4">View All Requests</a>
                </article>

                <article class="rounded-3xl border border-white/12 bg-white/[0.04] p-6 md:p-7">
                    <p class="text-xs uppercase tracking-[0.25em] text-gold/85">Delivery</p>
                    <div class="mt-4 grid gap-3">
                        <?php foreach ($project['deliveries'] as $delivery): ?>
                            <div class="rounded-2xl border border-white/10 bg-black/24 p-4">
                                <p class="text-sm uppercase tracking-[0.16em] text-cloud"><?php echo htmlspecialchars($delivery['label'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="mt-1 text-xs text-mist/72">Status: <?php echo htmlspecialchars($delivery['status'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php if ((string) ($delivery['url'] ?? '') !== ''): ?>
                                    <a class="mt-2 inline-flex text-xs text-gold underline decoration-gold/35 underline-offset-4" href="<?php echo htmlspecialchars(app_url(ltrim((string) $delivery['url'], '/')), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Open file</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            </section>

            <section class="grid gap-6 xl:grid-cols-[1fr_1fr]">
                <article class="rounded-3xl border border-white/12 bg-white/[0.04] p-6 md:p-7">
                    <p class="text-xs uppercase tracking-[0.25em] text-gold/85">Updates / Activity Feed</p>
                    <div class="mt-4 max-h-[520px] space-y-3 overflow-y-auto pr-1">
                        <?php if (!is_array($activityFeed) || count($activityFeed) === 0): ?>
                            <p class="text-sm text-mist/74">No activity updates yet.</p>
                        <?php else: ?>
                            <?php foreach ($activityFeed as $feedItem): ?>
                                <article class="activity-feed-item activity-feed-<?php echo htmlspecialchars((string) ($feedItem['type'] ?? 'project'), ENT_QUOTES, 'UTF-8'); ?> rounded-2xl border border-white/10 bg-black/24 p-4">
                                    <p class="text-xs uppercase tracking-[0.14em] text-cloud"><?php echo htmlspecialchars((string) ($feedItem['title'] ?? 'Update'), ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="mt-2 text-sm text-mist/80"><?php echo htmlspecialchars((string) ($feedItem['body'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="mt-2 text-[0.68rem] text-mist/60"><?php echo htmlspecialchars((string) ($feedItem['time'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="rounded-3xl border border-white/12 bg-white/[0.04] p-6 md:p-7">
                    <p class="text-xs uppercase tracking-[0.25em] text-gold/85">Direct Messages</p>
                    <h2 class="mt-2 font-display text-3xl text-cloud md:text-4xl">Open Chat Workspace</h2>
                    <p class="mt-3 text-sm text-mist/80">Use the dedicated WhatsApp-style chat page for full-height live conversations with admin.</p>
                    <a href="user/chat.php" class="admin-action-btn mt-5">Open Chat</a>
                </article>
            </section>
        </div>
    </div>
</section>
<?php render_page_end(); ?>
