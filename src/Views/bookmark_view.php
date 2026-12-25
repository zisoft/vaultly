<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($bookmark['title'] !== '' ? $bookmark['title'] : $bookmark['url']) ?> — Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<main>
    <h1><?= htmlspecialchars($bookmark['title'] !== '' ? $bookmark['title'] : $bookmark['url']) ?></h1>
    <p><a href="<?= htmlspecialchars($bookmark['url']) ?>" rel="noopener noreferrer"><?= htmlspecialchars($bookmark['url']) ?></a></p>
    <?php if ($bookmark['description'] !== null): ?><p><?= htmlspecialchars($bookmark['description']) ?></p><?php endif; ?>
    <?php if ($bookmark['notes'] !== null): ?><p><strong>Notes:</strong> <?= htmlspecialchars($bookmark['notes']) ?></p><?php endif; ?>
    <p>Status: <?= $bookmark['is_read'] ? 'read' : 'unread' ?></p>
    <?php if ($bookmark['tags'] !== []): ?>
        <p class="tags">Tags: <?= implode(', ', array_map('htmlspecialchars', $bookmark['tags'])) ?></p>
    <?php endif; ?>
    <p>Saved <?= htmlspecialchars($bookmark['created_at']) ?>, updated <?= htmlspecialchars($bookmark['updated_at']) ?></p>
    <p>
        <?php if ($has_share): ?>
            <form method="post" action="/bookmarks/<?= (int) $bookmark['id'] ?>/unshare" class="inline">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <button type="submit">Revoke share link</button>
            </form>
        <?php else: ?>
            <form method="post" action="/bookmarks/<?= (int) $bookmark['id'] ?>/share" class="inline">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <button type="submit">Create share link</button>
            </form>
        <?php endif; ?>
    </p>
    <p>
        <a href="/bookmarks/<?= (int) $bookmark['id'] ?>/edit">Edit</a>
        <form method="post" action="/bookmarks/<?= (int) $bookmark['id'] ?>/delete" class="inline">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <button type="submit">Delete</button>
        </form>
    </p>
    <p><a href="/bookmarks">Back to bookmarks</a></p>
</main>
</body>
</html>
