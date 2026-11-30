<?php
/** @var array $servicesCatalog */
?>
<h1>Подписки на игровые сервисы</h1>

<?php foreach ($servicesCatalog as $service): ?>
    <section class="service-section">
        <div class="service-header">
            <h2><?= htmlspecialchars($service['name']) ?></h2>
        </div>

        <div class="grid">
            <?php foreach ($service['tiers'] as $tier): ?>
                <?php
                $durations = $tier['durations'];
                $firstDur = $durations[0] ?? null;
                $btnClass = match ($tier['button_state']) {
                    'upgrade' => 'btn btn-upgrade',
                    'owned', 'locked' => 'btn btn-disabled',
                    default => 'btn btn-primary',
                };
                ?>
                <article class="card <?= $tier['disabled'] ? 'card-muted' : '' ?>">
                    <div>
                        <div class="card-top">
                            <span class="tier-rank">Уровень <?= (int)$tier['tier_rank'] ?></span>
                            <?php if ($tier['button_state'] === 'owned'): ?>
                                <span class="badge badge-active">Активна</span>
                            <?php elseif ($tier['button_state'] === 'locked'): ?>
                                <span class="badge badge-inactive">Перекрыта старшей</span>
                            <?php endif; ?>
                        </div>

                        <h3><?= htmlspecialchars($tier['title']) ?></h3>
                        <p class="desc"><?= htmlspecialchars($tier['description']) ?></p>

                        <ul class="feature-list">
                            <?php foreach ($tier['features'] as $feat): ?>
                                <li class="<?= $feat['included'] ? 'feat-yes' : 'feat-no' ?>">
                                    <span class="feat-mark"><?= $feat['included'] ? '✓' : '✕' ?></span>
                                    <span><?= htmlspecialchars($feat['text']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <form method="post" class="card-form">
                        <input type="hidden" name="action" value="purchase">
                        <input type="hidden" name="tier_id" value="<?= (int)$tier['id'] ?>">

                        <label class="field-label">Период подписки:</label>
                        <div class="select-wrap">
                            <select name="duration_id" class="duration-select" <?= $tier['disabled'] ? 'disabled' : '' ?>>
                                <?php foreach ($durations as $d): ?>
                                    <option
                                        value="<?= (int)$d['id'] ?>"
                                        data-price="<?= htmlspecialchars((string)$d['final_price']) ?>"
                                        data-discount="<?= (int)$d['discount_percent'] ?>"
                                    >
                                        <?= htmlspecialchars($d['label']) ?>
                                        <?= $d['discount_percent'] > 0 ? ' · -' . (int)$d['discount_percent'] . '%' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="price-box">
                            <strong class="price-value">
                                <?= $firstDur ? number_format($firstDur['final_price'], 0, '.', ' ') . ' ₽' : '—' ?>
                            </strong>
                            <span class="discount-tag">
                                <?php if ($firstDur && $firstDur['discount_percent'] > 0): ?>
                                    Скидка <?= (int)$firstDur['discount_percent'] ?>%
                                <?php else: ?>
                                    Без скидки
                                <?php endif; ?>
                            </span>
                        </div>

                        <label class="checkbox-row">
                            <input type="checkbox" name="auto_renew" value="1" checked <?= $tier['disabled'] ? 'disabled' : '' ?>>
                            Автопродление
                        </label>

                        <button
                            type="submit"
                            class="<?= $btnClass ?>"
                            <?= $tier['disabled'] ? 'disabled' : '' ?>
                        >
                            <?= htmlspecialchars($tier['button_label']) ?>
                        </button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>

<script>
function roundTo99Down(amount) {
    if (amount < 99) return 0;
    const hundreds = Math.floor((amount - 99) / 100);
    return Math.max(99, hundreds * 100 + 99);
}

document.querySelectorAll('.card-form').forEach((form) => {
    const select = form.querySelector('.duration-select');
    const priceEl = form.querySelector('.price-value');
    const discountEl = form.querySelector('.discount-tag');
    if (!select || !priceEl || !discountEl) return;

    const updatePrice = () => {
        const opt = select.options[select.selectedIndex];
        if (!opt) return;
        const rawPrice = parseFloat(opt.dataset.price || '0');
        const rounded = roundTo99Down(rawPrice);
        const formatted = Math.round(rounded).toString().replace('.', ' ');
        const disc = parseInt(opt.dataset.discount || '0', 10);
        priceEl.textContent = formatted + ' ₽';
        discountEl.textContent = disc > 0 ? ('Скидка ' + disc + '%') : 'Без скидки';
    };

    select.addEventListener('change', updatePrice);
    updatePrice();
});
</script>