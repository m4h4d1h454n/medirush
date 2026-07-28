<?php
/**
 * MediRush.BD — Manage Users (admin only)
 * Lists all users; lets an admin lock/unlock accounts and change roles.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_role(['admin']);

$validRoles = ['admin', 'editor', 'viewer'];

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

    } elseif ($targetId && $action === 'change_role') {

        $newRole = $_POST['role'] ?? '';

        if ($targetId === (int)$_SESSION['user_id']) {
            $_SESSION['flash'] = 'You cannot change your own role.';
        } elseif (!in_array($newRole, $validRoles, true)) {
            $_SESSION['flash'] = 'Invalid role selected.';
        } else {
            $stmt = $pdo->prepare('SELECT username FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$targetId]);
            $target = $stmt->fetch();

            if (!$target) {
                $_SESSION['flash'] = 'User not found.';
            } else {
                $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
                $stmt->execute([$newRole, $targetId]);
                $_SESSION['flash'] = 'Role for "' . $target['username'] . '" updated to "' . $newRole . '".';
            }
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

$pageTitle  = 'Manage Users';
$activePage = '';
require __DIR__ . '/partials/layout_top.php';
?>

        <div class="bg-white shadow-sm border border-slate-200 rounded-xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-slate-800">Manage Users</h2>
                <a href="create_user.php" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-green-700 transition-colors duration-200">
                    + Add User
                </a>
            </div>

            <?php if ($flash): ?>
                <div class="bg-green-100 text-green-800 text-sm rounded-lg p-3 mb-4"><?= h($flash) ?></div>
            <?php endif; ?>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-xs">
                        <tr>
                            <th class="px-4 py-3">Username</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Created</th>
                            <th class="px-4 py-3 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($users as $u): ?>
                            <?php $isSelf = (int)$u['id'] === (int)$_SESSION['user_id']; ?>
                            <tr class="hover:bg-slate-50 transition-colors duration-200">
                                <td class="px-4 py-3 font-medium">
                                    <?= h($u['username']) ?>
                                    <?php if ($isSelf): ?>
                                        <span class="text-xs text-slate-400">(you)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if ($isSelf): ?>
                                        <span class="capitalize"><?= h($u['role']) ?></span>
                                    <?php else: ?>
                                        <form method="POST" action="manage_users.php" class="flex items-center gap-2">
                                            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                            <input type="hidden" name="action" value="change_role">
                                            <select name="role"
                                                    class="border border-slate-300 rounded-lg px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-red-500">
                                                <?php foreach ($validRoles as $r): ?>
                                                    <option value="<?= h($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit"
                                                    class="bg-red-700 text-white px-3 py-1 rounded-lg text-xs font-semibold hover:bg-red-800 transition-colors duration-200">
                                                Save
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if ((int)$u['is_locked'] === 1): ?>
                                        <span class="bg-red-100 text-red-700 px-2 py-0.5 rounded text-xs font-semibold">Locked</span>
                                    <?php else: ?>
                                        <span class="bg-green-100 text-green-700 px-2 py-0.5 rounded text-xs font-semibold">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-slate-500"><?= h($u['created_at']) ?></td>
                                <td class="px-4 py-3 text-center">
                                    <?php if (!$isSelf): ?>
                                        <form method="POST" action="manage_users.php" class="inline">
                                            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                            <?php if ((int)$u['is_locked'] === 1): ?>
                                                <input type="hidden" name="action" value="unlock">
                                                <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded-lg text-xs font-semibold hover:bg-green-700 transition-colors duration-200">
                                                    Unlock
                                                </button>
                                            <?php else: ?>
                                                <input type="hidden" name="action" value="lock">
                                                <button type="submit"
                                                        onclick="return confirm('Lock this account? They will be logged out and unable to sign in.');"
                                                        class="bg-red-600 text-white px-3 py-1 rounded-lg text-xs font-semibold hover:bg-red-700 transition-colors duration-200">
                                                    Lock
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-slate-300">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
