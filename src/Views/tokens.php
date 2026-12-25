<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>API tokens — Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header>
    <span><a href="/">Vaultly</a> — API tokens</span>
    <form method="post" action="/logout">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <button type="submit">Sign out</button>
    </form>
</header>
<main>
    <?php if ($error !== null): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <h2>Create token</h2>
    <form method="post" action="/tokens">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <label>Name (optional) <input name="name"></label>
        <label>Valid for
            <select name="days">
                <option value="30">30 days</option>
                <option value="90" selected>90 days</option>
                <option value="365">1 year</option>
            </select>
        </label>
        <button type="submit">Create token</button>
    </form>
    <h2>Your tokens</h2>
    <?php if ($tokens === []): ?>
        <p>No tokens yet.</p>
    <?php endif; ?>
    <table>
        <thead><tr><th>Name</th><th>Created</th><th>Expires</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tokens as $t): ?>
            <tr>
                <td><?= htmlspecialchars($t['name'] ?? '—') ?></td>
                <td><?= htmlspecialchars($t['created_at']) ?></td>
                <td><?= htmlspecialchars($t['expires_at']) ?></td>
                <td><?= $t['revoked_at'] !== null ? 'revoked' : 'active' ?></td>
                <td>
                    <?php if ($t['revoked_at'] === null): ?>
                        <form method="post" action="/tokens/<?= (int) $t['id'] ?>/revoke" class="inline">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                            <button type="submit">Revoke</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</main>
</body>
</html>
