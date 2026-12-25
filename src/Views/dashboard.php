<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header>
    <span>Signed in as <strong><?= htmlspecialchars($user['username']) ?></strong> (<?= htmlspecialchars($user['role']) ?>)</span>
    <form method="post" action="/logout">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <button type="submit">Sign out</button>
    </form>
</header>
<main>
    <h1>Vaultly</h1>
    <p><?= (int) $counts['total'] ?> bookmarks, <?= (int) $counts['unread'] ?> unread.</p>
    <nav>
        <ul>
            <li><a href="/bookmarks">Your bookmarks</a></li>
            <li><a href="/bookmarks/import">Import bookmarks</a></li>
            <li><a href="/bookmarks/export">Export bookmarks</a></li>
            <li><a href="/tokens">API tokens</a></li>
            <?php if ($user['role'] === 'admin'): ?>
                <li><a href="/users">Manage users</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</main>
</body>
</html>
