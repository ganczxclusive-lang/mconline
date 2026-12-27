<?php
declare(strict_types=1);

namespace App\Core\Integrations;

use App\Core\Security;

/**
 * Native PHP 8.2+ Minecraft Bedrock Edition pinger (RakNet Unconnected Ping over UDP, port 19132).
 * Zero third-party dependencies. Strict 1.5–2s timeout and SSRF private-IP blocking.
 */
final class MinecraftBedrockPing
{
    public const DEFAULT_PORT = 19132;
    private const UNCONNECTED_PING = "\x01";
    private const UNCONNECTED_PONG = "\x1C";
    private const RAKNET_MAGIC = "\x00\xFF\xFF\x00\xFE\xFE\xFE\xFE\xFD\xFD\xFD\xFD\x12\x34\x56\x78";

    /**
     * @return array{online: bool, status: int, motd: string, players: int, max_players: int, version: string, latency_ms: ?int, error: ?string}
     */
    public function ping(string $host, int $port = self::DEFAULT_PORT, float $timeout = 1.8): array
    {
        $offline = static fn(string $err): array => [
            'online' => false,
            'status' => 0,
            'motd' => '',
            'players' => 0,
            'max_players' => 0,
            'version' => '',
            'latency_ms' => null,
            'error' => $err,
        ];

        $safePort = max(1, min(65535, $port));
        $safeTimeout = max(0.5, min(3.0, $timeout));
        $targetIp = Security::resolvePublicHost($host);
        if ($targetIp === null) {
            return $offline('blocked_or_unresolved');
        }

        $endpoint = str_contains($targetIp, ':') ? "udp://[{$targetIp}]:{$safePort}" : "udp://{$targetIp}:{$safePort}";
        $start = microtime(true);
        $errno = 0;
        $errstr = '';

        $socket = @stream_socket_client($endpoint, $errno, $errstr, $safeTimeout);
        if (!is_resource($socket)) {
            return $offline('socket_error');
        }

        try {
            $sec = (int)$safeTimeout;
            $usec = (int)(($safeTimeout - $sec) * 1_000_000);
            stream_set_timeout($socket, $sec, $usec);

            // 33-byte RakNet Unconnected Ping: ID(1) + Time(8) + Magic(16) + ClientGUID(8)
            $timestampMs = (int)round(microtime(true) * 1000);
            $packet = self::UNCONNECTED_PING
                . pack('J', $timestampMs)
                . self::RAKNET_MAGIC
                . random_bytes(8);

            $written = @fwrite($socket, $packet);
            if ($written === false || $written === 0) {
                return $offline('send_failed');
            }

            $response = @fread($socket, 2048);
            if ($response === false || strlen($response) < 35) {
                return $offline('timeout');
            }

            if ($response[0] !== self::UNCONNECTED_PONG) {
                return $offline('invalid_packet');
            }
            if (substr($response, 17, 16) !== self::RAKNET_MAGIC) {
                return $offline('invalid_magic');
            }

            $lenArr = unpack('nlen', substr($response, 33, 2));
            $strLen = (int)($lenArr['len'] ?? 0);
            if ($strLen <= 0 || (35 + $strLen) > strlen($response)) {
                return $offline('invalid_length');
            }

            // Format: MCPE;MOTD;Protocol;Version;Players;MaxPlayers;ServerID;World;GameMode;...
            $payload = substr($response, 35, $strLen);
            $fields = explode(';', $payload);
            if (count($fields) < 6) {
                return $offline('malformed_payload');
            }

            $edition = $fields[0] ?? '';
            if ($edition !== 'MCPE' && $edition !== 'MCEE') {
                return $offline('unsupported_edition');
            }

            return [
                'online' => true,
                'status' => 1,
                'motd' => self::stripFormatting((string)($fields[1] ?? '')),
                'version' => substr(trim((string)($fields[3] ?? '')), 0, 64),
                'players' => max(0, (int)($fields[4] ?? 0)),
                'max_players' => max(0, (int)($fields[5] ?? 0)),
                'latency_ms' => (int)round((microtime(true) - $start) * 1000),
                'error' => null,
            ];
        } finally {
            fclose($socket);
        }
    }

    private static function stripFormatting(string $text): string
    {
        return trim((string)preg_replace('/\x{00A7}[0-9a-fk-or]/iu', '', $text));
    }
}
