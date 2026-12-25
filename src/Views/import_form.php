<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Import bookmarks</h1>
<p>Upload a browser bookmarks export (Netscape HTML format, e.g. from
   Chrome or Firefox). Folders become tags, original dates are kept,
   duplicates are skipped.</p>
<?php if ($error !== null): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<form method="post" action="/bookmarks/import" enctype="multipart/form-data" style="max-width: 28rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <label>File <input type="file" name="file" accept=".html,.htm" required></label>
    <button type="submit" class="btn btn-primary">Import</button>
</form>
<p><a href="/bookmarks">← Back to bookmarks</a></p>
<?php require __DIR__ . '/layout_close.php'; ?>
