<?php
/** @var array $plans */
/** @var array $activeServiceCodes */
?>
<h1>Каталог игровых подписок</h1>
<p class="subtitle">Выберите сервис и тариф — подписка запишется в базу с расчётом срока действия.</p>

<div class="grid">
    <?php foreach ($plans as $plan): ?>
        <?php $hasAccess = !empty($activeServiceCodes[$plan['service_code']]); ?>
        <article class="card">
            <div class="card-head">
                <span class="service-name"><?= htmlspecialchars($plan['service_name']) ?></span>
                <?php if ($hasAccess): ?>
                    <span class="badge badge-active">Доступ активен</span>
                <?php else: ?>
                    <span class="badge badge-muted">Нет активной</span>
                <?php endif; ?>
            </div>

            <h2><?= htmlspecialchars($plan['plan_title']) ?></h2>
            <p class="desc"><?= htmlspecialchars($plan['service_description']) ?></p>

            <div class="meta">
                <strong><?= number_format((float)$plan['price'], 2, '.', ' ') ?> ₽</strong>
                <span>/ <?= (int)$plan['duration_days'] ?> дн.</span>
            </div>

            <form method="post" class="subscribe-form">
                <input type="hidden" name="action" value="subscribe">
                <input type="hidden" name="plan_id" value="<?= (int)$plan['plan_id'] ?>">
                <label class="checkbox-row">
                    <input type="checkbox" name="auto_renew" value="1" checked>
                    Автопродление
                </label>
                <button type="submit" class="btn btn-primary">Оформить подписку</button>
            </form>
        </article>
    <?php endforeach; ?>
</div>