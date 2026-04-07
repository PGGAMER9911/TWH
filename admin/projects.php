<?php
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/sidebar.php';

require_admin_access('admin/projects.php', '../dashboard.php');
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'update_status') {
            $projectId = (int) ($_POST['project_id'] ?? 0);
            $status = strtolower(trim((string) ($_POST['status'] ?? 'planning')));
            $progressPercent = max(0, min(100, (int) ($_POST['progress_percent'] ?? 0)));
            $allowedStatuses = ['planning', 'shooting', 'editing', 'review', 'delivered'];

            if ($projectId <= 0 || !in_array($status, $allowedStatuses, true)) {
                $error = 'Invalid project status update request.';
            } else {
                try {
                    $pdo = get_pdo_connection();

                    $existingStmt = $pdo->prepare('SELECT status, progress_percent FROM client_projects WHERE id = ? LIMIT 1');
                    $existingStmt->execute([$projectId]);
                    $existing = $existingStmt->fetch();

                    $statusStmt = $pdo->prepare('UPDATE client_projects SET status = ?, progress_percent = ?, updated_at = NOW() WHERE id = ? LIMIT 1');
                    $statusStmt->execute([$status, $progressPercent, $projectId]);

                    if (is_array($existing)) {
                        $oldStatus = strtolower(trim((string) ($existing['status'] ?? '')));
                        $oldProgress = (int) ($existing['progress_percent'] ?? 0);

                        if ($oldStatus !== $status || $oldProgress !== $progressPercent) {
                            $updateStmt = $pdo->prepare('INSERT INTO project_updates (project_id, title, body) VALUES (?, ?, ?)');
                            $updateStmt->execute([
                                $projectId,
                                'Project Progress Updated',
                                'Status: ' . $oldStatus . ' -> ' . $status . '. Progress: ' . $oldProgress . '% -> ' . $progressPercent . '%.',
                            ]);
                        }
                    }

                    header('Location: projects.php?msg=' . rawurlencode('Project status updated.'), true, 302);
                    exit;
                } catch (Throwable $_error) {
                    $error = 'Unable to update project status right now.';
                }
            }
        }
    }
}

$projects = [];
try {
    $pdo = get_pdo_connection();
    $projectsStmt = $pdo->prepare(
        'SELECT p.id, p.user_id, p.title, p.status, p.progress_percent, p.updated_at, u.role AS user_role, '
        . '(SELECT cr.services FROM contact_requests cr WHERE cr.user_id = p.user_id ORDER BY cr.created_at DESC LIMIT 1) AS project_type '
        . 'FROM client_projects p '
        . 'LEFT JOIN users u ON u.id = p.user_id '
        . 'ORDER BY p.updated_at DESC, p.id DESC'
    );
    $projectsStmt->execute();
    $projects = $projectsStmt->fetchAll();
} catch (Throwable $_error) {
    $error = $error !== '' ? $error : 'Unable to load projects right now.';
}

render_admin_panel_start('Admin Projects | The Wedding House', 'projects', $adminUser);
?>
<section>
    <p class="text-xs uppercase tracking-[0.26em] text-gold/85">Project Management</p>
    <h1 class="mt-2 font-display text-4xl text-cloud md:text-5xl">Manage all projects</h1>
</section>

<?php if ($flash !== ''): ?>
    <p class="mt-6 rounded-xl border border-emerald-300/35 bg-emerald-300/12 px-4 py-3 text-sm text-emerald-100"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="mt-6 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<section class="mt-6 rounded-2xl border border-white/12 bg-black/22 p-4">
    <div class="admin-table-controls" data-table-controls="projects-table">
        <input type="search" data-table-search class="admin-select admin-table-search" placeholder="Search by title, status, type...">
        <select data-table-filter="status" class="admin-select admin-filter-select">
            <option value="">All Status</option>
            <option value="planning">planning</option>
            <option value="shooting">shooting</option>
            <option value="editing">editing</option>
            <option value="review">review</option>
            <option value="delivered">delivered</option>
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
        <select data-table-filter="progressstate" class="admin-select admin-filter-select">
            <option value="">All Progress</option>
            <option value="0-25">0-25%</option>
            <option value="26-75">26-75%</option>
            <option value="76-100">76-100%</option>
        </select>
    </div>
</section>

<section class="mt-6 overflow-hidden rounded-2xl border border-white/12 bg-black/22">
    <div class="overflow-x-auto">
        <table class="admin-table w-full min-w-[1080px]" data-table-id="projects-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User ID</th>
                    <th>Project</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Progress</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($projects as $project): ?>
                <?php
                $projectId = (int) ($project['id'] ?? 0);
                $projectStatus = strtolower(trim((string) ($project['status'] ?? 'planning')));
                $progressPercent = max(0, min(100, (int) ($project['progress_percent'] ?? 0)));
                $projectType = strtolower(trim((string) ($project['project_type'] ?? '')));
                if ($projectType === '') {
                    $projectType = 'not specified';
                }
                $userRole = normalize_user_role((string) ($project['user_role'] ?? 'user'));
                $progressState = $progressPercent <= 25 ? '0-25' : ($progressPercent <= 75 ? '26-75' : '76-100');
                ?>
                <tr data-status="<?php echo htmlspecialchars($projectStatus, ENT_QUOTES, 'UTF-8'); ?>" data-role="<?php echo htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8'); ?>" data-projecttype="<?php echo htmlspecialchars($projectType, ENT_QUOTES, 'UTF-8'); ?>" data-progressstate="<?php echo htmlspecialchars($progressState, ENT_QUOTES, 'UTF-8'); ?>">
                    <td><?php echo $projectId; ?></td>
                    <td><?php echo (int) ($project['user_id'] ?? 0); ?></td>
                    <td><?php echo htmlspecialchars((string) ($project['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($projectType, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <form method="post" action="projects.php" class="flex items-center gap-2" data-confirm-message="Save this project status update?" data-confirm-text="Save" data-cancel-text="Cancel">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="project_id" value="<?php echo $projectId; ?>">
                            <input type="hidden" name="progress_percent" value="<?php echo $progressPercent; ?>">
                            <select name="status" class="admin-select">
                                <option value="planning" <?php echo $projectStatus === 'planning' ? 'selected' : ''; ?>>planning</option>
                                <option value="shooting" <?php echo $projectStatus === 'shooting' ? 'selected' : ''; ?>>shooting</option>
                                <option value="editing" <?php echo $projectStatus === 'editing' ? 'selected' : ''; ?>>editing</option>
                                <option value="review" <?php echo $projectStatus === 'review' ? 'selected' : ''; ?>>review</option>
                                <option value="delivered" <?php echo $projectStatus === 'delivered' ? 'selected' : ''; ?>>delivered</option>
                            </select>
                            <button type="submit" class="admin-action-btn">Save</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" action="projects.php" class="flex items-center gap-2" data-confirm-message="Save this progress update?" data-confirm-text="Save" data-cancel-text="Cancel">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="project_id" value="<?php echo $projectId; ?>">
                            <input type="hidden" name="status" value="<?php echo htmlspecialchars($projectStatus, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="number" name="progress_percent" min="0" max="100" class="admin-select w-24" value="<?php echo $progressPercent; ?>">
                            <button type="submit" class="admin-action-btn">Save</button>
                        </form>
                    </td>
                    <td><a href="project-view.php?id=<?php echo $projectId; ?>" class="admin-action-btn">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php render_admin_panel_end(); ?>
