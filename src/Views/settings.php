<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Settings</h1>
<?php if (($user['role'] ?? '') === 'admin'): ?>
<h2>Administration</h2>
<p><a href="/users">Manage users</a></p>
<?php endif; ?>
<h2>Profile</h2>
<p><a href="/settings/password">Change password</a></p>

<form method="post" action="/settings" class="settings-form" style="max-width: 32rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <h2>Theme</h2>
    <label><select name="theme">
        <option value="auto" <?= $prefs['theme'] === 'auto' ? 'selected' : '' ?>>Auto</option>
        <option value="light" <?= $prefs['theme'] === 'light' ? 'selected' : '' ?>>Light</option>
        <option value="dark" <?= $prefs['theme'] === 'dark' ? 'selected' : '' ?>>Dark</option>
    </select></label>
    <p><small>Whether to use a light or dark theme, or automatically adjust based on your system's settings.</small></p>

    <h2>Bookmark date format</h2>
    <label><select name="date_format">
        <option value="absolute" <?= $prefs['date_format'] === 'absolute' ? 'selected' : '' ?>>Absolute</option>
        <option value="relative" <?= $prefs['date_format'] === 'relative' ? 'selected' : '' ?>>Relative</option>
        <option value="hidden" <?= $prefs['date_format'] === 'hidden' ? 'selected' : '' ?>>Hidden</option>
    </select></label>
    <p><small>Whether to show bookmark dates as relative (how long ago), or as absolute dates. Alternatively the date can be hidden.</small></p>

    <h2>Bookmark description</h2>
    <label><select name="description_layout">
        <option value="inline" <?= $prefs['description_layout'] === 'inline' ? 'selected' : '' ?>>Inline</option>
        <option value="separate" <?= $prefs['description_layout'] === 'separate' ? 'selected' : '' ?>>Separate blocks</option>
    </select></label>
    <p><small>Whether to show bookmark descriptions and tags in the same line, or as separate blocks.</small></p>

    <label class="checkbox"><input type="checkbox" name="show_url" value="1" <?= $prefs['show_url'] ? 'checked' : '' ?>> Show bookmark URL</label>
    <p><small>When enabled, this setting displays the bookmark URL below the title.</small></p>

    <label class="checkbox"><input type="checkbox" name="show_notes" value="1" <?= $prefs['show_notes'] ? 'checked' : '' ?>> Show notes permanently</label>
    <p><small>When enabled, bookmark notes are shown in the list, without having to open each bookmark.</small></p>

    <h2>Bookmark actions</h2>
    <?php foreach (['view' => 'View', 'edit' => 'Edit', 'archive' => 'Archive', 'remove' => 'Remove'] as $key => $label): ?>
        <label class="checkbox"><input type="checkbox" name="actions[]" value="<?= $key ?>" <?= in_array($key, $prefs['actions'], true) ? 'checked' : '' ?>> <?= $label ?></label>
    <?php endforeach; ?>
    <p><small>Which actions to display for each bookmark.</small></p>

    <h2>Open bookmarks in</h2>
    <label><select name="open_in">
        <option value="new" <?= $prefs['open_in'] === 'new' ? 'selected' : '' ?>>New page</option>
        <option value="same" <?= $prefs['open_in'] === 'same' ? 'selected' : '' ?>>Same page</option>
    </select></label>
    <p><small>Whether to open bookmarks a new page or in the same page.</small></p>

    <h2>Items per page</h2>
    <label><input type="number" name="per_page" min="5" max="100" value="<?= (int) $prefs['per_page'] ?>"></label>
    <p><small>The number of bookmarks to display per page.</small></p>

    <label class="checkbox"><input type="checkbox" name="sticky_pagination" value="1" <?= $prefs['sticky_pagination'] ? 'checked' : '' ?>> Sticky pagination</label>
    <p><small>When enabled, the pagination controls stick to the bottom of the screen.</small></p>

    <h2>Tag grouping</h2>
    <label><select name="tag_grouping">
        <option value="disabled" <?= $prefs['tag_grouping'] === 'disabled' ? 'selected' : '' ?>>Disabled</option>
        <option value="alphabetical" <?= $prefs['tag_grouping'] === 'alphabetical' ? 'selected' : '' ?>>Alphabetical</option>
    </select></label>
    <p><small>When enabled, the tags in the side panel are grouped alphabetically by their first letter.</small></p>

    <label class="checkbox"><input type="checkbox" name="collapse_side_panel" value="1" <?= $prefs['collapse_side_panel'] ? 'checked' : '' ?>> Collapse side panel</label>
    <p><small>When enabled, the tags side panel is collapsed by default to give more space to the bookmark list. Instead, the tags are shown in an expandable drawer via the Filter button.</small></p>

    <label class="checkbox"><input type="checkbox" name="hide_bundles" value="1" <?= $prefs['hide_bundles'] ? 'checked' : '' ?>> Hide bundles</label>
    <p><small>Hides the bundles in the side panel if you don't intend to use them.</small></p>

    <h2>Tag search</h2>
    <label><select name="tag_search">
        <option value="strict" <?= $prefs['tag_search'] === 'strict' ? 'selected' : '' ?>>Strict</option>
        <option value="lax" <?= $prefs['tag_search'] === 'lax' ? 'selected' : '' ?>>Lax</option>
    </select></label>
    <p><small>In strict mode, tags must be prefixed with a hash (#). In lax mode, words matching an existing tag are also treated as tag searches.</small></p>

    <h2>Sharing &amp; creation defaults</h2>
    <label class="checkbox"><input type="checkbox" name="enable_sharing" value="1" <?= $prefs['enable_sharing'] ? 'checked' : '' ?>> Enable bookmark sharing</label>
    <p><small>Allows creating share links for bookmarks. Disabling this feature will hide all previously shared bookmarks from other users.</small></p>

    <label class="checkbox"><input type="checkbox" name="enable_public_sharing" value="1" <?= $prefs['enable_public_sharing'] ? 'checked' : '' ?>> Enable public bookmark sharing</label>
    <p><small>Makes shared bookmarks publicly accessible, without requiring a login. Anyone with a link can view shared bookmarks.</small></p>

    <label class="checkbox"><input type="checkbox" name="unread_by_default" value="1" <?= $prefs['unread_by_default'] ? 'checked' : '' ?>> Create bookmarks as unread by default</label>
    <p><small>Sets the default state for the &ldquo;Read&rdquo; option when creating a new bookmark. This can be overridden when creating each new bookmark.</small></p>

    <label class="checkbox"><input type="checkbox" name="shared_by_default" value="1" <?= $prefs['shared_by_default'] ? 'checked' : '' ?>> Create bookmarks as shared by default</label>
    <p><small>Sets the default state for the &ldquo;Share&rdquo; option when creating a new bookmark: a share link is created automatically. Requires sharing and public sharing to be enabled.</small></p>

    <h2>Auto Tagging</h2>
    <label><textarea name="auto_tagging" rows="6" style="font-family: ui-monospace, monospace;"><?= htmlspecialchars($prefs['auto_tagging']) ?></textarea></label>
    <p><small>Automatically adds tags to bookmarks based on predefined rules. Each line is a single rule that maps a URL to one or more tags. For example:</small></p>
    <p><code>youtube.com video</code><br><code>reddit.com/r/Music music reddit</code></p>

    <h2>Favicons</h2>
    <label class="checkbox"><input type="radio" name="favicon_mode" value="local" <?= ($prefs['favicon_mode'] ?? 'local') === 'local' ? 'checked' : '' ?>> Local cache (recommended) — downloaded once and cached on this server</label>
    <label class="checkbox"><input type="radio" name="favicon_mode" value="fallback" <?= ($prefs['favicon_mode'] ?? '') === 'fallback' ? 'checked' : '' ?>> Local cache, with DuckDuckGo fallback — higher hit rate, but your browser contacts a third party for misses</label>
    <label class="checkbox"><input type="radio" name="favicon_mode" value="none" <?= ($prefs['favicon_mode'] ?? '') === 'none' ? 'checked' : '' ?>> None — no favicons</label>

    <button type="submit" class="btn btn-primary">Save</button>
</form>

<h2 id="import-export">Import</h2>
<p>Import bookmarks and tags in the Netscape HTML format. New bookmarks are added and duplicates are skipped.</p>
<form method="post" action="/bookmarks/import" enctype="multipart/form-data" style="max-width: 32rem;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <label class="checkbox"><input type="checkbox" name="import_public" value="1"> Import public bookmarks as shared</label>
    <p><small>When importing from a service that marks bookmarks as public or private (using the <code>PRIVATE</code> attribute), this option imports all bookmarks marked as not private as shared bookmarks. Otherwise, all bookmarks are imported as private.</small></p>
    <label class="inline">File <input type="file" name="file" accept=".html,.htm" required></label>
    <button type="submit" class="btn btn-primary">Upload</button>
</form>

<h2>Export</h2>
<p>Export all bookmarks in Netscape HTML format.</p>
<p><a class="btn btn-primary" href="/bookmarks/export">Download (.html)</a></p>

<div style="display: flex; justify-content: space-between; align-items: center;">
    <h2>API tokens</h2>
    <a class="btn" href="/tokens/new">New token</a>
</div>
<?php if ($tokens === []): ?>
    <p>No tokens yet.</p>
<?php endif; ?>
<table>
    <thead><tr><th>Name</th><th>Created</th><th>Expires</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($tokens as $t): ?>
        <tr>
            <td><?= htmlspecialchars($t['name'] ?? '—') ?></td>
            <td><?= htmlspecialchars($t['created_at']) ?></td>
            <td><?= htmlspecialchars($t['expires_at']) ?></td>
            <td>
                <form method="post" action="/tokens/<?= (int) $t['id'] ?>/revoke" class="inline confirm-delete">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <button type="submit" class="btn">Revoke</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<h2>Bookmarklet</h2>
<p>Drag the button below into your browser's bookmark bar. Clicking it opens Vaultly with the current page prefilled; after saving, the window closes itself.</p>
<p>
    <label class="radio"><input type="radio" name="bookmarklet-mode" value="server" checked> Detect title and description on the server</label><br>
    <label class="radio"><input type="radio" name="bookmarklet-mode" value="browser"> Detect title and description in the browser</label>
</p>
<p><a href="" id="bookmarklet-btn" class="btn btn-primary">📎 Add bookmark</a></p>
<script>
(function () {
    var base = <?= json_encode($baseUrl) ?>;
    var btn = document.getElementById('bookmarklet-btn');
    function url(mode) {
        if (mode === 'browser') {
            return "javascript:(function(){var d=document.querySelector('meta[name=\"description\"]');window.open('" + base + "/bookmarks/new?url='+encodeURIComponent(location.href)+'&title='+encodeURIComponent(document.title)+'&description='+encodeURIComponent(d?d.content:'')+'&bookmarklet=1','_blank','width=640,height=760');})();";
        }
        return "javascript:window.open('" + base + "/bookmarks/new?url='+encodeURIComponent(location.href)+'&bookmarklet=1','_blank','width=640,height=760');void(0);";
    }
    document.querySelectorAll('input[name="bookmarklet-mode"]').forEach(function (r) {
        r.addEventListener('change', function () { btn.href = url(r.value); });
    });
    btn.href = url('server');
})();
</script>

<h2>About</h2>
<table class="about-table">
    <tr><th scope="row">Version</th><td><?= htmlspecialchars($version ?? '') ?></td></tr>
    <tr><th scope="row">Links</th>
        <td>
            <a href="https://github.com/zisoft/vaultly" target="_blank" rel="noopener noreferrer">GitHub</a><br>
            <a href="https://github.com/zisoft/vaultly/blob/master/CHANGELOG.md" target="_blank" rel="noopener noreferrer">Changelog</a>
        </td></tr>
</table>
<?php require __DIR__ . '/layout_close.php'; ?>
