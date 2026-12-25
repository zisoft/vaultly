<?php require __DIR__ . '/layout_open.php'; ?>
<div class="bundle-form-layout">
    <form method="post" action="<?= htmlspecialchars($action) ?>" id="bundle-form">
        <h1><?= $bundle === null ? 'New bundle' : 'Edit bundle' ?></h1>
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <?php if ($error !== null): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <label>Name <input name="name" required value="<?= htmlspecialchars($values['name'] ?? '') ?>"></label>
        <label>Search terms <input name="search_terms" value="<?= htmlspecialchars($values['search_terms'] ?? '') ?>">
            <small>Comma separated. All of these terms must be present in a bookmark to match.</small></label>
        <label>Tags <input name="tags_any" value="<?= htmlspecialchars($values['tags_any'] ?? '') ?>">
            <small>Comma separated. At least one of these tags must be present to match.</small></label>
        <label>Required tags <input name="tags_required" value="<?= htmlspecialchars($values['tags_required'] ?? '') ?>">
            <small>Comma separated. All of these tags must be present to match.</small></label>
        <label>Excluded tags <input name="tags_excluded" value="<?= htmlspecialchars($values['tags_excluded'] ?? '') ?>">
            <small>Comma separated. None of these tags may be present to match.</small></label>
        <label>Reading state
            <select name="is_read">
                <option value="" <?= ($values['is_read'] ?? '') === '' ? 'selected' : '' ?>>All</option>
                <option value="0" <?= ($values['is_read'] ?? '') === '0' ? 'selected' : '' ?>>Unread only</option>
                <option value="1" <?= ($values['is_read'] ?? '') === '1' ? 'selected' : '' ?>>Read only</option>
            </select>
        </label>
        <label>Sort order
            <select name="sort">
                <option value="newest" <?= ($values['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>>Newest first</option>
                <option value="oldest" <?= ($values['sort'] ?? '') === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
                <option value="title" <?= ($values['sort'] ?? '') === 'title' ? 'selected' : '' ?>>Title A–Z</option>
            </select>
        </label>
        <label>Sharing state
            <select name="shared">
                <option value="all" <?= ($values['shared'] ?? 'all') === 'all' ? 'selected' : '' ?>>All</option>
                <option value="shared" <?= ($values['shared'] ?? '') === 'shared' ? 'selected' : '' ?>>Shared only</option>
                <option value="not_shared" <?= ($values['shared'] ?? '') === 'not_shared' ? 'selected' : '' ?>>Not shared</option>
            </select>
        </label>
        <p>
            <button type="submit" class="btn btn-primary">Save</button>
            <a class="btn" href="/bundles">Cancel</a>
        </p>
    </form>
    <section>
        <h1>Preview</h1>
        <p id="preview-count">Loading…</p>
        <div id="preview-list"></div>
    </section>
</div>
<script>
// Live preview: re-query the server whenever a filter field changes.
(function () {
    var form = document.getElementById('bundle-form');
    var timer;
    function refresh() {
        var params = new URLSearchParams(new FormData(form));
        params.delete('csrf');
        fetch('/bundles/preview?' + params.toString())
            .then(function (r) { return r.json(); })
            .then(function (data) {
                document.getElementById('preview-count').textContent =
                    'Found ' + data.count + ' bookmark' + (data.count === 1 ? '' : 's') + ' matching this bundle.';
                document.getElementById('preview-list').innerHTML = data.bookmarks.map(function (b) {
                    return '<article class="entry"><div class="entry-head">' +
                        '<a class="entry-title" href="' + b.url.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener noreferrer">' +
                        (b.title || b.url).replace(/</g, '&lt;') + '</a></div>' +
                        (b.description ? '<p class="entry-desc">' + b.description.replace(/</g, '&lt;') + '</p>' : '') +
                        '<p class="entry-foot">' + b.created_at + '</p></article>';
                }).join('');
            });
    }
    form.querySelectorAll('input, select').forEach(function (el) {
        el.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(refresh, 300); });
        el.addEventListener('change', refresh);
    });
    refresh();
})();
</script>
<?php require __DIR__ . '/layout_close.php'; ?>
