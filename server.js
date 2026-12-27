import 'dotenv/config';
import crypto from 'crypto';
import path from 'path';
import { fileURLToPath } from 'url';
import express from 'express';
import session from 'express-session';
import bcrypt from 'bcryptjs';
import ejs from 'ejs';
import multer from 'multer';

import {
  settings,
  categories,
  users,
  servers,
  comments,
  blogPosts,
  reports,
  votes,
  tags,
  pricingPlans,
  payments,
  counters,
  getTagUrl,
  slugifyTag,
  setServerTagsByType,
  unlinkAllForTag,
  countActiveServersForTag,
  getServersForTag,
  syncServerVersionTag,
  getPlayerStatistics,
  getPlanDisplayName,
  calculateHighlightAmount,
  activateServerHighlight,
  revokeServerHighlight,
  expireVipHighlights,
  hydrateServer,
  hydrateComment,
  hydrateBlogPost,
  hydratePayment
} from './src/data/store.js';
import { COUNTRIES, getCountryName } from './src/data/countries.js';
import {
  LANGUAGES,
  LANGUAGE_LABELS,
  DEFAULT_LANGUAGE,
  getAvailableLanguages,
  translate,
  escapeXml,
  safeJson,
  stripTags,
  displayHtml,
  timeAgo,
  formatDate,
  normalizePlatform,
  getDefaultPort,
  platformLabel,
  protocolLabel,
  sprintf,
  numberFormat,
  isValidHttpUrl,
  isValidServerAddress,
  isValidEmail,
  isValidYouTubeId
} from './src/helpers.js';
import { pingBedrockServer } from './src/pinger/bedrockPing.js';
import { getActiveGateway, getGateway, listGateways } from './src/payments/index.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const PORT = parseInt(process.env.PORT || '3000', 10);
const HOST = '0.0.0.0';
const ALLOWED_THEMES = new Set(['default', 'modern']);
const upload = multer({
  limits: {
    fieldSize: 64 * 1024,
    fields: 32
  }
});

// Brute-force login protection (in-memory, resets on restart)
const loginAttempts = new Map();
const MAX_LOGIN_ATTEMPTS = 5;
const LOGIN_LOCKOUT_MS = 15 * 60 * 1000;

// Rate limiter for manual UDP status pings (prevents outbound packet flooding)
const pingCooldowns = new Map();
const PING_COOLDOWN_MS = 10 * 1000;

function getLoginAttemptKey(req, username) {
  return `${req.ip || 'unknown'}:${String(username || '').toLowerCase()}`;
}

function getLoginAttemptState(key) {
  const entry = loginAttempts.get(key);
  if (!entry) return { count: 0, lockedUntil: 0 };
  if (entry.lockedUntil && Date.now() >= entry.lockedUntil) {
    loginAttempts.delete(key);
    return { count: 0, lockedUntil: 0 };
  }
  return entry;
}

function recordFailedLogin(key) {
  const current = getLoginAttemptState(key);
  const count = current.count + 1;
  const lockedUntil = count >= MAX_LOGIN_ATTEMPTS ? Date.now() + LOGIN_LOCKOUT_MS : 0;
  loginAttempts.set(key, { count, lockedUntil });
  return { count, lockedUntil };
}

function clearLoginAttempts(key) {
  loginAttempts.delete(key);
}

function safeParseInt(value, fallback = 0) {
  const n = parseInt(String(value ?? ''), 10);
  return Number.isNaN(n) ? fallback : n;
}

function singleQueryString(val) {
  if (Array.isArray(val)) return String(val[0] ?? '');
  if (val === undefined || val === null) return '';
  return String(val);
}

function getActiveTheme() {
  return ALLOWED_THEMES.has(settings.active_theme) ? settings.active_theme : 'default';
}

app.set('trust proxy', 1);
app.disable('x-powered-by');
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));

// Baseline security headers (omit X-Frame-Options so preview iframe continues to work)
app.use((req, res, next) => {
  res.setHeader('X-Content-Type-Options', 'nosniff');
  res.setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
  res.setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
  next();
});

app.use(express.urlencoded({ extended: true, limit: '100kb' }));
app.use(express.json({ limit: '100kb' }));

// Static assets preserved from original PHP app (CSS, JS, flags, fonts, vote buttons, themes)
app.use(express.static(path.join(__dirname, 'public')));

app.use(
  session({
    secret: process.env.SESSION_SECRET || crypto.randomBytes(32).toString('hex'),
    resave: false,
    saveUninitialized: false,
    cookie: {
      httpOnly: true,
      sameSite: 'lax',
      maxAge: 7 * 24 * 60 * 60 * 1000
    }
  })
);

function setFlash(req, type, message) {
  if (!req.session.flash) req.session.flash = {};
  req.session.flash[type] = message;
}

function getBaseUrl(req) {
  const rawProto = String(req.headers['x-forwarded-proto'] || req.protocol || 'http')
    .split(',')[0]
    .trim()
    .toLowerCase();
  const proto = rawProto === 'https' ? 'https' : 'http';
  const rawHost = String(req.headers['x-forwarded-host'] || req.get('host') || '')
    .split(',')[0]
    .trim();
  const safeHost = /^[a-zA-Z0-9.-]+(:\d{1,5})?$/.test(rawHost)
    ? rawHost
    : `localhost:${PORT}`;
  return `${proto}://${safeHost}`;
}

function isSameOrigin(req) {
  const origin = req.headers.origin;
  if (!origin) return true;
  try {
    const parsedOrigin = new URL(origin);
    const expectedHost = String(req.headers['x-forwarded-host'] || req.get('host') || '')
      .split(',')[0]
      .trim()
      .toLowerCase();
    return Boolean(expectedHost && parsedOrigin.host.toLowerCase() === expectedHost);
  } catch {
    return false;
  }
}

function verifyCsrf(req) {
  if (!isSameOrigin(req)) return false;
  const token = req.body?.csrf_token ?? req.headers['x-csrf-token'];
  const expected = req.session?.csrfToken;
  if (typeof token !== 'string' || typeof expected !== 'string' || !token || !expected) {
    return false;
  }
  const a = Buffer.from(token, 'utf8');
  const b = Buffer.from(expected, 'utf8');
  if (a.length !== b.length) return false;
  return crypto.timingSafeEqual(a, b);
}

// Inject shared template locals
app.use((req, res, next) => {
  const requestedLang = singleQueryString(req.query.language);
  if (requestedLang && Object.prototype.hasOwnProperty.call(LANGUAGES, requestedLang)) {
    req.session.language = requestedLang;
  }
  const configuredDefault = Object.prototype.hasOwnProperty.call(
    LANGUAGES,
    settings.default_language || ''
  )
    ? settings.default_language
    : DEFAULT_LANGUAGE;
  const currentLanguage =
    req.session.language && Object.prototype.hasOwnProperty.call(LANGUAGES, req.session.language)
      ? req.session.language
      : configuredDefault;

  const langFn = (key, fallback = null) => translate(currentLanguage, key, fallback);

  if (!req.session.csrfToken) {
    req.session.csrfToken = crypto.randomBytes(32).toString('hex');
  }

  const currentUser = req.session.userId
    ? users.find((u) => u.id === req.session.userId) || null
    : null;

  const flash = req.session.flash || {};
  req.session.flash = {};

  const old = req.session.old || {};
  req.session.old = {};

  const safeQuery = {};
  Object.entries(req.query || {}).forEach(([k, v]) => {
    safeQuery[k] = singleQueryString(v);
  });

  res.locals.user = currentUser;
  res.locals.settings = { ...settings, active_theme: getActiveTheme() };
  res.locals.csrfToken = req.session.csrfToken;
  res.locals.flash = flash;
  res.locals.old = old;
  res.locals.lang = langFn;
  res.locals.currentLanguage = currentLanguage;
  res.locals.availableLanguages = getAvailableLanguages();
  res.locals.languageLabels = LANGUAGE_LABELS;
  res.locals.allCategories = categories;
  res.locals.countries = COUNTRIES;
  res.locals.getCountryName = getCountryName;
  res.locals.stripTags = stripTags;
  res.locals.displayHtml = displayHtml;
  res.locals.safeJson = safeJson;
  res.locals.timeAgo = (dateInput) => timeAgo(dateInput, currentLanguage);
  res.locals.formatDate = (dateInput) => formatDate(dateInput, currentLanguage);
  res.locals.numberFormat = (num) => numberFormat(num, currentLanguage);
  res.locals.sprintf = sprintf;
  res.locals.isValidHttpUrl = isValidHttpUrl;
  res.locals.normalizePlatform = normalizePlatform;
  res.locals.getDefaultPort = getDefaultPort;
  res.locals.platformLabel = (p) => platformLabel(p, langFn);
  res.locals.protocolLabel = (p) => protocolLabel(p, langFn);
  res.locals.query = safeQuery;
  res.locals.baseUrl = getBaseUrl(req);
  res.locals.req = req;

  next();
});

function hasVotedToday(serverId, req) {
  const today = new Date().toISOString().slice(0, 10);
  const voter = req.session.userId ? `u:${req.session.userId}` : `ip:${req.ip}`;
  return votes.has(`${serverId}:${voter}:${today}`);
}

function recordVote(serverId, req) {
  const today = new Date().toISOString().slice(0, 10);
  const voter = req.session.userId ? `u:${req.session.userId}` : `ip:${req.ip}`;
  votes.add(`${serverId}:${voter}:${today}`);
}

function countActiveFilters(queryObj) {
  let count = 0;
  if (queryObj.q && queryObj.q.trim() !== '') count++;
  if (queryObj.categories && queryObj.categories.trim() !== '') count++;
  if (queryObj.country && queryObj.country.trim() !== '') count++;
  if (queryObj.status === '1' || queryObj.status === '0') count++;
  if (queryObj.highlight === '1') count++;
  if (queryObj.platform === 'java' || queryObj.platform === 'bedrock') count++;
  return count;
}

function getTagTypeLabel(type) {
  if (type === 'version') return 'Версии Minecraft';
  if (type === 'mod') return 'Моды';
  return 'Режимы и мини-игры';
}

function requireAuth(req, res, next) {
  if (!res.locals.user) {
    setFlash(req, 'error', res.locals.lang('logged_in_action'));
    return res.redirect('/login');
  }
  return next();
}

function requireAdmin(req, res, next) {
  const user = res.locals.user;
  if (!user) {
    setFlash(req, 'error', res.locals.lang('logged_in_action'));
    return res.redirect('/login');
  }
  if (user.type < 1) {
    setFlash(req, 'error', res.locals.lang('access_denied'));
    return res.status(403).redirect('/');
  }
  return next();
}

// ---------- Core Migrated Routes ----------

app.get('/', (req, res) => {
  const featuredServers = servers
    .filter((s) => s.active && !s.private && s.highlight)
    .sort((a, b) => b.votes - a.votes)
    .slice(0, 6)
    .map(hydrateServer);

  const seoTagGroups = {
    version: tags.filter((t) => t.type === 'version').map((t) => ({ ...t, url: getTagUrl(t) })),
    mode: tags.filter((t) => t.type === 'mode').map((t) => ({ ...t, url: getTagUrl(t) })),
    mod: tags.filter((t) => t.type === 'mod').map((t) => ({ ...t, url: getTagUrl(t) }))
  };

  res.render('home', { featuredServers, seoTagGroups });
});

function handleServersList(req, res) {
  const perPage = settings.servers_pagination || 15;
  const pageParam = safeParseInt(req.params.page || res.locals.query.page || '1', 1);
  const currentPage = pageParam < 1 ? 1 : pageParam;

  let filtered = servers.filter((s) => s.active && !s.private);

  const qRaw = res.locals.query.q ? res.locals.query.q.trim() : '';
  if (qRaw !== '') {
    const q = qRaw.toLowerCase();
    filtered = filtered.filter(
      (s) =>
        s.name.toLowerCase().includes(q) ||
        s.address.toLowerCase().includes(q) ||
        stripTags(s.description || '').toLowerCase().includes(q) ||
        (s.version || '').toLowerCase().includes(q)
    );
  }

  if (res.locals.query.categories) {
    const catIds = res.locals.query.categories
      .split(',')
      .map((v) => safeParseInt(v, 0))
      .filter((n) => n > 0);
    if (catIds.length > 0) {
      filtered = filtered.filter((s) =>
        (s.category_ids || [s.category_id]).some((cid) => catIds.includes(cid))
      );
    }
  }

  if (res.locals.query.country && Object.prototype.hasOwnProperty.call(COUNTRIES, res.locals.query.country)) {
    filtered = filtered.filter((s) => s.country === res.locals.query.country);
  }

  if (res.locals.query.status === '1' || res.locals.query.status === '0') {
    const st = safeParseInt(res.locals.query.status, -1);
    filtered = filtered.filter((s) => s.status === st);
  }

  if (res.locals.query.highlight === '1') {
    filtered = filtered.filter((s) => s.highlight === 1);
  }

  if (res.locals.query.platform === 'java' || res.locals.query.platform === 'bedrock') {
    const targetPlatform = res.locals.query.platform;
    filtered = filtered.filter((s) => normalizePlatform(s.platform || s.protocol) === targetPlatform);
  }

  const orderBy = res.locals.query.order_by || 'votes';
  filtered = [...filtered].sort((a, b) => {
    if (a.highlight !== b.highlight) return b.highlight - a.highlight;
    if (orderBy === 'newest') return Date.parse(b.created_at) - Date.parse(a.created_at);
    if (orderBy === 'players') return b.players - a.players;
    return b.votes - a.votes;
  });

  const totalItems = filtered.length;
  const totalPages = Math.max(1, Math.ceil(totalItems / perPage));
  const safePage = Math.min(currentPage, totalPages);
  const start = (safePage - 1) * perPage;
  const serverList = filtered.slice(start, start + perPage).map(hydrateServer);

  const qp = new URLSearchParams();
  Object.entries(res.locals.query).forEach(([k, v]) => {
    if (k !== 'page' && k !== 'language' && v !== '') qp.set(k, v);
  });
  const queryString = qp.toString() ? `?${qp.toString()}` : '';

  const activeFilterCount = countActiveFilters(res.locals.query);
  const robotsMeta = activeFilterCount >= 3 ? 'noindex, follow' : '';
  const canonicalUrl = `${res.locals.baseUrl}/servers`;

  res.render('servers/index', {
    serverList,
    currentPage: safePage,
    totalPages,
    queryString,
    robotsMeta,
    canonicalUrl
  });
}

app.get('/servers', handleServersList);
app.get('/servers/:page', handleServersList);

// ---------- SEF SEO Tag Landing Pages (/version/:slug/, /mode/:slug/, /mods/:slug/) ----------
function createTagLandingHandler(expectedType) {
  return (req, res) => {
    const slug = String(req.params.slug || '').trim().toLowerCase();
    const tag = tags.find((t) => t.type === expectedType && t.slug === slug);
    if (!tag) {
      return res.status(404).render('errors/404');
    }

    const perPage = settings.servers_pagination || 15;
    const pageParam = safeParseInt(res.locals.query.page || '1', 1);
    const currentPage = pageParam < 1 ? 1 : pageParam;

    // Base server list sorted strictly by: active VIP (highlight) -> votes -> online players
    let matched = getServersForTag(tag.id);

    const qRaw = res.locals.query.q ? res.locals.query.q.trim() : '';
    if (qRaw !== '') {
      const q = qRaw.toLowerCase();
      matched = matched.filter(
        (s) =>
          s.name.toLowerCase().includes(q) ||
          s.address.toLowerCase().includes(q) ||
          stripTags(s.description || '').toLowerCase().includes(q) ||
          (s.version || '').toLowerCase().includes(q)
      );
    }
    if (res.locals.query.categories) {
      const catIds = res.locals.query.categories
        .split(',')
        .map((v) => safeParseInt(v, 0))
        .filter((n) => n > 0);
      if (catIds.length > 0) {
        matched = matched.filter((s) =>
          (s.category_ids || [s.category_id]).some((cid) => catIds.includes(cid))
        );
      }
    }
    if (res.locals.query.country && Object.prototype.hasOwnProperty.call(COUNTRIES, res.locals.query.country)) {
      matched = matched.filter((s) => s.country === res.locals.query.country);
    }
    if (res.locals.query.status === '1' || res.locals.query.status === '0') {
      const st = safeParseInt(res.locals.query.status, -1);
      matched = matched.filter((s) => s.status === st);
    }
    if (res.locals.query.highlight === '1') {
      matched = matched.filter((s) => s.highlight === 1);
    }
    if (res.locals.query.platform === 'java' || res.locals.query.platform === 'bedrock') {
      const targetPlatform = res.locals.query.platform;
      matched = matched.filter((s) => normalizePlatform(s.platform || s.protocol) === targetPlatform);
    }

    const totalServers = matched.length;
    const totalPages = Math.max(1, Math.ceil(totalServers / perPage));
    const safePage = Math.min(currentPage, totalPages);
    const start = (safePage - 1) * perPage;
    const serverList = matched.slice(start, start + perPage).map(hydrateServer);

    // Count tag filter + any extra GET filters. 3+ combined filters -> noindex, follow.
    // Also inject noindex, follow whenever a tag has 0 active servers.
    const extraFilters = countActiveFilters(res.locals.query);
    const combinedFilterCount = 1 + extraFilters;
    const shouldNoIndex = totalServers === 0 || combinedFilterCount >= 3;
    const robotsMeta = shouldNoIndex ? 'noindex, follow' : 'index, follow';

    const tagBaseUrl = getTagUrl(tag);
    const canonicalUrl = `${res.locals.baseUrl}${tagBaseUrl}`;

    const extraQp = new URLSearchParams();
    Object.entries(res.locals.query).forEach(([k, v]) => {
      if (k !== 'page' && k !== 'language' && v !== '') extraQp.set(k, v);
    });
    const extraQueryString = extraQp.toString() ? `&${extraQp.toString()}` : '';

    const relatedTags = tags
      .filter((t) => t.type === expectedType)
      .map((t) => ({
        ...t,
        url: getTagUrl(t),
        count: countActiveServersForTag(t.id)
      }));

    const structuredData = {
      '@context': 'https://schema.org',
      '@type': 'CollectionPage',
      name: tag.h1,
      description: tag.seo_description || '',
      url: canonicalUrl,
      mainEntity: {
        '@type': 'ItemList',
        numberOfItems: totalServers,
        itemListElement: serverList.slice(0, 10).map((s, idx) => ({
          '@type': 'ListItem',
          position: idx + 1,
          name: s.name,
          url: `${res.locals.baseUrl}/server/${encodeURIComponent(s.address)}:${s.port}`
        }))
      }
    };

    return res.render('tags/show', {
      tag,
      tagBaseUrl,
      typeLabel: getTagTypeLabel(expectedType),
      serverList,
      totalServers,
      currentPage: safePage,
      totalPages,
      extraQueryString,
      relatedTags,
      robotsMeta,
      canonicalUrl,
      structuredData
    });
  };
}

app.get(['/version/:slug', '/version/:slug/'], createTagLandingHandler('version'));
app.get(['/mode/:slug', '/mode/:slug/'], createTagLandingHandler('mode'));
app.get(['/mods/:slug', '/mods/:slug/'], createTagLandingHandler('mod'));

app.get('/server/:addressPort', (req, res) => {
  const raw = String(req.params.addressPort || '');
  const lastColon = raw.lastIndexOf(':');
  if (lastColon === -1) {
    return res.status(404).render('errors/404');
  }
  const address = raw.slice(0, lastColon);
  const port = safeParseInt(raw.slice(lastColon + 1), -1);
  if (port < 1 || port > 65535) {
    return res.status(404).render('errors/404');
  }
  const serverRaw = servers.find(
    (s) => s.address.toLowerCase() === address.toLowerCase() && s.port === port
  );
  if (!serverRaw || !serverRaw.active) {
    return res.status(404).render('errors/404');
  }

  const currentUser = res.locals.user;
  const isOwner = Boolean(currentUser && (currentUser.id === serverRaw.user_id || currentUser.type >= 1));
  if (serverRaw.private && !isOwner) {
    return res.status(404).render('errors/404');
  }

  serverRaw.monthly_hits = (serverRaw.monthly_hits || 0) + 1;
  const server = hydrateServer(serverRaw);
  const allServerComments = comments
    .filter((c) => c.server_id === server.id)
    .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at))
    .map(hydrateComment);
  const allServerBlogPosts = blogPosts
    .filter((b) => b.server_id === server.id)
    .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at))
    .map(hydrateBlogPost);

  const serverPlatform = normalizePlatform(server.platform || server.protocol);
  res.render('servers/show', {
    server,
    serverPlatform,
    defaultPort: getDefaultPort(serverPlatform),
    isBedrock: serverPlatform === 'bedrock',
    comments: allServerComments.slice(0, 10),
    commentsCount: allServerComments.length,
    blogPosts: allServerBlogPosts.slice(0, 5),
    blogPostsCount: allServerBlogPosts.length,
    statistics: getPlayerStatistics(server),
    protocolLabelText: protocolLabel(server.protocol || serverPlatform, res.locals.lang),
    platformLabelText: platformLabel(serverPlatform, res.locals.lang),
    canVote: currentUser ? !hasVotedToday(server.id, req) : false,
    isOwner
  });
});

// Live UDP RakNet ping endpoint for Minecraft Bedrock Edition servers
app.post('/server/:addressPort/ping', upload.none(), async (req, res) => {
  if (!verifyCsrf(req)) {
    return res.status(403).json({ success: false, message: res.locals.lang('invalid_csrf') });
  }
  const raw = String(req.params.addressPort || '');
  const lastColon = raw.lastIndexOf(':');
  if (lastColon === -1) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  const address = raw.slice(0, lastColon);
  const port = safeParseInt(raw.slice(lastColon + 1), -1);
  if (port < 1 || port > 65535) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  const serverRaw = servers.find(
    (s) => s.address.toLowerCase() === address.toLowerCase() && s.port === port && s.active
  );
  if (!serverRaw) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  const currentUser = res.locals.user;
  if (serverRaw.private && (!currentUser || (currentUser.id !== serverRaw.user_id && currentUser.type < 1))) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  if (normalizePlatform(serverRaw.platform || serverRaw.protocol) !== 'bedrock') {
    return res.status(400).json({ success: false, message: res.locals.lang('ping_offline') });
  }

  const cooldownKey = `${req.ip || 'unknown'}:${serverRaw.id}`;
  const lastPing = pingCooldowns.get(cooldownKey) || 0;
  if (Date.now() - lastPing < PING_COOLDOWN_MS) {
    return res.status(429).json({ success: false, message: res.locals.lang('ping_rate_limited') });
  }
  pingCooldowns.set(cooldownKey, Date.now());

  const result = await pingBedrockServer(serverRaw.address, serverRaw.port, 1800);
  serverRaw.last_check = new Date().toISOString();

  if (result.online) {
    serverRaw.status = 1;
    serverRaw.players = result.players;
    serverRaw.max_players = result.maxPlayers || serverRaw.max_players;
    if (result.version) {
      serverRaw.version = result.version;
      // Auto-parse version (e.g. 1.21.50, 1.21.4) and link in server_tags
      syncServerVersionTag(serverRaw);
    }
    return res.json({
      success: true,
      online: true,
      status: 1,
      players: serverRaw.players,
      max_players: serverRaw.max_players,
      version: serverRaw.version,
      motd: result.motd,
      game_mode: result.gameMode,
      latency_ms: result.latencyMs,
      message: sprintf(res.locals.lang('ping_success'), serverRaw.players, serverRaw.max_players)
    });
  }

  return res.json({
    success: true,
    online: false,
    status: 0,
    players: 0,
    max_players: serverRaw.max_players,
    version: serverRaw.version,
    motd: '',
    error: result.error,
    message: res.locals.lang('ping_offline')
  });
});

// Auth routes
app.get('/login', (req, res) => {
  if (req.session.userId) return res.redirect('/');
  res.render('auth/login');
});

app.post('/login', (req, res) => {
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/login');
  }
  const username = String(req.body.username || '').trim().slice(0, 64);
  const password = String(req.body.password || '');
  const attemptKey = getLoginAttemptKey(req, username);
  const state = getLoginAttemptState(attemptKey);

  if (state.lockedUntil && Date.now() < state.lockedUntil) {
    const minutesLeft = Math.max(1, Math.ceil((state.lockedUntil - Date.now()) / 60000));
    req.session.old = { username };
    setFlash(req, 'error', sprintf(res.locals.lang('account_locked_minutes'), minutesLeft));
    return res.redirect('/login');
  }

  const user = users.find((u) => u.username.toLowerCase() === username.toLowerCase());
  const validPassword = Boolean(user && password && bcrypt.compareSync(password, user.password));

  if (!user || !validPassword) {
    const updated = recordFailedLogin(attemptKey);
    req.session.old = { username };
    if (updated.lockedUntil) {
      setFlash(req, 'error', res.locals.lang('invalid_credentials_locked'));
    } else {
      const remaining = Math.max(0, MAX_LOGIN_ATTEMPTS - updated.count);
      setFlash(req, 'error', sprintf(res.locals.lang('invalid_credentials_attempts'), remaining));
    }
    return res.redirect('/login');
  }

  if (!user.active) {
    setFlash(req, 'error', res.locals.lang('account_not_active'));
    return res.redirect('/login');
  }

  clearLoginAttempts(attemptKey);
  user.last_activity = new Date().toISOString();
  const savedLang = req.session.language;

  req.session.regenerate((err) => {
    if (err) {
      setFlash(req, 'error', res.locals.lang('error_occurred'));
      return res.redirect('/login');
    }
    if (savedLang) req.session.language = savedLang;
    req.session.userId = user.id;
    req.session.csrfToken = crypto.randomBytes(32).toString('hex');
    setFlash(req, 'success', res.locals.lang('welcome_back'));
    return res.redirect('/');
  });
});

app.get('/register', (req, res) => {
  if (req.session.userId) return res.redirect('/');
  res.render('auth/register');
});

app.post('/register', (req, res) => {
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/register');
  }
  const username = String(req.body.username || '').trim();
  const email = String(req.body.email || '').trim().toLowerCase();
  const name = String(req.body.name || '').trim();
  const password = String(req.body.password || '');

  req.session.old = { username, email, name };

  if (username.length < 3 || username.length > 32 || !/^[a-zA-Z0-9_.-]+$/.test(username)) {
    setFlash(req, 'error', res.locals.lang('username_length_validation'));
    return res.redirect('/register');
  }
  if (!isValidEmail(email)) {
    setFlash(req, 'error', res.locals.lang('invalid_email'));
    return res.redirect('/register');
  }
  if (name.length < 2 || name.length > 32) {
    setFlash(req, 'error', res.locals.lang('name_length_validation'));
    return res.redirect('/register');
  }
  if (password.length < 6 || password.length > 128) {
    setFlash(req, 'error', res.locals.lang('password_too_short'));
    return res.redirect('/register');
  }
  if (users.some((u) => u.username.toLowerCase() === username.toLowerCase())) {
    setFlash(req, 'error', res.locals.lang('username_exists'));
    return res.redirect('/register');
  }
  if (users.some((u) => u.email.toLowerCase() === email)) {
    setFlash(req, 'error', res.locals.lang('email_used'));
    return res.redirect('/register');
  }

  const newUser = {
    id: ++counters.users,
    username,
    email,
    name,
    password: bcrypt.hashSync(password, 10),
    about: '',
    website: '',
    location: '',
    avatar: '',
    cover: '',
    facebook: '',
    twitter: '',
    type: 0, // least-privilege default user role
    active: 1,
    private: 0,
    created_at: new Date().toISOString(),
    last_activity: new Date().toISOString()
  };
  users.push(newUser);
  const savedLang = req.session.language;

  req.session.regenerate((err) => {
    if (err) {
      setFlash(req, 'error', res.locals.lang('error_occurred'));
      return res.redirect('/register');
    }
    if (savedLang) req.session.language = savedLang;
    req.session.old = {};
    req.session.userId = newUser.id;
    req.session.csrfToken = crypto.randomBytes(32).toString('hex');
    setFlash(req, 'success', res.locals.lang('registration_complete'));
    return res.redirect('/');
  });
});

app.get('/logout', (req, res) => {
  const savedLang = req.session.language;
  req.session.destroy(() => {
    res.clearCookie('connect.sid');
    const redirectUrl = savedLang ? `/?language=${encodeURIComponent(savedLang)}` : '/';
    res.redirect(redirectUrl);
  });
});

// Submit server
app.get('/submit', (req, res) => {
  if (!req.session.userId) {
    setFlash(req, 'error', res.locals.lang('login_required_submit'));
    return res.redirect('/login');
  }
  res.render('servers/submit', {
    modeTags: tags.filter((t) => t.type === 'mode'),
    modTags: tags.filter((t) => t.type === 'mod')
  });
});

app.post('/submit', upload.none(), (req, res) => {
  if (!req.session.userId) {
    setFlash(req, 'error', res.locals.lang('login_required_submit'));
    return res.redirect('/login');
  }
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/submit');
  }

  const platform = normalizePlatform(req.body.platform || req.body.protocol);
  const protocol = platform === 'bedrock' ? 'minecraft_bedrock' : 'minecraft_java';
  const defaultPort = getDefaultPort(platform);
  const address = String(req.body.address || '').trim();
  const rawPort = req.body.port === '' || req.body.port === undefined ? defaultPort : safeParseInt(req.body.port, -1);
  const name = String(req.body.name || '').trim().slice(0, 64);
  const defaultCountry = res.locals.currentLanguage === 'russian' ? 'RU' : 'US';
  const country = Object.prototype.hasOwnProperty.call(COUNTRIES, req.body.country)
    ? req.body.country
    : defaultCountry;
  const description = String(req.body.description || '').slice(0, 2560);
  const website = isValidHttpUrl(req.body.website) ? String(req.body.website).trim() : '';
  const youtubeIdRaw = String(req.body.youtube_id || '').trim();
  const youtubeId = isValidYouTubeId(youtubeIdRaw) ? youtubeIdRaw : '';

  let rawCatIds = req.body['category_ids[]'] ?? req.body.category_ids ?? [];
  if (!Array.isArray(rawCatIds)) rawCatIds = [rawCatIds];
  const categoryIds = rawCatIds
    .map((v) => safeParseInt(v, 0))
    .filter((id) => categories.some((c) => c.id === id));

  if (!address || !name) {
    setFlash(req, 'error', res.locals.lang('marked_fields_empty'));
    return res.redirect('/submit');
  }
  if (!isValidServerAddress(address)) {
    setFlash(req, 'error', res.locals.lang('invalid_server_address'));
    return res.redirect('/submit');
  }
  if (rawPort < 1 || rawPort > 65535) {
    setFlash(req, 'error', res.locals.lang('invalid_port'));
    return res.redirect('/submit');
  }

  const newServer = {
    id: ++counters.servers,
    user_id: req.session.userId,
    category_id: categoryIds[0] || 1,
    category_ids: categoryIds.length > 0 ? categoryIds : [1],
    address,
    port: rawPort,
    private: 0,
    active: 1,
    name,
    description,
    image: '',
    icon: '',
    website,
    country,
    youtube_id: youtubeId,
    highlight: 0,
    votes: 0,
    status: 1,
    players: 0,
    max_players: 100,
    version: platform === 'bedrock' ? '1.21.50' : '1.21.4',
    verified_owner_user_id: null,
    platform,
    protocol,
    last_check: new Date().toISOString(),
    created_at: new Date().toISOString(),
    monthly_hits: 0
  };

  servers.push(newServer);

  // Auto-link parsed Minecraft version tag
  syncServerVersionTag(newServer);

  // Link selected Mode and Mod SEO tags from submit form
  let rawModeIds = req.body['mode_tag_ids[]'] ?? req.body.mode_tag_ids ?? [];
  if (!Array.isArray(rawModeIds)) rawModeIds = [rawModeIds];
  setServerTagsByType(newServer.id, 'mode', rawModeIds);

  let rawModIds = req.body['mod_tag_ids[]'] ?? req.body.mod_tag_ids ?? [];
  if (!Array.isArray(rawModIds)) rawModIds = [rawModIds];
  setServerTagsByType(newServer.id, 'mod', rawModIds);

  setFlash(req, 'success', res.locals.lang('server_added_review'));
  return res.redirect(`/server/${encodeURIComponent(newServer.address)}:${newServer.port}`);
});

// Profile & My Servers
app.get('/my-servers', (req, res) => {
  const user = res.locals.user;
  if (!user) return res.redirect('/login');
  res.redirect(`/profile/${encodeURIComponent(user.username)}`);
});

app.get('/profile/:username', (req, res) => {
  const profileUser = users.find((u) => u.username.toLowerCase() === req.params.username.toLowerCase());
  if (!profileUser) {
    return res.status(404).render('errors/404');
  }
  const currentUser = res.locals.user;
  const canViewPrivate = Boolean(currentUser && (currentUser.id === profileUser.id || currentUser.type >= 1));
  if (profileUser.private && !canViewPrivate) {
    return res.status(404).render('errors/404');
  }
  const userServers = servers
    .filter((s) => s.user_id === profileUser.id && s.active && (!s.private || canViewPrivate))
    .map(hydrateServer);
  res.render('users/profile', { profileUser, userServers });
});

// Interactive AJAX endpoints matching public/assets/js/server-show.js
app.post('/vote', upload.none(), (req, res) => {
  if (!req.session.userId) {
    return res.status(401).json({ success: false, message: res.locals.lang('logged_in_action') });
  }
  if (!verifyCsrf(req)) {
    return res.status(403).json({ success: false, message: res.locals.lang('invalid_csrf') });
  }
  const serverId = safeParseInt(req.body.server_id, 0);
  const server = servers.find((s) => s.id === serverId && s.active && !s.private);
  if (!server) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  if (hasVotedToday(serverId, req)) {
    return res.status(400).json({ success: false, message: res.locals.lang('already_voted') });
  }
  recordVote(serverId, req);
  server.votes += 1;
  return res.json({ success: true, votes: server.votes });
});

app.post('/comment', upload.none(), (req, res) => {
  if (!req.session.userId) {
    return res.status(401).json({ success: false, message: res.locals.lang('login_required_comment') });
  }
  if (!verifyCsrf(req)) {
    return res.status(403).json({ success: false, message: res.locals.lang('invalid_csrf') });
  }
  const serverId = safeParseInt(req.body.server_id, 0);
  const text = String(req.body.comment || '').trim().slice(0, 512);
  if (!servers.some((s) => s.id === serverId && s.active && !s.private)) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  if (!text) {
    return res.status(400).json({ success: false, message: res.locals.lang('please_fill_all_fields') });
  }
  const newComment = {
    id: ++counters.comments,
    server_id: serverId,
    user_id: req.session.userId,
    comment: text,
    created_at: new Date().toISOString()
  };
  comments.push(newComment);
  return res.json({ success: true, comment: hydrateComment(newComment) });
});

app.post('/comment/delete', upload.none(), (req, res) => {
  const user = res.locals.user;
  if (!user) {
    return res.status(401).json({ success: false, message: res.locals.lang('logged_in_action') });
  }
  if (!verifyCsrf(req)) {
    return res.status(403).json({ success: false, message: res.locals.lang('invalid_csrf') });
  }
  const commentId = safeParseInt(req.body.comment_id, 0);
  const idx = comments.findIndex((c) => c.id === commentId);
  if (idx === -1) {
    return res.status(404).json({ success: false, message: res.locals.lang('error_occurred') });
  }
  const comment = comments[idx];
  const server = servers.find((s) => s.id === comment.server_id);
  const allowed = comment.user_id === user.id || (server && server.user_id === user.id) || user.type >= 1;
  if (!allowed) {
    return res.status(403).json({ success: false, message: res.locals.lang('access_denied') });
  }
  comments.splice(idx, 1);
  return res.json({ success: true });
});

app.get('/comment/load-more', async (req, res) => {
  const serverId = safeParseInt(req.query.server_id, 0);
  const offset = Math.max(0, safeParseInt(req.query.offset, 0));
  const limit = Math.min(50, Math.max(1, safeParseInt(req.query.limit, 10)));
  const server = servers.find((s) => s.id === serverId && s.active);
  if (!server) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  const currentUser = res.locals.user;
  if (server.private && (!currentUser || (currentUser.id !== server.user_id && currentUser.type < 1))) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  const all = comments
    .filter((c) => c.server_id === serverId)
    .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at))
    .map(hydrateComment);
  const slice = all.slice(offset, offset + limit);
  const templatePath = path.join(__dirname, 'views', 'partials', 'comment-item.ejs');
  const rendered = await Promise.all(
    slice.map((comment) => ejs.renderFile(templatePath, { ...res.locals, comment, server }))
  );
  return res.json({
    success: true,
    html: rendered.join('\n'),
    has_more: offset + limit < all.length,
    next_offset: offset + slice.length
  });
});

app.post('/blog', upload.none(), (req, res) => {
  const user = res.locals.user;
  if (!user) {
    return res.status(401).json({ success: false, message: res.locals.lang('logged_in_action') });
  }
  if (!verifyCsrf(req)) {
    return res.status(403).json({ success: false, message: res.locals.lang('invalid_csrf') });
  }
  const serverId = safeParseInt(req.body.server_id, 0);
  const server = servers.find((s) => s.id === serverId && s.active);
  if (!server) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  if (server.user_id !== user.id && user.type < 1) {
    return res.status(403).json({ success: false, message: res.locals.lang('access_denied') });
  }
  const title = String(req.body.title || '').trim().slice(0, 255);
  const content = String(req.body.content || '').trim().slice(0, 10000);
  if (title.length < 3) {
    return res.status(400).json({ success: false, message: res.locals.lang('blog_title_required') });
  }
  if (stripTags(content).length < 10) {
    return res.status(400).json({ success: false, message: res.locals.lang('blog_content_required') });
  }
  const nowIso = new Date().toISOString();
  const post = {
    id: ++counters.blogPosts,
    server_id: serverId,
    user_id: user.id,
    title,
    content,
    created_at: nowIso,
    updated_at: nowIso
  };
  blogPosts.push(post);
  return res.json({ success: true, post: hydrateBlogPost(post) });
});

app.post('/blog/delete', upload.none(), (req, res) => {
  const user = res.locals.user;
  if (!user) {
    return res.status(401).json({ success: false, message: res.locals.lang('logged_in_action') });
  }
  if (!verifyCsrf(req)) {
    return res.status(403).json({ success: false, message: res.locals.lang('invalid_csrf') });
  }
  const id = safeParseInt(req.body.blog_post_id, 0);
  const idx = blogPosts.findIndex((b) => b.id === id);
  if (idx === -1) {
    return res.status(404).json({ success: false, message: res.locals.lang('blog_post_not_found') });
  }
  const post = blogPosts[idx];
  if (post.user_id !== user.id && user.type < 1) {
    return res.status(403).json({ success: false, message: res.locals.lang('access_denied') });
  }
  blogPosts.splice(idx, 1);
  return res.json({ success: true });
});

app.get('/blog/load-more', async (req, res) => {
  const serverId = safeParseInt(req.query.server_id, 0);
  const offset = Math.max(0, safeParseInt(req.query.offset, 0));
  const limit = Math.min(20, Math.max(1, safeParseInt(req.query.limit, 5)));
  const server = servers.find((s) => s.id === serverId && s.active);
  if (!server) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  const currentUser = res.locals.user;
  if (server.private && (!currentUser || (currentUser.id !== server.user_id && currentUser.type < 1))) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  const all = blogPosts
    .filter((b) => b.server_id === serverId)
    .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at))
    .map(hydrateBlogPost);
  const slice = all.slice(offset, offset + limit);
  const templatePath = path.join(__dirname, 'views', 'partials', 'blog-post-item.ejs');
  const rendered = await Promise.all(
    slice.map((blogPost) => ejs.renderFile(templatePath, { ...res.locals, blogPost }))
  );
  return res.json({
    success: true,
    html: rendered.join('\n'),
    has_more: offset + limit < all.length,
    next_offset: offset + slice.length
  });
});

app.post('/report', upload.none(), (req, res) => {
  if (!req.session.userId) {
    return res.status(401).json({ success: false, message: res.locals.lang('logged_in_action') });
  }
  if (!verifyCsrf(req)) {
    return res.status(403).json({ success: false, message: res.locals.lang('invalid_csrf') });
  }
  const message = String(req.body.message || '').trim().slice(0, 512);
  if (message.length < 10) {
    return res.status(400).json({ success: false, message: res.locals.lang('message_too_short') });
  }
  const reportedId = safeParseInt(req.body.reported_id, 0);
  if (reportedId <= 0 || !servers.some((s) => s.id === reportedId)) {
    return res.status(404).json({ success: false, message: res.locals.lang('server_not_found') });
  }
  reports.push({
    id: ++counters.reports,
    user_id: req.session.userId,
    type: safeParseInt(req.body.type, 2),
    reported_id: reportedId,
    message,
    created_at: new Date().toISOString()
  });
  return res.json({ success: true });
});

// Static pages
app.get('/contact', (req, res) => res.render('static/contact'));
app.post('/contact', (req, res) => {
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/contact');
  }
  const name = String(req.body.name || '').trim();
  const email = String(req.body.email || '').trim();
  const subject = String(req.body.subject || '').trim();
  const message = String(req.body.message || '').trim();
  if (!name || !email || !subject || !message) {
    setFlash(req, 'error', res.locals.lang('marked_fields_empty'));
    return res.redirect('/contact');
  }
  if (!isValidEmail(email)) {
    setFlash(req, 'error', res.locals.lang('invalid_email'));
    return res.redirect('/contact');
  }
  if (subject.length < 3) {
    setFlash(req, 'error', res.locals.lang('subject_required'));
    return res.redirect('/contact');
  }
  if (message.length < 10) {
    setFlash(req, 'error', res.locals.lang('message_too_short'));
    return res.redirect('/contact');
  }
  setFlash(req, 'success', res.locals.lang('contact_success'));
  return res.redirect('/contact');
});

app.get('/privacy-policy', (req, res) => res.render('static/privacy-policy'));
app.get('/terms-of-service', (req, res) => res.render('static/terms-of-service'));

app.get('/robots.txt', (req, res) => {
  const baseUrl = getBaseUrl(req);
  res.type('text/plain').send(`User-agent: *\nAllow: /\nSitemap: ${baseUrl}/sitemap.xml\n`);
});

app.get('/sitemap.xml', (req, res) => {
  const baseUrl = getBaseUrl(req);
  const urls = ['/', '/servers', '/contact', '/terms-of-service', '/privacy-policy'];
  // Only include indexable SEO tag pages (active server count > 0)
  tags.filter((t) => countActiveServersForTag(t.id) > 0).forEach((t) => {
    urls.push(getTagUrl(t));
  });
  servers.filter((s) => s.active && !s.private).forEach((s) => {
    urls.push(`/server/${encodeURIComponent(s.address)}:${s.port}`);
  });
  const xml = [
    '<?xml version="1.0" encoding="UTF-8"?>',
    '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
    ...urls.map((u) => `  <url><loc>${escapeXml(baseUrl + u)}</loc></url>`),
    '</urlset>'
  ].join('\n');
  res.type('application/xml').send(xml);
});

// ---------- Admin SEO Tags CRUD ----------
const ALLOWED_TAG_TYPES = new Set(['version', 'mode', 'mod']);

app.get('/admin/tags', requireAdmin, (req, res) => {
  const filterType = ALLOWED_TAG_TYPES.has(res.locals.query.type) ? res.locals.query.type : '';
  const tagList = tags
    .filter((t) => (!filterType ? true : t.type === filterType))
    .map((t) => ({
      ...t,
      url: getTagUrl(t),
      active_servers_count: countActiveServersForTag(t.id)
    }));
  res.render('admin/tags/index', {
    tagList,
    filterType,
    totalCount: tags.length
  });
});

app.get('/admin/tags/create', requireAdmin, (req, res) => {
  res.render('admin/tags/form', {
    isEdit: false,
    tag: { type: 'mode', name: '', slug: '', h1: '', seo_title: '', seo_description: '', seo_text: '' }
  });
});

app.post('/admin/tags/create', requireAdmin, (req, res) => {
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/admin/tags/create');
  }
  const type = ALLOWED_TAG_TYPES.has(req.body.type) ? req.body.type : 'mode';
  const name = String(req.body.name || '').trim().slice(0, 120);
  const slug = slugifyTag(req.body.slug || name);
  const h1 = String(req.body.h1 || '').trim().slice(0, 180);
  const seoTitle = String(req.body.seo_title || '').trim().slice(0, 200);
  const seoDescription = String(req.body.seo_description || '').trim().slice(0, 320);
  const seoText = String(req.body.seo_text || '').trim().slice(0, 20000);

  if (!name || !slug || !h1 || !seoTitle) {
    setFlash(req, 'error', res.locals.lang('marked_fields_empty'));
    return res.redirect('/admin/tags/create');
  }
  if (tags.some((t) => t.type === type && t.slug === slug)) {
    setFlash(req, 'error', 'Тег с таким типом и slug уже существует.');
    return res.redirect('/admin/tags/create');
  }

  tags.push({
    id: ++counters.tags,
    type,
    slug,
    name,
    h1,
    seo_title: seoTitle,
    seo_description: seoDescription,
    seo_text: seoText
  });
  setFlash(req, 'success', 'SEO-тег успешно создан!');
  return res.redirect('/admin/tags');
});

app.get('/admin/tags/edit/:id', requireAdmin, (req, res) => {
  const id = safeParseInt(req.params.id, 0);
  const tag = tags.find((t) => t.id === id);
  if (!tag) {
    setFlash(req, 'error', 'Тег не найден.');
    return res.redirect('/admin/tags');
  }
  return res.render('admin/tags/form', { isEdit: true, tag });
});

app.post('/admin/tags/edit/:id', requireAdmin, (req, res) => {
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/admin/tags');
  }
  const id = safeParseInt(req.params.id, 0);
  const tag = tags.find((t) => t.id === id);
  if (!tag) {
    setFlash(req, 'error', 'Тег не найден.');
    return res.redirect('/admin/tags');
  }
  const type = ALLOWED_TAG_TYPES.has(req.body.type) ? req.body.type : tag.type;
  const name = String(req.body.name || '').trim().slice(0, 120);
  const slug = slugifyTag(req.body.slug || name);
  const h1 = String(req.body.h1 || '').trim().slice(0, 180);
  const seoTitle = String(req.body.seo_title || '').trim().slice(0, 200);
  const seoDescription = String(req.body.seo_description || '').trim().slice(0, 320);
  const seoText = String(req.body.seo_text || '').trim().slice(0, 20000);

  if (!name || !slug || !h1 || !seoTitle) {
    setFlash(req, 'error', res.locals.lang('marked_fields_empty'));
    return res.redirect(`/admin/tags/edit/${id}`);
  }
  if (tags.some((t) => t.id !== id && t.type === type && t.slug === slug)) {
    setFlash(req, 'error', 'Другой тег с таким типом и slug уже существует.');
    return res.redirect(`/admin/tags/edit/${id}`);
  }

  tag.type = type;
  tag.slug = slug;
  tag.name = name;
  tag.h1 = h1;
  tag.seo_title = seoTitle;
  tag.seo_description = seoDescription;
  tag.seo_text = seoText;
  setFlash(req, 'success', 'SEO-тег обновлён!');
  return res.redirect('/admin/tags');
});

app.post('/admin/tags/delete/:id', requireAdmin, (req, res) => {
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/admin/tags');
  }
  const id = safeParseInt(req.params.id, 0);
  const idx = tags.findIndex((t) => t.id === id);
  if (idx === -1) {
    setFlash(req, 'error', 'Тег не найден.');
    return res.redirect('/admin/tags');
  }
  tags.splice(idx, 1);
  unlinkAllForTag(id);
  setFlash(req, 'success', 'SEO-тег удалён.');
  return res.redirect('/admin/tags');
});

// ---------- Monetization & Pluggable Payment Gateway Routes ----------

app.get('/premium', requireAuth, (req, res) => {
  const user = res.locals.user;
  const gateway = getActiveGateway(settings.payment_gateway);
  const plans = pricingPlans.map((p) => ({
    ...p,
    label: getPlanDisplayName(p, res.locals.currentLanguage)
  }));
  const userServers = servers.filter((s) => user.type >= 1 || s.user_id === user.id);
  const userPayments = payments
    .filter((p) => user.type >= 1 || p.user_id === user.id)
    .slice()
    .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at))
    .map((p) => hydratePayment(p, res.locals.currentLanguage));

  const pendingId = safeParseInt(res.locals.query.pending, 0);
  const pendingOrder = pendingId > 0
    ? userPayments.find((p) => p.id === pendingId && p.status === 'pending') || null
    : null;

  res.render('payments/premium', {
    plans,
    userServers,
    userPayments,
    pendingOrder,
    activeGatewayName: gateway.getName(),
    isOnlinePaymentEnabled: gateway.isOnlineEnabled()
  });
});

app.post('/premium', requireAuth, async (req, res, next) => {
  try {
    if (!verifyCsrf(req)) {
      setFlash(req, 'error', res.locals.lang('invalid_csrf'));
      return res.redirect('/premium');
    }
    const user = res.locals.user;
    const serverId = safeParseInt(req.body.server_id, 0);
    const server = servers.find((s) => s.id === serverId);
    if (!server || (user.type < 1 && server.user_id !== user.id)) {
      setFlash(req, 'error', res.locals.lang('server_not_found'));
      return res.redirect('/premium');
    }

    const tariffCode = String(req.body.tariff || '').trim();
    const { tariff, days, amount } = calculateHighlightAmount(tariffCode, req.body.days);
    const note = String(req.body.note || '').trim().slice(0, 200);
    const gateway = getActiveGateway(settings.payment_gateway);
    const nowIso = new Date().toISOString();

    const order = {
      id: ++counters.payments,
      server_id: server.id,
      user_id: user.id,
      gateway: gateway.getName(),
      tariff,
      days,
      amount,
      currency: settings.payment_currency || 'USD',
      status: 'pending',
      external_id: null,
      note,
      paid_at: null,
      expires_at: null,
      created_at: nowIso,
      updated_at: nowIso
    };
    payments.push(order);

    const description = `VIP highlight for ${server.name} (${days}d)`;
    const redirectUrl = await gateway.createPayment(order.id, order.amount, order.currency, description);

    setFlash(req, 'info', sprintf(res.locals.lang('payment_order_created'), order.id));
    if (typeof redirectUrl === 'string' && redirectUrl.startsWith('/') && !redirectUrl.startsWith('//')) {
      return res.redirect(redirectUrl);
    }
    return res.redirect('/premium');
  } catch (err) {
    return next(err);
  }
});

// Generic gateway webhook endpoint (verifies signature via active driver; ManualStubGateway always returns null)
app.post('/payments/webhook/:gateway', async (req, res, next) => {
  try {
    const gateway = getGateway(req.params.gateway);
    if (!gateway) {
      return res.status(404).json({ ok: false, error: 'Unknown payment gateway' });
    }
    const verifiedPaymentId = await gateway.handleWebhook(req.body || {}, req.headers || {});
    if (!Number.isInteger(verifiedPaymentId) || verifiedPaymentId <= 0) {
      return res.status(400).json({ ok: false, error: 'Webhook rejected or unsupported by gateway' });
    }

    const payment = payments.find(
      (p) => p.id === verifiedPaymentId && p.gateway === gateway.getName()
    );
    if (!payment) {
      return res.status(404).json({ ok: false, error: 'Payment not found' });
    }
    if (payment.status === 'paid') {
      return res.status(200).json({ ok: true, alreadyPaid: true, paymentId: payment.id });
    }
    if (payment.status !== 'pending') {
      return res.status(409).json({ ok: false, error: 'Payment cannot be activated from current status' });
    }

    activateServerHighlight(payment.server_id, payment.days, payment.id);
    return res.status(200).json({ ok: true, paymentId: payment.id });
  } catch (err) {
    return next(err);
  }
});

// ---------- Admin Payments & Manual VIP Management ----------

app.get('/admin/payments', requireAdmin, (req, res) => {
  const gateway = getActiveGateway(settings.payment_gateway);
  const paymentList = payments
    .slice()
    .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at))
    .map((p) => hydratePayment(p, res.locals.currentLanguage));

  const plans = pricingPlans.map((p) => ({
    ...p,
    label: getPlanDisplayName(p, res.locals.currentLanguage)
  }));

  const stats = {
    activeVipCount: servers.filter((s) => s.highlight).length,
    pendingCount: payments.filter((p) => p.status === 'pending').length,
    paidCount: payments.filter((p) => p.status === 'paid').length,
    totalRevenue: payments
      .filter((p) => p.status === 'paid' || p.status === 'expired')
      .reduce((sum, p) => sum + Number(p.amount || 0), 0)
  };

  res.render('admin/payments/index', {
    paymentList,
    plans,
    allServers: servers,
    stats,
    activeGatewayName: gateway.getName(),
    availableGateways: listGateways()
  });
});

app.post('/admin/payments/grant', requireAdmin, (req, res) => {
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/admin/payments');
  }
  const serverId = safeParseInt(req.body.server_id, 0);
  const server = servers.find((s) => s.id === serverId);
  if (!server) {
    setFlash(req, 'error', res.locals.lang('server_not_found'));
    return res.redirect('/admin/payments');
  }

  const tariffCode = String(req.body.tariff || 'custom').trim();
  const matchedPlan = pricingPlans.find((p) => p.code === tariffCode);
  const requestedDays = safeParseInt(req.body.days, matchedPlan ? matchedPlan.days : 7);
  const days = Math.min(365, Math.max(1, requestedDays));
  const rawAmount = Number.parseFloat(String(req.body.amount ?? '0'));
  const amount = Number.isFinite(rawAmount) && rawAmount >= 0
    ? Number(rawAmount.toFixed(2))
    : matchedPlan ? matchedPlan.amount : 0;
  const note = String(req.body.note || '').trim().slice(0, 200) || 'Ручная активация администратором';
  const gateway = getActiveGateway(settings.payment_gateway);
  const nowIso = new Date().toISOString();

  const payment = {
    id: ++counters.payments,
    server_id: server.id,
    user_id: server.user_id,
    gateway: gateway.getName(),
    tariff: matchedPlan ? matchedPlan.code : 'custom',
    days,
    amount,
    currency: settings.payment_currency || 'USD',
    status: 'pending',
    external_id: null,
    note,
    paid_at: null,
    expires_at: null,
    created_at: nowIso,
    updated_at: nowIso
  };
  payments.push(payment);

  const result = activateServerHighlight(server.id, days, payment.id);
  setFlash(
    req,
    'success',
    sprintf(res.locals.lang('vip_granted_success'), formatDate(result.expiresAt, res.locals.currentLanguage))
  );
  return res.redirect('/admin/payments');
});

app.post('/admin/payments/:id/approve', requireAdmin, (req, res) => {
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/admin/payments');
  }
  const paymentId = safeParseInt(req.params.id, 0);
  const payment = payments.find((p) => p.id === paymentId);
  if (!payment || payment.status !== 'pending') {
    setFlash(req, 'error', res.locals.lang('no_payments_found'));
    return res.redirect('/admin/payments');
  }
  activateServerHighlight(payment.server_id, payment.days, payment.id);
  setFlash(req, 'success', sprintf(res.locals.lang('vip_approved_success'), payment.id));
  return res.redirect('/admin/payments');
});

app.post('/admin/payments/:id/revoke', requireAdmin, (req, res) => {
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/admin/payments');
  }
  const paymentId = safeParseInt(req.params.id, 0);
  const payment = payments.find((p) => p.id === paymentId);
  if (!payment) {
    setFlash(req, 'error', res.locals.lang('no_payments_found'));
    return res.redirect('/admin/payments');
  }
  revokeServerHighlight(payment.server_id, payment.id);
  setFlash(req, 'success', res.locals.lang('vip_revoked_success'));
  return res.redirect('/admin/payments');
});

app.post('/admin/payments/expire', requireAdmin, (req, res) => {
  if (!verifyCsrf(req)) {
    setFlash(req, 'error', res.locals.lang('invalid_csrf'));
    return res.redirect('/admin/payments');
  }
  const result = expireVipHighlights();
  setFlash(
    req,
    'success',
    sprintf(res.locals.lang('vip_sweep_done'), result.expiredPaymentsCount, result.revokedServersCount)
  );
  return res.redirect('/admin/payments');
});

// ---------- Stubbed Routes (Not Yet Migrated) ----------
const notMigrated = (req, res) => {
  res.status(501).json({ error: 'Not yet migrated' });
};

// Removed non-Minecraft game management routes return 404
app.all('/admin/games', (req, res) => res.status(404).render('errors/404'));
app.all(/^\/admin\/games\/.*/, (req, res) => res.status(404).render('errors/404'));

app.all('/admin', notMigrated);
app.all(/^\/admin\/.*/, notMigrated);
app.all(/^\/server-claim\/.*/, notMigrated);
app.all(/^\/edit-server\/.*/, notMigrated);
app.all(/^\/server-action\/.*/, notMigrated);
app.all(/^\/settings\/.*/, notMigrated);
app.all('/banner-generator', notMigrated);
app.all(/^\/blog\/edit\/.*/, notMigrated);
app.all(/^\/activate\/.*/, notMigrated);
app.all(/^\/reset-password\/.*/, notMigrated);
app.all('/lost-password', notMigrated);

// 404 fallback
app.use((req, res) => {
  res.status(404).render('errors/404');
});

// Global error handler (never leaks stack traces)
app.use((err, req, res, next) => {
  console.error('[Minecraft Server List] Unhandled error:', err.message);
  if (res.headersSent) return next(err);
  if (req.xhr || req.headers.accept?.includes('application/json')) {
    return res.status(500).json({ success: false, message: 'Internal server error' });
  }
  return res.status(500).render('errors/404');
});

// Run VIP/highlight expiration sweep on startup and every 5 minutes (replaces PHP cron.php)
expireVipHighlights();
const VIP_EXPIRATION_INTERVAL_MS = 5 * 60 * 1000;
const vipSweepTimer = setInterval(() => {
  const { expiredPaymentsCount, revokedServersCount } = expireVipHighlights();
  if (expiredPaymentsCount > 0 || revokedServersCount > 0) {
    console.log(
      `[Minecraft Server List] VIP sweep: expired=${expiredPaymentsCount}, revoked=${revokedServersCount}`
    );
  }
}, VIP_EXPIRATION_INTERVAL_MS);
vipSweepTimer.unref();

app.listen(PORT, HOST, () => {
  console.log(`[Minecraft Server List] Server running at http://${HOST}:${PORT}`);
});
