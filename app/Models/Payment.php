<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Payment
{
    /** @return list<array{code: string, name_ru: string, name_en: string, days: int, amount: float, discount_percent: int}> */
    public static function plans(): array
    {
        return [
            ['code' => 'highlight_7d', 'name_ru' => 'Старт (7 дней)', 'name_en' => 'Starter (7 days)', 'days' => 7, 'amount' => 14.00, 'discount_percent' => 0],
            ['code' => 'highlight_14d', 'name_ru' => 'Популярный (14 дней)', 'name_en' => 'Popular (14 days)', 'days' => 14, 'amount' => 25.00, 'discount_percent' => 11],
            ['code' => 'highlight_30d', 'name_ru' => 'Максимум (30 дней)', 'name_en' => 'Maximum (30 days)', 'days' => 30, 'amount' => 48.00, 'discount_percent' => 20],
        ];
    }

    /** @return array{tariff: string, days: int, amount: float} */
    public static function calculatePrice(string $tariffCode, int $requestedDays): array
    {
        foreach (self::plans() as $plan) {
            if ($plan['code'] === $tariffCode) {
                return ['tariff' => $plan['code'], 'days' => $plan['days'], 'amount' => $plan['amount']];
            }
        }
        $minDays = max(1, (int)config('minimum_days', 1));
        $maxDays = max($minDays, (int)config('maximum_days', 30));
        $days = min($maxDays, max($minDays, $requestedDays));
        $amount = round($days * (float)config('per_day_cost', 2.00), 2);
        return ['tariff' => 'custom', 'days' => $days, 'amount' => $amount];
    }

    public static function createOrder(
        int $serverId,
        ?int $userId,
        string $gateway,
        string $tariff,
        int $days,
        float $amount,
        string $currency,
        string $note = ''
    ): int {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO payments (server_id, user_id, gateway, tariff, days, amount, currency, status, note)
             VALUES (:server_id, :user_id, :gateway, :tariff, :days, :amount, :currency, "pending", :note)'
        );
        $stmt->execute([
            ':server_id' => $serverId,
            ':user_id' => $userId,
            ':gateway' => $gateway,
            ':tariff' => $tariff,
            ':days' => max(1, min(365, $days)),
            ':amount' => max(0.0, $amount),
            ':currency' => strtoupper(substr($currency, 0, 3)),
            ':note' => substr(trim($note), 0, 255),
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM payments WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    public static function listForUser(int $userId, bool $isAdmin = false): array
    {
        $sql = 'SELECT p.*, s.name AS server_name, s.address AS server_address, s.port AS server_port, u.username
                FROM payments p
                INNER JOIN servers s ON s.id = p.server_id
                LEFT JOIN users u ON u.id = p.user_id';
        if (!$isAdmin) {
            $sql .= ' WHERE p.user_id = :uid';
        }
        $sql .= ' ORDER BY p.created_at DESC, p.id DESC';
        $stmt = Database::pdo()->prepare($sql);
        if (!$isAdmin) {
            $stmt->execute([':uid' => $userId]);
        } else {
            $stmt->execute();
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function activateHighlight(int $paymentId): ?string
    {
        $pdo = Database::pdo();
        $payment = self::findById($paymentId);
        if ($payment === null) {
            return null;
        }
        $server = Server::findById((int)$payment['server_id']);
        if ($server === null) {
            return null;
        }

        $days = max(1, min(365, (int)$payment['days']));
        $nowTs = time();
        $currentExp = !empty($server['highlight_expires_at']) ? strtotime((string)$server['highlight_expires_at']) : 0;
        $baseTs = ($currentExp !== false && $currentExp > $nowTs) ? $currentExp : $nowTs;
        $expiresAt = gmdate('Y-m-d H:i:s', $baseTs + ($days * 86400));

        $pdo->beginTransaction();
        try {
            $updPay = $pdo->prepare(
                'UPDATE payments SET status = "paid", paid_at = NOW(), expires_at = :exp, updated_at = NOW() WHERE id = :id'
            );
            $updPay->execute([':exp' => $expiresAt, ':id' => $paymentId]);

            $updSrv = $pdo->prepare(
                'UPDATE servers SET highlight = 1, highlight_expires_at = :exp WHERE id = :sid'
            );
            $updSrv->execute([':exp' => $expiresAt, ':sid' => (int)$payment['server_id']]);
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        return $expiresAt;
    }

    public static function revoke(int $paymentId): void
    {
        $pdo = Database::pdo();
        $payment = self::findById($paymentId);
        if ($payment === null) {
            return;
        }
        $serverId = (int)$payment['server_id'];

        $pdo->prepare(
            'UPDATE payments SET status = "expired", expires_at = NOW(), updated_at = NOW() WHERE id = :id'
        )->execute([':id' => $paymentId]);

        $check = $pdo->prepare(
            'SELECT expires_at FROM payments
             WHERE server_id = :sid AND id <> :id AND status = "paid" AND expires_at > NOW()
             ORDER BY expires_at DESC LIMIT 1'
        );
        $check->execute([':sid' => $serverId, ':id' => $paymentId]);
        $nextExp = $check->fetchColumn();

        if ($nextExp !== false) {
            $pdo->prepare('UPDATE servers SET highlight = 1, highlight_expires_at = :exp WHERE id = :sid')
                ->execute([':exp' => $nextExp, ':sid' => $serverId]);
        } else {
            $pdo->prepare('UPDATE servers SET highlight = 0, highlight_expires_at = NULL WHERE id = :sid')
                ->execute([':sid' => $serverId]);
        }
    }

    /**
     * Revoke expired VIP/highlight statuses (called from cron.php and admin panel).
     * @return array{expired_payments: int, revoked_servers: int}
     */
    public static function expireVipHighlights(): array
    {
        $pdo = Database::pdo();
        $expPayments = $pdo->exec(
            'UPDATE payments
             SET status = "expired", updated_at = NOW()
             WHERE status = "paid" AND expires_at IS NOT NULL AND expires_at <= NOW()'
        );
        $revokedServers = $pdo->exec(
            'UPDATE servers s
             LEFT JOIN payments p
               ON p.server_id = s.id AND p.status = "paid" AND p.expires_at > NOW()
             SET s.highlight = 0, s.highlight_expires_at = NULL
             WHERE s.highlight = 1
               AND (s.highlight_expires_at IS NULL OR s.highlight_expires_at <= NOW())
               AND p.id IS NULL'
        );
        return [
            'expired_payments' => $expPayments === false ? 0 : (int)$expPayments,
            'revoked_servers' => $revokedServers === false ? 0 : (int)$revokedServers,
        ];
    }
}
