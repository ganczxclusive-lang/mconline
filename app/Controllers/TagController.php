<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Server;
use App\Models\Tag;

final class TagController
{
    /** @param array<string, string> $params */
    public function version(array $params): void
    {
        $this->renderByType('version', (string)($params['slug'] ?? ''));
    }

    /** @param array<string, string> $params */
    public function mode(array $params): void
    {
        $this->renderByType('mode', (string)($params['slug'] ?? ''));
    }

    /** @param array<string, string> $params */
    public function mod(array $params): void
    {
        $this->renderByType('mod', (string)($params['slug'] ?? ''));
    }

    private function renderByType(string $type, string $slug): void
    {
        $tag = Tag::findByTypeAndSlug($type, $slug);
        if ($tag === null) {
            render('errors/404', ['title' => lang('page_not_found')], 404);
            return;
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = (int)config('servers_per_page', 15);
        $result = Server::search(['tag_id' => (int)$tag['id']], $perPage, ($page - 1) * $perPage);
        $totalPages = max(1, (int)ceil($result['total'] / $perPage));

        // Automatic SEO protection: noindex, follow when tag has 0 active servers
        $robots = $result['total'] === 0 ? 'noindex, follow' : 'index, follow';

        render('tags/show', [
            'title' => (string)$tag['seo_title'],
            'pageTitleOverride' => (string)$tag['seo_title'],
            'metaDescription' => (string)$tag['seo_description'],
            'robotsMeta' => $robots,
            'canonicalUrl' => base_url() . Tag::url($tag),
            'tag' => $tag,
            'servers' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }
}
