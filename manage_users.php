<?php
/**
 * MediRush.BD — Manage Users (admin only)
 * Lists all users and lets an admin lock/unlock accounts.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash'] = 'Invalid form submission.';
        header('Location: manage_users.php');
        exit;
    }

    $targetId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;
    $action   = $_POST['action'] ?? '';

    if ($targetId && in_array($action, ['lock', 'unlock'], true)) {

        if ($targetId === (int)$_SESSION['user_id'] && $action === 'lock') {
            $_SESSION['flash'] = 'You cannot lock your own account.';
        } else {
            $newStatus = $action === 'lock' ? 1 : 0;
            $stmt = $pdo->prepare('UPDATE users SET is_locked = ? WHERE id = ?');
            $stmt->execute([$newStatus, $targetId]);
            $_SESSION['flash'] = $action === 'lock' ? 'User locked.' : 'User unlocked.';
        }
    } else {
        $_SESSION['flash'] = 'Invalid request.';
    }

    header('Location: manage_users.php');
    exit;
}

$users = $pdo->query('SELECT id, username, role, is_locked, created_at FROM users ORDER BY id ASC')->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users — MediRush.BD</title>
    <link rel="icon" type="image/jpeg" href="assets/logo.jpeg">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">

    <header class="bg-red-700 text-white">
        <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between">
            <h1 class="text-xl font-bold">MediRush.BD</h1>
            <a href="index.php" class="text-sm bg-red-900 hover:bg-red-950 px-3 py-1.5 rounded transition-colors duration-200">&larr; Back to Dashboard</a>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-6">
        <div class="bg-white shadow rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-800">Manage Users</h2>
                <a href="create_user.php" class="bg-green-600 text-white px-4 py-2 rounded text-sm font-semibold hover:bg-green-700 transition-colors duration-200">
                    + Add User
                </a>
            </div>

            <?php if ($flash): ?>
                <div class="bg-green-100 text-green-800 text-sm rounded p-3 mb-4"><?= h($flash) ?></div>
            <?php endif; ?>

            <table class="min-w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Created</th>
                        <th class="px-4 py-3 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-200">
                            <td class="px-4 py-3 font-medium">
                                <?= h($u['username']) ?>
                                <?php if ((int)$u['id'] === (int)$_SESSION['user_id']): ?>
                                    <span class="text-xs text-gray-400">(you)</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 capitalize"><?= h($u['role']) ?></td>
                            <td class="px-4 py-3">
                                <?php if ((int)$u['is_locked'] === 1): ?>
                                    <span class="bg-red-100 text-red-700 px-2 py-0.5 rounded text-xs font-semibold">Locked</span>
                                <?php else: ?>
                                    <span class="bg-green-100 text-green-700 px-2 py-0.5 rounded text-xs font-semibold">Active</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-gray-500"><?= h($u['created_at']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                    <form method="POST" action="manage_users.php" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <?php if ((int)$u['is_locked'] === 1): ?>
                                            <input type="hidden" name="action" value="unlock">
                                            <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-green-700 transition-colors duration-200">
                                                Unlock
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="action" value="lock">
                                            <button type="submit"
                                                    onclick="return confirm('Lock this account? They will be logged out and unable to sign in.');"
                                                    class="bg-red-600 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-red-700 transition-colors duration-200">
                                                Lock
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                <?php else: ?>
                                    <span class="text-gray-300">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="assets/idle-timeout.js"></script>
</body>
</html>
