<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Settings</h1>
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

    <label class="checkbox"><input type="checkbox" name="fetch_favicons" value="1" <?= $prefs['fetch_favicons'] ? 'checked' : '' ?>> Fetch favicons locally</label>
    <p><small>When enabled, favicons are downloaded once and cached on this server instead of being loaded from an external service.</small></p>

    <button type="submit" class="btn btn-primary">Save</button>
</form>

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
<?php require __DIR__ . '/layout_close.php'; ?>
