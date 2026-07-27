<?php
/**
 * MediRush.BD — Restore Client
 * Sets clients.status = 1, bringing a soft-deleted client back to the active list.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?view=deleted');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    $_SESSION['flash'] = 'Invalid form submission. Nothing was restored.';
    header('Location: index.php?view=deleted');
    exit;
}

$clientId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;

if (!$clientId) {
    $_SESSION['flash'] = 'Invalid client reference.';
    header('Location: index.php?view=deleted');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT name FROM clients WHERE id = ? AND status = 0 LIMIT 1');
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();

    if (!$client) {
        $_SESSION['flash'] = 'Client not found, or already active.';
    } else {
        $upd = $pdo->prepare('UPDATE clients SET status = 1 WHERE id = ?');
        $upd->execute([$clientId]);
        $_SESSION['flash'] = 'Client "' . $client['name'] . '" restored to active list.';
    }
} catch (Throwable $e) {
    error_log('Restore client failed: ' . $e->getMessage());
    $_SESSION['flash'] = 'Something went wrong while restoring. Please try again.';
}

header('Location: index.php?view=deleted');
exit;
