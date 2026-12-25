<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Token created</h1>
<p class="error">Copy it now — it will not be shown again.</p>
<p><code><?= htmlspecialchars($token) ?></code></p>
<p><a href="/settings">← Back to settings</a></p>
<?php require __DIR__ . '/layout_close.php'; ?>
