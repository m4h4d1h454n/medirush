<?php
/**
 * MediRush.BD — Login
 */

declare(strict_types=1);

session_start([
    'save_path'        => '/var/lib/php/session_medirush',
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

require_once __DIR__ . '/db.php';

// Already logged in? Go straight to dashboard.
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// CSRF token for this form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

// Show a message if we were just force-logged-out due to an admin lock.
if (($_GET['locked'] ?? '') === '1') {
    $error = 'Your account has been locked. Please contact an administrator.';
} elseif (($_GET['timeout'] ?? '') === '1') {
    $error = 'You were logged out due to 5 minutes of inactivity.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Please enter both username and password.';
        } else {
            $stmt = $pdo->prepare('SELECT id, username, password, role, is_locked FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && (int)$user['is_locked'] === 1) {
                $error = 'This account is locked. Please contact an administrator.';
            } elseif ($user && password_verify($password, $user['password'])) {
                // Prevent session fixation
                session_regenerate_id(true);

                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role']     = $user['role'];

                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — MediRush.BD</title>
    <link rel="icon" type="image/jpeg" href="assets/logo.jpeg">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes gradientShift {
            0%   { background-position: 0% 50%; }
            50%  { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        @keyframes floatBlob {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33%      { transform: translate(30px, -40px) scale(1.1); }
            66%      { transform: translate(-20px, 20px) scale(0.95); }
        }
        @keyframes cardIn {
            from { opacity: 0; transform: translateY(24px) scale(0.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes logoPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.45); }
            50%      { box-shadow: 0 0 0 16px rgba(220, 38, 38, 0); }
        }
        @keyframes shake {
            10%, 90% { transform: translateX(-1px); }
            20%, 80% { transform: translateX(2px); }
            30%, 50%, 70% { transform: translateX(-4px); }
            40%, 60% { transform: translateX(4px); }
        }
        body {
            background: linear-gradient(-45deg, #1f2937, #7f1d1d, #111827, #991b1b);
            background-size: 400% 400%;
            animation: gradientShift 16s ease infinite;
        }
        .blob {
            position: absolute;
            border-radius: 9999px;
            filter: blur(60px);
            opacity: 0.35;
            animation: floatBlob 12s ease-in-out infinite;
        }
        .login-card {
            animation: cardIn 0.6s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .login-logo {
            animation: logoPulse 2.4s ease-out infinite;
        }
        .shake {
            animation: shake 0.5s ease-in-out;
        }
        .input-glow:focus {
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.15);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center relative overflow-hidden">

    <!-- Ambient floating blobs -->
    <div class="blob bg-red-600 w-72 h-72 -top-10 -left-10"></div>
    <div class="blob bg-gray-500 w-96 h-96 top-1/3 -right-20" style="animation-delay: -4s;"></div>
    <div class="blob bg-red-800 w-80 h-80 bottom-0 left-1/4" style="animation-delay: -8s;"></div>

    <div class="login-card relative z-10 bg-white/95 backdrop-blur shadow-2xl rounded-2xl w-full max-w-sm p-8 mx-4">
        <div class="text-center mb-6">
            <img src="assets/logo.jpeg" alt="MediRush.BD"
                 class="login-logo h-16 w-16 rounded-full object-cover mx-auto mb-3 ring-4 ring-white">
            <h1 class="text-2xl font-extrabold text-red-700 tracking-tight">MediRush.BD</h1>
            <p class="text-gray-500 text-sm mt-1">Client &amp; Medical Records</p>
        </div>

        <?php if ($error): ?>
            <div class="shake bg-red-50 text-red-700 text-sm rounded-lg p-3 mb-4 border border-red-200">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <label class="block text-sm font-medium text-gray-700 mb-1" for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus
                   class="input-glow w-full border border-gray-300 rounded-lg px-3 py-2 mb-4 transition-shadow duration-200 focus:outline-none focus:border-red-400"
                   value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <label class="block text-sm font-medium text-gray-700 mb-1" for="password">Password</label>
            <input type="password" id="password" name="password" required
                   class="input-glow w-full border border-gray-300 rounded-lg px-3 py-2 mb-6 transition-shadow duration-200 focus:outline-none focus:border-red-400">

            <button type="submit"
                    class="w-full bg-red-700 text-white font-semibold py-2.5 rounded-lg hover:bg-red-800 hover:shadow-lg hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200">
                Log In
            </button>
        </form>
    </div>

</body>
</html>
