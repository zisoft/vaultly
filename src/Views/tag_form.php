<?php require __DIR__ . '/layout_open.php'; ?>
<h1><?= $tag === null ? 'Create tag' : 'Edit tag' ?></h1>
<?php if ($error !== null): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= htmlspecialchars($action) ?>" style="max-width: 28rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <?php if (!empty($back)): ?><input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>"><?php endif; ?>
    <label>Name <input name="name" required maxlength="100" value="<?= htmlspecialchars($values['name'] ?? '') ?>"></label>
    <button type="submit" class="btn btn-primary">Save</button>
    <a class="btn" href="/tags">Cancel</a>
</form>
<?php require __DIR__ . '/layout_close.php'; ?>
