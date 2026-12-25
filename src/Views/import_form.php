<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Import bookmarks — Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<main class="card">
    <h1>Import bookmarks</h1>
    <p>Upload a browser bookmarks export (Netscape HTML format, e.g. from
       Chrome or Firefox). Folders become tags, original dates are kept,
       duplicates are skipped.</p>
    <?php if ($error !== null): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="post" action="/bookmarks/import" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <label>File <input type="file" name="file" accept=".html,.htm" required></label>
        <button type="submit">Import</button>
    </form>
    <p><a href="/bookmarks">Back to bookmarks</a></p>
</main>
</body>
</html>
