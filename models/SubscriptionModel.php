<?php

declare(strict_types=1);

class SubscriptionModel
{
    public function __construct(private PDO $db) {}

    public function getUsers(): array
    {
        return $this->db->query("SELECT id, username, email FROM users ORDER BY id")->fetchAll();
    }

    public function getPlansWithServices(): array
    {
        $sql = "
            SELECT
                p.id AS plan_id,
                p.title AS plan_title,
                p.price,
                p.duration_days,
                s.id AS service_id,
                s.code AS service_code,
                s.name AS service_name,
                s.description AS service_description
            FROM subscription_plans p
            JOIN game_services s ON s.id = p.service_id
            ORDER BY s.id, p.duration_days
        ";
        return $this->db->query($sql)->fetchAll();
    }

    public function getUserSubscriptions(int $userId): array
    {
        $sql = "
            SELECT
                sub.id,
                sub.status,
                sub.auto_renew,
                sub.starts_at,
                sub.expires_at,
                p.title AS plan_title,
                p.price,
                p.duration_days,
                s.code AS service_code,
                s.name AS service_name,
                (sub.status = 'active' AND sub.expires_at > NOW()) AS is_currently_active
            FROM subscriptions sub
            JOIN subscription_plans p ON p.id = sub.plan_id
            JOIN game_services s ON s.id = p.service_id
            WHERE sub.user_id = :user_id
            ORDER BY sub.id DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function subscribe(int $userId, int $planId, bool $autoRenew): int
    {
        $stmt = $this->db->prepare("SELECT duration_days FROM subscription_plans WHERE id = :id");
        $stmt->execute(['id' => $planId]);
        $plan = $stmt->fetch();

        if (!$plan) {
            throw new RuntimeException("Тариф не найден");
        }

        $days = (int)$plan['duration_days'];
        $sql = "
            INSERT INTO subscriptions (user_id, plan_id, status, auto_renew, starts_at, expires_at)
            VALUES (
                :user_id,
                :plan_id,
                'active',
                :auto_renew,
                NOW(),
                NOW() + (:days || ' days')::interval
            )
            RETURNING id
        ";
        $insert = $this->db->prepare($sql);
        $insert->execute([
            'user_id' => $userId,
            'plan_id' => $planId,
            'auto_renew' => $autoRenew ? 1 : 0,
            'days' => $days,
        ]);

        return (int)$insert->fetchColumn();
    }

    public function renew(int $subscriptionId, int $userId): void
    {
        $sql = "
            SELECT sub.id, sub.expires_at, p.duration_days
            FROM subscriptions sub
            JOIN subscription_plans p ON p.id = sub.plan_id
            WHERE sub.id = :id AND sub.user_id = :user_id
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $subscriptionId, 'user_id' => $userId]);
        $sub = $stmt->fetch();

        if (!$sub) {
            throw new RuntimeException("Подписка не найдена");
        }

        $days = (int)$sub['duration_days'];
        $update = $this->db->prepare("
            UPDATE subscriptions
            SET
                status = 'active',
                expires_at = GREATEST(expires_at, NOW()) + (:days || ' days')::interval
            WHERE id = :id AND user_id = :user_id
        ");
        $update->execute([
            'days' => $days,
            'id' => $subscriptionId,
            'user_id' => $userId,
        ]);
    }

    public function cancel(int $subscriptionId, int $userId): void
    {
        $stmt = $this->db->prepare("
            UPDATE subscriptions
            SET status = 'cancelled', auto_renew = FALSE
            WHERE id = :id AND user_id = :user_id
        ");
        $stmt->execute(['id' => $subscriptionId, 'user_id' => $userId]);
    }

    // Метод проверки доступа для игрового сервиса
    public function hasActiveAccess(int $userId, string $serviceCode): bool
    {
        $sql = "
            SELECT 1
            FROM subscriptions sub
            JOIN subscription_plans p ON p.id = sub.plan_id
            JOIN game_services s ON s.id = p.service_id
            WHERE sub.user_id = :user_id
              AND s.code = :code
              AND sub.status = 'active'
              AND sub.expires_at > NOW()
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'code' => $serviceCode]);
        return (bool)$stmt->fetchColumn();
    }
}