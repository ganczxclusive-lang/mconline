<?php
declare(strict_types=1);

/**
 * Periodic maintenance script (CLI recommended: `php /path/to/cron.php`).
 * Optional HTTP invocation requires `?token=<CRON_SECRET>` matching `.env`.
 *
 * Tasks:
 *  1. Query all active Minecraft Java (TCP SLP) and Bedrock (UDP RakNet) servers.
 *  2. Auto-extract Minecraft versions and sync `server_tags`.
 *  3. Expire elapsed VIP/highlight payments and revoke `servers.highlight`.
 */

require_once __DIR__ . '/bootstrap.php';

use App\Core\Database;
use App\Core\Integrations\MinecraftBedrockPing;
use App\Core\Integrations\MinecraftJavaPing;
use App\Models\Payment;
use App\Models\Server;

if (PHP_SAPI !== 'cli') {
    $expected = (string)config('cron_secret', '');
    $provided = (string)($_GET['token'] ?? '');
    if ($expected === '' || !hash_equals($expected, $provided)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

set_time_limit(300);

$javaPinger = new MinecraftJavaPing();
$bedrockPinger = new MinecraftBedrockPing();
$timeout = (float)config('ping_timeout_seconds', 1.8);

$stmt = Database::pdo()->query(
    'SELECT id, address, port, platform FROM servers WHERE active = 1 ORDER BY last_check ASC, id ASC'
);
$rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

$pinged = 0;
$online = 0;
foreach ($rows as $row) {
    $platform = ($row['platform'] ?? 'java') === 'bedrock' ? 'bedrock' : 'java';
    $result = $platform === 'bedrock'
        ? $bedrockPinger->ping((string)$row['address'], (int)$row['port'], $timeout)
        : $javaPinger->ping((string)$row['address'], (int)$row['port'], $timeout);

    Server::updatePingStatus((int)$row['id'], $result, $platform);
    $pinged++;
    if (!empty($result['online'])) {
        $online++;
    }
}

$sweep = Payment::expireVipHighlights();

$summary = sprintf(
    "[%s] Pinged=%d Online=%d ExpiredPayments=%d RevokedVIPs=%d\n",
    gmdate('Y-m-d H:i:s'),
    $pinged,
    $online,
    $sweep['expired_payments'],
    $sweep['revoked_servers']
);

if (PHP_SAPI === 'cli') {
    echo $summary;
} else {
    header('Content-Type: text/plain; charset=UTF-8');
    echo $summary;
}
