<?php
/**
 * MediRush.BD — Dashboard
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — MediRush.BD</title>
    <link rel="icon" type="image/jpeg" href="assets/logo.jpeg">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">

    <!-- Top bar -->
    <header class="bg-gradient-to-r from-red-800 via-red-700 to-red-800 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-2 sm:gap-3">
                <img src="assets/logo.jpeg" alt="MediRush.BD" class="h-8 w-8 sm:h-10 sm:w-10 rounded-full object-cover flex-shrink-0">
                <h1 class="text-lg sm:text-xl font-bold">MediRush.BD</h1>
            </div>

            <!-- Desktop nav -->
            <div class="hidden sm:flex items-center gap-3 text-sm">
                <span>Logged in as <strong><?= h($_SESSION['username']) ?></strong> <span class="text-red-200">(<?= h(current_role()) ?>)</span></span>
                <a href="change_password.php" class="hover:underline transition-colors duration-200">Change Password</a>
                <?php if (current_role() === 'admin'): ?>
                    <a href="manage_users.php" class="hover:underline transition-colors duration-200">Manage Users</a>
                <?php endif; ?>
                <a href="logout.php" class="bg-red-900 hover:bg-red-950 px-3 py-1.5 rounded transition-colors duration-200">Logout</a>
            </div>

            <!-- Mobile menu toggle -->
            <button id="menuToggle" type="button" aria-label="Menu"
                    class="sm:hidden p-2 -mr-2 text-white">
                <svg id="menuIconOpen" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg id="menuIconClose" class="h-6 w-6 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Mobile menu panel -->
        <div id="mobileMenu" class="hidden sm:hidden bg-red-900 px-4 py-3 space-y-2 text-sm">
            <p>Logged in as <strong><?= h($_SESSION['username']) ?></strong> <span class="text-red-200">(<?= h(current_role()) ?>)</span></p>
            <a href="change_password.php" class="block py-1.5 hover:underline transition-colors duration-200">Change Password</a>
            <?php if (current_role() === 'admin'): ?>
                <a href="manage_users.php" class="block py-1.5 hover:underline transition-colors duration-200">Manage Users</a>
            <?php endif; ?>
            <a href="logout.php" class="block bg-red-950 hover:bg-black px-3 py-2 rounded text-center transition-colors duration-200">Logout</a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-6">

        <?php if ($flash): ?>
            <div class="bg-green-100 text-green-800 text-sm rounded p-3 mb-4">
                <?= h($flash) ?>
            </div>
        <?php endif; ?>

        <!-- View tabs -->
        <div class="flex gap-2 mb-4">
            <a href="index.php?view=active"
               class="px-4 py-2 rounded text-sm font-semibold <?= $view === 'active' ? 'bg-red-700 text-white' : 'bg-white text-gray-600 border border-gray-300' ?>">
                Active Clients
            </a>
            <?php if (current_role() === 'admin'): ?>
                <a href="index.php?view=deleted"
                   class="px-4 py-2 rounded text-sm font-semibold <?= $view === 'deleted' ? 'bg-red-600 text-white' : 'bg-white text-gray-600 border border-gray-300' ?>">
                    Deleted Clients
                </a>
            <?php endif; ?>
        </div>

        <!-- Actions row -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div class="relative w-full sm:max-w-md">
                <input type="text" id="liveSearch" value="<?= h($search) ?>" autocomplete="off"
                       placeholder="Search by name, mobile, email, or medications..."
                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>

            <?php if ($view === 'active' && in_array(current_role(), ['admin', 'editor'], true)): ?>
                <a href="add_client.php"
                   class="bg-green-600 text-white px-4 py-2 rounded text-sm font-semibold hover:bg-green-700 whitespace-nowrap text-center transition-colors duration-200">
                    + Add Client
                </a>
            <?php endif; ?>
        </div>

        <!-- Desktop / tablet table (sm and up) -->
        <div class="hidden sm:block bg-white shadow-md hover:shadow-lg transition-shadow duration-300 rounded-lg overflow-x-auto">
            <table class="min-w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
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
                <tbody id="clientRows" class="divide-y divide-gray-100">
                    <?php require __DIR__ . '/partials/client_rows.php'; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile card list (below sm) -->
        <div id="clientCards" class="sm:hidden space-y-3">
            <?php require __DIR__ . '/partials/client_cards.php'; ?>
        </div>

        <p class="text-xs text-gray-400 mt-3" id="recordCount"><?= count($rows) ?> record(s) shown.</p>

    </main>

    <script>
        (function () {
            // Mobile menu toggle
            const menuToggle = document.getElementById('menuToggle');
            const mobileMenu = document.getElementById('mobileMenu');
            const iconOpen   = document.getElementById('menuIconOpen');
            const iconClose  = document.getElementById('menuIconClose');

            menuToggle.addEventListener('click', function () {
                mobileMenu.classList.toggle('hidden');
                iconOpen.classList.toggle('hidden');
                iconClose.classList.toggle('hidden');
            });

            // Live search
            const input      = document.getElementById('liveSearch');
            const tbody      = document.getElementById('clientRows');
            const cardsList  = document.getElementById('clientCards');
            const countEl    = document.getElementById('recordCount');
            const view       = <?= json_encode($view) ?>;
            let debounceId   = null;

            input.addEventListener('input', function () {
                clearTimeout(debounceId);
                debounceId = setTimeout(runSearch, 300);
            });

            function runSearch() {
                const q   = encodeURIComponent(input.value.trim());
                const url = 'index.php?ajax=1&view=' + encodeURIComponent(view) + '&q=' + q;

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

    <script src="assets/idle-timeout.js"></script>

</body>
</html>
