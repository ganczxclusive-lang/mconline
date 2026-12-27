<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use PDO;

final class Server
{
    public static function extractMinecraftVersion(string $rawVersion): ?string
    {
        if (preg_match('/\b(1\.\d{1,2}(?:\.\d{1,3})?)\b/', $rawVersion, $m)) {
            return $m[1];
        }
        return null;
    }

    public static function syncVersionTag(int $serverId, string $rawVersion, string $platform = 'java'): void
    {
        $parsed = self::extractMinecraftVersion($rawVersion);
        if ($parsed === null) {
            return;
        }
        $slug = Security::slugify($parsed);
        if ($slug === '') {
            return;
        }

        $tag = Tag::findByTypeAndSlug('version', $slug);
        if ($tag === null) {
            $editionLabel = $platform === 'bedrock' ? 'Bedrock ' : '';
            $tagId = Tag::create([
                'type' => 'version',
                'slug' => $slug,
                'name' => $parsed,
                'h1' => "Серверы Minecraft {$editionLabel}{$parsed}",
                'seo_title' => "Мониторинг серверов Майнкрафт {$parsed} — IP адреса, онлайн и рейтинг",
                'seo_description' => "Лучшие серверы Minecraft {$parsed} с актуальным онлайном, голосами и отзывами.",
                'seo_text' => "<p>Актуальный список серверов <strong>Minecraft {$parsed}</strong>, отсортированный по VIP-статусу, голосам и онлайну.</p>",
            ]);
        } else {
            $tagId = (int)$tag['id'];
        }

        Tag::syncServerTagsByType($serverId, 'version', [$tagId]);
    }

    /** @return list<array<string, mixed>> */
    public static function featured(int $limit = 6): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT s.*, c.name AS category_name
             FROM servers s
             LEFT JOIN categories c ON c.id = s.category_id
             WHERE s.active = 1 AND s.private = 0 AND s.highlight = 1
             ORDER BY s.votes DESC, s.players DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array{items: list<array<string, mixed>>, total: int} */
    public static function search(array $filters, int $limit = 15, int $offset = 0): array
    {
        $where = ['s.active = 1', 's.private = 0'];
        $params = [];

        if (!empty($filters['q'])) {
            $term = '%' . trim((string)$filters['q']) . '%';
            $where[] = '(s.name LIKE :q1 OR s.address LIKE :q2 OR s.version LIKE :q3)';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
        }
        if (!empty($filters['platform']) && in_array($filters['platform'], ['java', 'bedrock'], true)) {
            $where[] = 's.platform = :platform';
            $params[':platform'] = $filters['platform'];
        }
        if (!empty($filters['country'])) {
            $where[] = 's.country = :country';
            $params[':country'] = strtoupper(substr((string)$filters['country'], 0, 2));
        }
        if (isset($filters['status']) && ($filters['status'] === '1' || $filters['status'] === '0')) {
            $where[] = 's.status = :status';
            $params[':status'] = (int)$filters['status'];
        }
        if (!empty($filters['highlight']) && $filters['highlight'] === '1') {
            $where[] = 's.highlight = 1';
        }
        if (!empty($filters['tag_id'])) {
            $where[] = 'EXISTS (SELECT 1 FROM server_tags st WHERE st.server_id = s.id AND st.tag_id = :tag_id)';
            $params[':tag_id'] = (int)$filters['tag_id'];
        }

        $whereSql = implode(' AND ', $where);
        $pdo = Database::pdo();

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM servers s WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $orderBy = 's.highlight DESC, s.votes DESC, (CASE WHEN s.status = 1 THEN s.players ELSE 0 END) DESC, s.id DESC';
        $sql = "SELECT s.*, c.name AS category_name
                FROM servers s
                LEFT JOIN categories c ON c.id = s.category_id
                WHERE {$whereSql}
                ORDER BY {$orderBy}
                LIMIT :lim OFFSET :off";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    /** @return array<string, mixed>|null */
    public static function findByAddressPort(string $address, int $port): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT s.*, c.name AS category_name, u.username AS owner_username
             FROM servers s
             LEFT JOIN categories c ON c.id = s.category_id
             LEFT JOIN users u ON u.id = s.user_id
             WHERE s.address = :address AND s.port = :port
             LIMIT 1'
        );
        $stmt->execute([':address' => $address, ':port' => $port]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM servers WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    public static function forUser(int $userId, bool $isAdmin = false): array
    {
        if ($isAdmin) {
            $stmt = Database::pdo()->query('SELECT * FROM servers ORDER BY id DESC');
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        }
        $stmt = Database::pdo()->prepare('SELECT * FROM servers WHERE user_id = :uid ORDER BY id DESC');
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function create(array $data): int
    {
        $platform = ($data['platform'] ?? 'java') === 'bedrock' ? 'bedrock' : 'java';
        $stmt = Database::pdo()->prepare(
            'INSERT INTO servers (user_id, category_id, platform, address, port, name, description, website, country, version, active, private)
             VALUES (:user_id, :category_id, :platform, :address, :port, :name, :description, :website, :country, :version, 1, 0)'
        );
        $stmt->execute([
            ':user_id' => (int)$data['user_id'],
            ':category_id' => !empty($data['category_id']) ? (int)$data['category_id'] : null,
            ':platform' => $platform,
            ':address' => $data['address'],
            ':port' => (int)$data['port'],
            ':name' => $data['name'],
            ':description' => Security::safeHtml((string)($data['description'] ?? '')),
            ':website' => Security::isValidHttpUrl((string)($data['website'] ?? '')) ? $data['website'] : '',
            ':country' => strtoupper(substr((string)($data['country'] ?? 'RU'), 0, 2)),
            ':version' => substr(trim((string)($data['version'] ?? '')), 0, 64),
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function updatePingStatus(int $serverId, array $result, string $platform): void
    {
        $pdo = Database::pdo();
        $versionStr = substr((string)($result['version'] ?? ''), 0, 64);
        $stmt = $pdo->prepare(
            'UPDATE servers
             SET status = :status, motd = :motd, players = :players, max_players = :max_players,
                 version = CASE WHEN :version_check <> "" THEN :version_val ELSE version END,
                 last_check = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $serverId,
            ':status' => !empty($result['online']) ? 1 : 0,
            ':motd' => substr((string)($result['motd'] ?? ''), 0, 255),
            ':players' => max(0, (int)($result['players'] ?? 0)),
            ':max_players' => max(0, (int)($result['max_players'] ?? 0)),
            ':version_check' => $versionStr,
            ':version_val' => $versionStr,
        ]);

        if (!empty($result['online'])) {
            $hist = $pdo->prepare('INSERT INTO player_history (server_id, players) VALUES (:sid, :players)');
            $hist->execute([':sid' => $serverId, ':players' => max(0, (int)($result['players'] ?? 0))]);
            if (!empty($result['version'])) {
                self::syncVersionTag($serverId, (string)$result['version'], $platform);
            }
        }
    }
}
