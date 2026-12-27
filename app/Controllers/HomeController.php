<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Server;
use App\Models\Tag;

final class HomeController
{
    public function index(): void
    {
        $featured = Server::featured(6);
        $tagGroups = [
            'version' => Tag::all('version'),
            'mode' => Tag::all('mode'),
            'mod' => Tag::all('mod'),
        ];

        render('home', [
            'title' => lang('home_title'),
            'metaDescription' => lang('home_meta_description'),
            'canonicalUrl' => base_url() . '/',
            'featuredServers' => $featured,
            'tagGroups' => $tagGroups,
        ]);
    }
}
