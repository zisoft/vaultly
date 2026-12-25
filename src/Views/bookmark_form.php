<?php require __DIR__ . '/layout_open.php'; ?>
<h1><?= $bookmark === null ? 'Add bookmark' : 'Edit bookmark' ?></h1>
<?php if ($error !== null): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= htmlspecialchars($action) ?>" style="max-width: 32rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <label>URL <input name="url" type="url" required value="<?= htmlspecialchars($values['url'] ?? '') ?>"></label>
    <label>Title <input name="title" value="<?= htmlspecialchars($values['title'] ?? '') ?>"></label>
    <label>Description <textarea name="description"><?= htmlspecialchars($values['description'] ?? '') ?></textarea></label>
    <label>Notes <textarea name="notes"><?= htmlspecialchars($values['notes'] ?? '') ?></textarea></label>
    <label>Tags (comma separated) <input name="tags" value="<?= htmlspecialchars($values['tags'] ?? '') ?>"></label>
    <label class="checkbox"><input type="checkbox" name="is_read" value="1" <?= !empty($values['is_read']) ? 'checked' : '' ?>> Read</label>
    <button type="submit" class="btn btn-primary"><?= $bookmark === null ? 'Save' : 'Save changes' ?></button>
</form>
<p><a href="/bookmarks">← Back to bookmarks</a></p>
<?php require __DIR__ . '/layout_close.php'; ?>
