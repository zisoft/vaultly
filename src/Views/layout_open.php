<?php
// Shared page chrome for logged-in pages. Requires $user and $csrf (injected by render()).
?>
<!DOCTYPE html>
<html lang="en"<?= in_array($_COOKIE['theme'] ?? null, ['light', 'dark'], true) ? ' data-theme="' . $_COOKIE['theme'] . '"' : '' ?>>
<head>
    <meta charset="utf-8">
    <title>Vaultly</title>
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/../../public/assets/style.css') ?>">
</head>
<body<?= ($_COOKIE['collapse_panel'] ?? '') === '1' ? ' class="panel-collapsed"' : '' ?>>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="/bookmarks"><span class="logo"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 6-8.414 8.586a2 2 0 0 0 2.829 2.829l8.414-8.586a4 4 0 1 0-5.657-5.657l-8.379 8.551a6 6 0 1 0 8.485 8.485l8.379-8.551"/></svg></span> VAULTLY</a>
        <nav>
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
