<?php require __DIR__ . '/layout_open.php'; ?>
<h1>New API token</h1>
<?php if ($error !== null): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<form method="post" action="/tokens" style="max-width: 28rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <label>Name (optional) <input name="name" value="<?= htmlspecialchars($values['name'] ?? '') ?>"></label>
    <label>Valid for
        <select name="days">
            <option value="30" <?= ($values['days'] ?? '90') === '30' ? 'selected' : '' ?>>30 days</option>
            <option value="90" <?= ($values['days'] ?? '90') === '90' ? 'selected' : '' ?>>90 days</option>
            <option value="365" <?= ($values['days'] ?? '') === '365' ? 'selected' : '' ?>>1 year</option>
        </select>
    </label>
    <button type="submit" class="btn btn-primary">Create token</button>
    <a class="btn" href="/settings">Cancel</a>
</form>
<?php require __DIR__ . '/layout_close.php'; ?>
