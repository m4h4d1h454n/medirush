<?php
/**
 * MediRush.BD — Client Management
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

// Build query — LEFT JOIN so a client with no medical record yet still shows.
$sql = "
    SELECT
        c.id,
        c.client_code,
        c.name,
        c.address,
        c.mobile,
        c.email,
        c.status,
        m.medications,
        m.medicine_value,
        m.payment_method,
        m.remarks
    FROM clients c
    LEFT JOIN medical_details m ON m.client_id = c.id
    WHERE c.status = :status
";

$params = [':status' => $statusValue];

// Live search across name, mobile, email, and medications.
// (Named placeholders can't repeat under PDO::ATTR_EMULATE_PREPARES => false,
// so each column gets its own bound copy of the same search term.)
if ($search !== '') {
    $sql .= " AND (c.name LIKE :search1
               OR c.mobile LIKE :search2
               OR c.email LIKE :search3
               OR m.medications LIKE :search4) ";
    $searchTerm = '%' . $search . '%';
    $params[':search1'] = $searchTerm;
    $params[':search2'] = $searchTerm;
    $params[':search3'] = $searchTerm;
    $params[':search4'] = $searchTerm;
}

$sql .= " ORDER BY c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// ---- AJAX branch: return rendered table rows + mobile cards as JSON, no full page ----
$isAjax = ($_GET['ajax'] ?? '') === '1';
if ($isAjax) {
    ob_start();
    require __DIR__ . '/partials/client_rows.php';
    $rowsHtml = ob_get_clean();

    ob_start();
    require __DIR__ . '/partials/client_cards.php';
    $cardsHtml = ob_get_clean();

    header('Content-Type: application/json');
    echo json_encode([
        'rows_html'  => $rowsHtml,
        'cards_html' => $cardsHtml,
        'count'      => count($rows),
    ]);
    exit;
}

// One-time flash message (e.g. after delete)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle  = 'Client Management';
$activePage = 'clients';
require __DIR__ . '/partials/layout_top.php';
?>

        <?php if ($flash): ?>
            <div class="bg-green-100 text-green-800 text-sm rounded-lg p-3 mb-4">
                <?= h($flash) ?>
            </div>
        <?php endif; ?>

        <!-- View tabs -->
        <div class="flex gap-2 mb-4">
            <a href="index.php?view=active"
               class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors duration-200
                      <?= $view === 'active' ? 'bg-red-700 text-white' : 'bg-white text-slate-600 border border-slate-200' ?>">
                Active Clients
            </a>
            <?php if (current_role() === 'admin'): ?>
                <a href="index.php?view=deleted"
                   class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors duration-200
                          <?= $view === 'deleted' ? 'bg-red-600 text-white' : 'bg-white text-slate-600 border border-slate-200' ?>">
                    Deleted Clients
                </a>
            <?php endif; ?>
        </div>

        <!-- Actions row -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div class="relative w-full sm:max-w-md">
                <input type="text" id="liveSearch" value="<?= h($search) ?>" autocomplete="off"
                       placeholder="Search by name, mobile, email, or medications..."
                       class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>

            <?php if ($view === 'active' && in_array(current_role(), ['admin', 'editor'], true)): ?>
                <a href="add_client.php"
                   class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-green-700 whitespace-nowrap text-center transition-colors duration-200">
                    + Add Client
                </a>
            <?php endif; ?>
        </div>

        <!-- Desktop / tablet table (sm and up) -->
        <div class="hidden sm:block bg-white shadow-sm border border-slate-200 rounded-xl overflow-x-auto">
            <table class="min-w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Address</th>
                        <th class="px-4 py-3">Mobile</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Medications</th>
                        <th class="px-4 py-3 text-right">Value</th>
                        <th class="px-4 py-3">Payment</th>
                        <th class="px-4 py-3">Remarks</th>
                        <th class="px-4 py-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody id="clientRows" class="divide-y divide-slate-100">
                    <?php require __DIR__ . '/partials/client_rows.php'; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile card list (below sm) -->
        <div id="clientCards" class="sm:hidden space-y-3">
            <?php require __DIR__ . '/partials/client_cards.php'; ?>
        </div>

        <p class="text-xs text-slate-400 mt-3" id="recordCount"><?= count($rows) ?> record(s) shown.</p>

<script>
    (function () {
        var input      = document.getElementById('liveSearch');
        var tbody      = document.getElementById('clientRows');
        var cardsList  = document.getElementById('clientCards');
        var countEl    = document.getElementById('recordCount');
        var view       = <?= json_encode($view, JSON_THROW_ON_ERROR) ?>;
        var debounceId = null;

        input.addEventListener('input', function () {
            clearTimeout(debounceId);
            debounceId = setTimeout(runSearch, 300);
        });

        function runSearch() {
            var q   = encodeURIComponent(input.value.trim());
            var url = 'index.php?ajax=1&view=' + encodeURIComponent(view) + '&q=' + q;

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    tbody.innerHTML     = data.rows_html;
                    cardsList.innerHTML = data.cards_html;
                    countEl.textContent = data.count + ' record(s) shown.';
                })
                .catch(function () { /* leave existing rows on error */ });
        }
    })();
</script>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
