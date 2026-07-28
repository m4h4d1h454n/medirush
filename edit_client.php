<?php
/**
 * MediRush.BD — Edit Client + Medical Info
 *
 * Note: this app treats each client as having one associated medical_details
 * row for editing purposes. If multiple rows exist for a client, the most
 * recent one is loaded/updated; if none exist yet, one is created on save.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_role(['admin', 'editor']);

$clientId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;
}

if (!$clientId) {
    $_SESSION['flash'] = 'Invalid client reference.';
    header('Location: index.php');
    exit;
}

// Load the existing client
$stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ? LIMIT 1');
$stmt->execute([$clientId]);
$client = $stmt->fetch();

if (!$client) {
    $_SESSION['flash'] = 'Client not found.';
    header('Location: index.php');
    exit;
}

if ((int)$client['status'] === 0) {
    $_SESSION['flash'] = 'This client is deleted. Restore it first before editing.';
    header('Location: index.php?view=deleted');
    exit;
}

// Load the existing medical record (most recent one, if any)
$stmt = $pdo->prepare('SELECT * FROM medical_details WHERE client_id = ? ORDER BY id DESC LIMIT 1');
$stmt->execute([$clientId]);
$medical = $stmt->fetch() ?: null;

$errors = [];

$form = [
    'client_code'    => $client['client_code'],
    'name'           => $client['name'],
    'address'        => $client['address'],
    'mobile'         => $client['mobile'],
    'email'          => $client['email'],
    'medications'    => $medical['medications'] ?? '',
    'medicine_value' => $medical['medicine_value'] ?? '',
    'payment_method' => $medical['payment_method'] ?? 'Cash',
    'remarks'        => $medical['remarks'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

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

    // ---- Uniqueness check for client_code (excluding this client) ----
    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM clients WHERE client_code = ? AND id != ? LIMIT 1');
        $check->execute([$form['client_code'], $clientId]);
        if ($check->fetch()) {
            $errors[] = 'That client code is already in use by another client.';
        }
    }

    // ---- Update (transaction) ----
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('
                UPDATE clients
                SET client_code = :client_code, name = :name, address = :address,
                    mobile = :mobile, email = :email
                WHERE id = :id
            ');
            $stmt->execute([
                ':client_code' => $form['client_code'],
                ':name'        => $form['name'],
                ':address'     => $form['address'],
                ':mobile'      => $form['mobile'],
                ':email'       => $form['email'],
                ':id'          => $clientId,
            ]);

            if ($medical) {
                // Update the existing medical row
                $stmt = $pdo->prepare('
                    UPDATE medical_details
                    SET medications = :medications, medicine_value = :medicine_value,
                        payment_method = :payment_method, remarks = :remarks
                    WHERE id = :medical_id
                ');
                $stmt->execute([
                    ':medications'    => $form['medications'],
                    ':medicine_value' => $medicineValue,
                    ':payment_method' => $form['payment_method'],
                    ':remarks'        => $form['remarks'],
                    ':medical_id'     => $medical['id'],
                ]);
            } else {
                // No medical row existed yet — create one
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
            }

            $pdo->commit();

            $_SESSION['flash'] = 'Client "' . $form['name'] . '" updated successfully.';
            header('Location: index.php');
            exit;

        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Edit client failed: ' . $e->getMessage());
            $errors[] = 'Something went wrong while saving. Please try again.';
        }
    }
}

$pageTitle  = 'Edit Client';
$activePage = 'clients';
require __DIR__ . '/partials/layout_top.php';
?>

        <div class="bg-white shadow-sm border border-slate-200 rounded-xl p-6">
            <h2 class="text-lg font-semibold text-slate-800 mb-4">
                Edit Client <span class="text-slate-400 font-normal">#<?= (int)$clientId ?></span>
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

            <form method="POST" action="edit_client.php?id=<?= (int)$clientId ?>" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$clientId ?>">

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
                        <input type="number" step="0.01" min="0" name="medicine_value" value="<?= h((string)$form['medicine_value']) ?>"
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
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm bg-red-700 text-white font-semibold hover:bg-red-800 transition-colors duration-200">
                        Update Client
                    </button>
                </div>
            </form>
        </div>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
