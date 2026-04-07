<?php
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/sidebar.php';

require_admin_access('admin/requests.php', '../dashboard.php');
ensure_platform_extensions_schema();

$adminProfile = get_authenticated_user_profile();
$adminUser = [
    'name' => trim(((string) ($adminProfile['first_name'] ?? '')) . ' ' . ((string) ($adminProfile['last_name'] ?? ''))),
];
if ($adminUser['name'] === '' || $adminUser['name'] === '-') {
    $adminUser['name'] = 'Admin';
}

$csrfToken = generate_csrf_token();
$flash = trim((string) ($_GET['msg'] ?? ''));
$error = '';
$selectedRequestId = (int) ($_GET['view'] ?? $_POST['request_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'accept_request' || $action === 'convert_to_project') {
            $requestId = (int) ($_POST['request_id'] ?? 0);
            $projectTitle = trim((string) ($_POST['project_title'] ?? ''));

            if ($requestId <= 0) {
                $error = 'Invalid request selected.';
            } else {
                try {
                    $pdo = get_pdo_connection();

                    $requestStmt = $pdo->prepare(
                        'SELECT id, user_id, first_name, last_name, event_date, location, services, message, created_at, status '
                        . 'FROM contact_requests WHERE id = ? LIMIT 1'
                    );
                    $requestStmt->execute([$requestId]);
                    $request = $requestStmt->fetch();

                    if (!is_array($request)) {
                        $error = 'Contact request not found.';
                    } else {
                        $currentStatus = strtolower(trim((string) ($request['status'] ?? 'pending')));
                        if ($currentStatus === 'accepted') {
                            header('Location: projects.php?msg=' . rawurlencode('Request is already accepted.'), true, 302);
                            exit;
                        }

                        $userId = (int) ($request['user_id'] ?? 0);
                        if ($userId <= 0) {
                            $error = 'This request cannot be accepted because user mapping is missing.';
                        } else {
                            if ($projectTitle === '') {
                                $location = trim((string) ($request['location'] ?? ''));
                                $eventDate = trim((string) ($request['event_date'] ?? ''));
                                $name = trim(((string) ($request['first_name'] ?? '')) . ' ' . ((string) ($request['last_name'] ?? '')));
                                $parts = ['Project from Request #' . $requestId];
                                if ($name !== '') {
                                    $parts[] = $name;
                                }
                                if ($location !== '') {
                                    $parts[] = $location;
                                }
                                if ($eventDate !== '') {
                                    $parts[] = $eventDate;
                                }
                                $projectTitle = implode(' - ', $parts);
                            }

                            $pdo->beginTransaction();

                            $insertProjectStmt = $pdo->prepare('INSERT INTO client_projects (user_id, title, status, progress_percent) VALUES (?, ?, ?, ?)');
                            $insertProjectStmt->execute([
                                $userId,
                                substr($projectTitle, 0, 190),
                                'planning',
                                0,
                            ]);

                            $newProjectId = (int) $pdo->lastInsertId();

                            $requestSummary = 'Accepted from request #' . $requestId
                                . '. Service: ' . ((string) ($request['services'] ?? 'not specified'))
                                . '. Message: ' . substr(trim((string) ($request['message'] ?? '')), 0, 500);

                            $insertUpdateStmt = $pdo->prepare('INSERT INTO project_updates (project_id, title, body) VALUES (?, ?, ?)');
                            $insertUpdateStmt->execute([
                                $newProjectId,
                                'Project Created',
                                $requestSummary,
                            ]);

                            $acceptRequestStmt = $pdo->prepare("UPDATE contact_requests SET status = 'accepted', reject_reason = NULL, status_updated_at = NOW() WHERE id = ? LIMIT 1");
                            $acceptRequestStmt->execute([$requestId]);

                            $pdo->commit();

                            header('Location: projects.php?msg=' . rawurlencode('Request accepted and project created.'), true, 302);
                            exit;
                        }
                    }
                } catch (Throwable $_error) {
                    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = 'Unable to accept request right now.';
                }
            }
        }

        if ($action === 'reject_request') {
            $requestId = (int) ($_POST['request_id'] ?? 0);
            $rejectReason = trim((string) ($_POST['reject_reason'] ?? ''));

            if ($requestId <= 0) {
                $error = 'Invalid request selected.';
            } elseif ($rejectReason === '') {
                $error = 'Reject reason is required.';
            } else {
                try {
                    $pdo = get_pdo_connection();
                    $rejectStmt = $pdo->prepare("UPDATE contact_requests SET status = 'rejected', reject_reason = ?, status_updated_at = NOW() WHERE id = ? LIMIT 1");
                    $rejectStmt->execute([substr($rejectReason, 0, 5000), $requestId]);
                    header('Location: requests.php?msg=' . rawurlencode('Request rejected successfully.'), true, 302);
                    exit;
                } catch (Throwable $_error) {
                    $error = 'Unable to reject request right now.';
                }
            }
        }
    }
}

$requests = [];
$selectedRequest = null;

try {
    $pdo = get_pdo_connection();
    $requestsStmt = $pdo->prepare(
        'SELECT cr.id, cr.user_id, cr.first_name, cr.last_name, cr.email, cr.phone, cr.event_date, cr.location, '
        . 'cr.guest_count, cr.services, cr.message, cr.created_at, cr.status, cr.reject_reason, cr.status_updated_at, u.role AS user_role '
        . 'FROM contact_requests cr '
        . 'LEFT JOIN users u ON u.id = cr.user_id '
        . 'ORDER BY cr.created_at DESC'
    );
    $requestsStmt->execute();
    $requests = $requestsStmt->fetchAll();

    if ($selectedRequestId > 0) {
        $selectedStmt = $pdo->prepare(
            'SELECT cr.id, cr.user_id, cr.first_name, cr.last_name, cr.email, cr.phone, cr.event_date, cr.location, '
            . 'cr.guest_count, cr.services, cr.message, cr.created_at, cr.status, cr.reject_reason, cr.status_updated_at, '
            . 'u.first_name AS user_first_name, u.last_name AS user_last_name, u.email AS user_email '
            . 'FROM contact_requests cr '
            . 'LEFT JOIN users u ON u.id = cr.user_id '
            . 'WHERE cr.id = ? LIMIT 1'
        );
        $selectedStmt->execute([$selectedRequestId]);
        $selectedRequest = $selectedStmt->fetch();
    }
} catch (Throwable $_error) {
    $error = $error !== '' ? $error : 'Unable to load requests right now.';
}

render_admin_panel_start('Admin Requests | The Wedding House', 'requests', $adminUser);
?>
<section>
    <p class="text-xs uppercase tracking-[0.26em] text-gold/85">Contact Requests</p>
    <h1 class="mt-2 font-display text-4xl text-cloud md:text-5xl">Accept, reject, and convert client inquiries</h1>
</section>

<?php if ($flash !== ''): ?>
    <p class="mt-6 rounded-xl border border-emerald-300/35 bg-emerald-300/12 px-4 py-3 text-sm text-emerald-100"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="mt-6 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<section class="mt-6 rounded-2xl border border-white/12 bg-black/22 p-4">
    <div class="admin-table-controls" data-table-controls="requests-table">
        <input type="search" data-table-search class="admin-select admin-table-search" placeholder="Search requests...">
        <select data-table-filter="status" class="admin-select admin-filter-select">
            <option value="">All Status</option>
            <option value="pending">pending</option>
            <option value="accepted">accepted</option>
            <option value="rejected">rejected</option>
        </select>
        <select data-table-filter="role" class="admin-select admin-filter-select">
            <option value="">All Roles</option>
            <option value="admin">admin</option>
            <option value="user">user</option>
        </select>
        <select data-table-filter="projecttype" class="admin-select admin-filter-select">
            <option value="">All Project Types</option>
            <option value="photography">photography</option>
            <option value="films">films</option>
            <option value="both">both</option>
            <option value="not specified">not specified</option>
        </select>
        <select data-table-filter="hasreason" class="admin-select admin-filter-select">
            <option value="">All Reason States</option>
            <option value="with-reason">With Reject Reason</option>
            <option value="no-reason">No Reject Reason</option>
        </select>
    </div>
</section>

<section class="mt-6 overflow-hidden rounded-2xl border border-white/12 bg-black/22">
    <div class="overflow-x-auto">
        <table class="admin-table w-full min-w-[1340px]" data-table-id="requests-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Service</th>
                    <th>Status</th>
                    <th>Reject Reason</th>
                    <th>Event Date</th>
                    <th>Location</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($requests as $request): ?>
                <?php
                $requestId = (int) ($request['id'] ?? 0);
                $requestName = trim(((string) ($request['first_name'] ?? '')) . ' ' . ((string) ($request['last_name'] ?? '')));
                $status = strtolower(trim((string) ($request['status'] ?? 'pending')));
                if (!in_array($status, ['pending', 'accepted', 'rejected'], true)) {
                    $status = 'pending';
                }
                $projectType = strtolower(trim((string) ($request['services'] ?? '')));
                if ($projectType === '') {
                    $projectType = 'not specified';
                }
                $userRole = normalize_user_role((string) ($request['user_role'] ?? 'user'));
                $rejectReason = trim((string) ($request['reject_reason'] ?? ''));
                $reasonState = $rejectReason !== '' ? 'with-reason' : 'no-reason';
                ?>
                <tr data-status="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>" data-role="<?php echo htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8'); ?>" data-projecttype="<?php echo htmlspecialchars($projectType, ENT_QUOTES, 'UTF-8'); ?>" data-hasreason="<?php echo htmlspecialchars($reasonState, ENT_QUOTES, 'UTF-8'); ?>">
                    <td><?php echo $requestId; ?></td>
                    <td><?php echo (int) ($request['user_id'] ?? 0); ?></td>
                    <td><?php echo htmlspecialchars($requestName === '' ? 'Client' : $requestName, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) ($request['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($projectType, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($rejectReason !== '' ? $rejectReason : '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) ($request['event_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) ($request['location'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) ($request['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="requests.php?view=<?php echo $requestId; ?>" class="admin-action-btn">View</a>

                            <?php if ($status === 'pending'): ?>
                                <form method="post" action="requests.php" class="flex items-center gap-2" data-confirm-message="Accept this request and create project?" data-confirm-text="Accept" data-cancel-text="Cancel">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="accept_request">
                                    <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                                    <input type="text" name="project_title" class="admin-select w-44" placeholder="Project title (optional)">
                                    <button type="submit" class="admin-action-btn">Accept</button>
                                </form>

                                <form method="post" action="requests.php" class="flex items-center gap-2" data-confirm-message="Reject this request?" data-confirm-text="Reject" data-cancel-text="Cancel" data-confirm-input="textarea" data-confirm-input-name="reject_reason" data-confirm-input-label="Reject reason" data-confirm-input-placeholder="Why is this request being rejected?" data-confirm-require-input="true">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="reject_request">
                                    <input type="hidden" name="request_id" value="<?php echo $requestId; ?>">
                                    <button type="submit" class="admin-action-btn admin-danger-btn">Reject</button>
                                </form>
                            <?php else: ?>
                                <span class="text-xs uppercase tracking-[0.12em] text-mist/75">No pending action</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if (is_array($selectedRequest)): ?>
    <section class="mt-6 rounded-2xl border border-white/12 bg-black/22 p-5">
        <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Request Details #<?php echo (int) ($selectedRequest['id'] ?? 0); ?></p>
        <div class="mt-4 grid gap-2 text-sm text-mist/82 md:grid-cols-2">
            <p><span class="text-mint/85">User ID:</span> <?php echo (int) ($selectedRequest['user_id'] ?? 0); ?></p>
            <p><span class="text-mint/85">Client:</span> <?php echo htmlspecialchars(trim(((string) ($selectedRequest['first_name'] ?? '')) . ' ' . ((string) ($selectedRequest['last_name'] ?? ''))), ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Email:</span> <?php echo htmlspecialchars((string) ($selectedRequest['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Phone:</span> <?php echo htmlspecialchars((string) ($selectedRequest['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Service:</span> <?php echo htmlspecialchars((string) ($selectedRequest['services'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Status:</span> <?php echo htmlspecialchars((string) ($selectedRequest['status'] ?? 'pending'), ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Event Date:</span> <?php echo htmlspecialchars((string) ($selectedRequest['event_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Location:</span> <?php echo htmlspecialchars((string) ($selectedRequest['location'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <p><span class="text-mint/85">Guest Count:</span> <?php echo htmlspecialchars((string) ($selectedRequest['guest_count'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="md:col-span-2"><span class="text-mint/85">Created:</span> <?php echo htmlspecialchars((string) ($selectedRequest['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="md:col-span-2"><span class="text-mint/85">Reject Reason:</span> <?php echo htmlspecialchars((string) ($selectedRequest['reject_reason'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="mt-4 rounded-xl border border-white/10 bg-black/24 p-4 text-sm text-mist/78">
            <p class="text-xs uppercase tracking-[0.14em] text-gold/85">Message</p>
            <p class="mt-2"><?php echo nl2br(htmlspecialchars((string) ($selectedRequest['message'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
        </div>
    </section>
<?php endif; ?>
<?php render_admin_panel_end(); ?>
