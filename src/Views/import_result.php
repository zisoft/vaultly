<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Import finished — Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<main class="card">
    <h1>Import finished</h1>
    <p>Imported: <strong><?= (int) $imported ?></strong></p>
    <p>Skipped (duplicates or invalid): <strong><?= (int) $skipped ?></strong></p>
    <p><a href="/bookmarks">View bookmarks</a></p>
</main>
</body>
</html>
