<?php
// Shared page chrome for logged-in pages. Requires $user and $csrf (injected by render()).
?>
<!DOCTYPE html>
<html lang="en"<?= in_array($_COOKIE['theme'] ?? null, ['light', 'dark'], true) ? ' data-theme="' . $_COOKIE['theme'] . '"' : '' ?>>
<head>
    <meta charset="utf-8">
    <title>Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/../../public/assets/style.css') ?>">
</head>
<body<?= ($_COOKIE['collapse_panel'] ?? '') === '1' ? ' class="panel-collapsed"' : '' ?>>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="/bookmarks"><span class="logo">V</span> VAULTLY</a>
        <nav>
            <?php if (($_COOKIE['collapse_panel'] ?? '') === '1'): ?>
                <button type="button" id="filter-btn" class="btn">Filter</button>
            <?php endif; ?>
            <a class="btn btn-primary" href="/bookmarks/new">Add bookmark</a>
            <div class="dropdown">
                <a href="/bookmarks" class="dropdown-toggle">Bookmarks ▾</a>
                <div class="dropdown-menu">
                    <a href="/bookmarks">Active</a>
                    <a href="/bookmarks?is_read=0">Unread</a>
                    <a href="/bookmarks?archived=archived">Archived</a>
                    <a href="/bookmarks?untagged=1">Untagged</a>
                </div>
            </div>
            <?php if (($user['role'] ?? '') === 'admin'): ?>
                <a href="/users">Users</a>
            <?php endif; ?>
            <a href="/settings">Settings</a>
            <span class="who"><?= htmlspecialchars($user['username'] ?? '') ?></span>
            <form method="post" action="/logout" class="inline">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <button type="submit" class="btn">Logout</button>
            </form>
        </nav>
    </div>
</header>
<div class="container">
