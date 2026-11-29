<?php
/** @var string $page */
/** @var array $users */
/** @var array $currentUser */
/** @var ?string $flash */
/** @var ?string $flashError */
/** @var string $viewName */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameSub — Сервис игровых подписок</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="?page=catalog">GameSub</a>

        <nav class="nav">
            <a href="?page=catalog" class="<?= $page === 'catalog' ? 'active' : '' ?>">Каталог тарифов</a>
            <a href="?page=subscriptions" class="<?= $page === 'subscriptions' ? 'active' : '' ?>">Мои подписки</a>
        </nav>

        <form method="post" class="user-switcher">
            <input type="hidden" name="action" value="switch_user">
            <input type="hidden" name="return_to" value="?page=<?= htmlspecialchars($page) ?>">
            <label for="user_id">Аккаунт:</label>
            <select name="user_id" id="user_id" onchange="this.form.submit()">
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int)$u['id'] ?>" <?= (int)$u['id'] === (int)$currentUser['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($u['username']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</header>

<main class="container main-content">
    <?php if (!empty($flash)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div>
    <?php endif; ?>

    <?php require __DIR__ . '/' . $viewName . '.php'; ?>
</main>
</body>
</html>