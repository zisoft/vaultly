<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Bookmarks — Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header>
    <span><a href="/">Vaultly</a> — Bookmarks</span>
    <form method="post" action="/logout">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <button type="submit">Sign out</button>
    </form>
</header>
<main>
    <form method="get" action="/bookmarks" class="filters">
        <input name="q" placeholder="Search title, description, URL…" value="<?= htmlspecialchars($filters['q'] ?? '') ?>">
        <input name="tag" placeholder="Tag" value="<?= htmlspecialchars($filters['tag'] ?? '') ?>">
        <select name="is_read">
            <option value="" <?= ($filters['is_read'] ?? '') === '' ? 'selected' : '' ?>>All</option>
            <option value="1" <?= ($filters['is_read'] ?? '') === '1' ? 'selected' : '' ?>>Read</option>
            <option value="0" <?= ($filters['is_read'] ?? '') === '0' ? 'selected' : '' ?>>Unread</option>
        </select>
        <button type="submit">Filter</button>
    </form>
    <p><a href="/bookmarks/new">Add bookmark</a> · <a href="/bookmarks/import">Import</a> · <a href="/bookmarks/export">Export</a></p>
    <?php if ($bookmarks === []): ?>
        <p>No bookmarks yet.</p>
    <?php endif; ?>
    <?php foreach ($bookmarks as $b): ?>
        <article class="bookmark">
            <h2><a href="/bookmarks/<?= (int) $b['id'] ?>"><?= htmlspecialchars($b['title'] !== '' ? $b['title'] : $b['url']) ?></a>
                <?= $b['is_read'] ? '<span class="read">read</span>' : '<span class="unread">unread</span>' ?></h2>
            <p><a href="<?= htmlspecialchars($b['url']) ?>" rel="noopener noreferrer"><?= htmlspecialchars($b['url']) ?></a></p>
            <?php if ($b['description'] !== null): ?><p><?= htmlspecialchars($b['description']) ?></p><?php endif; ?>
            <?php if ($b['tags'] !== []): ?>
                <p class="tags"><?= implode(', ', array_map('htmlspecialchars', $b['tags'])) ?></p>
            <?php endif; ?>
            <p>
                <a href="/bookmarks/<?= (int) $b['id'] ?>/edit">Edit</a>
                <form method="post" action="/bookmarks/<?= (int) $b['id'] ?>/delete" class="inline">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <button type="submit">Delete</button>
                </form>
            </p>
        </article>
    <?php endforeach; ?>
</main>
</body>
</html>
