<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Welcome, <?= htmlspecialchars($user['username']) ?></h1>
<p><?= (int) $counts['total'] ?> bookmarks, <?= (int) $counts['unread'] ?> unread.</p>
<p>
    <a class="btn btn-primary" href="/bookmarks/new">Add bookmark</a>
    <a class="btn" href="/bookmarks">Browse bookmarks</a>
    <a class="btn" href="/bookmarks/import">Import</a>
    <a class="btn" href="/bookmarks/export">Export</a>
    <a class="btn" href="/tokens">API tokens</a>
    <?php if ($user['role'] === 'admin'): ?>
        <a class="btn" href="/users">Manage users</a>
    <?php endif; ?>
</p>
<?php require __DIR__ . '/layout_close.php'; ?>
