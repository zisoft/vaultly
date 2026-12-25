<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Create user — Vaultly</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<main class="card">
    <h1>Create user</h1>
    <?php if ($error !== null): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="post" action="/users">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <label>Username <input name="username" autocomplete="off" required autofocus></label>
        <label>Password <input type="password" name="password" autocomplete="new-password" required></label>
        <label>Role
            <select name="role">
                <option value="user">user</option>
                <option value="admin">admin</option>
            </select>
        </label>
        <button type="submit">Create</button>
    </form>
    <p><a href="/users">Back to users</a></p>
</main>
</body>
</html>
