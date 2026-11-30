<?php
/** @var array $subscriptions */
/** @var array $currentUser */
?>
<h1>Мои подписки — <?= htmlspecialchars($currentUser['username']) ?></h1>
<p class="subtitle">Продление доступно только для действующих активных подписок.</p>

<?php if (empty($subscriptions)): ?>
    <div class="empty-box">
        <p>У этого аккаунта пока нет подписок.</p>
        <a href="?page=catalog" class="btn btn-primary">Перейти в каталог</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>#</th>
                <th>Игра / Сервис</th>
                <th>Подписка</th>
                <th>Срок</th>
                <th>Статус</th>
                <th>Доступ</th>
                <th>Окончание</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($subscriptions as $sub): ?>
                <?php
                $isActive = !empty($sub['is_currently_active']);
                $canRenew = !empty($sub['can_renew']);
                ?>
                <tr>
                    <td><?= (int)$sub['id'] ?></td>
                    <td><?= htmlspecialchars($sub['service_name']) ?></td>
                    <td><?= htmlspecialchars($sub['tier_title']) ?></td>
                    <td><?= htmlspecialchars($sub['duration_label']) ?></td>
                    <td><?= htmlspecialchars($sub['status']) ?></td>
                    <td>
                        <?php if ($isActive): ?>
                            <span class="badge badge-active">Активна</span>
                        <?php else: ?>
                            <span class="badge badge-inactive">Неактивна</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($sub['expires_at']) ?></td>
                    <td class="actions">
                        <?php if ($canRenew): ?>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="subscription_id" value="<?= (int)$sub['id'] ?>">
                                <button type="submit" class="btn btn-danger">Отменить</button>
                            </form>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="action" value="renew">
                                <input type="hidden" name="subscription_id" value="<?= (int)$sub['id'] ?>">
                                <button type="submit" class="btn btn-secondary">
                                    Продлить (<?= number_format((float)$sub['renew_price'], 0, '.', ' ') ?> ₽)
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="muted-action">Отменена</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>