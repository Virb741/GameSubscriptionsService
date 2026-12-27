<?php

declare(strict_types=1);

class SubscriptionModel
{
    public function __construct(private PDO $db) {}

    public function getUsers(): array
    {
        return $this->db->query("SELECT id, username, email, created_at FROM users ORDER BY id")->fetchAll();
    }

    public function createUser(string $username, string $email): int
    {
        $username = trim($username);
        $email = trim($email);

        if ($username === '' || $email === '') {
            throw new RuntimeException("Укажите логин и email для нового аккаунта.");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Введите корректный email.");
        }

        $stmt = $this->db->prepare("
            INSERT INTO users (username, email)
            VALUES (:username, :email)
            RETURNING id
        ");
        try {
            $stmt->execute([
                'username' => $username,
                'email' => $email,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new RuntimeException("Аккаунт с таким логином или email уже существует.");
            }
            throw $e;
        }

        return (int)$stmt->fetchColumn();
    }

    // ИСПРАВЛЕНИЕ: объединение проверки количества аккаунтов и удаление в транзакцию
    public function deleteUser(int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $lockedIds = $this->db->query("SELECT id FROM users ORDER BY id FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
            if (count($lockedIds) <= 1) {
                throw new RuntimeException("Нельзя удалить последний аккаунт в системе.");
            }

            $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute(['id' => $userId]);
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException("Аккаунт не найден.");
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Срезает рассчитанную сумму назад до ближайшего значения вида xx99.00 (199, 299, 1099 и т.д.).
     */
    public function roundTo99Down(float $amount): float
    {
        if ($amount < 99.0) {
            return 0.00;
        }
        $hundreds = (int)floor(($amount - 99.0) / 100.0);
        $result = ($hundreds * 100.0) + 99.0;
        return round(max(99.0, $result), 2);
    }

    public function calculateFinalPrice(float $monthlyPrice, int $durationDays, int $discountPercent): float
    {
        $months = $durationDays / 30.0;
        $raw = $monthlyPrice * $months;
        $discounted = $raw * (1.0 - ($discountPercent / 100.0));
        return $this->roundTo99Down($discounted);
    }

    public function getCatalogByService(int $userId): array
    {
        $services = $this->db->query("
            SELECT id, code, name, description
            FROM game_services
            ORDER BY id
        ")->fetchAll();

        $tiers = $this->db->query("
            SELECT id, service_id, title, tier_rank, description
            FROM subscription_tiers
            ORDER BY service_id, tier_rank
        ")->fetchAll();

        $featuresRows = $this->db->query("
            SELECT tier_id, feature_text, sort_order
            FROM tier_features
            ORDER BY tier_id, sort_order, id
        ")->fetchAll();

        $durationsRows = $this->db->query("
            SELECT id, tier_id, label, duration_days, monthly_price, discount_percent
            FROM tier_durations
            ORDER BY tier_id, duration_days
        ")->fetchAll();

        $stmtActive = $this->db->prepare("
            SELECT
                t.service_id,
                t.id AS tier_id,
                t.tier_rank
            FROM subscriptions s
            JOIN subscription_tiers t ON t.id = s.tier_id
            WHERE s.user_id = :user_id
              AND s.status = 'active'
              AND s.expires_at > NOW()
        ");
        $stmtActive->execute(['user_id' => $userId]);
        $activeRows = $stmtActive->fetchAll();

        $maxActiveRankByService = [];
        $ownedTierIds = [];
        foreach ($activeRows as $row) {
            $sId = (int)$row['service_id'];
            $tId = (int)$row['tier_id'];
            $rank = (int)$row['tier_rank'];
            $ownedTierIds[$tId] = true;
            if (!isset($maxActiveRankByService[$sId]) || $rank > $maxActiveRankByService[$sId]) {
                $maxActiveRankByService[$sId] = $rank;
            }
        }

        $featuresByTier = [];
        foreach ($featuresRows as $f) {
            $featuresByTier[(int)$f['tier_id']][] = $f['feature_text'];
        }

        $durationsByTier = [];
        foreach ($durationsRows as $d) {
            $finalPrice = $this->calculateFinalPrice(
                (float)$d['monthly_price'],
                (int)$d['duration_days'],
                (int)$d['discount_percent']
            );
            $durationsByTier[(int)$d['tier_id']][] = [
                'id' => (int)$d['id'],
                'label' => $d['label'],
                'duration_days' => (int)$d['duration_days'],
                'monthly_price' => (float)$d['monthly_price'],
                'discount_percent' => (int)$d['discount_percent'],
                'final_price' => $finalPrice,
            ];
        }

        $tiersByService = [];
        $maxRankByService = [];
        foreach ($tiers as $t) {
            $sId = (int)$t['service_id'];
            $rank = (int)$t['tier_rank'];
            $tiersByService[$sId][] = $t;
            if (!isset($maxRankByService[$sId]) || $rank > $maxRankByService[$sId]) {
                $maxRankByService[$sId] = $rank;
            }
        }

        $result = [];
        foreach ($services as $service) {
            $sId = (int)$service['id'];
            $serviceTiers = $tiersByService[$sId] ?? [];
            $maxServiceRank = $maxRankByService[$sId] ?? 1;
            $userMaxRank = $maxActiveRankByService[$sId] ?? 0;

            $allServiceFeatures = [];
            foreach ($serviceTiers as $st) {
                foreach ($featuresByTier[(int)$st['id']] ?? [] as $feat) {
                    if (!in_array($feat, $allServiceFeatures, true)) {
                        $allServiceFeatures[] = $feat;
                    }
                }
            }

            $enrichedTiers = [];
            foreach ($serviceTiers as $tier) {
                $tId = (int)$tier['id'];
                $rank = (int)$tier['tier_rank'];
                $ownFeatures = $featuresByTier[$tId] ?? [];
                $hasHigherTiersInService = $rank < $maxServiceRank;

                $featureItems = [];
                if ($hasHigherTiersInService) {
                    foreach ($allServiceFeatures as $feat) {
                        $featureItems[] = [
                            'text' => $feat,
                            'included' => in_array($feat, $ownFeatures, true),
                        ];
                    }
                } else {
                    foreach ($ownFeatures as $feat) {
                        $featureItems[] = [
                            'text' => $feat,
                            'included' => true,
                        ];
                    }
                }

                // Состояния кнопки:
                // 'owned'     -> уже куплена и активна (серая, некликабельная)
                // 'switch'    -> по сервису уже есть активная подписка ("Сменить план")
                // 'subscribe' -> активной подписки на сервис нет ("Оформить подписку")
                if (!empty($ownedTierIds[$tId])) {
                    $buttonState = 'owned';
                    $buttonLabel = 'Оформлена';
                } elseif ($userMaxRank > 0) {
                    $buttonState = 'switch';
                    $buttonLabel = 'Сменить план';
                } else {
                    $buttonState = 'subscribe';
                    $buttonLabel = 'Оформить подписку';
                }

                $enrichedTiers[] = [
                    'id' => $tId,
                    'title' => $tier['title'],
                    'tier_rank' => $rank,
                    'description' => $tier['description'],
                    'features' => $featureItems,
                    'durations' => $durationsByTier[$tId] ?? [],
                    'button_state' => $buttonState,
                    'button_label' => $buttonLabel,
                    'disabled' => $buttonState === 'owned',
                ];
            }

            $result[] = [
                'id' => $sId,
                'code' => $service['code'],
                'name' => $service['name'],
                'description' => $service['description'],
                'tiers' => $enrichedTiers,
            ];
        }

        return $result;
    }

    public function getUserSubscriptions(int $userId): array
    {
        $sql = "
            SELECT
                sub.id,
                sub.status,
                sub.auto_renew,
                sub.paid_price,
                TO_CHAR(sub.starts_at AT TIME ZONE 'Europe/Moscow', 'YYYY-MM-DD') AS starts_at,
                TO_CHAR(sub.expires_at AT TIME ZONE 'Europe/Moscow', 'YYYY-MM-DD') AS expires_at,
                t.id AS tier_id,
                t.title AS tier_title,
                t.tier_rank,
                d.id AS duration_id,
                d.label AS duration_label,
                d.duration_days,
                d.monthly_price,
                d.discount_percent,
                s.name AS service_name,
                (sub.status = 'active' AND sub.expires_at > NOW()) AS is_currently_active,
                (sub.status <> 'cancelled') AS can_renew
            FROM subscriptions sub
            JOIN subscription_tiers t ON t.id = sub.tier_id
            JOIN tier_durations d ON d.id = sub.duration_id
            JOIN game_services s ON s.id = t.service_id
            WHERE sub.user_id = :user_id
            ORDER BY sub.id DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['is_currently_active'] = filter_var($row['is_currently_active'], FILTER_VALIDATE_BOOLEAN);
            $row['can_renew'] = filter_var($row['can_renew'], FILTER_VALIDATE_BOOLEAN);
            $row['renew_price'] = $this->calculateFinalPrice(
                (float)$row['monthly_price'],
                (int)$row['duration_days'],
                (int)$row['discount_percent']
            );
        }
        unset($row);

        return $rows;
    }

    public function purchaseSubscription(int $userId, int $tierId, int $durationId, bool $autoRenew): int
    {
        $stmt = $this->db->prepare("
            SELECT
                t.id AS tier_id,
                t.service_id,
                t.tier_rank,
                d.id AS duration_id,
                d.duration_days,
                d.monthly_price,
                d.discount_percent
            FROM subscription_tiers t
            JOIN tier_durations d ON d.tier_id = t.id
            WHERE t.id = :tier_id AND d.id = :duration_id
        ");
        $stmt->execute([
            'tier_id' => $tierId,
            'duration_id' => $durationId,
        ]);
        $item = $stmt->fetch();

        if (!$item) {
            throw new RuntimeException("Выбранный тариф или срок не найден.");
        }

        $serviceId = (int)$item['service_id'];
        $targetRank = (int)$item['tier_rank'];

        $this->db->beginTransaction();
        try {
            $stmtActive = $this->db->prepare("
                SELECT s.id, t.id AS active_tier_id, t.tier_rank
                FROM subscriptions s
                JOIN subscription_tiers t ON t.id = s.tier_id
                WHERE s.user_id = :user_id
                  AND t.service_id = :service_id
                  AND s.status = 'active'
                  AND s.expires_at > NOW()
                FOR UPDATE
            ");
            $stmtActive->execute([
                'user_id' => $userId,
                'service_id' => $serviceId,
            ]);
            $activeSubs = $stmtActive->fetchAll();

            foreach ($activeSubs as $act) {
                $actTierId = (int)$act['active_tier_id'];
                $actRank = (int)$act['tier_rank'];

                if ($actTierId === $tierId) {
                    throw new RuntimeException("Эта подписка уже оформлена и активна.");
                }
            }

            // Удаляем заменённые младшие подписки пользователя по этому сервису
            if (!empty($activeSubs)) {
                $idsToDelete = array_map(static fn(array $row): int => (int)$row['id'], $activeSubs);
                $placeholders = implode(',', array_fill(0, count($idsToDelete), '?'));
                $params = array_merge([$userId], $idsToDelete);

                $stmtDeleteLower = $this->db->prepare("
                    DELETE FROM subscriptions
                    WHERE user_id = ? AND id IN ($placeholders)
                ");
                $stmtDeleteLower->execute($params);
            }

            $days = (int)$item['duration_days'];
            $paidPrice = $this->calculateFinalPrice(
                (float)$item['monthly_price'],
                $days,
                (int)$item['discount_percent']
            );

            $insert = $this->db->prepare("
                INSERT INTO subscriptions (user_id, tier_id, duration_id, status, auto_renew, paid_price, starts_at, expires_at)
                VALUES (
                    :user_id,
                    :tier_id,
                    :duration_id,
                    'active',
                    :auto_renew,
                    :paid_price,
                    NOW(),
                    NOW() + (:days || ' days')::interval
                )
                RETURNING id
            ");
            $insert->execute([
                'user_id' => $userId,
                'tier_id' => $tierId,
                'duration_id' => $durationId,
                'auto_renew' => $autoRenew ? 1 : 0,
                'paid_price' => $paidPrice,
                'days' => $days,
            ]);

            $newId = (int)$insert->fetchColumn();
            $this->db->commit();
            return $newId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function renewSubscription(int $subscriptionId, int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $sql = "
                SELECT
                    sub.id,
                    sub.status,
                    sub.expires_at,
                    t.service_id,
                    d.duration_days,
                    d.monthly_price,
                    d.discount_percent
                FROM subscriptions sub
                JOIN subscription_tiers t ON t.id = sub.tier_id
                JOIN tier_durations d ON d.id = sub.duration_id
                WHERE sub.id = :id AND sub.user_id = :user_id
                FOR UPDATE OF sub
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'id' => $subscriptionId,
                'user_id' => $userId,
            ]);
            $sub = $stmt->fetch();

            if (!$sub) {
                throw new RuntimeException("Подписка не найдена.");
            }

            if ($sub['status'] === 'cancelled') {
                throw new RuntimeException("Отменённую подписку продлить нельзя.");
            }

            // ИСПРАВЛЕНИЕ: перед продлением проверка на наличие подписки на этот сервис
            $stmtConflict = $this->db->prepare("
                SELECT 1
                FROM subscriptions s
                JOIN subscription_tiers t ON t.id = s.tier_id
                WHERE s.user_id = :user_id
                  AND t.service_id = :service_id
                  AND s.id <> :sub_id
                  AND s.status = 'active'
                  AND s.expires_at > NOW()
                LIMIT 1
            ");
            $stmtConflict->execute([
                'user_id' => $userId,
                'service_id' => (int)$sub['service_id'],
                'sub_id' => $subscriptionId,
            ]);
            if ($stmtConflict->fetchColumn() !== false) {
                throw new RuntimeException("Нельзя продлить подписку: по этому сервису уже действует другая активная подписка.");
            }

            $days = (int)$sub['duration_days'];
            $renewPrice = $this->calculateFinalPrice(
                (float)$sub['monthly_price'],
                $days,
                (int)$sub['discount_percent']
            );

            $update = $this->db->prepare("
                UPDATE subscriptions
                SET
                    status = 'active',
                    paid_price = paid_price + :renew_price,
                    expires_at = GREATEST(expires_at, NOW()) + (:days || ' days')::interval
                WHERE id = :id
                  AND user_id = :user_id
                  AND status <> 'cancelled'
            ");
            $update->execute([
                'renew_price' => $renewPrice,
                'days' => $days,
                'id' => $subscriptionId,
                'user_id' => $userId,
            ]);

            if ($update->rowCount() === 0) {
                throw new RuntimeException("Не удалось продлить подписку.");
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
    
    public function cancelSubscription(int $subscriptionId, int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE subscriptions
            SET status = 'cancelled', auto_renew = FALSE
            WHERE id = :id AND user_id = :user_id AND status = 'active'
        ");
        $stmt->execute([
            'id' => $subscriptionId,
            'user_id' => $userId,
        ]);

        // ИСПРАВЛЕНИЕ: возвращаем bool (обновилась ли строка), чтобы контроллер понимал, что произошло
        return $stmt->rowCount() > 0;
    }
}