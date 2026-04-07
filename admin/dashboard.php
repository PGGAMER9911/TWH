<?php
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/sidebar.php';

require_admin_access('admin/dashboard.php', '../dashboard.php');
ensure_platform_extensions_schema();

$adminProfile = get_authenticated_user_profile();
$adminUser = [
    'name' => trim(((string) ($adminProfile['first_name'] ?? '')) . ' ' . ((string) ($adminProfile['last_name'] ?? ''))),
];
if ($adminUser['name'] === '' || $adminUser['name'] === '-') {
    $adminUser['name'] = 'Admin';
}

$stats = [
    'total_users' => 0,
    'total_projects' => 0,
    'active_projects' => 0,
    'completed_projects' => 0,
    'rejected_requests' => 0,
];

$statusCounts = [
    'planning' => 0,
    'shooting' => 0,
    'editing' => 0,
    'review' => 0,
    'delivered' => 0,
];

$growthLabels = [];
$growthTotals = [];

try {
    $pdo = get_pdo_connection();

    $userCountStmt = $pdo->prepare('SELECT COUNT(*) FROM users');
    $userCountStmt->execute();
    $stats['total_users'] = (int) $userCountStmt->fetchColumn();

    $projectCountStmt = $pdo->prepare('SELECT COUNT(*) FROM client_projects');
    $projectCountStmt->execute();
    $stats['total_projects'] = (int) $projectCountStmt->fetchColumn();

    $activeProjectCountStmt = $pdo->prepare("SELECT COUNT(*) FROM client_projects WHERE status <> 'delivered'");
    $activeProjectCountStmt->execute();
    $stats['active_projects'] = (int) $activeProjectCountStmt->fetchColumn();

    $completedProjectCountStmt = $pdo->prepare("SELECT COUNT(*) FROM client_projects WHERE status = 'delivered'");
    $completedProjectCountStmt->execute();
    $stats['completed_projects'] = (int) $completedProjectCountStmt->fetchColumn();

    $rejectedRequestsStmt = $pdo->prepare("SELECT COUNT(*) FROM contact_requests WHERE status = 'rejected'");
    $rejectedRequestsStmt->execute();
    $stats['rejected_requests'] = (int) $rejectedRequestsStmt->fetchColumn();

    $statusBreakdownStmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM client_projects GROUP BY status');
    $statusBreakdownStmt->execute();
    foreach ($statusBreakdownStmt->fetchAll() as $row) {
        $status = strtolower(trim((string) ($row['status'] ?? '')));
        if (array_key_exists($status, $statusCounts)) {
            $statusCounts[$status] = (int) ($row['total'] ?? 0);
        }
    }

    $growthStmt = $pdo->prepare('SELECT DATE_FORMAT(created_at, "%Y-%m") AS period, COUNT(*) AS total FROM client_projects GROUP BY period ORDER BY period ASC LIMIT 18');
    $growthStmt->execute();
    foreach ($growthStmt->fetchAll() as $row) {
        $period = (string) ($row['period'] ?? '');
        $total = (int) ($row['total'] ?? 0);
        if ($period === '') {
            continue;
        }

        $dt = DateTime::createFromFormat('Y-m', $period);
        $growthLabels[] = $dt instanceof DateTime ? $dt->format('M Y') : $period;
        $growthTotals[] = $total;
    }
} catch (Throwable $_error) {
    // Keep defaults if dashboard analytics cannot be loaded.
}

if (count($growthLabels) === 0) {
    $growthLabels = ['No Data'];
    $growthTotals = [0];
}

render_admin_panel_start('Admin Dashboard | The Wedding House', 'dashboard', $adminUser);
?>
<section>
    <p class="text-xs uppercase tracking-[0.26em] text-gold/85">Admin Dashboard</p>
    <h1 class="mt-2 font-display text-4xl text-cloud md:text-5xl">Freelancing System Analytics</h1>
    <p class="mt-3 max-w-3xl text-sm text-mist/78">Track growth, workload, and request decisions from one command center.</p>
</section>

<section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    <article class="admin-stat-card">
        <p>Total Users</p>
        <h2><?php echo (int) $stats['total_users']; ?></h2>
    </article>
    <article class="admin-stat-card">
        <p>Total Projects</p>
        <h2><?php echo (int) $stats['total_projects']; ?></h2>
    </article>
    <article class="admin-stat-card">
        <p>Active Projects</p>
        <h2><?php echo (int) $stats['active_projects']; ?></h2>
    </article>
    <article class="admin-stat-card">
        <p>Completed Projects</p>
        <h2><?php echo (int) $stats['completed_projects']; ?></h2>
    </article>
    <article class="admin-stat-card">
        <p>Rejected Requests</p>
        <h2><?php echo (int) $stats['rejected_requests']; ?></h2>
    </article>
</section>

<section class="mt-8 grid gap-4 md:grid-cols-4">
    <a href="users.php" class="admin-quick-link">Manage Users</a>
    <a href="requests.php" class="admin-quick-link">Manage Requests</a>
    <a href="projects.php" class="admin-quick-link">Manage Projects</a>
    <a href="messages.php" class="admin-quick-link">Open Messages</a>
</section>

<section class="mt-8 grid gap-6 xl:grid-cols-[0.92fr_1.08fr]">
    <article class="rounded-2xl border border-white/12 bg-black/22 p-5">
        <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Project Status Split</p>
        <div class="mt-4 h-[300px]">
            <canvas id="projectStatusChart" aria-label="Project status chart" role="img"></canvas>
        </div>
    </article>

    <article class="rounded-2xl border border-white/12 bg-black/22 p-5">
        <p class="text-xs uppercase tracking-[0.2em] text-gold/85">Projects Growth</p>
        <div class="mt-4 h-[300px]">
            <canvas id="projectGrowthChart" aria-label="Project growth chart" role="img"></canvas>
        </div>
    </article>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    (function () {
        if (typeof window.Chart === 'undefined') {
            return;
        }

        const statusLabels = ['planning', 'shooting', 'editing', 'review', 'delivered'];
        const statusData = <?php echo json_encode(array_values($statusCounts), JSON_UNESCAPED_SLASHES); ?>;

        const statusContext = document.getElementById('projectStatusChart');
        if (statusContext) {
            new window.Chart(statusContext, {
                type: 'pie',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusData,
                        backgroundColor: ['#7ca98f', '#66a38a', '#2f7370', '#d8b87a', '#9f8657'],
                        borderColor: '#0b221f',
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: {
                                color: '#eef6f3',
                                font: { size: 11 },
                            },
                        },
                    },
                },
            });
        }

        const growthContext = document.getElementById('projectGrowthChart');
        if (growthContext) {
            new window.Chart(growthContext, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($growthLabels, JSON_UNESCAPED_SLASHES); ?>,
                    datasets: [{
                        label: 'Projects',
                        data: <?php echo json_encode($growthTotals, JSON_UNESCAPED_SLASHES); ?>,
                        borderColor: '#d8b87a',
                        backgroundColor: 'rgba(216, 184, 122, 0.15)',
                        pointBackgroundColor: '#dfeeea',
                        pointBorderColor: '#1f4f4f',
                        borderWidth: 2,
                        tension: 0.28,
                        fill: true,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            ticks: { color: '#eef6f3' },
                            grid: { color: 'rgba(255,255,255,0.07)' },
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { color: '#eef6f3', precision: 0 },
                            grid: { color: 'rgba(255,255,255,0.07)' },
                        },
                    },
                    plugins: {
                        legend: {
                            labels: { color: '#eef6f3' },
                        },
                    },
                },
            });
        }
    })();
</script>
<?php render_admin_panel_end(); ?>
