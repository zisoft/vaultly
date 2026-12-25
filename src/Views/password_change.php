<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Change password</h1>
<?php if ($error !== null): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<?php if ($done): ?>
    <p class="warning">Password changed.</p>
<?php endif; ?>
<form method="post" action="/settings/password" style="max-width: 28rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <label>Current password <input type="password" name="current" required autocomplete="current-password"></label>
    <label>New password <input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
    <label>Confirm new password <input type="password" name="confirm" required minlength="8" autocomplete="new-password"></label>
    <button type="submit" class="btn btn-primary">Change password</button>
    <a class="btn" href="/settings">Cancel</a>
</form>
<?php require __DIR__ . '/layout_close.php'; ?>
