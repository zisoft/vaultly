<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Settings</h1>
<form method="post" action="/settings" style="max-width: 32rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <label class="checkbox"><input type="checkbox" name="fetch_favicons" value="1" <?= $prefs['fetch_favicons'] ? 'checked' : '' ?>> Fetch favicons locally</label>
    <p><small>When enabled, favicons are downloaded once and cached on this server instead of being loaded from an external service.</small></p>
    <button type="submit" class="btn btn-primary">Save</button>
</form>
<?php require __DIR__ . '/layout_close.php'; ?>
