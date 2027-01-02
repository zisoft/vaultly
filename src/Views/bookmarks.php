<?php require __DIR__ . '/layout_open.php'; ?>
<div class="bookmarks-layout">
    <section>
        <div class="page-head">
        <h1 class="page-title">Bookmarks</h1>
        <div class="search-area">
        <form method="get" action="/bookmarks" class="search-row">
            <div class="search-input-group">
                <input type="search" name="q" id="search-input" placeholder="Search for words or #tags" value="<?= htmlspecialchars($raw_q ?? $filters['q'] ?? '') ?>" autocomplete="off">
                <div class="search-suggest" id="search-suggest" hidden></div>
                <?php if (!empty($filters['tags'])): ?>
                    <?php foreach ($filters['tags'] as $tag): ?>
                        <input type="hidden" name="tag[]" value="<?= htmlspecialchars($tag) ?>">
                    <?php endforeach; ?>
                <?php endif; ?>
                <button type="button" class="btn search-settings-btn" id="config-toggle" title="Search settings" aria-expanded="false" aria-haspopup="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>
                </button>
            </div>
            <button type="button" id="bulk-toggle" class="btn icon-btn" title="Bulk edit" aria-label="Bulk edit">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z"/></svg>
            </button>
            <button type="button" id="filter-btn" class="btn">Filters</button>
        </form>
        <form method="get" action="/bookmarks" id="config-panel" class="config-panel" hidden>
            <input type="hidden" name="q" value="<?= htmlspecialchars($filters['q'] ?? '') ?>">
            <?php foreach ($filters['tags'] ?? [] as $tag): ?>
                <input type="hidden" name="tag[]" value="<?= htmlspecialchars($tag) ?>">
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
        <?php if (isset($_GET['bulk_done'])): ?>
            <p class="notice"><?= (int) $_GET['bulk_done'] ?> bookmark(s) updated<?php if ((int) ($_GET['bulk_failed'] ?? 0) > 0): ?>, <?= (int) $_GET['bulk_failed'] ?> failed<?php endif; ?>.</p>
        <?php endif; ?>
        </div><!-- /.search-area -->
        </div><!-- /.page-head -->
        <?php if ($bookmarks === []): ?>
            <p>No bookmarks found.</p>
        <?php endif; ?>
        <form method="post" action="/bookmarks/bulk" id="bulk-bar" hidden>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="back" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/bookmarks') ?>">
            <label class="checkbox"><input type="checkbox" id="bulk-select-all"> Select all</label>
            <select name="action">
                <option value="archive">Archive</option>
                <option value="unarchive">Unarchive</option>
                <option value="delete">Delete</option>
                <option value="mark_read">Mark as read</option>
                <option value="mark_unread">Mark as unread</option>
                <option value="refresh">Refresh from Website</option>
                <option value="add_tags">Add tags</option>
                <option value="remove_tags">Remove tags</option>
            </select>
            <input type="text" name="tags" id="bulk-tags" placeholder="tag1, tag2" hidden>
            <button type="submit" class="btn btn-primary">Apply</button>
        </form>
        <?php foreach ($bookmarks as $b): ?>
            <?php $host = parse_url($b['url'], PHP_URL_HOST) ?? ''; ?>
            <article class="entry<?= $b['is_read'] ? '' : ' unread' ?>">
                <div class="entry-head">
                    <input type="checkbox" class="bulk-checkbox" name="ids[]" value="<?= (int) $b['id'] ?>" form="bulk-bar">
                    <?php if (($b['favicon'] ?? null) !== null): ?>
                        <img class="favicon" src="<?= htmlspecialchars($b['favicon']) ?>" alt="" onerror="<?= ($prefs['favicon_mode'] ?? 'local') === 'fallback' ? "if(!this.dataset.fb){this.dataset.fb=1;this.src='https://icons.duckduckgo.com/ip3/" . urlencode($host) . ".ico';}else{this.style.display='none'}" : "this.style.display='none'" ?>">
                    <?php elseif (!empty($b['favicon_missing'])): ?>
                        <img class="favicon favicon-placeholder" data-host="<?= htmlspecialchars($host) ?>" data-user-id="<?= (int) $user['id'] ?>" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Ccircle cx='8' cy='8' r='7' fill='none' stroke='%23999' stroke-width='1.5'/%3E%3Cpath d='M1 8h14M8 1c2.5 2.5 2.5 11.5 0 14-2.5-2.5-2.5-11.5 0-14z' fill='none' stroke='%23999' stroke-width='1'/%3E%3C/svg%3E" alt="">
                    <?php endif; ?>
                    <a class="entry-title" href="<?= htmlspecialchars($b['url']) ?>"<?= $prefs['open_in'] === 'new' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= htmlspecialchars($b['title'] !== '' ? $b['title'] : $b['url']) ?></a>
                </div>
                <?php if ($prefs['show_url']): ?>
                    <p class="entry-url"><?= htmlspecialchars($b['url']) ?></p>
                <?php endif; ?>
                <?php if ($prefs['description_layout'] === 'separate'): ?>
                    <?php if ($b['tags'] !== []): ?>
                        <p class="entry-desc"><?= implode(' ', array_map(fn($t) => '<a href="' . htmlspecialchars($tag_base_url . (str_contains($tag_base_url, '?') ? '&' : '?') . 'tag[]=' . urlencode($t)) . '">#' . htmlspecialchars($t) . '</a>', $b['tags'])) ?></p>
                    <?php endif; ?>
                    <?php if ($b['description'] !== null): ?>
                        <p class="entry-desc"><?= htmlspecialchars($b['description']) ?></p>
                    <?php endif; ?>
                <?php elseif ($b['tags'] !== [] || $b['description'] !== null): ?>
                    <p class="entry-desc">
                        <?php if ($b['tags'] !== []): ?>
                            <span class="entry-tags"><?= implode(' ', array_map(fn($t) => '<a href="' . htmlspecialchars($tag_base_url . (str_contains($tag_base_url, '?') ? '&' : '?') . 'tag[]=' . urlencode($t)) . '">#' . htmlspecialchars($t) . '</a>', $b['tags'])) ?></span>
                        <?php endif; ?>
                        <?php if ($b['description'] !== null): ?>
                            <?= $b['tags'] !== [] ? ' | ' : '' ?><?= htmlspecialchars($b['description']) ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <?php if ($prefs['show_notes'] && $b['notes'] !== null && $b['notes'] !== ''): ?>
                    <p class="entry-notes"><?= htmlspecialchars($b['notes']) ?></p>
                <?php endif; ?>
                <div class="entry-foot">
                    <?php if ($prefs['date_format'] !== 'hidden'): ?>
                        <span><?php
                            if ($prefs['date_format'] === 'relative') {
                                $days = (int) floor((time() - strtotime($b['created_at'])) / 86400);
                                echo match (true) {
                                    $days <= 0 => 'today',
                                    $days === 1 => 'yesterday',
                                    $days < 7 => $days . ' days ago',
                                    $days < 30 => (int) floor($days / 7) . ' weeks ago',
                                    $days < 365 => (int) floor($days / 30) . ' months ago',
                                    default => (int) floor($days / 365) . ' years ago',
                                };
                            } else {
                                echo date('d.m.Y', strtotime($b['created_at']));
                            }
                        ?></span> |
                    <?php endif; ?>
                    <?php if (in_array('view', $prefs['actions'], true)): ?>
                        <a href="/bookmarks/<?= (int) $b['id'] ?>?back=<?= urlencode($back) ?>">View</a> |
                    <?php endif; ?>
                    <?php if (in_array('edit', $prefs['actions'], true)): ?>
                        <a href="/bookmarks/<?= (int) $b['id'] ?>/edit?back=<?= urlencode($back) ?>">Edit</a> |
                    <?php endif; ?>
                    <?php if (in_array('archive', $prefs['actions'], true)): ?>
                        <form method="post" action="/bookmarks/<?= (int) $b['id'] ?>/archive" class="inline">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>">
                            <button type="submit" class="action-btn"><?= ($filters['archived'] ?? 'active') === 'archived' ? 'Unarchive' : 'Archive' ?></button>
                        </form> |
                    <?php endif; ?>
                    <?php if (in_array('remove', $prefs['actions'], true)): ?>
                        <form method="post" action="/bookmarks/<?= (int) $b['id'] ?>/delete" class="inline confirm-delete">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>">
                            <button type="submit" class="btn-danger">Remove</button>
                        </form>
                    <?php endif; ?>
                    <?php if (!$b['is_read']): ?> |
                    <form method="post" action="/bookmarks/<?= (int) $b['id'] ?>/read" class="inline">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>">
                        <button type="submit" class="action-btn">&#x1F4D6;&#xFE0E; Unread</button>
                    </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if ($pages > 1): ?>
            <?php
            $shown = [1, $pages];
            if ($page <= 3) {
                $shown = array_merge($shown, [1, 2, 3, 4]);
            } elseif ($page >= $pages - 2) {
                $shown = array_merge($shown, [$pages - 3, $pages - 2, $pages - 1, $pages]);
            } else {
                $shown = array_merge($shown, [$page - 1, $page, $page + 1]);
            }
            $shown = array_values(array_unique(array_filter($shown, fn($n) => $n >= 1 && $n <= $pages)));
            sort($shown);
            ?>
            <div class="pagination<?= $prefs['sticky_pagination'] ? ' sticky' : '' ?>">
                <?php if ($page > 1): ?>
                    <a href="<?= htmlspecialchars($tag_base_url . (str_contains($tag_base_url, '?') ? '&' : '?') . 'page=' . ($page - 1)) ?>">Previous</a>
                <?php endif; ?>
                <?php $prev = 0; foreach ($shown as $n): ?>
                    <?php if ($n - $prev > 1): ?><span class="page-gap">…</span><?php endif; ?>
                    <?php if ($n === $page): ?>
                        <span class="page-current"><?= $n ?></span>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($tag_base_url . (str_contains($tag_base_url, '?') ? '&' : '?') . 'page=' . $n) ?>"><?= $n ?></a>
                    <?php endif; ?>
                    <?php $prev = $n; ?>
                <?php endforeach; ?>
                <?php if ($page < $pages): ?>
                    <a href="<?= htmlspecialchars($tag_base_url . (str_contains($tag_base_url, '?') ? '&' : '?') . 'page=' . ($page + 1)) ?>">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
    <div class="backdrop" id="drawer-backdrop"></div>
    <aside class="sidebar">
        <?php if (!$prefs['hide_bundles']): ?>
        <h2>Bundles <a href="/bundles" title="Manage bundles" class="sidebar-manage">☰</a></h2>
        <?php if ($bundles === []): ?>
            <p><a href="/bundles/new">Create your first bundle</a></p>
        <?php endif; ?>
        <ul class="bundle-links">
            <?php foreach ($bundles as $bundle): ?>
                <li><a href="/bundles/<?= (int) $bundle['id'] ?>" class="<?= ($active_bundle ?? null) === (int) $bundle['id'] ? 'active' : '' ?>"><?= htmlspecialchars($bundle['name']) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <h2>Tags <a href="/tags" title="Manage tags" class="sidebar-manage">☰</a></h2>
        <?php if (!empty($selected_tags)): ?>
        <ul class="tag-list selected-tags">
            <?php foreach ($selected_tags as $tag): ?>
                <li><a href="<?= htmlspecialchars($selected_tag_urls[$tag] ?? $tag_base_url) ?>" class="selected-tag" title="Remove tag filter">-<?= htmlspecialchars($tag) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php $currentLetter = null; ?>
        <ul class="tag-list">
            <?php foreach ($tags as $t): ?>
                <?php $isGroupStart = false; ?>
                <?php if ($prefs['tag_grouping'] === 'alphabetical'): ?>
                    <?php $letter = mb_strtoupper(mb_substr($t['name'], 0, 1)); ?>
                    <?php if ($letter !== $currentLetter): ?>
                        <?php if ($currentLetter !== null): ?><li class="tag-spacer"></li><?php endif; ?>
                        <?php $currentLetter = $letter; $isGroupStart = true; ?>
                    <?php endif; ?>
                <?php endif; ?>
                <li><a href="<?= htmlspecialchars($tag_base_url . (str_contains($tag_base_url, '?') ? '&' : '?') . 'tag[]=' . urlencode($t['name'])) ?>"><?php if ($isGroupStart): ?><strong><?= htmlspecialchars(mb_strtoupper(mb_substr($t['name'], 0, 1))) ?></strong><?= htmlspecialchars(mb_substr($t['name'], 1)) ?><?php else: ?><?= htmlspecialchars($t['name']) ?><?php endif; ?></a></li>
            <?php endforeach; ?>
        </ul>
    </aside>
</div>
<script>
// Background favicon warm-up: placeholders first, fetch after first paint.
(function () {
    var placeholders = Array.prototype.slice.call(document.querySelectorAll('img.favicon-placeholder[data-host]'));
    if (!placeholders.length) return;
    var attempted = {}, busy = false;
    function pending() {
        return placeholders.filter(function (img) { return !attempted[img.dataset.host]; });
    }
    function warm() {
        var todo = pending();
        if (!todo.length || busy) return;
        busy = true;
        fetch('/favicons/warm', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf: '<?= htmlspecialchars($csrf) ?>', hosts: todo.map(function (i) { return i.dataset.host; }) })
        }).then(function (r) { return r.ok ? r.json() : { cached: [], processed: [] }; })
        .then(function (data) {
            (data.processed || []).forEach(function (h) { attempted[h] = true; });
            (data.cached || []).forEach(function (h) {
                placeholders.forEach(function (img) {
                    if (img.dataset.host === h) {
                        img.classList.remove('favicon-placeholder');
                        img.src = '/favicons/' + img.dataset.userId + '/' + encodeURIComponent(h);
                    }
                });
            });
            busy = false;
            if (pending().length) setTimeout(warm, 1500);
        }).catch(function () { busy = false; });
    }
    if ('requestIdleCallback' in window) requestIdleCallback(warm, { timeout: 2000 });
    else setTimeout(warm, 500);
})();
</script>
<script>
// Search suggestions: recent searches (cookie) + matching bookmarks.
(function () {
    var input = document.getElementById('search-input');
    var box = document.getElementById('search-suggest');
    if (!input || !box) return;
    var OPEN_NEW = <?= $prefs['open_in'] === 'new' ? 'true' : 'false' ?>;
    var timer = null, active = -1, items = [];
    function recent() {
        var m = document.cookie.match(/recent_searches=([^;]+)/);
        try { return m ? JSON.parse(decodeURIComponent(m[1])) : []; } catch (e) { return []; }
    }
    function saveRecent(q) {
        var list = recent().filter(function (x) { return x.toLowerCase() !== q.toLowerCase(); });
        list.unshift(q);
        document.cookie = 'recent_searches=' + encodeURIComponent(JSON.stringify(list.slice(0, 8))) + '; path=/; max-age=2592000; SameSite=Lax';
    }
    function render(sections) {
        box.innerHTML = '';
        active = -1; items = [];
        sections.forEach(function (section) {
            if (!section.entries.length) return;
            var h = document.createElement('div');
            h.className = 'search-suggest-head';
            h.textContent = section.title;
            box.appendChild(h);
            section.entries.forEach(function (entry) {
                var el = document.createElement('div');
                el.className = 'search-suggest-item';
                el.textContent = entry.label;
                el.addEventListener('mousedown', function (e) { e.preventDefault(); entry.action(); });
                box.appendChild(el);
                items.push({ el: el, action: entry.action });
            });
        });
        box.hidden = items.length === 0;
    }
    function update() {
        // Drop any previous selection immediately: Enter must submit the typed
        // query, not a stale suggestion from the previous render.
        active = -1; items = [];
        var q = input.value.trim();
        if (q === '') {
            render([{ title: 'Recent searches', entries: recent().slice(0, 5).map(function (term) {
                return { label: term, action: function () { input.value = term; input.closest('form').submit(); } };
            }) }]);
            return;
        }
        box.hidden = true;
        clearTimeout(timer);
        timer = setTimeout(function () {
            fetch('/bookmarks/suggest?q=' + encodeURIComponent(q))
                .then(function (r) { return r.ok ? r.json() : { bookmarks: [] }; })
                .then(function (data) {
                    var sections = [];
                    var recents = recent().filter(function (term) { return term.toLowerCase().includes(q.toLowerCase()); }).slice(0, 3);
                    if (recents.length) {
                        sections.push({ title: 'Recent searches', entries: recents.map(function (term) {
                            return { label: term, action: function () { input.value = term; input.closest('form').submit(); } };
                        }) });
                    }
                    if (data.bookmarks.length) {
                        sections.push({ title: 'Bookmarks', entries: data.bookmarks.map(function (b) {
                            return { label: b.title || b.url, action: function () {
                                if (OPEN_NEW) window.open(b.url, '_blank', 'noopener'); else window.location.href = b.url;
                            } };
                        }) });
                    }
                    render(sections);
                }).catch(function () {});
        }, 150);
    }
    input.addEventListener('input', update);
    input.addEventListener('focus', update);
    input.addEventListener('blur', function () { setTimeout(function () { box.hidden = true; }, 150); });
    input.closest('form').addEventListener('submit', function () {
        var q = input.value.trim();
        if (q) saveRecent(q);
        box.hidden = true;
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { box.hidden = true; return; }
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            if (!items.length) return;
            e.preventDefault();
            active = e.key === 'ArrowDown' ? (active + 1) % items.length : (active - 1 + items.length) % items.length;
            items.forEach(function (it, i) { it.el.classList.toggle('active', i === active); });
        } else if (e.key === 'Enter' && active >= 0 && items[active]) {
            e.preventDefault();
            items[active].action();
        }
    });
})();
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
(function () {
    var bulkToggle = document.getElementById('bulk-toggle');
    var bulkBar = document.getElementById('bulk-bar');
    if (!bulkToggle || !bulkBar) return;
    bulkToggle.addEventListener('click', function () {
        bulkBar.hidden = !bulkBar.hidden;
        document.body.classList.toggle('bulk-mode', !bulkBar.hidden);
    });
    var selectAll = document.getElementById('bulk-select-all');
    selectAll.addEventListener('change', function () {
        document.querySelectorAll('.bulk-checkbox').forEach(function (cb) { cb.checked = selectAll.checked; });
    });
    var action = bulkBar.querySelector('select[name="action"]');
    var tagsInput = document.getElementById('bulk-tags');
    action.addEventListener('change', function () {
        tagsInput.hidden = !(action.value === 'add_tags' || action.value === 'remove_tags');
    });
})();
</script>
<?php require __DIR__ . '/layout_close.php'; ?>
