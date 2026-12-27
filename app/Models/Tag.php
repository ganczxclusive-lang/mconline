<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use PDO;

final class Tag
{
    public const ALLOWED_TYPES = ['version', 'mode', 'mod'];

    public static function urlPrefix(string $type): string
    {
        return match ($type) {
            'version' => '/version',
            'mod' => '/mods',
            default => '/mode',
        };
    }

    public static function url(array $tag): string
    {
        return self::urlPrefix((string)$tag['type']) . '/' . rawurlencode((string)$tag['slug']) . '/';
    }

    /** @return list<array<string, mixed>> */
    public static function all(?string $type = null): array
    {
        $pdo = Database::pdo();
        if ($type !== null && in_array($type, self::ALLOWED_TYPES, true)) {
            $stmt = $pdo->prepare(
                'SELECT t.*,
                        (SELECT COUNT(*) FROM server_tags st
                         INNER JOIN servers s ON s.id = st.server_id
                         WHERE st.tag_id = t.id AND s.active = 1 AND s.private = 0) AS active_servers_count
                 FROM tags t
                 WHERE t.type = :type
                 ORDER BY t.name ASC'
            );
            $stmt->execute([':type' => $type]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt = $pdo->query(
            'SELECT t.*,
                    (SELECT COUNT(*) FROM server_tags st
                     INNER JOIN servers s ON s.id = st.server_id
                     WHERE st.tag_id = t.id AND s.active = 1 AND s.private = 0) AS active_servers_count
             FROM tags t
             ORDER BY FIELD(t.type, "version", "mode", "mod"), t.name ASC'
        );
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM tags WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function findByTypeAndSlug(string $type, string $slug): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM tags WHERE type = :type AND slug = :slug LIMIT 1');
        $stmt->execute([':type' => $type, ':slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    public static function forServer(int $serverId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT t.* FROM tags t
             INNER JOIN server_tags st ON st.tag_id = t.id
             WHERE st.server_id = :server_id
             ORDER BY FIELD(t.type, "version", "mode", "mod"), t.name ASC'
        );
        $stmt->execute([':server_id' => $serverId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param list<int> $tagIds */
    public static function syncServerTagsByType(int $serverId, string $type, array $tagIds): void
    {
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            return;
        }
        $pdo = Database::pdo();
        $del = $pdo->prepare(
            'DELETE st FROM server_tags st
             INNER JOIN tags t ON t.id = st.tag_id
             WHERE st.server_id = :server_id AND t.type = :type'
        );
        $del->execute([':server_id' => $serverId, ':type' => $type]);

        if ($tagIds === []) {
            return;
        }

        $check = $pdo->prepare('SELECT id FROM tags WHERE id = :id AND type = :type LIMIT 1');
        $ins = $pdo->prepare('INSERT IGNORE INTO server_tags (tag_id, server_id) VALUES (:tag_id, :server_id)');
        foreach ($tagIds as $rawId) {
            $tid = (int)$rawId;
            if ($tid <= 0) {
                continue;
            }
            $check->execute([':id' => $tid, ':type' => $type]);
            if ($check->fetchColumn() !== false) {
                $ins->execute([':tag_id' => $tid, ':server_id' => $serverId]);
            }
        }
    }

    public static function create(array $data): int
    {
        $slug = Security::slugify((string)($data['slug'] ?: $data['name']));
        $stmt = Database::pdo()->prepare(
            'INSERT INTO tags (type, slug, name, h1, seo_title, seo_description, seo_text)
             VALUES (:type, :slug, :name, :h1, :seo_title, :seo_description, :seo_text)'
        );
        $stmt->execute([
            ':type' => $data['type'],
            ':slug' => $slug,
            ':name' => $data['name'],
            ':h1' => $data['h1'],
            ':seo_title' => $data['seo_title'],
            ':seo_description' => $data['seo_description'],
            ':seo_text' => Security::safeHtml((string)$data['seo_text']),
        ]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $slug = Security::slugify((string)($data['slug'] ?: $data['name']));
        $stmt = Database::pdo()->prepare(
            'UPDATE tags
             SET type = :type, slug = :slug, name = :name, h1 = :h1,
                 seo_title = :seo_title, seo_description = :seo_description, seo_text = :seo_text
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':type' => $data['type'],
            ':slug' => $slug,
            ':name' => $data['name'],
            ':h1' => $data['h1'],
            ':seo_title' => $data['seo_title'],
            ':seo_description' => $data['seo_description'],
            ':seo_text' => Security::safeHtml((string)$data['seo_text']),
        ]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM tags WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
