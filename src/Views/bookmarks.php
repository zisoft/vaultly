<?php require __DIR__ . '/layout_open.php'; ?>
<div class="bookmarks-layout">
    <section>
        <h1 class="page-title">Bookmarks</h1>
        <form method="get" action="/bookmarks" class="search-row">
            <input type="search" name="q" placeholder="Search for words or #tags" value="<?= htmlspecialchars($filters['q'] ?? '') ?>">
            <?php if (!empty($filters['tags'])): ?>
                <?php foreach ($filters['tags'] as $tag): ?>
                    <input type="hidden" name="tag" value="<?= htmlspecialchars($tag) ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            <select name="sort" aria-label="Sort">
                <option value="newest" <?= ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>>Newest</option>
                <option value="oldest" <?= ($filters['sort'] ?? '') === 'oldest' ? 'selected' : '' ?>>Oldest</option>
                <option value="title" <?= ($filters['sort'] ?? '') === 'title' ? 'selected' : '' ?>>Title A–Z</option>
            </select>
            <button type="submit" class="btn">Search</button>
        </form>
        <div class="segmented">
            <?php foreach (['' => 'All', '0' => 'Unread', '1' => 'Read'] as $value => $label): ?>
                <a href="/bookmarks?<?= http_build_query(array_filter(['q' => $filters['q'] ?? '', 'tag' => implode(',', $filters['tags'] ?? []), 'sort' => $filters['sort'] ?? 'newest', 'is_read' => $value], fn($v) => $v !== '' && $v !== null)) ?>"
                   class="<?= ($filters['is_read'] ?? '') === $value ? 'active' : '' ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>
        <?php if ($bookmarks === []): ?>
            <p>No bookmarks found.</p>
        <?php endif; ?>
        <?php foreach ($bookmarks as $b): ?>
            <?php $host = parse_url($b['url'], PHP_URL_HOST) ?? ''; ?>
            <article class="entry">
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
                    <form method="post" action="/bookmarks/<?= (int) $b['id'] ?>/delete" class="inline">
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
        <h2>Tags</h2>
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
<?php require __DIR__ . '/layout_close.php'; ?>
