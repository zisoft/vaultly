<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Merge Tags</h1>
<p>Move all bookmarks from one tag to another, then delete the source tag.</p>
<?php if ($error !== null): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<form method="post" action="/tags/merge" style="max-width: 28rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <label>From tag
        <select name="from_id" required>
            <?php foreach ($tags as $t): ?>
                <option value="<?= (int) $t['id'] ?>">#<?= htmlspecialchars($t['name']) ?> (<?= (int) $t['count'] ?>)</option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Into tag
        <select name="to_id" required>
            <?php foreach ($tags as $t): ?>
                <option value="<?= (int) $t['id'] ?>">#<?= htmlspecialchars($t['name']) ?> (<?= (int) $t['count'] ?>)</option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit" class="btn btn-primary">Merge</button>
    <a class="btn" href="/tags">Cancel</a>
</form>
<?php require __DIR__ . '/layout_close.php'; ?>
