<?php
/** @var string $page */
/** @var array $users */
/** @var array $currentUser */
/** @var ?string $flash */
/** @var ?string $flashError */
/** @var string $viewName */
$returnTo = '?page=' . urlencode($page);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameSub — Подписки на игровые сервисы</title>
    <link rel="stylesheet" href="/style.css?v=2">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="?page=catalog">GameSub</a>

        <nav class="nav">
            <a href="?page=catalog" class="<?= $page === 'catalog' ? 'active' : '' ?>">Каталог подписок</a>
            <a href="?page=subscriptions" class="<?= $page === 'subscriptions' ? 'active' : '' ?>">Мои подписки</a>
        </nav>

        <div class="account-header-stack" style="display:flex; flex-direction:column; align-items:flex-end; gap:8px;">
            <div class="account-top-row" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <form method="post" class="user-switcher" id="switchUserForm" style="display:flex; align-items:center; gap:8px; margin:0;">
                    <input type="hidden" name="action" value="switch_user">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo) ?>">
                    <label for="user_id">Аккаунт:</label>
                    <select name="user_id" id="user_id" onchange="this.form.submit()">
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= (int)$u['id'] === (int)$currentUser['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <button type="button" class="btn btn-primary btn-sm" id="openCreateAccountBtn">Создать новый</button>

                <!-- ИСПРАВЛЕНИЕ: Убираем подстановку логина внутрь inline-JS строки confirm() и передаём имя через data-username -->
                <?php if (count($users) > 1): ?>
                    <form method="post" class="inline-form delete-user-form" style="margin:0;" data-username="<?= htmlspecialchars((string)$currentUser['username'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="delete_user">
                        <input type="hidden" name="user_id" value="<?= (int)$currentUser['id'] ?>">
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
                    </form>
                <?php endif; ?>
            </div>

            <form method="post" class="account-create-inline" id="accountCreateForm" style="display:none; align-items:center; gap:8px; flex-wrap:wrap; margin:0;">
                <input type="hidden" name="action" value="create_user">
                <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo) ?>">
                <input type="text" name="username" required placeholder="Логин" class="header-input" autocomplete="off">
                <input type="email" name="email" required placeholder="Email" class="header-input" autocomplete="off">
                <button type="submit" class="btn btn-primary btn-sm">Создать</button>
                <button type="button" class="btn btn-secondary btn-sm" id="cancelCreateAccountBtn">Отмена</button>
            </form>
        </div>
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

<script>
(() => {
    const createForm = document.getElementById('accountCreateForm');
    const openBtn = document.getElementById('openCreateAccountBtn');
    const cancelBtn = document.getElementById('cancelCreateAccountBtn');

    if (!createForm || !openBtn || !cancelBtn) return;

    const setCreateOpen = (isOpen) => {
        createForm.style.display = isOpen ? 'flex' : 'none';
        openBtn.disabled = isOpen;
        openBtn.classList.toggle('btn-disabled', isOpen);
        openBtn.classList.toggle('btn-primary', !isOpen);

        if (isOpen) {
            const firstInput = createForm.querySelector('input[name="username"]');
            if (firstInput) firstInput.focus();
        }
    };

    openBtn.addEventListener('click', () => setCreateOpen(true));

    cancelBtn.addEventListener('click', () => {
        createForm.reset();
        setCreateOpen(false);
    });

    // ИСПРАВЛЕНИЕ: Безопасно запрашивает подтверждение удаления аккаунта через window.confirm по логину из data-username и отменяет отправку формы при отказе
    const deleteForm = document.querySelector('.delete-user-form');
    if (deleteForm) {
        deleteForm.addEventListener('submit', (event) => {
            const username = deleteForm.dataset.username || '';
            if (!window.confirm(`Удалить аккаунт ${username} и все его подписки?`)) {
                event.preventDefault();
            }
        });
    }
})();
</script>
</body>
</html>