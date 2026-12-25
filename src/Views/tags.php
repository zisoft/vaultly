<?php require __DIR__ . '/layout_open.php'; ?>
<div style="display: flex; justify-content: space-between; align-items: center;">
    <h1>Tags</h1>
    <p>
        <a class="btn" href="/tags/new?back=<?= urlencode('/tags' . ($qs = http_build_query(array_filter(['q' => $filters['q'] ?? '', 'unused_only' => !empty($filters['unused_only']) ? '1' : '', 'sort' => $filters['sort'] ?? ''])) ? '?' . $qs : '')) ?>">Create Tag</a>
        <a class="btn" href="/tags/merge">Merge Tags</a>
    </p>
</div>
<form method="get" action="/tags" class="tag-filter-bar">
    <input type="search" name="q" placeholder="Search tags…" value="<?= htmlspecialchars($filters['q'] ?? '') ?>">
    <select name="sort" onchange="this.form.submit()">
        <option value="name_asc" <?= ($filters['sort'] ?? 'name_asc') === 'name_asc' ? 'selected' : '' ?>>Name A–Z</option>
        <option value="name_desc" <?= ($filters['sort'] ?? '') === 'name_desc' ? 'selected' : '' ?>>Name Z–A</option>
        <option value="count_desc" <?= ($filters['sort'] ?? '') === 'count_desc' ? 'selected' : '' ?>>Most used</option>
        <option value="count_asc" <?= ($filters['sort'] ?? '') === 'count_asc' ? 'selected' : '' ?>>Least used</option>
    </select>
    <label class="checkbox"><input type="checkbox" name="unused_only" value="1" <?= !empty($filters['unused_only']) ? 'checked' : '' ?> onchange="this.form.submit()"> Show only unused tags</label>
    <button type="submit" class="btn">Search</button>
</form>
<p><?= count($tags) ?> tags total</p>
<table>
    <thead><tr><th>Name</th><th>Bookmarks</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($tags as $t): ?>
        <tr>
            <td><?= htmlspecialchars($t['name']) ?></td>
            <td><a href="/bookmarks?tag=<?= urlencode($t['name']) ?>"><?= (int) $t['count'] ?></a></td>
            <td class="row-actions">
                <a href="/tags/<?= (int) $t['id'] ?>/edit?back=<?= urlencode('/tags' . ($qs = http_build_query(array_filter(['q' => $filters['q'] ?? '', 'unused_only' => !empty($filters['unused_only']) ? '1' : '', 'sort' => $filters['sort'] ?? ''])) ? '?' . $qs : '')) ?>">Edit</a>
                <form method="post" action="/tags/<?= (int) $t['id'] ?>/delete" class="inline confirm-delete">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="back" value="<?= htmlspecialchars('/tags' . ($qs = http_build_query(array_filter(['q' => $filters['q'] ?? '', 'unused_only' => !empty($filters['unused_only']) ? '1' : '', 'sort' => $filters['sort'] ?? ''])) ? '?' . $qs : '')) ?>">
                    <button type="submit" class="btn-link">Remove</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/layout_close.php'; ?>
