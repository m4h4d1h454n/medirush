<?php
/**
 * MediRush.BD — Client rows partial
 * Expects $rows (array) and $view ('active'|'deleted') in scope.
 * Included by index.php for both the normal page load and the AJAX search response.
 */

declare(strict_types=1);

if (!$rows): ?>
    <tr>
        <td colspan="10" class="px-4 py-6 text-center text-gray-400">
            No records found.
        </td>
    </tr>
<?php endif; ?>

<?php foreach ($rows as $r): ?>
    <tr class="hover:bg-gray-50 transition-colors duration-200">
        <td class="px-4 py-3 font-medium text-blue-700"><?= h($r['client_code']) ?></td>
        <td class="px-4 py-3"><?= h($r['name']) ?></td>
        <td class="px-4 py-3 max-w-xs truncate" title="<?= h($r['address']) ?>"><?= h($r['address']) ?></td>
        <td class="px-4 py-3"><?= h($r['mobile']) ?></td>
        <td class="px-4 py-3"><?= h($r['email']) ?></td>
        <td class="px-4 py-3 max-w-xs truncate" title="<?= h($r['medications']) ?>"><?= h($r['medications']) ?></td>
        <td class="px-4 py-3 text-right">
            <?= $r['medicine_value'] !== null ? '৳ ' . number_format((float)$r['medicine_value'], 2) : '—' ?>
        </td>
        <td class="px-4 py-3"><?= h($r['payment_method']) ?></td>
        <td class="px-4 py-3 max-w-xs truncate" title="<?= h($r['remarks']) ?>"><?= h($r['remarks']) ?></td>
        <td class="px-4 py-3">
            <div class="flex items-center justify-center gap-2">
                <?php if ($view === 'active' && in_array(current_role(), ['admin', 'editor'], true)): ?>
                    <a href="edit_client.php?id=<?= (int)$r['id'] ?>"
                       class="bg-yellow-500 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-yellow-600 transition-colors duration-200">
                        Edit
                    </a>
                    <form method="POST" action="delete_client.php"
                          onsubmit="return confirm('Move this client to Deleted? Their medical records are kept but hidden.');">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button type="submit"
                                class="bg-red-600 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-red-700 transition-colors duration-200">
                            Delete
                        </button>
                    </form>
                <?php elseif ($view === 'deleted' && current_role() === 'admin'): ?>
                    <form method="POST" action="restore_client.php"
                          onsubmit="return confirm('Restore this client to the active list?');">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button type="submit"
                                class="bg-green-600 text-white px-3 py-1 rounded text-xs font-semibold hover:bg-green-700 transition-colors duration-200">
                            Restore
                        </button>
                    </form>
                <?php else: ?>
                    <span class="text-gray-300">—</span>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php endforeach; ?>
