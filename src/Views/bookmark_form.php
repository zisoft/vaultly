<?php require __DIR__ . '/layout_open.php'; ?>
<h1><?= $bookmark === null ? 'Add bookmark' : 'Edit bookmark' ?></h1>
<?php if ($error !== null): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= htmlspecialchars($action) ?>" style="max-width: 32rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <?php if (!empty($bookmarklet)): ?><input type="hidden" name="bookmarklet" value="1"><?php endif; ?>
    <label>URL <input name="url" type="url" required value="<?= htmlspecialchars($values['url'] ?? '') ?>"></label>
    <p id="url-warning" class="warning" hidden></p>
    <label>Title <input name="title" value="<?= htmlspecialchars($values['title'] ?? '') ?>"></label>
    <label>Description <textarea name="description"><?= htmlspecialchars($values['description'] ?? '') ?></textarea></label>
    <label>Notes <textarea name="notes"><?= htmlspecialchars($values['notes'] ?? '') ?></textarea></label>
    <label>Tags (comma separated) <input name="tags" list="tag-suggestions" value="<?= htmlspecialchars($values['tags'] ?? '') ?>"></label>
    <datalist id="tag-suggestions">
        <?php foreach ($tagSuggestions ?? [] as $suggestion): ?>
            <option value="<?= htmlspecialchars($suggestion) ?>">
        <?php endforeach; ?>
    </datalist>
    <label class="checkbox"><input type="checkbox" name="is_read" value="1" <?= !empty($values['is_read']) ? 'checked' : '' ?>> Read</label>
    <?php if (!empty($sharing_enabled)): ?>
    <label class="checkbox"><input type="checkbox" name="shared" value="1" <?= !empty($values['shared']) ? 'checked' : '' ?>> Share</label>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary"><?= $bookmark === null ? 'Save' : 'Save changes' ?></button>
</form>
<p><a href="/bookmarks">← Back to bookmarks</a></p>
<script>
// Fetch title/description in the background when the URL changes; warn on duplicates.
var EXCLUDE_ID = <?= $bookmark === null ? 'null' : (int) $bookmark['id'] ?>;
(function () {
    var urlInput = document.querySelector('input[name="url"]');
    var titleInput = document.querySelector('input[name="title"]');
    var descInput = document.querySelector('textarea[name="description"]');
    var warning = document.getElementById('url-warning');
    function checkUrl() {
        var url = urlInput.value.trim();
        if (!url) { warning.hidden = true; return; }
        var qs = '/bookmarks/metadata?url=' + encodeURIComponent(url);
        if (EXCLUDE_ID) qs += '&exclude=' + EXCLUDE_ID;
        fetch(qs)
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data) return;
                if (data.title && !titleInput.value) titleInput.value = data.title;
                if (data.description && !descInput.value) descInput.value = data.description;
                warning.hidden = !data.duplicate;
                warning.textContent = data.duplicate ? 'This URL is already in your bookmarks.' : '';
            })
            .catch(function () {});
    }
    urlInput.addEventListener('change', checkUrl);
    urlInput.addEventListener('blur', checkUrl);
    if (urlInput.value.trim()) checkUrl(); // bookmarklet prefill: fetch metadata on load
})();
</script>
<?php require __DIR__ . '/layout_close.php'; ?>
