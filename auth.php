<?php
/**
 * MediRush.BD — Auth Guard
 * Include this at the very top of every protected page, before any output.
 *
 * Roles:
 *   admin  — everything, including managing users (create/lock/unlock) and
 *            restoring soft-deleted clients.
 *   editor — view, add, edit, delete (soft-delete) clients, change own password.
 *   viewer — view clients only, change own password.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'save_path'        => '/var/lib/php/session_medirush',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

// Not logged in? Bounce to login.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Auto-logout after 5 minutes of inactivity (no request made to any protected page).
const SESSION_TIMEOUT_SECONDS = 300;

if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT_SECONDS) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}

$_SESSION['last_activity'] = time();

// Re-check role/lock status against the DB on every request, so a lock or
// role change by an admin takes effect immediately — not just on next login.
$stmt = $pdo->prepare('SELECT role, is_locked FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$_SESSION['user_id']]);
$acct = $stmt->fetch();

if (!$acct || (int)$acct['is_locked'] === 1) {
    // Account was deleted or locked since login — force logout.
    $_SESSION = [];
    session_destroy();
    header('Location: login.php?locked=1');
    exit;
}

$_SESSION['role'] = $acct['role'];

// Make sure a CSRF token exists for this session.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Return the current session's CSRF token (for embedding in forms).
 */
function csrf_token(): string
{
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token against the session token.
 */
function verify_csrf(?string $submitted): bool
{
    return is_string($submitted) && hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Escape helper for HTML output.
 */
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Current logged-in user's role ('admin' | 'editor' | 'viewer').
 */
function current_role(): string
{
    return $_SESSION['role'] ?? 'viewer';
}

/**
 * Restrict a page to specific roles. Anything not listed is redirected
 * back to the dashboard with a flash message rather than allowed through.
 */
function require_role(array $allowedRoles): void
{
    if (!in_array(current_role(), $allowedRoles, true)) {
        $_SESSION['flash'] = 'You do not have permission to do that.';
        header('Location: dashboard.php');
        exit;
    }
}
