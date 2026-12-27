import dgram from 'node:dgram';
import crypto from 'node:crypto';
import net from 'node:net';
import { lookup } from 'node:dns/promises';

// Standard RakNet offline message magic bytes
const RAKNET_MAGIC = Buffer.from('00ffff00fefefefefdfdfdfd12345678', 'hex');
const UNCONNECTED_PING_ID = 0x01;
const UNCONNECTED_PONG_ID = 0x1c;
export const DEFAULT_BEDROCK_PORT = 19132;
export const DEFAULT_TIMEOUT_MS = 1800;

/**
 * Check whether an IPv4 address belongs to loopback, private, link-local,
 * carrier-grade NAT, multicast, or reserved ranges (blocks internal network probing).
 */
export function isBlockedIpv4(ip) {
  const parts = String(ip).split('.').map(Number);
  if (parts.length !== 4 || parts.some((n) => Number.isNaN(n) || n < 0 || n > 255)) {
    return true;
  }
  const [a, b] = parts;
  if (a === 0 || a === 10 || a === 127) return true;
  if (a === 100 && b >= 64 && b <= 127) return true;
  if (a === 169 && b === 254) return true;
  if (a === 172 && b >= 16 && b <= 31) return true;
  if (a === 192 && b === 168) return true;
  if (a >= 224) return true; // Multicast & reserved
  return false;
}

/**
 * Check whether an IPv6 address is loopback, unspecified, link-local, or unique-local.
 */
export function isBlockedIpv6(ip) {
  const lower = String(ip).toLowerCase();
  if (lower === '::' || lower === '::1') return true;
  if (lower.startsWith('fe80:') || lower.startsWith('fc') || lower.startsWith('fd')) return true;
  if (lower.startsWith('ff')) return true;
  if (lower.startsWith('::ffff:')) {
    return isBlockedIpv4(lower.slice(7));
  }
  return false;
}

/**
 * Strip Minecraft § formatting codes from MOTD / server names.
 */
export function stripMinecraftCodes(text) {
  return String(text || '')
    .replace(/\u00a7[0-9a-fk-or]/gi, '')
    .trim();
}

/**
 * Build a 33-byte RakNet Unconnected Ping packet.
 */
export function buildUnconnectedPingPacket(timestamp = BigInt(Date.now()), clientGuid = crypto.randomBytes(8)) {
  const packet = Buffer.alloc(33);
  packet.writeUInt8(UNCONNECTED_PING_ID, 0);
  packet.writeBigInt64BE(BigInt(timestamp), 1);
  RAKNET_MAGIC.copy(packet, 9);
  clientGuid.copy(packet, 25, 0, 8);
  return packet;
}

/**
 * Parse a RakNet Unconnected Pong payload into normalized server status info.
 * Format: MCPE;MOTD;Protocol;Version;Players;MaxPlayers;ServerID;WorldName;GameMode;...
 */
export function parseUnconnectedPong(buffer) {
  if (!Buffer.isBuffer(buffer) || buffer.length < 35) {
    return null;
  }
  if (buffer.readUInt8(0) !== UNCONNECTED_PONG_ID) {
    return null;
  }
  if (!buffer.subarray(17, 33).equals(RAKNET_MAGIC)) {
    return null;
  }
  const strLen = buffer.readUInt16BE(33);
  if (strLen === 0 || 35 + strLen > buffer.length) {
    return null;
  }
  const payload = buffer.subarray(35, 35 + strLen).toString('utf8');
  const fields = payload.split(';');
  if (fields.length < 6) {
    return null;
  }
  const edition = fields[0] || 'MCPE';
  if (edition !== 'MCPE' && edition !== 'MCEE') {
    return null;
  }
  const motd = stripMinecraftCodes(fields[1] || '');
  const protocolVersion = Number.parseInt(fields[2] || '', 10);
  const version = String(fields[3] || '').trim().slice(0, 64);
  const players = Number.parseInt(fields[4] || '0', 10);
  const maxPlayers = Number.parseInt(fields[5] || '0', 10);
  const worldName = stripMinecraftCodes(fields[7] || '');
  const gameMode = stripMinecraftCodes(fields[8] || '');

  return {
    edition,
    motd,
    worldName,
    gameMode,
    protocolVersion: Number.isNaN(protocolVersion) ? null : protocolVersion,
    version,
    players: Number.isNaN(players) || players < 0 ? 0 : players,
    maxPlayers: Number.isNaN(maxPlayers) || maxPlayers < 0 ? 0 : maxPlayers
  };
}

/**
 * Send a native UDP RakNet Unconnected Ping to a Minecraft Bedrock server.
 * Zero third-party dependencies. Includes strict timeout and private-IP blocking.
 */
export async function pingBedrockServer(host, port = DEFAULT_BEDROCK_PORT, timeoutMs = DEFAULT_TIMEOUT_MS) {
  const safeHost = String(host || '').trim();
  const safePort = Number.parseInt(String(port), 10);
  const safeTimeout = Math.min(3000, Math.max(500, Number(timeoutMs) || DEFAULT_TIMEOUT_MS));

  if (!safeHost || Number.isNaN(safePort) || safePort < 1 || safePort > 65535) {
    return {
      online: false,
      status: 0,
      motd: '',
      players: 0,
      maxPlayers: 0,
      version: '',
      protocolVersion: null,
      gameMode: '',
      latencyMs: null,
      error: 'invalid_target'
    };
  }

  // Resolve and block private/loopback/link-local addresses before sending UDP packet
  let targetIp = safeHost;
  let ipFamily = net.isIP(safeHost);
  try {
    if (ipFamily === 0) {
      const resolved = await lookup(safeHost, { family: 4 });
      targetIp = resolved.address;
      ipFamily = 4;
    }
  } catch {
    return {
      online: false,
      status: 0,
      motd: '',
      players: 0,
      maxPlayers: 0,
      version: '',
      protocolVersion: null,
      gameMode: '',
      latencyMs: null,
      error: 'dns_failed'
    };
  }

  if ((ipFamily === 4 && isBlockedIpv4(targetIp)) || (ipFamily === 6 && isBlockedIpv6(targetIp))) {
    return {
      online: false,
      status: 0,
      motd: '',
      players: 0,
      maxPlayers: 0,
      version: '',
      protocolVersion: null,
      gameMode: '',
      latencyMs: null,
      error: 'blocked_address'
    };
  }

  const socketType = ipFamily === 6 ? 'udp6' : 'udp4';
  const startedAt = Date.now();
  const packet = buildUnconnectedPingPacket(BigInt(startedAt));

  return new Promise((resolve) => {
    let settled = false;
    let timer = null;
    const socket = dgram.createSocket(socketType);

    const finish = (result) => {
      if (settled) return;
      settled = true;
      if (timer) clearTimeout(timer);
      try {
        socket.close();
      } catch {
        // Ignore already closed socket
      }
      resolve(result);
    };

    const offlineResult = (errorCode) => ({
      online: false,
      status: 0,
      motd: '',
      players: 0,
      maxPlayers: 0,
      version: '',
      protocolVersion: null,
      gameMode: '',
      latencyMs: null,
      error: errorCode
    });

    timer = setTimeout(() => finish(offlineResult('timeout')), safeTimeout);

    socket.once('error', () => {
      finish(offlineResult('socket_error'));
    });

    socket.on('message', (msg) => {
      const parsed = parseUnconnectedPong(msg);
      if (!parsed) return;
      finish({
        online: true,
        status: 1,
        motd: parsed.motd,
        players: parsed.players,
        maxPlayers: parsed.maxPlayers,
        version: parsed.version,
        protocolVersion: parsed.protocolVersion,
        gameMode: parsed.gameMode,
        worldName: parsed.worldName,
        latencyMs: Date.now() - startedAt,
        error: null
      });
    });

    socket.send(packet, safePort, targetIp, (err) => {
      if (err) {
        finish(offlineResult('send_failed'));
      }
    });
  });
}
