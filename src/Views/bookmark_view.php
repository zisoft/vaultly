<?php require __DIR__ . '/layout_open.php'; ?>
<h1><?= htmlspecialchars($bookmark['title'] !== '' ? $bookmark['title'] : $bookmark['url']) ?></h1>
<p><a href="<?= htmlspecialchars($bookmark['url']) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($bookmark['url']) ?></a></p>
<?php if ($bookmark['description'] !== null): ?><p><?= htmlspecialchars($bookmark['description']) ?></p><?php endif; ?>
<?php if ($bookmark['notes'] !== null): ?><p><strong>Notes:</strong> <?= htmlspecialchars($bookmark['notes']) ?></p><?php endif; ?>
<p>Status: <?= $bookmark['is_read'] ? 'read' : 'unread' ?></p>
<?php if ($bookmark['tags'] !== []): ?>
    <p class="entry-tags">Tags: <?= implode(' ', array_map(fn($t) => '<a href="/bookmarks?tag=' . urlencode($t) . '">#' . htmlspecialchars($t) . '</a>', $bookmark['tags'])) ?></p>
<?php endif; ?>
<p>Saved <?= htmlspecialchars($bookmark['created_at']) ?>, updated <?= htmlspecialchars($bookmark['updated_at']) ?></p>
<div>
    <?php if (!empty($sharing_enabled)): ?>
        <?php if ($has_share): ?>
        <form method="post" action="/bookmarks/<?= (int) $bookmark['id'] ?>/unshare" class="inline">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <button type="submit" class="btn">Revoke share link</button>
        </form>
    <?php else: ?>
        <form method="post" action="/bookmarks/<?= (int) $bookmark['id'] ?>/share" class="inline">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <button type="submit" class="btn">Create share link</button>
        </form>
        <?php endif; ?>
    <?php endif; ?>
    <a class="btn" href="/bookmarks/<?= (int) $bookmark['id'] ?>/edit">Edit</a>
    <form method="post" action="/bookmarks/<?= (int) $bookmark['id'] ?>/delete" class="inline confirm-delete">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <button type="submit" class="btn-danger">Delete</button>
    </form>
</div>
<p><a href="<?= htmlspecialchars($back ?? '/bookmarks') ?>">← Back to bookmarks</a></p>
<?php require __DIR__ . '/layout_close.php'; ?>
