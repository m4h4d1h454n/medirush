<?php
/**
 * MediRush.BD — Create User
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_role(['admin']);

$errors  = [];
$success = '';

$username = '';
$role     = 'viewer';
$validRoles = ['admin', 'editor', 'viewer'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');
    $role     = $_POST['role'] ?? 'viewer';

    if ($username === '' || !preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3-50 characters (letters, numbers, dot, underscore only).';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Password and confirmation do not match.';
    }

    if (!in_array($role, $validRoles, true)) {
        $errors[] = 'Invalid role selected.';
    }

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $check->execute([$username]);
        if ($check->fetch()) {
            $errors[] = 'That username is already taken.';
        }
    }

    if (!$errors) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
            $stmt->execute([$username, $hash, $role]);

            $success  = 'User "' . $username . '" created successfully with role "' . $role . '".';
            $username = ''; // clear form on success
            $role     = 'viewer';
        } catch (Throwable $e) {
            error_log('Create user failed: ' . $e->getMessage());
            $errors[] = 'Something went wrong while creating the user. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User — MediRush.BD</title>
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
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Add New User</h2>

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

            <form method="POST" action="create_user.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Username *</label>
                    <input type="text" name="username" value="<?= h($username) ?>" required autofocus
                           class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password *</label>
                    <input type="password" name="password" required minlength="8"
                           class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                    <p class="text-xs text-gray-400 mt-1">At least 8 characters.</p>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password *</label>
                    <input type="password" name="confirm_password" required minlength="8"
                           class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role *</label>
                    <select name="role" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="viewer" <?= $role === 'viewer' ? 'selected' : '' ?>>Viewer — view only</option>
                        <option value="editor" <?= $role === 'editor' ? 'selected' : '' ?>>Editor — add/edit/delete clients</option>
                        <option value="admin"  <?= $role === 'admin'  ? 'selected' : '' ?>>Admin — full access</option>
                    </select>
                </div>

                <div class="flex justify-end gap-3">
                    <a href="index.php" class="px-4 py-2 rounded text-sm bg-gray-200 text-gray-700 hover:bg-gray-300 transition-colors duration-200">Cancel</a>
                    <button type="submit" class="px-4 py-2 rounded text-sm bg-green-600 text-white font-semibold hover:bg-green-700 transition-colors duration-200">
                        Create User
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script src="assets/idle-timeout.js"></script>
</body>
</html>
