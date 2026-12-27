<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Integrations\MinecraftBedrockPing;
use App\Core\Integrations\MinecraftJavaPing;
use App\Core\Security;
use App\Models\Server;
use App\Models\Tag;
use PDO;

final class ServerController
{
    public function index(): void
    {
        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'platform' => (string)($_GET['platform'] ?? ''),
            'country' => strtoupper(trim((string)($_GET['country'] ?? ''))),
            'status' => isset($_GET['status']) ? (string)$_GET['status'] : '',
            'highlight' => (string)($_GET['highlight'] ?? ''),
        ];

        // Count active filters; 3+ combined filters inject noindex, follow per SEO rules
        $activeCount = 0;
        if ($filters['q'] !== '') $activeCount++;
        if (in_array($filters['platform'], ['java', 'bedrock'], true)) $activeCount++;
        if ($filters['country'] !== '') $activeCount++;
        if ($filters['status'] === '1' || $filters['status'] === '0') $activeCount++;
        if ($filters['highlight'] === '1') $activeCount++;

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = (int)config('servers_per_page', 15);
        $result = Server::search($filters, $perPage, ($page - 1) * $perPage);
        $totalPages = max(1, (int)ceil($result['total'] / $perPage));

        render('servers/index', [
            'title' => lang('servers_catalog'),
            'servers' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'totalPages' => $totalPages,
            'filters' => $filters,
            'robotsMeta' => ($activeCount >= 3 || $result['total'] === 0) ? 'noindex, follow' : '',
            'canonicalUrl' => base_url() . '/servers',
        ]);
    }

    /** @param array<string, string> $params */
    public function show(array $params): void
    {
        $raw = (string)($params['addressPort'] ?? '');
        $pos = strrpos($raw, ':');
        if ($pos === false) {
            render('errors/404', ['title' => lang('server_not_found')], 404);
            return;
        }
        $address = substr($raw, 0, $pos);
        $port = (int)substr($raw, $pos + 1);
        $server = Server::findByAddressPort($address, $port);
        if ($server === null) {
            render('errors/404', ['title' => lang('server_not_found')], 404);
            return;
        }

        $pdo = Database::pdo();
        $commentsStmt = $pdo->prepare(
            'SELECT c.*, u.username FROM comments c INNER JOIN users u ON u.id = c.user_id WHERE c.server_id = :sid ORDER BY c.created_at DESC'
        );
        $commentsStmt->execute([':sid' => (int)$server['id']]);
        $comments = $commentsStmt->fetchAll(PDO::FETCH_ASSOC);

        render('servers/show', [
            'title' => (string)$server['name'],
            'server' => $server,
            'tags' => Tag::forServer((int)$server['id']),
            'comments' => $comments,
            'canonicalUrl' => base_url() . '/server/' . rawurlencode((string)$server['address']) . ':' . (int)$server['port'],
        ]);
    }

    public function showSubmit(): void
    {
        Auth::requireAuth();
        $cats = Database::pdo()->query('SELECT * FROM categories ORDER BY id ASC');
        render('servers/submit', [
            'title' => lang('submit_server'),
            'categories' => $cats ? $cats->fetchAll(PDO::FETCH_ASSOC) : [],
            'modeTags' => Tag::all('mode'),
            'modTags' => Tag::all('mod'),
        ]);
    }

    public function submit(): void
    {
        $user = Auth::requireAuth();
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/submit');
        }

        $name = substr(trim((string)($_POST['name'] ?? '')), 0, 120);
        $platform = ($_POST['platform'] ?? 'java') === 'bedrock' ? 'bedrock' : 'java';
        $defaultPort = $platform === 'bedrock' ? MinecraftBedrockPing::DEFAULT_PORT : MinecraftJavaPing::DEFAULT_PORT;
        $address = trim((string)($_POST['address'] ?? ''));
        $port = (int)($_POST['port'] ?? $defaultPort);
        $country = strtoupper(substr(trim((string)($_POST['country'] ?? 'RU')), 0, 2));
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $website = trim((string)($_POST['website'] ?? ''));
        $description = substr(trim((string)($_POST['description'] ?? '')), 0, 10000);

        if ($name === '' || !Security::isValidServerAddress($address) || $port < 1 || $port > 65535) {
            flash('error', lang('invalid_server_input'));
            redirect('/submit');
        }

        $existing = Server::findByAddressPort($address, $port);
        if ($existing !== null) {
            flash('error', lang('server_already_exists'));
            redirect('/submit');
        }

        $serverId = Server::create([
            'user_id' => (int)$user['id'],
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'platform' => $platform,
            'address' => $address,
            'port' => $port,
            'name' => $name,
            'description' => $description,
            'website' => $website,
            'country' => $country,
        ]);

        // Link selected modes & mods tags
        $modeIds = array_map('intval', (array)($_POST['mode_tag_ids'] ?? []));
        $modIds = array_map('intval', (array)($_POST['mod_tag_ids'] ?? []));
        Tag::syncServerTagsByType($serverId, 'mode', $modeIds);
        Tag::syncServerTagsByType($serverId, 'mod', $modIds);

        // Immediately ping the new server to populate online status & auto-link version tag
        $timeout = (float)config('ping_timeout_seconds', 1.8);
        $pingResult = $platform === 'bedrock'
            ? (new MinecraftBedrockPing())->ping($address, $port, $timeout)
            : (new MinecraftJavaPing())->ping($address, $port, $timeout);
        Server::updatePingStatus($serverId, $pingResult, $platform);

        flash('success', lang('server_added_success'));
        redirect('/server/' . rawurlencode($address) . ':' . $port);
    }

    /** @param array<string, string> $params */
    public function vote(array $params): void
    {
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/servers');
        }
        $server = Server::findByAddressPort((string)($params['address'] ?? ''), (int)($params['port'] ?? 0));
        if ($server === null) {
            flash('error', lang('server_not_found'));
            redirect('/servers');
        }

        $ip = Security::clientIp();
        $today = gmdate('Y-m-d');
        $user = Auth::user();
        $mcName = substr(trim((string)($_POST['mc_username'] ?? '')), 0, 32);

        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO votes (server_id, user_id, voter_ip, mc_username, voted_date)
             VALUES (:sid, :uid, :ip, :mc, :dt)'
        );
        $stmt->execute([
            ':sid' => (int)$server['id'],
            ':uid' => $user ? (int)$user['id'] : null,
            ':ip' => $ip,
            ':mc' => $mcName,
            ':dt' => $today,
        ]);

        if ($stmt->rowCount() > 0) {
            $pdo->prepare('UPDATE servers SET votes = votes + 1 WHERE id = :sid')
                ->execute([':sid' => (int)$server['id']]);
            flash('success', lang('vote_recorded'));
        } else {
            flash('error', lang('already_voted_today'));
        }

        redirect('/server/' . rawurlencode((string)$server['address']) . ':' . (int)$server['port']);
    }

    /** @param array<string, string> $params */
    public function comment(array $params): void
    {
        $user = Auth::requireAuth();
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/servers');
        }
        $server = Server::findByAddressPort((string)($params['address'] ?? ''), (int)($params['port'] ?? 0));
        if ($server === null) {
            flash('error', lang('server_not_found'));
            redirect('/servers');
        }
        $body = substr(trim((string)($_POST['comment'] ?? '')), 0, 1500);
        if ($body === '') {
            flash('error', lang('comment_empty'));
            redirect('/server/' . rawurlencode((string)$server['address']) . ':' . (int)$server['port']);
        }

        Database::pdo()->prepare(
            'INSERT INTO comments (server_id, user_id, comment) VALUES (:sid, :uid, :comment)'
        )->execute([
            ':sid' => (int)$server['id'],
            ':uid' => (int)$user['id'],
            ':comment' => $body,
        ]);

        flash('success', lang('comment_added'));
        redirect('/server/' . rawurlencode((string)$server['address']) . ':' . (int)$server['port']);
    }

    /** @param array<string, string> $params */
    public function ping(array $params): void
    {
        if (!Security::verifyCsrf()) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => lang('invalid_csrf')]);
            return;
        }
        $server = Server::findByAddressPort((string)($params['address'] ?? ''), (int)($params['port'] ?? 0));
        if ($server === null) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => lang('server_not_found')]);
            return;
        }

        $platform = ($server['platform'] ?? 'java') === 'bedrock' ? 'bedrock' : 'java';
        $timeout = (float)config('ping_timeout_seconds', 1.8);
        $res = $platform === 'bedrock'
            ? (new MinecraftBedrockPing())->ping((string)$server['address'], (int)$server['port'], $timeout)
            : (new MinecraftJavaPing())->ping((string)$server['address'], (int)$server['port'], $timeout);

        Server::updatePingStatus((int)$server['id'], $res, $platform);

        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'status' => $res]);
    }
}
