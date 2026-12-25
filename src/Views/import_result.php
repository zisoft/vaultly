<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Import finished</h1>
<p>Imported: <strong><?= (int) $imported ?></strong></p>
<p>Skipped (duplicates or invalid): <strong><?= (int) $skipped ?></strong></p>
<p><a href="/bookmarks">← View bookmarks</a></p>
<?php require __DIR__ . '/layout_close.php'; ?>
