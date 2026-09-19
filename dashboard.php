<?php
/**
 * MediRush.BD — Dashboard
 * Viewable by all authenticated roles (admin/editor/viewer).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

// ---- Card 1: Top 10 clients by total spend (active clients only) ----
$topClients = $pdo->query("
    SELECT c.client_code, c.name, SUM(m.medicine_value) AS total_spend
    FROM clients c
    JOIN medical_details m ON m.client_id = c.id
    WHERE c.status = 1
    GROUP BY c.id, c.client_code, c.name
    ORDER BY total_spend DESC
    LIMIT 10
")->fetchAll();

// ---- Card 2: Top 10 selling medicine ----
// Note: `medications` is stored as free-text per record (no separate medicine
// table in the schema), so grouping is done on the exact medications text.
$topMedicine = $pdo->query("
    SELECT m.medications,
           COUNT(*) AS total_orders,
           SUM(m.medicine_value) AS total_revenue
    FROM medical_details m
    JOIN clients c ON c.id = m.client_id
    WHERE c.status = 1
      AND m.medications IS NOT NULL
      AND m.medications != ''
    GROUP BY m.medications
    ORDER BY total_revenue DESC
    LIMIT 10
")->fetchAll();

// ---- Helper: build a continuous list of the last 7 days (oldest -> newest) ----
function last7Days(): array
{
    $days = [];
    for ($i = 6; $i >= 0; $i--) {
        $days[] = date('Y-m-d', strtotime("-{$i} days"));
    }
    return $days;
}

$days = last7Days();
$startDate = $days[0];

// ---- Card 3: Daywise sell (revenue) for the last 7 days ----
$stmt = $pdo->prepare("
    SELECT DATE(m.created_at) AS d, SUM(m.medicine_value) AS total
    FROM medical_details m
    WHERE m.created_at >= :start
    GROUP BY DATE(m.created_at)
");
$stmt->execute([':start' => $startDate . ' 00:00:00']);
$sellByDay = [];
foreach ($stmt->fetchAll() as $row) {
    $sellByDay[$row['d']] = (float)$row['total'];
}

$sellSeries = [];
foreach ($days as $d) {
    $sellSeries[] = $sellByDay[$d] ?? 0.0;
}

// ---- Card 4: Daywise new (active) client registrations for the last 7 days ----
$stmt = $pdo->prepare("
    SELECT DATE(created_at) AS d, COUNT(*) AS cnt
    FROM clients
    WHERE created_at >= :start
    GROUP BY DATE(created_at)
");
$stmt->execute([':start' => $startDate . ' 00:00:00']);
$clientsByDay = [];
foreach ($stmt->fetchAll() as $row) {
    $clientsByDay[$row['d']] = (int)$row['cnt'];
}

$clientSeries = [];
foreach ($days as $d) {
    $clientSeries[] = $clientsByDay[$d] ?? 0;
}

// Friendlier day labels for the charts (e.g. "Jul 24")
$dayLabels = array_map(static fn(string $d) => date('M j', strtotime($d)), $days);

// ---- Medicine Details summary analytics ----
$medStats = $pdo->query("
    SELECT
        COUNT(*) AS total_medicines,
        COUNT(DISTINCT NULLIF(company_name, '')) AS total_companies,
        COALESCE(AVG(mrp), 0) AS avg_mrp,
        COALESCE(AVG(tp_vat), 0) AS avg_tp_vat
    FROM medicines
    WHERE status = 1
")->fetch();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/partials/layout_top.php';
?>

        <?php if ($flash): ?>
            <div class="bg-green-100 text-green-800 text-sm rounded-lg p-3 mb-4">
                <?= h($flash) ?>
            </div>
        <?php endif; ?>

        <h2 class="text-xl font-bold text-slate-800 mb-4">Dashboard</h2>

        <!-- Medicine Details summary analytics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <p class="text-xs font-semibold text-slate-400 uppercase mb-1">Total Medicines</p>
                <p class="text-2xl font-bold text-slate-800"><?= (int)$medStats['total_medicines'] ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <p class="text-xs font-semibold text-slate-400 uppercase mb-1">Companies</p>
                <p class="text-2xl font-bold text-slate-800"><?= (int)$medStats['total_companies'] ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <p class="text-xs font-semibold text-slate-400 uppercase mb-1">Avg. MRP</p>
                <p class="text-2xl font-bold text-slate-800">৳ <?= number_format((float)$medStats['avg_mrp'], 2) ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <p class="text-xs font-semibold text-slate-400 uppercase mb-1">Avg. TP + Vat</p>
                <p class="text-2xl font-bold text-slate-800">৳ <?= number_format((float)$medStats['avg_tp_vat'], 2) ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

            <!-- Card 1: Top 10 Clients -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <h3 class="text-sm font-semibold text-slate-700 uppercase mb-3">Top 10 Clients</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left">
                        <thead class="text-slate-400 text-xs uppercase">
                            <tr>
                                <th class="py-1.5 pr-3">Code</th>
                                <th class="py-1.5 pr-3">Name</th>
                                <th class="py-1.5 text-right">Total Spend</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (!$topClients): ?>
                                <tr><td colspan="3" class="py-4 text-center text-slate-400">No data yet.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($topClients as $tc): ?>
                                <tr class="hover:bg-slate-50 transition-colors duration-200">
                                    <td class="py-2 pr-3 font-medium text-red-700"><?= h($tc['client_code']) ?></td>
                                    <td class="py-2 pr-3 text-slate-700"><?= h($tc['name']) ?></td>
                                    <td class="py-2 text-right font-semibold text-slate-700">
                                        ৳ <?= number_format((float)$tc['total_spend'], 2) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Card 2: Top 10 Selling Medicine -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <h3 class="text-sm font-semibold text-slate-700 uppercase mb-3">Top 10 Selling Medicine</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left">
                        <thead class="text-slate-400 text-xs uppercase">
                            <tr>
                                <th class="py-1.5 pr-3">Medication</th>
                                <th class="py-1.5 pr-3 text-right">Orders</th>
                                <th class="py-1.5 text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (!$topMedicine): ?>
                                <tr><td colspan="3" class="py-4 text-center text-slate-400">No data yet.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($topMedicine as $tm): ?>
                                <tr class="hover:bg-slate-50 transition-colors duration-200">
                                    <td class="py-2 pr-3 text-slate-700 max-w-[180px] truncate" title="<?= h($tm['medications']) ?>">
                                        <?= h($tm['medications']) ?>
                                    </td>
                                    <td class="py-2 pr-3 text-right text-slate-700"><?= (int)$tm['total_orders'] ?></td>
                                    <td class="py-2 text-right font-semibold text-slate-700">
                                        ৳ <?= number_format((float)$tm['total_revenue'], 2) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Card 3: Daywise Sell Graph -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <h3 class="text-sm font-semibold text-slate-700 uppercase mb-3">Daywise Sell Graph</h3>
                <canvas id="sellChart" height="180"></canvas>
            </div>

            <!-- Card 4: Daywise Client Graph -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <h3 class="text-sm font-semibold text-slate-700 uppercase mb-3">Daywise Client Graph</h3>
                <canvas id="clientChart" height="180"></canvas>
            </div>

        </div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    var dayLabels    = <?= json_encode($dayLabels, JSON_THROW_ON_ERROR) ?>;
    var sellSeries   = <?= json_encode($sellSeries, JSON_THROW_ON_ERROR) ?>;
    var clientSeries = <?= json_encode($clientSeries, JSON_THROW_ON_ERROR) ?>;

    if (typeof Chart === 'undefined') {
        ['sellChart', 'clientChart'].forEach(function (id) {
            document.getElementById(id).replaceWith(
                Object.assign(document.createElement('p'), {
                    className: 'text-sm text-slate-400 text-center py-8',
                    textContent: 'Chart library failed to load (blocked by browser or network). Try disabling tracking prevention for this site, or check your connection.'
                })
            );
        });
    } else {
        new Chart(document.getElementById('sellChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: dayLabels,
                datasets: [{
                    label: 'Revenue (৳)',
                    data: sellSeries,
                    borderColor: '#b91c1c',
                    backgroundColor: 'rgba(185, 28, 28, 0.12)',
                    tension: 0.3,
                    fill: true,
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });

        new Chart(document.getElementById('clientChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: dayLabels,
                datasets: [{
                    label: 'New Clients',
                    data: clientSeries,
                    backgroundColor: '#dc2626',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
</script>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
