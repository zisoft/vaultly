<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Shared bookmarks</h1>
<?php if ($bookmarks === []): ?>
    <p>No bookmarks are currently shared publicly.</p>
<?php else: ?>
    <ul class="entry-list">
        <?php foreach ($bookmarks as $b): ?>
            <li class="entry">
                <div class="entry-head">
                    <a class="entry-title" href="<?= htmlspecialchars($b['url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($b['title']) ?></a>
                </div>
                <?php if ((string) $b['description'] !== ''): ?>
                    <p class="entry-desc"><?= htmlspecialchars((string) $b['description']) ?></p>
                <?php endif; ?>
                <?php if ($b['tags'] !== []): ?>
                    <p class="entry-tags"><?= htmlspecialchars(implode(' ', array_map(static fn(string $t): string => '#' . $t, $b['tags']))) ?></p>
                <?php endif; ?>
                <p class="entry-meta"><?= htmlspecialchars($b['created_at']) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require __DIR__ . '/layout_close.php'; ?>
