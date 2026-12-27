<?php
declare(strict_types=1);

namespace App\Core\Integrations;

use App\Core\Security;

/**
 * Native PHP 8.2+ Minecraft Java Edition Server List Ping (TCP SLP protocol).
 * Zero third-party dependencies. Includes SSRF blocking and strict socket timeouts.
 */
final class MinecraftJavaPing
{
    public const DEFAULT_PORT = 25565;

    /**
     * @return array{online: bool, status: int, motd: string, players: int, max_players: int, version: string, latency_ms: ?int, error: ?string}
     */
    public function ping(string $host, int $port = self::DEFAULT_PORT, float $timeout = 2.0): array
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

        $endpoint = str_contains($targetIp, ':') ? "tcp://[{$targetIp}]:{$safePort}" : "tcp://{$targetIp}:{$safePort}";
        $start = microtime(true);
        $errno = 0;
        $errstr = '';

        $socket = @stream_socket_client($endpoint, $errno, $errstr, $safeTimeout, STREAM_CLIENT_CONNECT);
        if (!is_resource($socket)) {
            return $offline('connect_failed');
        }

        try {
            $sec = (int)$safeTimeout;
            $usec = (int)(($safeTimeout - $sec) * 1_000_000);
            stream_set_timeout($socket, $sec, $usec);

            // Handshake packet (Packet ID 0x00, Protocol 765, Host, Port, Next State = 1 Status)
            $data = "\x00" . self::encodeVarInt(765)
                . self::encodeVarInt(strlen($host)) . $host
                . pack('n', $safePort)
                . "\x01";
            $handshake = self::encodeVarInt(strlen($data)) . $data;
            fwrite($socket, $handshake);

            // Status Request packet (Length 0x01, Packet ID 0x00)
            fwrite($socket, "\x01\x00");

            $packetLength = self::readVarInt($socket);
            if ($packetLength === null || $packetLength < 2) {
                return $offline('invalid_response');
            }
            $packetId = self::readVarInt($socket);
            if ($packetId !== 0) {
                return $offline('unexpected_packet');
            }
            $jsonLength = self::readVarInt($socket);
            if ($jsonLength === null || $jsonLength <= 0 || $jsonLength > 262144) {
                return $offline('invalid_json_length');
            }

            $json = '';
            while (strlen($json) < $jsonLength) {
                $chunk = fread($socket, min(8192, $jsonLength - strlen($json)));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $json .= $chunk;
            }

            $payload = json_decode($json, true);
            if (!is_array($payload)) {
                return $offline('invalid_json');
            }

            $motd = self::extractMotd($payload['description'] ?? '');
            $players = max(0, (int)($payload['players']['online'] ?? 0));
            $maxPlayers = max(0, (int)($payload['players']['max'] ?? 0));
            $version = substr(trim((string)($payload['version']['name'] ?? '')), 0, 64);

            return [
                'online' => true,
                'status' => 1,
                'motd' => $motd,
                'players' => $players,
                'max_players' => $maxPlayers,
                'version' => $version,
                'latency_ms' => (int)round((microtime(true) - $start) * 1000),
                'error' => null,
            ];
        } finally {
            fclose($socket);
        }
    }

    private static function encodeVarInt(int $value): string
    {
        $out = '';
        $v = $value;
        while (true) {
            if (($v & ~0x7F) === 0) {
                $out .= chr($v);
                return $out;
            }
            $out .= chr(($v & 0x7F) | 0x80);
            $v >>= 7;
        }
    }

    /** @param resource $socket */
    private static function readVarInt($socket): ?int
    {
        $numRead = 0;
        $result = 0;
        do {
            $byte = fread($socket, 1);
            if ($byte === false || $byte === '') {
                return null;
            }
            $val = ord($byte);
            $result |= ($val & 0x7F) << (7 * $numRead);
            $numRead++;
            if ($numRead > 5) {
                return null;
            }
        } while (($val & 0x80) !== 0);

        return $result;
    }

    private static function extractMotd(mixed $desc): string
    {
        if (is_string($desc)) {
            return self::stripFormatting($desc);
        }
        if (is_array($desc)) {
            $parts = [isset($desc['text']) ? (string)$desc['text'] : ''];
            if (!empty($desc['extra']) && is_array($desc['extra'])) {
                foreach ($desc['extra'] as $item) {
                    $parts[] = self::extractMotd($item);
                }
            }
            return self::stripFormatting(implode('', $parts));
        }
        return '';
    }

    private static function stripFormatting(string $text): string
    {
        return trim((string)preg_replace('/\x{00A7}[0-9a-fk-or]/iu', '', $text));
    }
}
