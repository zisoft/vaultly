<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install Vaultly</title>
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/../../public/assets/style.css') ?>">
</head>
<body>
<main class="card" style="max-width: 32rem;">
    <h1>Install Vaultly</h1>
    <p>Enter the database credentials and create the first admin account. The database schema is created automatically.</p>
    <?php if ($error !== null): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="post" action="/install">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf ?? '') ?>">
        <label>Base URL <input name="app_url" placeholder="https://example.com" value="<?= htmlspecialchars($values['app_url'] ?? '') ?>"></label>
        <label>Database host <input name="db_host" value="<?= htmlspecialchars($values['db_host'] ?? 'localhost') ?>" required></label>
        <label>Database port <input name="db_port" inputmode="numeric" value="<?= htmlspecialchars($values['db_port'] ?? '3306') ?>" required></label>
        <label>Database name <input name="db_name" value="<?= htmlspecialchars($values['db_name'] ?? '') ?>" required></label>
        <label>Database user <input name="db_user" value="<?= htmlspecialchars($values['db_user'] ?? '') ?>" required></label>
        <label>Database password <input type="password" name="db_pass" autocomplete="new-password"></label>
        <label>Admin username <input name="admin_username" value="<?= htmlspecialchars($values['admin_username'] ?? 'admin') ?>" required></label>
        <label>Admin password <input type="password" name="admin_password" autocomplete="new-password" required></label>
        <label>Confirm password <input type="password" name="admin_password_confirm" autocomplete="new-password" required></label>
        <button type="submit" class="btn btn-primary">Install</button>
    </form>
</main>
</body>
</html>
