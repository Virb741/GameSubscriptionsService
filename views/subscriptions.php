<?php
/** @var array $subscriptions */
/** @var array $currentUser */
?>
<h1>Мои подписки — <?= htmlspecialchars($currentUser['username']) ?></h1>
<p class="subtitle">Управление статусом, продлением и проверкой актуальности доступа по дате окончания.</p>

<?php if (empty($subscriptions)): ?>
    <div class="empty-box">
        <p>У этого пользователя пока нет оформленных подписок.</p>
        <a href="?page=catalog" class="btn btn-primary">Перейти в каталог</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>#</th>
                <th>Сервис</th>
                <th>Тариф</th>
                <th>Статус в БД</th>
                <th>Доступ сейчас</th>
                <th>Начало</th>
                <th>Окончание</th>
                <th>Автопродление</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($subscriptions as $sub): ?>
                <?php $isActive = !empty($sub['is_currently_active']); ?>
                <tr>
                    <td><?= (int)$sub['id'] ?></td>
                    <td><?= htmlspecialchars($sub['service_name']) ?></td>
                    <td><?= htmlspecialchars($sub['plan_title']) ?></td>
                    <td><?= htmlspecialchars($sub['status']) ?></td>
                    <td>
                        <?php if ($isActive): ?>
                            <span class="badge badge-active">Активна</span>
                        <?php else: ?>
                            <span class="badge badge-inactive">Неактивна</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($sub['starts_at']) ?></td>
                    <td><?= htmlspecialchars($sub['expires_at']) ?></td>
                    <td><?= !empty($sub['auto_renew']) ? 'Вкл' : 'Выкл' ?></td>
                    <td class="actions">
                        <form method="post" class="inline-form">
                            <input type="hidden" name="action" value="renew">
                            <input type="hidden" name="subscription_id" value="<?= (int)$sub['id'] ?>">
                            <button type="submit" class="btn btn-secondary">Продлить</button>
                        </form>
                        <?php if ($sub['status'] === 'active'): ?>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="subscription_id" value="<?= (int)$sub['id'] ?>">
                                <button type="submit" class="btn btn-danger">Отменить</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>