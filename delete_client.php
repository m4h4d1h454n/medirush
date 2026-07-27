<?php
/**
 * MediRush.BD — Delete Client (soft delete)
 * Sets clients.status = 0. Medical records are kept intact and simply
 * hidden from the active view, and can be brought back via restore_client.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_role(['admin', 'editor']);

// Only allow POST — no deletions via a bare GET link.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    $_SESSION['flash'] = 'Invalid form submission. Nothing was deleted.';
    header('Location: index.php');
    exit;
}

$clientId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;

if (!$clientId) {
    $_SESSION['flash'] = 'Invalid client reference.';
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT name FROM clients WHERE id = ? AND status = 1 LIMIT 1');
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();

    if (!$client) {
        $_SESSION['flash'] = 'Client not found, or already deleted.';
    } else {
        $upd = $pdo->prepare('UPDATE clients SET status = 0 WHERE id = ?');
        $upd->execute([$clientId]);
        $_SESSION['flash'] = 'Client "' . $client['name'] . '" moved to Deleted.';
    }
} catch (Throwable $e) {
    error_log('Delete client failed: ' . $e->getMessage());
    $_SESSION['flash'] = 'Something went wrong while deleting. Please try again.';
}

header('Location: index.php?view=active');
exit;
