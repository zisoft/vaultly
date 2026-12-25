<?php require __DIR__ . '/layout_open.php'; ?>
<h1>Users</h1>
<?php if ($error !== null): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<p><a class="btn btn-primary" href="/users/new">Create user</a></p>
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
                <form method="post" action="/users/<?= (int) $u['id'] ?>/<?= $u['is_active'] ? 'deactivate' : 'activate' ?>" class="inline">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <button type="submit" class="btn"><?= $u['is_active'] ? 'Deactivate' : 'Reactivate' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/layout_close.php'; ?>
