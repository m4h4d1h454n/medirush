<?php
/**
 * MediRush.BD — Add Client + Medical Info
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_role(['admin', 'editor']);

$errors = [];

// Defaults for repopulating the form on validation failure
$form = [
    'client_code'    => 'MR-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2))),
    'name'           => '',
    'address'        => '',
    'mobile'         => '',
    'email'          => '',
    'medications'    => '',
    'medicine_value' => '',
    'payment_method' => 'Cash',
    'remarks'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    // Collect + trim input, keep in $form so the page can redisplay it on error
    foreach ($form as $key => $default) {
        $form[$key] = trim((string)($_POST[$key] ?? $default));
    }

    // ---- Validation ----
    if ($form['client_code'] === '') {
        $errors[] = 'Client code is required.';
    } elseif (!preg_match('/^[A-Za-z0-9\-_]{2,30}$/', $form['client_code'])) {
        $errors[] = 'Client code may only contain letters, numbers, hyphens, and underscores (2-30 chars).';
    }

    if ($form['name'] === '') {
        $errors[] = 'Client name is required.';
    } elseif (mb_strlen($form['name']) > 150) {
        $errors[] = 'Client name must be 150 characters or fewer.';
    }

    if ($form['mobile'] !== '' && !preg_match('/^[0-9+\-\s]{6,20}$/', $form['mobile'])) {
        $errors[] = 'Mobile number format looks invalid.';
    }

    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email address is invalid.';
    }

    $medicineValue = 0.0;
    if ($form['medicine_value'] !== '') {
        if (!is_numeric($form['medicine_value']) || (float)$form['medicine_value'] < 0) {
            $errors[] = 'Medicine value must be a positive number.';
        } else {
            $medicineValue = round((float)$form['medicine_value'], 2);
        }
    }

    $allowedPayments = ['Cash', 'Card', 'Mobile Banking'];
    if (!in_array($form['payment_method'], $allowedPayments, true)) {
        $errors[] = 'Invalid payment method selected.';
    }

    // ---- Uniqueness check for client_code ----
    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM clients WHERE client_code = ? LIMIT 1');
        $check->execute([$form['client_code']]);
        if ($check->fetch()) {
            $errors[] = 'That client code is already in use. Please choose another.';
        }
    }

    // ---- Insert (transaction) ----
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('
                INSERT INTO clients (client_code, name, address, mobile, email)
                VALUES (:client_code, :name, :address, :mobile, :email)
            ');
            $stmt->execute([
                ':client_code' => $form['client_code'],
                ':name'        => $form['name'],
                ':address'     => $form['address'],
                ':mobile'      => $form['mobile'],
                ':email'       => $form['email'],
            ]);

            $clientId = (int)$pdo->lastInsertId();

            $stmt = $pdo->prepare('
                INSERT INTO medical_details (client_id, medications, medicine_value, payment_method, remarks)
                VALUES (:client_id, :medications, :medicine_value, :payment_method, :remarks)
            ');
            $stmt->execute([
                ':client_id'      => $clientId,
                ':medications'    => $form['medications'],
                ':medicine_value' => $medicineValue,
                ':payment_method' => $form['payment_method'],
                ':remarks'        => $form['remarks'],
            ]);

            $pdo->commit();

            $_SESSION['flash'] = 'Client "' . $form['name'] . '" added successfully.';
            header('Location: index.php');
            exit;

        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Add client failed: ' . $e->getMessage());
            $errors[] = 'Something went wrong while saving. Please try again.';
        }
    }
}

$pageTitle  = 'Add Client';
$activePage = 'clients';
require __DIR__ . '/partials/layout_top.php';
?>

        <div class="bg-white shadow-sm border border-slate-200 rounded-xl p-6">
            <h2 class="text-lg font-semibold text-slate-800 mb-4">Add New Client</h2>

            <?php if ($errors): ?>
                <div class="bg-red-100 text-red-700 text-sm rounded-lg p-3 mb-4">
                    <ul class="list-disc list-inside space-y-1">
                        <?php foreach ($errors as $e): ?>
                            <li><?= h($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="add_client.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                    <div class="sm:col-span-2">
                        <h3 class="text-sm font-semibold text-slate-500 uppercase mb-2">Client Information</h3>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Client Code *</label>
                        <input type="text" name="client_code" value="<?= h($form['client_code']) ?>" required
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Full Name *</label>
                        <input type="text" name="name" value="<?= h($form['name']) ?>" required
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Address</label>
                        <textarea name="address" rows="2"
                                  class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500"><?= h($form['address']) ?></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Mobile</label>
                        <input type="text" name="mobile" value="<?= h($form['mobile']) ?>"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" value="<?= h($form['email']) ?>"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                    <div class="sm:col-span-2">
                        <h3 class="text-sm font-semibold text-slate-500 uppercase mb-2">Medical &amp; Billing Information</h3>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Medications</label>
                        <textarea name="medications" rows="2"
                                  class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500"><?= h($form['medications']) ?></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Medicine Value (৳)</label>
                        <input type="number" step="0.01" min="0" name="medicine_value" value="<?= h($form['medicine_value']) ?>"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Payment Method</label>
                        <select name="payment_method"
                                class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                            <?php foreach (['Cash', 'Card', 'Mobile Banking'] as $method): ?>
                                <option value="<?= h($method) ?>" <?= $form['payment_method'] === $method ? 'selected' : '' ?>>
                                    <?= h($method) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Remarks</label>
                        <textarea name="remarks" rows="2"
                                  class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500"><?= h($form['remarks']) ?></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <a href="index.php" class="px-4 py-2 rounded-lg text-sm bg-slate-200 text-slate-700 hover:bg-slate-300 transition-colors duration-200">Cancel</a>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm bg-green-600 text-white font-semibold hover:bg-green-700 transition-colors duration-200">
                        Save Client
                    </button>
                </div>
            </form>
        </div>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
