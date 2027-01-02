<?php require __DIR__ . '/layout_open.php'; ?>
<h1><?= $bookmark === null ? 'Add bookmark' : 'Edit bookmark' ?></h1>
<?php if ($error !== null): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= htmlspecialchars($action) ?>" style="max-width: 32rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <?php if (!empty($back) && $back !== '/bookmarks'): ?><input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>"><?php endif; ?>
    <?php if (!empty($bookmarklet)): ?><input type="hidden" name="bookmarklet" value="1"><?php endif; ?>
    <label>URL <input name="url" type="url" required value="<?= htmlspecialchars($values['url'] ?? '') ?>"></label>
    <p id="url-warning" class="warning" hidden></p>
    <label>Title <input name="title" value="<?= htmlspecialchars($values['title'] ?? '') ?>"></label>
    <label>Description <textarea name="description"><?= htmlspecialchars($values['description'] ?? '') ?></textarea></label>
    <label>Notes <textarea name="notes"><?= htmlspecialchars($values['notes'] ?? '') ?></textarea></label>
    <label>Tags (comma separated)
        <span class="tag-input-wrap">
            <input name="tags" id="tags-input" value="<?= htmlspecialchars($values['tags'] ?? '') ?>" autocomplete="off">
            <ul class="tag-suggest" id="tag-suggest" hidden></ul>
        </span>
    </label>
    <label class="checkbox"><input type="checkbox" name="is_read" value="1" <?= !empty($values['is_read']) ? 'checked' : '' ?>> Read</label>
    <?php if (!empty($sharing_enabled)): ?>
    <label class="checkbox"><input type="checkbox" name="shared" value="1" <?= !empty($values['shared']) ? 'checked' : '' ?>> Share</label>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary"><?= $bookmark === null ? 'Save' : 'Save changes' ?></button>
</form>
<p><a href="<?= htmlspecialchars($back ?? '/bookmarks') ?>">← Back to bookmarks</a></p>
<script>
// Fetch title/description in the background when the URL changes; warn on duplicates.
var EXCLUDE_ID = <?= $bookmark === null ? 'null' : (int) $bookmark['id'] ?>;
var TAG_SUGGESTIONS = <?= json_encode($tagSuggestions ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
(function () {
    var input = document.getElementById('tags-input');
    var box = document.getElementById('tag-suggest');
    if (!input || !box) return;
    function currentToken() {
        var pos = input.selectionStart || input.value.length;
        var start = input.value.lastIndexOf(',', pos - 1) + 1;
        return { start: start, token: input.value.slice(start, pos) };
    }
    var active = -1;
    function pick(tag) {
        var { start } = currentToken();
        var before = input.value.slice(0, start);
        var after = input.value.slice(input.selectionStart || input.value.length);
        input.value = before + tag + ', ' + after.trimStart();
        input.focus();
        box.hidden = true;
        active = -1;
    }
    function render() {
        var { token } = currentToken();
        var needle = token.trim().toLowerCase();
        var matches = needle === '' ? [] : TAG_SUGGESTIONS.filter(function (t) {
            return t.toLowerCase().startsWith(needle) && !input.value.split(',').map(function (x) { return x.trim().toLowerCase(); }).includes(t.toLowerCase());
        }).slice(0, 8);
        box.innerHTML = '';
        active = -1;
        matches.forEach(function (tag, i) {
            var li = document.createElement('li');
            li.textContent = tag;
            li.dataset.index = i;
            li.addEventListener('mousedown', function (e) { e.preventDefault(); pick(tag); });
            box.appendChild(li);
        });
        box.hidden = matches.length === 0;
    }
    function highlight() {
        box.querySelectorAll('li').forEach(function (li, i) {
            li.classList.toggle('active', i === active);
        });
    }
    input.addEventListener('input', render);
    input.addEventListener('focus', render);
    input.addEventListener('blur', function () { setTimeout(function () { box.hidden = true; }, 150); });
    input.addEventListener('keydown', function (e) {
        var items = box.querySelectorAll('li');
        if (e.key === 'Escape') { box.hidden = true; return; }
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            if (items.length === 0) return;
            e.preventDefault();
            active = e.key === 'ArrowDown' ? (active + 1) % items.length : (active - 1 + items.length) % items.length;
            highlight();
        } else if ((e.key === 'Enter' || e.key === 'Tab') && active >= 0 && items[active]) {
            e.preventDefault();
            pick(items[active].textContent);
        }
    });
})();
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
