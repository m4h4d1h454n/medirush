<?php
/**
 * MediRush.BD — Medicine Details (list)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

$search = trim($_GET['q'] ?? '');
$view   = ($_GET['view'] ?? 'active') === 'deleted' ? 'deleted' : 'active';

// Only admins manage the deleted/restore workflow.
if ($view === 'deleted' && current_role() !== 'admin') {
    $view = 'active';
}

$statusValue = $view === 'deleted' ? 0 : 1;

$sql = 'SELECT id, brand_name, generic_name, company_name, mrp, tp_vat, indication, dose, status
        FROM medicines
        WHERE status = :status';
$params = [':status' => $statusValue];

if ($search !== '') {
    $sql .= ' AND (brand_name LIKE :s1 OR generic_name LIKE :s2 OR company_name LIKE :s3)';
    $term = '%' . $search . '%';
    $params[':s1'] = $term;
    $params[':s2'] = $term;
    $params[':s3'] = $term;
}

$sql .= ' ORDER BY id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$medicines = $stmt->fetchAll();

/**
 * Shared action buttons (Edit/Delete for active, Restore for deleted),
 * used by both the desktop table and the mobile card layout below.
 * $mobile=true renders full-width stacked buttons matching the client cards style.
 */
function medicine_actions(array $m, string $view, bool $mobile = false): void
{
    $btn = $mobile
        ? 'flex-1 text-center px-3 py-2 rounded text-xs font-semibold transition-colors duration-200'
        : 'px-3 py-1 rounded-lg text-xs font-semibold transition-colors duration-200';
    $wrap = $mobile ? 'flex-1' : '';

    if ($view === 'active' && in_array(current_role(), ['admin', 'editor'], true)): ?>
        <a href="edit_medicine.php?id=<?= (int)$m['id'] ?>"
           class="<?= $btn ?> bg-yellow-500 text-white hover:bg-yellow-600 <?= $mobile ? '' : '' ?>">
            Edit
        </a>
        <form method="POST" action="delete_medicine.php" onsubmit="return confirm('Move this medicine to Deleted?');" class="<?= $wrap ?>">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button type="submit" class="<?= $btn ?> <?= $mobile ? 'w-full' : '' ?> bg-red-600 text-white hover:bg-red-700">
                Delete
            </button>
        </form>
    <?php elseif ($view === 'deleted' && current_role() === 'admin'): ?>
        <form method="POST" action="restore_medicine.php" onsubmit="return confirm('Restore this medicine to the active list?');" class="<?= $mobile ? 'w-full' : '' ?>">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button type="submit" class="<?= $btn ?> <?= $mobile ? 'w-full' : '' ?> bg-green-600 text-white hover:bg-green-700">
                Restore
            </button>
        </form>
    <?php else: ?>
        <span class="text-slate-300">—</span>
    <?php endif;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle  = 'Medicine Details';
$activePage = 'medicines';
require __DIR__ . '/partials/layout_top.php';
?>

        <?php if ($flash): ?>
            <div class="bg-green-100 text-green-800 text-sm rounded-lg p-3 mb-4">
                <?= h($flash) ?>
            </div>
        <?php endif; ?>

        <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
            <h2 class="text-xl font-bold text-slate-800">Medicine Details</h2>

            <!-- View tabs -->
            <div class="flex gap-2">
                <a href="medicines.php?view=active"
                   class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors duration-200
                          <?= $view === 'active' ? 'bg-red-700 text-white' : 'bg-white text-slate-600 border border-slate-200' ?>">
                    Active Medicines
                </a>
                <?php if (current_role() === 'admin'): ?>
                    <a href="medicines.php?view=deleted"
                       class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors duration-200
                              <?= $view === 'deleted' ? 'bg-red-600 text-white' : 'bg-white text-slate-600 border border-slate-200' ?>">
                        Deleted Medicines
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <form method="GET" action="medicines.php" class="relative w-full sm:max-w-md">
                <input type="hidden" name="view" value="<?= h($view) ?>">
                <input type="text" name="q" value="<?= h($search) ?>"
                       placeholder="Search brand, generic, or company..."
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500">
            </form>

            <?php if ($view === 'active' && in_array(current_role(), ['admin', 'editor'], true)): ?>
                <a href="add_medicine.php"
                   class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-green-700 whitespace-nowrap text-center transition-colors duration-200">
                    + Add Medicine
                </a>
            <?php endif; ?>
        </div>

        <!-- Desktop / tablet table (sm and up) -->
        <div class="hidden sm:block bg-white shadow-sm border border-slate-200 rounded-xl overflow-x-auto">
            <table class="min-w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Brand Name</th>
                        <th class="px-4 py-3">Generic Name</th>
                        <th class="px-4 py-3">Company</th>
                        <th class="px-4 py-3">Dose</th>
                        <th class="px-4 py-3 text-right">MRP</th>
                        <th class="px-4 py-3 text-right">TP + Vat</th>
                        <th class="px-4 py-3">Indication</th>
                        <th class="px-4 py-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$medicines): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-6 text-center text-slate-400">No medicines found.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($medicines as $m): ?>
                        <tr class="hover:bg-slate-50 transition-colors duration-200">
                            <td class="px-4 py-3 font-medium text-red-700"><?= h($m['brand_name']) ?></td>
                            <td class="px-4 py-3"><?= h($m['generic_name']) ?></td>
                            <td class="px-4 py-3"><?= h($m['company_name']) ?></td>
                            <td class="px-4 py-3"><?= h($m['dose']) ?></td>
                            <td class="px-4 py-3 text-right">৳ <?= number_format((float)$m['mrp'], 2) ?></td>
                            <td class="px-4 py-3 text-right">৳ <?= number_format((float)$m['tp_vat'], 2) ?></td>
                            <td class="px-4 py-3 max-w-xs truncate" title="<?= h($m['indication']) ?>"><?= h($m['indication']) ?></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-2">
                                    <?php medicine_actions($m, $view); ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile card list (below sm) -->
        <div class="sm:hidden space-y-3">
            <?php if (!$medicines): ?>
                <div class="bg-white rounded-lg shadow p-6 text-center text-slate-400 text-sm">
                    No medicines found.
                </div>
            <?php endif; ?>
            <?php foreach ($medicines as $m): ?>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-start justify-between mb-2 gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-800 truncate"><?= h($m['brand_name']) ?></p>
                            <?php if ($m['generic_name']): ?>
                                <p class="text-xs text-slate-400 truncate"><?= h($m['generic_name']) ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="text-sm font-semibold text-slate-700 whitespace-nowrap">
                            ৳ <?= number_format((float)$m['mrp'], 2) ?>
                        </span>
                    </div>

                    <dl class="text-sm text-slate-600 space-y-1 mb-3">
                        <?php if ($m['company_name']): ?>
                            <div class="flex gap-2"><dt class="text-slate-400 w-24 flex-shrink-0">Company</dt><dd class="truncate"><?= h($m['company_name']) ?></dd></div>
                        <?php endif; ?>
                        <?php if ($m['dose']): ?>
                            <div class="flex gap-2"><dt class="text-slate-400 w-24 flex-shrink-0">Dose</dt><dd><?= h($m['dose']) ?></dd></div>
                        <?php endif; ?>
                        <div class="flex gap-2"><dt class="text-slate-400 w-24 flex-shrink-0">TP + Vat</dt><dd>৳ <?= number_format((float)$m['tp_vat'], 2) ?></dd></div>
                        <?php if ($m['indication']): ?>
                            <div class="flex gap-2"><dt class="text-slate-400 w-24 flex-shrink-0">Indication</dt><dd class="truncate"><?= h($m['indication']) ?></dd></div>
                        <?php endif; ?>
                    </dl>

                    <div class="flex gap-2">
                        <?php medicine_actions($m, $view, true); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="text-xs text-slate-400 mt-3"><?= count($medicines) ?> record(s) shown.</p>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
