<?php require __DIR__ . '/layout_open.php'; ?>
<div style="display: flex; justify-content: space-between; align-items: center;">
    <h1>Bundles</h1>
    <a class="btn" href="/bundles/new">Add bundle</a>
</div>
<?php if ($bundles === []): ?>
    <p>No bundles yet. Create one to save a filter set.</p>
<?php endif; ?>
<ul class="bundle-list">
    <?php foreach ($bundles as $bundle): ?>
        <li>
            <span class="bundle-name"><?= htmlspecialchars($bundle['name']) ?></span>
            <span class="bundle-actions">
                <form method="post" action="/bundles/<?= (int) $bundle['id'] ?>/move-up" class="inline">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <button type="submit" class="btn-link" title="Move up">↑</button>
                </form>
                <form method="post" action="/bundles/<?= (int) $bundle['id'] ?>/move-down" class="inline">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <button type="submit" class="btn-link" title="Move down">↓</button>
                </form>
                <a href="/bundles/<?= (int) $bundle['id'] ?>/edit">Edit</a>
                <form method="post" action="/bundles/<?= (int) $bundle['id'] ?>/delete" class="inline confirm-delete">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <button type="submit" class="btn-link">Remove</button>
                </form>
            </span>
        </li>
    <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/layout_close.php'; ?>
