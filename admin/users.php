<?php
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/sidebar.php';

require_admin_access('admin/users.php', '../dashboard.php');
ensure_platform_extensions_schema();

$adminProfile = get_authenticated_user_profile();
$adminUser = [
    'name' => trim(((string) ($adminProfile['first_name'] ?? '')) . ' ' . ((string) ($adminProfile['last_name'] ?? ''))),
];
if ($adminUser['name'] === '' || $adminUser['name'] === '-') {
    $adminUser['name'] = 'Admin';
}

$currentAdminId = get_authenticated_user_id();
$csrfToken = generate_csrf_token();
$flash = trim((string) ($_GET['msg'] ?? ''));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $targetUserId = (int) ($_POST['user_id'] ?? 0);

        if ($targetUserId <= 0) {
            $error = 'Invalid user selected.';
        } else {
            try {
                $pdo = get_pdo_connection();

                if ($action === 'delete_user') {
                    if ($targetUserId === $currentAdminId) {
                        $error = 'You cannot delete your own admin account.';
                    } else {
                        $deleteStmt = $pdo->prepare('DELETE FROM users WHERE id = ? LIMIT 1');
                        $deleteStmt->execute([$targetUserId]);
                        header('Location: users.php?msg=' . rawurlencode('User deleted successfully.'), true, 302);
                        exit;
                    }
                }

                if ($action === 'change_role') {
                    $newRole = normalize_user_role((string) ($_POST['role'] ?? 'user'));
                    if ($targetUserId === $currentAdminId && $newRole !== 'admin') {
                        $error = 'You cannot remove your own admin role.';
                    } else {
                        $roleForStorage = map_role_for_storage($newRole);
                        $roleStmt = $pdo->prepare('UPDATE users SET role = ?, updated_at = NOW() WHERE id = ? LIMIT 1');
                        $roleStmt->execute([$roleForStorage, $targetUserId]);
                        header('Location: users.php?msg=' . rawurlencode('User role updated successfully.'), true, 302);
                        exit;
                    }
                }

                if ($action === 'toggle_chat_attachments') {
                    $allowAttachments = (int) ($_POST['allow_attachments'] ?? 1) === 1 ? 1 : 0;
                    $attachStmt = $pdo->prepare('UPDATE users SET chat_attachments_allowed = ?, updated_at = NOW() WHERE id = ? LIMIT 1');
                    $attachStmt->execute([$allowAttachments, $targetUserId]);
                    header('Location: users.php?msg=' . rawurlencode('Attachment permission updated successfully.'), true, 302);
                    exit;
                }
            } catch (Throwable $_error) {
                $error = 'Unable to process user action right now.';
            }
        }
    }
}

$users = [];
try {
    $pdo = get_pdo_connection();
    $usersStmt = $pdo->prepare(
        'SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.is_active, u.created_at, u.chat_attachments_allowed, '
        . '(SELECT COUNT(*) FROM client_projects cp WHERE cp.user_id = u.id) AS total_projects, '
        . '(SELECT COUNT(*) FROM client_projects cp WHERE cp.user_id = u.id AND cp.status <> "delivered") AS active_projects, '
        . '(SELECT COUNT(*) FROM client_projects cp WHERE cp.user_id = u.id AND cp.status = "delivered") AS completed_projects '
        . 'FROM users u '
        . 'ORDER BY u.created_at DESC'
    );
    $usersStmt->execute();
    $users = $usersStmt->fetchAll();
} catch (Throwable $_error) {
    $error = $error !== '' ? $error : 'Unable to load users right now.';
}

render_admin_panel_start('Admin Users | The Wedding House', 'users', $adminUser);
?>
<section>
    <p class="text-xs uppercase tracking-[0.26em] text-gold/85">User Management</p>
    <h1 class="mt-2 font-display text-4xl text-cloud md:text-5xl">Manage all registered users</h1>
</section>

<?php if ($flash !== ''): ?>
    <p class="mt-6 rounded-xl border border-emerald-300/35 bg-emerald-300/12 px-4 py-3 text-sm text-emerald-100"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="mt-6 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<section class="mt-6 rounded-2xl border border-white/12 bg-black/22 p-4">
    <div class="admin-table-controls" data-table-controls="users-table">
        <input type="search" data-table-search class="admin-select admin-table-search" placeholder="Search by name, email, role...">
        <select data-table-filter="role" class="admin-select admin-filter-select">
            <option value="">All Roles</option>
            <option value="admin">Admin</option>
            <option value="user">User</option>
        </select>
        <select data-table-filter="state" class="admin-select admin-filter-select">
            <option value="">All States</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>
        <select data-table-filter="projectstate" class="admin-select admin-filter-select">
            <option value="">All Project States</option>
            <option value="has-active">Has Active Project</option>
            <option value="delivered-only">Delivered Only</option>
        </select>
        <select data-table-filter="attachments" class="admin-select admin-filter-select">
            <option value="">Attachment Permission</option>
            <option value="allowed">Allowed</option>
            <option value="blocked">Blocked</option>
        </select>
    </div>
</section>

<section class="mt-6 overflow-hidden rounded-2xl border border-white/12 bg-black/22">
    <div class="overflow-x-auto">
        <table class="admin-table w-full min-w-[1240px]" data-table-id="users-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Attachments</th>
                    <th>Total Projects</th>
                    <th>Active Projects</th>
                    <th>Completed Projects</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <?php
                $userId = (int) ($user['id'] ?? 0);
                $name = trim(((string) ($user['first_name'] ?? '')) . ' ' . ((string) ($user['last_name'] ?? '')));
                $displayRole = normalize_user_role((string) ($user['role'] ?? 'user'));
                $isActive = (int) ($user['is_active'] ?? 0) === 1;
                $attachmentsAllowed = (int) ($user['chat_attachments_allowed'] ?? 1) === 1;
                $activeProjects = (int) ($user['active_projects'] ?? 0);
                $completedProjects = (int) ($user['completed_projects'] ?? 0);
                $projectState = $activeProjects > 0 ? 'has-active' : ($completedProjects > 0 ? 'delivered-only' : 'none');
                ?>
                <tr data-role="<?php echo htmlspecialchars($displayRole, ENT_QUOTES, 'UTF-8'); ?>" data-state="<?php echo $isActive ? 'active' : 'inactive'; ?>" data-projectstate="<?php echo htmlspecialchars($projectState, ENT_QUOTES, 'UTF-8'); ?>" data-attachments="<?php echo $attachmentsAllowed ? 'allowed' : 'blocked'; ?>">
                    <td><?php echo $userId; ?></td>
                    <td><?php echo htmlspecialchars($name === '' ? 'User' : $name, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <form method="post" action="users.php" class="flex items-center gap-2">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="action" value="change_role">
                            <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                            <select name="role" class="admin-select">
                                <option value="user" <?php echo $displayRole === 'user' ? 'selected' : ''; ?>>user</option>
                                <option value="admin" <?php echo $displayRole === 'admin' ? 'selected' : ''; ?>>admin</option>
                            </select>
                            <button type="submit" class="admin-action-btn">Update</button>
                        </form>
                    </td>
                    <td><?php echo $isActive ? 'Active' : 'Inactive'; ?></td>
                    <td>
                        <form method="post" action="users.php" class="flex items-center gap-2" data-confirm-message="Save attachment permission change?" data-confirm-text="Save" data-cancel-text="Cancel">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="action" value="toggle_chat_attachments">
                            <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                            <select name="allow_attachments" class="admin-select">
                                <option value="1" <?php echo $attachmentsAllowed ? 'selected' : ''; ?>>allowed</option>
                                <option value="0" <?php echo !$attachmentsAllowed ? 'selected' : ''; ?>>blocked</option>
                            </select>
                            <button type="submit" class="admin-action-btn">Save</button>
                        </form>
                    </td>
                    <td><?php echo (int) ($user['total_projects'] ?? 0); ?></td>
                    <td><?php echo $activeProjects; ?></td>
                    <td><?php echo $completedProjects; ?></td>
                    <td><?php echo htmlspecialchars((string) ($user['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="messages.php?user=<?php echo $userId; ?>" class="admin-action-btn">Chat</a>
                            <form method="post" action="users.php" data-confirm-message="Delete this user account permanently?" data-confirm-text="Delete" data-cancel-text="Cancel">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                                <button type="submit" class="admin-action-btn admin-danger-btn">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php render_admin_panel_end(); ?>
