<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Share link created — Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<main class="card">
    <h1>Share link</h1>
    <p>Anyone with this link can view the bookmark (no login needed). You can revoke it anytime.</p>
    <p><code><?= htmlspecialchars($shareUrl) ?></code></p>
    <p><a href="/bookmarks/<?= (int) $bookmarkId ?>">Back to bookmark</a></p>
</main>
</body>
</html>
