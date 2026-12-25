<?php
// Shared page chrome for logged-in pages. Requires $user and $csrf (injected by render()).
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/../../public/assets/style.css') ?>">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="/"><span class="logo">V</span> VAULTLY</a>
        <nav>
            <a class="btn btn-primary" href="/bookmarks/new">Add bookmark</a>
            <a href="/bookmarks">Bookmarks</a>
            <a href="/tokens">API tokens</a>
            <?php if (($user['role'] ?? '') === 'admin'): ?>
                <a href="/users">Users</a>
            <?php endif; ?>
            <span class="who"><?= htmlspecialchars($user['username'] ?? '') ?></span>
            <form method="post" action="/logout" class="inline">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <button type="submit" class="btn">Logout</button>
            </form>
        </nav>
    </div>
</header>
<div class="container">
