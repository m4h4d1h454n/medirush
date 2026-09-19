<?php
/**
 * MediRush.BD — Shared layout (top nav + sidebar) — opening half
 * Expects in scope: $pageTitle (string), $activePage ('dashboard'|'clients')
 * Requires auth.php to already be loaded (uses h(), current_role(), $_SESSION).
 */

declare(strict_types=1);

$pageTitle  = $pageTitle ?? 'MediRush.BD';
$activePage = $activePage ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> — MediRush.BD</title>
    <link rel="icon" type="image/jpeg" href="assets/logo.jpeg">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen">

    <!-- Top nav -->
    <header class="bg-red-700 text-white shadow-sm">
        <div class="px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-2 sm:gap-3">
                <img src="assets/logo.jpeg" alt="MediRush.BD" class="h-8 w-8 sm:h-9 sm:w-9 rounded-full object-cover flex-shrink-0">
                <h1 class="text-lg sm:text-xl font-bold tracking-tight">MediRush.BD</h1>
            </div>

            <!-- Desktop buttons -->
            <div class="hidden sm:flex items-center gap-2 text-sm">
                <span class="mr-2 text-red-100">
                    <?= h($_SESSION['username']) ?> <span class="text-red-300">(<?= h(current_role()) ?>)</span>
                </span>
                <a href="change_password.php"
                   class="bg-red-800 hover:bg-red-900 px-3 py-1.5 rounded-lg font-medium transition-colors duration-200">
                    Change Password
                </a>
                <?php if (current_role() === 'admin'): ?>
                    <a href="manage_users.php"
                       class="bg-red-800 hover:bg-red-900 px-3 py-1.5 rounded-lg font-medium transition-colors duration-200">
                        User Management
                    </a>
                <?php endif; ?>
                <a href="logout.php"
                   class="bg-slate-900 hover:bg-black px-3 py-1.5 rounded-lg font-medium transition-colors duration-200">
                    Logout
                </a>
            </div>

            <!-- Mobile menu toggle -->
            <button id="menuToggle" type="button" aria-label="Menu" class="sm:hidden p-2 -mr-2 text-white">
                <svg id="menuIconOpen" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg id="menuIconClose" class="h-6 w-6 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Mobile menu panel -->
        <div id="mobileMenu" class="hidden sm:hidden bg-red-800 px-4 py-3 space-y-2 text-sm">
            <p class="text-red-100">
                <?= h($_SESSION['username']) ?> <span class="text-red-300">(<?= h(current_role()) ?>)</span>
            </p>
            <a href="change_password.php" class="block py-1.5 hover:underline">Change Password</a>
            <?php if (current_role() === 'admin'): ?>
                <a href="manage_users.php" class="block py-1.5 hover:underline">User Management</a>
            <?php endif; ?>
            <a href="logout.php" class="block bg-slate-900 hover:bg-black px-3 py-2 rounded-lg text-center mt-1">Logout</a>
        </div>
    </header>

    <div class="flex min-h-[calc(100vh-56px)]">

        <!-- Sidebar (desktop) -->
        <aside class="hidden sm:block w-56 flex-shrink-0 bg-white border-r border-slate-200">
            <nav class="p-3 space-y-1">
                <a href="dashboard.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200
                          <?= $activePage === 'dashboard' ? 'bg-red-50 text-red-700' : 'text-slate-600 hover:bg-slate-50' ?>">
                    <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Dashboard
                </a>
                <a href="index.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200
                          <?= $activePage === 'clients' ? 'bg-red-50 text-red-700' : 'text-slate-600 hover:bg-slate-50' ?>">
                    <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6 0a4 4 0 10-4-4" />
                    </svg>
                    Client Management
                </a>
                <a href="medicines.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200
                          <?= $activePage === 'medicines' ? 'bg-red-50 text-red-700' : 'text-slate-600 hover:bg-slate-50' ?>">
                    <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7v10a2 2 0 01-2 2H7a2 2 0 01-2-2V7m14 0V5a2 2 0 00-2-2H7a2 2 0 00-2 2v2m14 0H5m7 3v4m-2-2h4" />
                    </svg>
                    Medicine Details
                </a>
            </nav>
        </aside>

        <!-- Mobile sidebar links (shown inside mobile menu panel above via same nav targets, so just skip a duplicate sidebar; provide quick links row instead) -->
        <div class="sm:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 flex z-20">
            <a href="dashboard.php"
               class="flex-1 text-center py-2.5 text-xs font-semibold <?= $activePage === 'dashboard' ? 'text-red-700' : 'text-slate-500' ?>">
                Dashboard
            </a>
            <a href="index.php"
               class="flex-1 text-center py-2.5 text-xs font-semibold <?= $activePage === 'clients' ? 'text-red-700' : 'text-slate-500' ?>">
                Clients
            </a>
            <a href="medicines.php"
               class="flex-1 text-center py-2.5 text-xs font-semibold <?= $activePage === 'medicines' ? 'text-red-700' : 'text-slate-500' ?>">
                Medicines
            </a>
        </div>

        <main class="flex-1 min-w-0 px-4 py-6 pb-20 sm:pb-6">
