<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($bookmark['title'] !== '' ? $bookmark['title'] : $bookmark['url']) ?> — shared via Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<main class="card">
    <h1><?= htmlspecialchars($bookmark['title'] !== '' ? $bookmark['title'] : $bookmark['url']) ?></h1>
    <p><a href="<?= htmlspecialchars($bookmark['url']) ?>" rel="noopener noreferrer"><?= htmlspecialchars($bookmark['url']) ?></a></p>
    <?php if ($bookmark['description'] !== null): ?><p><?= htmlspecialchars($bookmark['description']) ?></p><?php endif; ?>
    <?php if ($bookmark['tags'] !== []): ?>
        <p class="tags">Tags: <?= implode(', ', array_map('htmlspecialchars', $bookmark['tags'])) ?></p>
    <?php endif; ?>
    <p><small>Shared via Vaultly — notes and owner information are not shown.</small></p>
</main>
</body>
</html>
