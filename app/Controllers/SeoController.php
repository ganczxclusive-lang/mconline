<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\Tag;
use PDO;

final class SeoController
{
    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=UTF-8');
        $base = base_url();
        $urls = [$base . '/', $base . '/servers'];

        foreach (Tag::all() as $tag) {
            if ((int)($tag['active_servers_count'] ?? 0) > 0) {
                $urls[] = $base . Tag::url($tag);
            }
        }

        $stmt = Database::pdo()->query('SELECT address, port FROM servers WHERE active = 1 AND private = 0 ORDER BY id DESC LIMIT 5000');
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
                $urls[] = $base . '/server/' . rawurlencode((string)$s['address']) . ':' . (int)$s['port'];
            }
        }

        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            echo '  <url><loc>' . htmlspecialchars($u, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc></url>\n";
        }
        echo "</urlset>\n";
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=UTF-8');
        echo "User-agent: *\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /premium\n";
        echo "Sitemap: " . base_url() . "/sitemap.xml\n";
    }
}
