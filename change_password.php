<?php
/**
 * MediRush.BD — Change Password
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($current === '') {
        $errors[] = 'Please enter your current password.';
    }

    if (strlen($new) < 8) {
        $errors[] = 'New password must be at least 8 characters long.';
    }

    if ($new !== $confirm) {
        $errors[] = 'New password and confirmation do not match.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($current, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (password_verify($new, $user['password'])) {
            $errors[] = 'New password must be different from the current password.';
        }
    }

    if (!$errors) {
        try {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$hash, $_SESSION['user_id']]);
            $success = 'Password updated successfully.';
        } catch (Throwable $e) {
            error_log('Change password failed: ' . $e->getMessage());
            $errors[] = 'Something went wrong while updating your password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password — MediRush.BD</title>
    <link rel="icon" type="image/jpeg" href="assets/logo.jpeg">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">

    <header class="bg-red-700 text-white">
        <div class="max-w-2xl mx-auto px-4 py-4 flex items-center justify-between">
            <h1 class="text-xl font-bold">MediRush.BD</h1>
            <a href="index.php" class="text-sm bg-red-900 hover:bg-red-950 px-3 py-1.5 rounded transition-colors duration-200">&larr; Back to Dashboard</a>
        </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 py-6">
        <div class="bg-white shadow rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Change Password</h2>
            <p class="text-sm text-gray-500 mb-4">
                Logged in as <strong><?= h($_SESSION['username']) ?></strong>
            </p>

            <?php if ($success): ?>
                <div class="bg-green-100 text-green-800 text-sm rounded p-3 mb-4"><?= h($success) ?></div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="bg-red-100 text-red-700 text-sm rounded p-3 mb-4">
                    <ul class="list-disc list-inside space-y-1">
                        <?php foreach ($errors as $e): ?>
                            <li><?= h($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="change_password.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Current Password *</label>
                    <input type="password" name="current_password" required autofocus
                           class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">New Password *</label>
                    <input type="password" name="new_password" required minlength="8"
                           class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    <p class="text-xs text-gray-400 mt-1">At least 8 characters.</p>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password *</label>
                    <input type="password" name="confirm_password" required minlength="8"
                           class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>

                <div class="flex justify-end gap-3">
                    <a href="index.php" class="px-4 py-2 rounded text-sm bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors duration-200">Cancel</a>
                    <button type="submit" class="px-4 py-2 rounded text-sm bg-red-700 text-white font-semibold hover:bg-red-800 transition-colors duration-200">
                        Update Password
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script src="assets/idle-timeout.js"></script>
</body>
</html>
