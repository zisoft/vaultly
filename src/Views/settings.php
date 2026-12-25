<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Settings</h1>
<form method="post" action="/settings" style="max-width: 32rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <label class="checkbox"><input type="checkbox" name="fetch_favicons" value="1" <?= $prefs['fetch_favicons'] ? 'checked' : '' ?>> Fetch favicons locally</label>
    <p><small>When enabled, favicons are downloaded once and cached on this server instead of being loaded from an external service.</small></p>
    <button type="submit" class="btn btn-primary">Save</button>
</form>

<h2>API tokens</h2>
<?php if ($error !== null): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<h3>New token</h3>
<form method="post" action="/tokens" style="max-width: 28rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <label>Name (optional) <input name="name"></label>
    <label>Valid for
        <select name="days">
            <option value="30">30 days</option>
            <option value="90" selected>90 days</option>
            <option value="365">1 year</option>
        </select>
    </label>
    <button type="submit" class="btn btn-primary">Create token</button>
</form>
<h3>Your tokens</h3>
<?php if ($tokens === []): ?>
    <p>No tokens yet.</p>
<?php endif; ?>
<table>
    <thead><tr><th>Name</th><th>Created</th><th>Expires</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($tokens as $t): ?>
        <tr>
            <td><?= htmlspecialchars($t['name'] ?? '—') ?></td>
            <td><?= htmlspecialchars($t['created_at']) ?></td>
            <td><?= htmlspecialchars($t['expires_at']) ?></td>
            <td><?= $t['revoked_at'] !== null ? 'revoked' : 'active' ?></td>
            <td>
                <?php if ($t['revoked_at'] === null): ?>
                    <form method="post" action="/tokens/<?= (int) $t['id'] ?>/revoke" class="inline">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <button type="submit" class="btn">Revoke</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/layout_close.php'; ?>
