<?php require __DIR__ . '/layout_open.php'; ?>
<div class="bookmarks-layout">
    <section>
        <h1 class="page-title">Bookmarks</h1>
        <div class="search-area">
        <form method="get" action="/bookmarks" class="search-row">
            <input type="search" name="q" placeholder="Search for words or #tags" value="<?= htmlspecialchars($filters['q'] ?? '') ?>">
            <?php if (!empty($filters['tags'])): ?>
                <?php foreach ($filters['tags'] as $tag): ?>
                    <input type="hidden" name="tag" value="<?= htmlspecialchars($tag) ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            <button type="button" class="btn" id="config-toggle" title="Search settings" aria-expanded="false" aria-haspopup="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><circle cx="9" cy="6" r="2" fill="white"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2" fill="white"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="7" cy="18" r="2" fill="white"/></svg>
            </button>
            <button type="submit" class="btn">Search</button>
        </form>
        <form method="get" action="/bookmarks" id="config-panel" class="config-panel" hidden>
            <input type="hidden" name="q" value="<?= htmlspecialchars($filters['q'] ?? '') ?>">
            <?php foreach ($filters['tags'] ?? [] as $tag): ?>
                <input type="hidden" name="tag" value="<?= htmlspecialchars($tag) ?>">
            <?php endforeach; ?>
            <label>Sort order
                <select name="sort">
                    <option value="newest" <?= ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>>Newest first</option>
                    <option value="oldest" <?= ($filters['sort'] ?? '') === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
                    <option value="title" <?= ($filters['sort'] ?? '') === 'title' ? 'selected' : '' ?>>Title A–Z</option>
                </select>
            </label>
            <fieldset><legend>Read state</legend>
                <label class="radio"><input type="radio" name="is_read" value="all" <?= ($filters['is_read'] ?? '') === '' ? 'checked' : '' ?>> All</label>
                <label class="radio"><input type="radio" name="is_read" value="0" <?= ($filters['is_read'] ?? '') === '0' ? 'checked' : '' ?>> Unread only</label>
                <label class="radio"><input type="radio" name="is_read" value="1" <?= ($filters['is_read'] ?? '') === '1' ? 'checked' : '' ?>> Read only</label>
            </fieldset>
            <fieldset><legend>Shared</legend>
                <label class="radio"><input type="radio" name="shared" value="all" <?= ($filters['shared'] ?? 'all') === 'all' ? 'checked' : '' ?>> All</label>
                <label class="radio"><input type="radio" name="shared" value="shared" <?= ($filters['shared'] ?? '') === 'shared' ? 'checked' : '' ?>> Shared only</label>
                <label class="radio"><input type="radio" name="shared" value="not_shared" <?= ($filters['shared'] ?? '') === 'not_shared' ? 'checked' : '' ?>> Not shared</label>
            </fieldset>
            <label class="checkbox"><input type="checkbox" name="save_default" value="1"> Save as default</label>
            <button type="submit" class="btn btn-primary">Apply</button>
        </form>
        </div><!-- /.search-area -->
        <?php if ($bookmarks === []): ?>
            <p>No bookmarks found.</p>
        <?php endif; ?>
        <?php foreach ($bookmarks as $b): ?>
            <?php $host = parse_url($b['url'], PHP_URL_HOST) ?? ''; ?>
            <article class="entry<?= $b['is_read'] ? '' : ' unread' ?>">
                <div class="entry-head">
                    <?php if ($host !== ''): ?>
                        <img class="favicon" src="https://www.google.com/s2/favicons?domain=<?= urlencode($host) ?>&sz=32" alt="" onerror="this.style.display='none'">
                    <?php endif; ?>
                    <a class="entry-title" href="<?= htmlspecialchars($b['url']) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($b['title'] !== '' ? $b['title'] : $b['url']) ?></a>
                    <?php if ($b['is_read']): ?><span class="read-mark" title="Read">✓</span><?php endif; ?>
                </div>
                <?php if ($b['tags'] !== [] || $b['description'] !== null): ?>
                    <p class="entry-desc">
                        <?php if ($b['tags'] !== []): ?>
                            <span class="entry-tags"><?= implode(' ', array_map(fn($t) => '<a href="/bookmarks?tag=' . urlencode($t) . '">#' . htmlspecialchars($t) . '</a>', $b['tags'])) ?></span>
                        <?php endif; ?>
                        <?php if ($b['description'] !== null): ?>
                            <?= $b['tags'] !== [] ? ' | ' : '' ?><?= htmlspecialchars($b['description']) ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <div class="entry-foot">
                    <span><?= date('d.m.Y', strtotime($b['created_at'])) ?></span> |
                    <a href="/bookmarks/<?= (int) $b['id'] ?>">View</a> |
                    <a href="/bookmarks/<?= (int) $b['id'] ?>/edit">Edit</a> |
                    <?php if (!$b['is_read']): ?>
                    <form method="post" action="/bookmarks/<?= (int) $b['id'] ?>/read" class="inline">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <button type="submit" class="action-btn">Unread</button>
                    </form> |
                    <?php endif; ?>
                    <form method="post" action="/bookmarks/<?= (int) $b['id'] ?>/archive" class="inline">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <?php if (($filters['archived'] ?? 'active') === 'archived'): ?>
                            <input type="hidden" name="archived_view" value="1">
                        <?php endif; ?>
                        <button type="submit" class="action-btn"><?= ($filters['archived'] ?? 'active') === 'archived' ? 'Unarchive' : 'Archive' ?></button>
                    </form> |
                    <form method="post" action="/bookmarks/<?= (int) $b['id'] ?>/delete" class="inline confirm-delete">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <button type="submit" class="btn-danger">Remove</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if ($pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="/bookmarks?<?= http_build_query([...$filters, 'page' => $page - 1]) ?>">← Previous</a>
                <?php endif; ?>
                <span>Page <?= $page ?> of <?= $pages ?></span>
                <?php if ($page < $pages): ?>
                    <a href="/bookmarks?<?= http_build_query([...$filters, 'page' => $page + 1]) ?>">Next →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
    <aside class="sidebar">
        <h2>Bundles <a href="/bundles" title="Manage bundles" class="sidebar-manage">☰</a></h2>
        <?php if ($bundles === []): ?>
            <p><a href="/bundles/new">Create your first bundle</a></p>
        <?php endif; ?>
        <ul class="bundle-links">
            <?php foreach ($bundles as $bundle): ?>
                <li><a href="/bundles/<?= (int) $bundle['id'] ?>" class="<?= ($active_bundle ?? null) === (int) $bundle['id'] ? 'active' : '' ?>"><?= htmlspecialchars($bundle['name']) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <h2>Tags <a href="/tags" title="Manage tags" class="sidebar-manage">☰</a></h2>
        <?php $maxCount = $tags === [] ? 1 : max(array_column($tags, 'count')); ?>
        <div class="tag-cloud">
            <?php foreach ($tags as $t): ?>
                <?php $size = 13 + round(9 * $t['count'] / $maxCount); ?>
                <a href="/bookmarks?tag=<?= urlencode($t['name']) ?>"
                   style="font-size: <?= $size ?>px;<?= $t['count'] === $maxCount ? ' font-weight:700;' : '' ?>"
                   class="<?= in_array($t['name'], $filters['tags'] ?? [], true) ? 'active' : '' ?>">#<?= htmlspecialchars($t['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <p><a href="/bookmarks/import">Import</a> · <a href="/bookmarks/export">Export</a></p>
    </aside>
</div>
<script>
(function () {
    var toggle = document.getElementById('config-toggle');
    var panel = document.getElementById('config-panel');
    function close() { panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); }
    toggle.addEventListener('click', function () {
        panel.hidden = !panel.hidden;
        toggle.setAttribute('aria-expanded', String(!panel.hidden));
    });
    document.addEventListener('click', function (e) {
        if (!panel.hidden && !e.target.closest('.search-area')) close();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();
</script>
<?php require __DIR__ . '/layout_close.php'; ?>
