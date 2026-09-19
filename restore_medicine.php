<?php
/**
 * MediRush.BD — Restore Medicine
 * Sets medicines.status = 1, bringing a soft-deleted medicine back to the active list.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: medicines.php?view=deleted');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    $_SESSION['flash'] = 'Invalid form submission. Nothing was restored.';
    header('Location: medicines.php?view=deleted');
    exit;
}

$medicineId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;

if (!$medicineId) {
    $_SESSION['flash'] = 'Invalid medicine reference.';
    header('Location: medicines.php?view=deleted');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT brand_name FROM medicines WHERE id = ? AND status = 0 LIMIT 1');
    $stmt->execute([$medicineId]);
    $medicine = $stmt->fetch();

    if (!$medicine) {
        $_SESSION['flash'] = 'Medicine not found, or already active.';
    } else {
        $upd = $pdo->prepare('UPDATE medicines SET status = 1 WHERE id = ?');
        $upd->execute([$medicineId]);
        $_SESSION['flash'] = 'Medicine "' . $medicine['brand_name'] . '" restored to active list.';
    }
} catch (Throwable $e) {
    error_log('Restore medicine failed: ' . $e->getMessage());
    $_SESSION['flash'] = 'Something went wrong while restoring. Please try again.';
}

header('Location: medicines.php?view=deleted');
exit;
