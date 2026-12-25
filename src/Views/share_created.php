<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Share link</h1>
<p>Anyone with this link can view the bookmark (no login needed). You can revoke it anytime.</p>
<p><code><?= htmlspecialchars($shareUrl) ?></code></p>
<p><a href="/bookmarks/<?= (int) $bookmarkId ?>">← Back to bookmark</a></p>
<?php require __DIR__ . '/layout_close.php'; ?>
