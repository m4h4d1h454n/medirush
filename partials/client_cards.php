<?php
/**
 * MediRush.BD — Client cards partial (mobile layout)
 * Expects $rows (array) and $view ('active'|'deleted') in scope.
 * Shown only below the `sm` breakpoint; the table (client_rows.php) handles sm+.
 */

declare(strict_types=1);

if (!$rows): ?>
    <div class="bg-white rounded-lg shadow p-6 text-center text-gray-400 text-sm">
        No records found.
    </div>
<?php endif; ?>

<?php foreach ($rows as $r): ?>
    <div class="bg-white rounded-lg shadow p-4">
        <div class="flex items-start justify-between mb-2">
            <div>
                <p class="font-semibold text-gray-800"><?= h($r['name']) ?></p>
                <p class="text-xs font-medium text-red-700"><?= h($r['client_code']) ?></p>
            </div>
            <span class="text-sm font-semibold text-gray-700 whitespace-nowrap">
                <?= $r['medicine_value'] !== null ? '৳ ' . number_format((float)$r['medicine_value'], 2) : '—' ?>
            </span>
        </div>

        <dl class="text-sm text-gray-600 space-y-1 mb-3">
            <?php if ($r['address']): ?>
                <div class="flex gap-2"><dt class="text-gray-400 w-20 flex-shrink-0">Address</dt><dd class="truncate"><?= h($r['address']) ?></dd></div>
            <?php endif; ?>
            <?php if ($r['mobile']): ?>
                <div class="flex gap-2"><dt class="text-gray-400 w-20 flex-shrink-0">Mobile</dt><dd><?= h($r['mobile']) ?></dd></div>
            <?php endif; ?>
            <?php if ($r['email']): ?>
                <div class="flex gap-2"><dt class="text-gray-400 w-20 flex-shrink-0">Email</dt><dd class="truncate"><?= h($r['email']) ?></dd></div>
            <?php endif; ?>
            <?php if ($r['medications']): ?>
                <div class="flex gap-2"><dt class="text-gray-400 w-20 flex-shrink-0">Medicine</dt><dd class="truncate"><?= h($r['medications']) ?></dd></div>
            <?php endif; ?>
            <?php if ($r['payment_method']): ?>
                <div class="flex gap-2"><dt class="text-gray-400 w-20 flex-shrink-0">Payment</dt><dd><?= h($r['payment_method']) ?></dd></div>
            <?php endif; ?>
            <?php if ($r['remarks']): ?>
                <div class="flex gap-2"><dt class="text-gray-400 w-20 flex-shrink-0">Remarks</dt><dd class="truncate"><?= h($r['remarks']) ?></dd></div>
            <?php endif; ?>
        </dl>

        <?php if ($view === 'active' && in_array(current_role(), ['admin', 'editor'], true)): ?>
            <div class="flex gap-2">
                <a href="edit_client.php?id=<?= (int)$r['id'] ?>"
                   class="flex-1 text-center bg-yellow-500 text-white px-3 py-2 rounded text-xs font-semibold hover:bg-yellow-600 transition-colors duration-200">
                    Edit
                </a>
                <form method="POST" action="delete_client.php" class="flex-1"
                      onsubmit="return confirm('Move this client to Deleted? Their medical records are kept but hidden.');">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button type="submit"
                            class="w-full bg-red-600 text-white px-3 py-2 rounded text-xs font-semibold hover:bg-red-700 transition-colors duration-200">
                        Delete
                    </button>
                </form>
            </div>
        <?php elseif ($view === 'deleted' && current_role() === 'admin'): ?>
            <form method="POST" action="restore_client.php"
                  onsubmit="return confirm('Restore this client to the active list?');">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button type="submit"
                        class="w-full bg-green-600 text-white px-3 py-2 rounded text-xs font-semibold hover:bg-green-700 transition-colors duration-200">
                    Restore
                </button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
