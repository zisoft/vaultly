<?php
// Shared page chrome for logged-in pages. Requires $user and $csrf (injected by render()).
?>
<!DOCTYPE html>
<html lang="en"<?= in_array($_COOKIE['theme'] ?? null, ['light', 'dark'], true) ? ' data-theme="' . $_COOKIE['theme'] . '"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vaultly</title>
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/assets/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/assets/favicon-180.png" sizes="180x180">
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
            <a href="/settings">Settings</a>
            <span class="who"><?= htmlspecialchars($user['username'] ?? '') ?></span>
            <form method="post" action="/logout" class="inline">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <button type="submit" class="btn">Logout</button>
            </form>
        </nav>
        <div class="mobile-nav">
            <a class="btn btn-primary icon-btn" href="/bookmarks/new" aria-label="Add bookmark">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            </a>
            <div class="dropdown">
                <button type="button" class="btn icon-btn" id="mobile-menu-toggle" aria-expanded="false" aria-haspopup="true" aria-label="Menu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
                </button>
                <div class="dropdown-menu" id="mobile-menu">
                    <a href="/bookmarks">Bookmarks</a>
                    <a href="/bookmarks?is_read=0">Unread</a>
                    <a href="/bookmarks?archived=archived">Archived</a>
                    <a href="/bookmarks?untagged=1">Untagged</a>
                    <a href="/settings">Settings</a>
                    <form method="post" action="/logout" class="inline">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <button type="submit" class="btn-link">Logout (<?= htmlspecialchars($user['username'] ?? '') ?>)</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
<div class="container">
