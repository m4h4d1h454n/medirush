<?php
/**
 * MediRush.BD — Edit Medicine Details
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_role(['admin', 'editor']);

$medicineId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medicineId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;
}

if (!$medicineId) {
    $_SESSION['flash'] = 'Invalid medicine reference.';
    header('Location: medicines.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM medicines WHERE id = ? LIMIT 1');
$stmt->execute([$medicineId]);
$medicine = $stmt->fetch();

if (!$medicine) {
    $_SESSION['flash'] = 'Medicine not found.';
    header('Location: medicines.php');
    exit;
}

if ((int)$medicine['status'] === 0) {
    $_SESSION['flash'] = 'This medicine is deleted. Restore it first before editing.';
    header('Location: medicines.php?view=deleted');
    exit;
}

$errors = [];

$form = [
    'brand_name'   => $medicine['brand_name'],
    'generic_name' => $medicine['generic_name'],
    'company_name' => $medicine['company_name'],
    'mrp'          => $medicine['mrp'],
    'tp_vat'       => $medicine['tp_vat'],
    'indication'   => $medicine['indication'],
    'dose'         => $medicine['dose'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    foreach ($form as $key => $default) {
        $form[$key] = trim((string)($_POST[$key] ?? $default));
    }

    // ---- Validation ----
    if ($form['brand_name'] === '') {
        $errors[] = 'Brand name is required.';
    } elseif (mb_strlen($form['brand_name']) > 150) {
        $errors[] = 'Brand name must be 150 characters or fewer.';
    }

    if ($form['generic_name'] !== '' && mb_strlen($form['generic_name']) > 150) {
        $errors[] = 'Generic name must be 150 characters or fewer.';
    }

    if ($form['company_name'] !== '' && mb_strlen($form['company_name']) > 150) {
        $errors[] = 'Company name must be 150 characters or fewer.';
    }

    $mrp = 0.0;
    if ($form['mrp'] !== '') {
        if (!is_numeric($form['mrp']) || (float)$form['mrp'] < 0) {
            $errors[] = 'MRP must be a positive number.';
        } else {
            $mrp = round((float)$form['mrp'], 2);
        }
    }

    $tpVat = 0.0;
    if ($form['tp_vat'] !== '') {
        if (!is_numeric($form['tp_vat']) || (float)$form['tp_vat'] < 0) {
            $errors[] = 'TP + Vat must be a positive number.';
        } else {
            $tpVat = round((float)$form['tp_vat'], 2);
        }
    }

    if ($form['dose'] !== '' && mb_strlen($form['dose']) > 100) {
        $errors[] = 'Dose must be 100 characters or fewer.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('
                UPDATE medicines
                SET brand_name = :brand_name, generic_name = :generic_name, company_name = :company_name,
                    mrp = :mrp, tp_vat = :tp_vat, indication = :indication, dose = :dose
                WHERE id = :id
            ');
            $stmt->execute([
                ':brand_name'   => $form['brand_name'],
                ':generic_name' => $form['generic_name'],
                ':company_name' => $form['company_name'],
                ':mrp'          => $mrp,
                ':tp_vat'       => $tpVat,
                ':indication'   => $form['indication'],
                ':dose'         => $form['dose'],
                ':id'           => $medicineId,
            ]);

            $_SESSION['flash'] = 'Medicine "' . $form['brand_name'] . '" updated successfully.';
            header('Location: medicines.php');
            exit;

        } catch (Throwable $e) {
            error_log('Edit medicine failed: ' . $e->getMessage());
            $errors[] = 'Something went wrong while saving. Please try again.';
        }
    }
}

$pageTitle  = 'Edit Medicine';
$activePage = 'medicines';
require __DIR__ . '/partials/layout_top.php';
?>

        <div class="bg-white shadow-sm border border-slate-200 rounded-xl p-6 max-w-2xl">
            <h2 class="text-lg font-semibold text-slate-800 mb-4">
                Edit Medicine <span class="text-slate-400 font-normal">#<?= (int)$medicineId ?></span>
            </h2>

            <?php if ($errors): ?>
                <div class="bg-red-100 text-red-700 text-sm rounded-lg p-3 mb-4">
                    <ul class="list-disc list-inside space-y-1">
                        <?php foreach ($errors as $e): ?>
                            <li><?= h($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="edit_medicine.php?id=<?= (int)$medicineId ?>" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$medicineId ?>">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Brand Name *</label>
                        <input type="text" name="brand_name" value="<?= h($form['brand_name']) ?>" required
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Generic Name</label>
                        <input type="text" name="generic_name" value="<?= h($form['generic_name']) ?>"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Company Name</label>
                        <input type="text" name="company_name" value="<?= h($form['company_name']) ?>"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Dose</label>
                        <input type="text" name="dose" value="<?= h($form['dose']) ?>" placeholder="e.g. 500mg"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">MRP (৳)</label>
                        <input type="number" step="0.01" min="0" name="mrp" value="<?= h((string)$form['mrp']) ?>"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">TP + Vat (৳)</label>
                        <input type="number" step="0.01" min="0" name="tp_vat" value="<?= h((string)$form['tp_vat']) ?>"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Indication</label>
                        <textarea name="indication" rows="3"
                                  class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500"><?= h($form['indication']) ?></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <a href="medicines.php" class="px-4 py-2 rounded-lg text-sm bg-slate-200 text-slate-700 hover:bg-slate-300 transition-colors duration-200">Cancel</a>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm bg-red-700 text-white font-semibold hover:bg-red-800 transition-colors duration-200">
                        Update Medicine
                    </button>
                </div>
            </form>
        </div>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
