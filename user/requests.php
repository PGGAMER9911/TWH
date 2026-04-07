<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/data.php';

if (!is_user_authenticated()) {
    redirect_to_login_with_return('user/requests.php');
}

ensure_platform_extensions_schema();

if (is_admin_user()) {
    header('Location: ../admin/requests.php', true, 302);
    exit;
}

$userId = get_authenticated_user_id();
if ($userId <= 0) {
    redirect_to_login_with_return('user/requests.php');
}

$profile = get_authenticated_user_profile();
if (!is_array($profile)) {
    clear_authenticated_user();
    redirect_to_login_with_return('user/requests.php');
}

$clientName = trim(((string) ($profile['first_name'] ?? '')) . ' ' . ((string) ($profile['last_name'] ?? '')));
if ($clientName === '' || $clientName === '-') {
    $clientName = 'Client';
}

$requests = [];
$error = '';

try {
    $pdo = get_pdo_connection();
    $requestsStmt = $pdo->prepare(
        'SELECT id, services, status, reject_reason, created_at, status_updated_at '
        . 'FROM contact_requests WHERE user_id = ? ORDER BY created_at DESC'
    );
    $requestsStmt->execute([$userId]);
    $requests = $requestsStmt->fetchAll();
} catch (Throwable $_error) {
    $error = 'Unable to load your requests right now.';
}

render_page_start('My Requests | The Wedding House', 'dashboard');
?>
<section class="relative overflow-hidden py-16 md:py-20">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_14%_20%,rgba(216,184,122,0.2),transparent_42%),radial-gradient(circle_at_82%_25%,rgba(83,140,122,0.24),transparent_48%)]"></div>
    <div class="relative mx-auto w-[min(1240px,94vw)]">
        <p class="mb-3 text-xs uppercase tracking-[0.3em] text-gold/90">Client Requests</p>
        <h1 class="font-display text-4xl text-cloud sm:text-5xl md:text-6xl">Request History, <?php echo htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p class="mt-4 max-w-2xl text-mist/80">Track each request with status visibility and rejection reason details.</p>
    </div>
</section>

<section class="relative pb-24 md:pb-28">
    <div class="mx-auto grid w-[min(1240px,94vw)] gap-6 lg:grid-cols-[0.24fr_0.76fr]">
        <aside class="rounded-3xl border border-white/12 bg-white/[0.04] p-4 md:p-5">
            <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Dashboard</p>
            <nav class="mt-4 grid gap-2">
                <a href="../dashboard.php" class="dashboard-side-link">Dashboard</a>
                <a href="requests.php" class="dashboard-side-link is-active">My Requests</a>
                <a href="chat.php" class="dashboard-side-link">Chat</a>
            </nav>
        </aside>

        <div>
            <?php if ($error !== ''): ?>
                <p class="rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <section class="rounded-2xl border border-white/12 bg-black/22 p-4">
                <div class="admin-table-controls" data-table-controls="user-requests-table">
                    <input type="search" data-table-search class="admin-select admin-table-search" placeholder="Search by service, status, reason...">
                    <select data-table-filter="status" class="admin-select admin-filter-select">
                        <option value="">All Status</option>
                        <option value="pending">pending</option>
                        <option value="accepted">accepted</option>
                        <option value="rejected">rejected</option>
                    </select>
                </div>
            </section>

            <section class="mt-6 overflow-hidden rounded-2xl border border-white/12 bg-black/22">
                <div class="overflow-x-auto">
                    <table class="admin-table w-full min-w-[760px]" data-table-id="user-requests-table">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!is_array($requests) || count($requests) === 0): ?>
                            <tr>
                                <td colspan="4" class="text-sm text-mist/74">No requests found yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($requests as $request): ?>
                                <?php
                                $status = strtolower(trim((string) ($request['status'] ?? 'pending')));
                                if (!in_array($status, ['pending', 'accepted', 'rejected'], true)) {
                                    $status = 'pending';
                                }
                                $reason = trim((string) ($request['reject_reason'] ?? ''));
                                if ($status === 'rejected' && $reason === '') {
                                    $reason = 'No reason provided';
                                }
                                $statusDate = (string) ($request['status_updated_at'] ?? '');
                                if ($statusDate === '') {
                                    $statusDate = (string) ($request['created_at'] ?? '');
                                }
                                ?>
                                <tr data-status="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
                                    <td><?php echo htmlspecialchars((string) ($request['services'] ?? 'not specified'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($statusDate, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($status === 'rejected' ? $reason : '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</section>

<script src="<?php echo htmlspecialchars(app_url('assets/js/admin-panel.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
<?php render_page_end(); ?>
