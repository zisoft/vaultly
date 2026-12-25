<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Users — Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header>
    <span><a href="/">Vaultly</a> — Users</span>
    <form method="post" action="/logout">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <button type="submit">Sign out</button>
    </form>
</header>
<main>
    <?php if ($error !== null): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <p><a href="/users/new">Create user</a></p>
    <table>
        <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Active</th><th>Created</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int) $u['id'] ?></td>
                <td><?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars($u['role']) ?></td>
                <td><?= $u['is_active'] ? 'yes' : 'no' ?></td>
                <td><?= htmlspecialchars($u['created_at']) ?></td>
                <td>
                    <form method="post" action="/users/<?= (int) $u['id'] ?>/<?= $u['is_active'] ? 'deactivate' : 'activate' ?>">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <button type="submit"><?= $u['is_active'] ? 'Deactivate' : 'Reactivate' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</main>
</body>
</html>
