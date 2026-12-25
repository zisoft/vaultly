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
    <h1>Your bookmarks</h1>
    <p>Coming soon — authentication is working.</p>
    <?php if ($user['role'] === 'admin'): ?>
        <p><a href="/users">Manage users</a></p>
    <?php endif; ?>
</main>
</body>
</html>
