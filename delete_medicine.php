<?php
/**
 * MediRush.BD — Delete Medicine (soft delete)
 * Sets medicines.status = 0. Can be brought back via restore_medicine.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_role(['admin', 'editor']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: medicines.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    $_SESSION['flash'] = 'Invalid form submission. Nothing was deleted.';
    header('Location: medicines.php');
    exit;
}

$medicineId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;

if (!$medicineId) {
    $_SESSION['flash'] = 'Invalid medicine reference.';
    header('Location: medicines.php');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT brand_name FROM medicines WHERE id = ? AND status = 1 LIMIT 1');
    $stmt->execute([$medicineId]);
    $medicine = $stmt->fetch();

    if (!$medicine) {
        $_SESSION['flash'] = 'Medicine not found, or already deleted.';
    } else {
        $upd = $pdo->prepare('UPDATE medicines SET status = 0 WHERE id = ?');
        $upd->execute([$medicineId]);
        $_SESSION['flash'] = 'Medicine "' . $medicine['brand_name'] . '" moved to Deleted.';
    }
} catch (Throwable $e) {
    error_log('Delete medicine failed: ' . $e->getMessage());
    $_SESSION['flash'] = 'Something went wrong while deleting. Please try again.';
}

header('Location: medicines.php?view=active');
exit;
