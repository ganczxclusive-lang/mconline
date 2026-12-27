import bcrypt from 'bcryptjs';

// In-memory store dedicated exclusively to Minecraft servers (data resets on container restart)
const now = Date.now();
const hoursAgo = (h) => new Date(now - h * 3600 * 1000).toISOString();
const daysAgo = (d) => new Date(now - d * 86400 * 1000).toISOString();
const daysFromNow = (d) => new Date(now + d * 86400 * 1000).toISOString();

export const settings = {
  id: 1,
  title: process.env.APP_NAME || 'Мониторинг серверов Minecraft',
  url: '/',
  premium: 1,
  meta_description: 'Мониторинг лучших серверов Minecraft Java Edition по онлайну, голосам и режимам игры',
  servers_pagination: 15,
  display_offline_servers: 1,
  new_servers_public_default: 1,
  new_servers_visibility: 1,
  payment_gateway: process.env.PAYMENT_GATEWAY || 'manual_stub',
  payment_currency: 'USD',
  per_day_cost: 2.0,
  minimum_days: 1,
  maximum_days: 30,
  minecraft_java_enabled: 1,
  minecraft_bedrock_enabled: 1,
  default_language: process.env.DEFAULT_LANGUAGE || 'russian',
  active_theme: 'default'
};

// Minecraft-only server categories
export const categories = [
  { id: 1, parent_id: 0, name: 'Survival', url: 'survival', description: 'Minecraft Survival servers' },
  { id: 2, parent_id: 0, name: 'Creative', url: 'creative', description: 'Minecraft Creative servers' },
  { id: 3, parent_id: 0, name: 'PvP', url: 'pvp', description: 'Minecraft PvP servers' },
  { id: 4, parent_id: 0, name: 'Roleplay', url: 'roleplay', description: 'Minecraft Roleplay servers' },
  { id: 5, parent_id: 0, name: 'Modded', url: 'modded', description: 'Minecraft Modded servers' }
];

const initialAdminPassword =
  process.env.ADMIN_PASSWORD && process.env.ADMIN_PASSWORD.trim() !== ''
    ? process.env.ADMIN_PASSWORD
    : 'admin';

export const users = [
  {
    id: 1,
    username: 'admin',
    password: bcrypt.hashSync(initialAdminPassword, 10),
    email: 'admin@example.com',
    name: 'Administrator',
    about: 'Platform administrator managing featured Minecraft servers.',
    website: '',
    location: 'Global',
    avatar: '',
    cover: '',
    facebook: '',
    twitter: '',
    type: 1,
    active: 1,
    private: 0,
    created_at: daysAgo(120),
    last_activity: hoursAgo(1)
  },
  {
    id: 2,
    username: 'builder_alex',
    password: bcrypt.hashSync('password', 10),
    email: 'alex@example.com',
    name: 'Alex',
    about: 'Hosting Minecraft survival & creative communities since 2021.',
    website: '',
    location: 'United States',
    avatar: '',
    cover: '',
    facebook: '',
    twitter: '',
    type: 0,
    active: 1,
    private: 0,
    created_at: daysAgo(65),
    last_activity: hoursAgo(4)
  }
];

export const servers = [
  {
    id: 1,
    user_id: 1,
    category_id: 1,
    category_ids: [1, 3],
    address: 'play.pixelrealm.example',
    port: 25565,
    private: 0,
    active: 1,
    name: 'PixelRealm Survival SMP',
    description: '<p>A friendly <strong>semi-vanilla Minecraft Java</strong> survival server featuring land claims, player-run shops, seasonal events, and zero pay-to-win perks.</p><p>Join us for weekly build competitions and community boss raids!</p>',
    image: '',
    icon: '',
    website: 'https://example.com',
    country: 'US',
    youtube_id: '',
    highlight: 1,
    highlight_expires_at: daysFromNow(18),
    votes: 428,
    status: 1,
    players: 142,
    max_players: 250,
    version: '1.21.4',
    verified_owner_user_id: 1,
    platform: 'java',
    protocol: 'minecraft_java',
    last_check: hoursAgo(0.1),
    created_at: daysAgo(90),
    monthly_hits: 3120
  },
  {
    id: 2,
    user_id: 1,
    category_id: 2,
    category_ids: [2, 4],
    address: 'build.archcraft.example',
    port: 25565,
    private: 0,
    active: 1,
    name: 'ArchCraft Creative Plots',
    description: '<p>Large creative plots, WorldEdit access for verified builders, medieval & sci-fi build districts, and monthly showcase awards.</p>',
    image: '',
    icon: '',
    website: 'https://example.com',
    country: 'PL',
    youtube_id: '',
    highlight: 1,
    highlight_expires_at: daysFromNow(9),
    votes: 264,
    status: 1,
    players: 68,
    max_players: 150,
    version: '1.21.4',
    verified_owner_user_id: 1,
    platform: 'java',
    protocol: 'minecraft_java',
    last_check: hoursAgo(0.2),
    created_at: daysAgo(55),
    monthly_hits: 1845
  },
  {
    id: 3,
    user_id: 2,
    category_id: 3,
    category_ids: [3, 1],
    address: 'pvp.netherclash.example',
    port: 25565,
    private: 0,
    active: 1,
    name: 'NetherClash Factions & Raids',
    description: '<p>Competitive Minecraft factions with custom enchants, balanced raiding mechanics, weekly king-of-the-hill events, and active staff.</p>',
    image: '',
    icon: '',
    website: '',
    country: 'DE',
    youtube_id: '',
    highlight: 0,
    highlight_expires_at: null,
    votes: 189,
    status: 1,
    players: 114,
    max_players: 200,
    version: '1.21.4',
    verified_owner_user_id: null,
    platform: 'java',
    protocol: 'minecraft_java',
    last_check: hoursAgo(0.3),
    created_at: daysAgo(40),
    monthly_hits: 1390
  },
  {
    id: 4,
    user_id: 2,
    category_id: 5,
    category_ids: [5, 1],
    address: 'tech.redstonelab.example',
    port: 25565,
    private: 0,
    active: 1,
    name: 'RedstoneLab Modded Tech',
    description: '<p>Curated technical modpack server with Create, Applied Energistics, and community automation showcases. Scheduled maintenance restart.</p>',
    image: '',
    icon: '',
    website: '',
    country: 'CA',
    youtube_id: '',
    highlight: 0,
    highlight_expires_at: null,
    votes: 92,
    status: 0,
    players: 0,
    max_players: 60,
    version: '1.20.1',
    verified_owner_user_id: null,
    platform: 'java',
    protocol: 'minecraft_java',
    last_check: hoursAgo(1.2),
    created_at: daysAgo(19),
    monthly_hits: 510
  },
  {
    id: 5,
    user_id: 1,
    category_id: 1,
    category_ids: [1, 3],
    address: 'pe.emeraldworld.example',
    port: 19132,
    private: 0,
    active: 1,
    name: 'EmeraldWorld Bedrock SMP',
    description: '<p>Ламповый сервер <strong>Minecraft Bedrock Edition</strong> (MCPE / Windows / консоли): выживание, кланы, экономика и регулярные ивенты без лагов.</p>',
    image: '',
    icon: '',
    website: 'https://example.com',
    country: 'RU',
    youtube_id: '',
    highlight: 1,
    highlight_expires_at: daysFromNow(24),
    votes: 318,
    status: 1,
    players: 96,
    max_players: 200,
    version: '1.21.50',
    verified_owner_user_id: 1,
    platform: 'bedrock',
    protocol: 'minecraft_bedrock',
    last_check: hoursAgo(0.15),
    created_at: daysAgo(48),
    monthly_hits: 2410
  },
  {
    id: 6,
    user_id: 2,
    category_id: 3,
    category_ids: [3, 4],
    address: 'sky.pocketarena.example',
    port: 19132,
    private: 0,
    active: 1,
    name: 'PocketArena BedWars & Duels',
    description: '<p>Динамичный PvP-сервер для <strong>Bedrock Edition</strong>: дуэли, BedWars, кастомные арены и сезонный рейтинг игроков.</p>',
    image: '',
    icon: '',
    website: '',
    country: 'RU',
    youtube_id: '',
    highlight: 0,
    highlight_expires_at: null,
    votes: 147,
    status: 1,
    players: 53,
    max_players: 120,
    version: '1.21.50',
    verified_owner_user_id: null,
    platform: 'bedrock',
    protocol: 'minecraft_bedrock',
    last_check: hoursAgo(0.4),
    created_at: daysAgo(25),
    monthly_hits: 980
  }
];

export const comments = [
  {
    id: 1,
    server_id: 1,
    user_id: 2,
    comment: 'Super friendly community and smooth TPS even during weekend events!',
    created_at: daysAgo(3)
  },
  {
    id: 2,
    server_id: 1,
    user_id: 1,
    comment: 'Thanks for playing! Next build contest starts this Friday.',
    created_at: daysAgo(2)
  },
  {
    id: 3,
    server_id: 2,
    user_id: 2,
    comment: 'Awesome builder community and clean WorldEdit plot permissions.',
    created_at: daysAgo(1)
  }
];

export const blogPosts = [
  {
    id: 1,
    server_id: 1,
    user_id: 1,
    title: 'Spring Spawn Refresh & Player Market Update',
    content: '<p>We have refreshed the main spawn plaza with new merchant stalls, faster teleport portals, and a dedicated fishing pier.</p><p>Stop by <code>/warp market</code> to claim a stall for your shop!</p>',
    created_at: daysAgo(5),
    updated_at: daysAgo(5)
  }
];

export const reports = [];
export const votes = new Set(); // key: `${serverId}:${userIdOrIp}:${yyyy-mm-dd}`

// SEO landing-page tags mirroring SQL schema:
// tags(id, type ENUM('version','mode','mod'), slug, name, h1, seo_title, seo_description, seo_text)
export const tags = [
  {
    id: 1,
    type: 'version',
    slug: '1-21-4',
    name: '1.21.4',
    h1: 'Серверы Minecraft 1.21.4',
    seo_title: 'Мониторинг серверов Майнкрафт 1.21.4 — IP адреса, онлайн и рейтинг',
    seo_description: 'Лучшие серверы Minecraft Java Edition 1.21.4 с актуальным онлайном, голосами и отзывами. Скопируйте IP и начните играть прямо сейчас!',
    seo_text: '<p>Версия <strong>Minecraft 1.21.4</strong> приносит актуальные улучшения игрового процесса и высокую стабильность серверов. В нашем рейтинге представлены лучшие проекты на 1.21.4 — от классического выживания (SMP) до креатива и PvP.</p>'
  },
  {
    id: 2,
    type: 'version',
    slug: '1-21-50',
    name: '1.21.50',
    h1: 'Серверы Minecraft Bedrock 1.21.50',
    seo_title: 'Серверы Майнкрафт Бедрок 1.21.50 — мониторинг MCPE и рейтинг',
    seo_description: 'Актуальный список серверов Minecraft Bedrock Edition 1.21.50 (телефоны, Windows, консоли). Выбирайте по онлайну и голосам!',
    seo_text: '<p>Серверы <strong>Minecraft Bedrock 1.21.50</strong> поддерживают кроссплатформенную игру с Android, iOS, Windows 10/11 и консолей. Подключайтесь по стандартному порту 19132.</p>'
  },
  {
    id: 3,
    type: 'version',
    slug: '1-20-1',
    name: '1.20.1',
    h1: 'Серверы Minecraft 1.20.1',
    seo_title: 'Мониторинг серверов Майнкрафт 1.20.1 — моды, выживание и PvP',
    seo_description: 'Каталог проверенных серверов Minecraft 1.20.1: технические сборки, ванильное выживание и ролевые проекты.',
    seo_text: '<p><strong>Minecraft 1.20.1</strong> остаётся одной из самых популярных версий для модовых сборок благодаря широкой совместимости с Forge и Fabric модами.</p>'
  },
  {
    id: 4,
    type: 'version',
    slug: '1-16-5',
    name: '1.16.5',
    h1: 'Серверы Minecraft 1.16.5',
    seo_title: 'Серверы Майнкрафт 1.16.5 — классика выживания, анархии и грифа',
    seo_description: 'Список серверов Minecraft 1.16.5 с рейтингом по голосам и онлайну. Найдите проект по душе!',
    seo_text: '<p>На версии <strong>1.16.5</strong> работают десятки легендарных серверов с анархией, гриферским выживанием и проверенными плагинами.</p>'
  },
  {
    id: 5,
    type: 'mode',
    slug: 'survival',
    name: 'Выживание (SMP)',
    h1: 'Серверы Майнкрафт с выживанием (SMP)',
    seo_title: 'Серверы Minecraft Выживание (SMP) — топ проектов по онлайну и голосам',
    seo_description: 'Лучшие серверы Minecraft с режимом выживания: приваты, экономика, кланы и дружное комьюнити.',
    seo_text: '<p>Классическое и полуванильное <strong>выживание (SMP)</strong> — самый популярный режим в Minecraft. Добывайте ресурсы, стройте базы, торгуйте с игроками и участвуйте в сезонных ивентах.</p>'
  },
  {
    id: 6,
    type: 'mode',
    slug: 'creative',
    name: 'Креатив',
    h1: 'Серверы Майнкрафт с креативом и плотами',
    seo_title: 'Серверы Minecraft Креатив — рейтинг строительных проектов',
    seo_description: 'Лучшие креатив-серверы Minecraft с большими плотами, WorldEdit и конкурсами построек.',
    seo_text: '<p>На <strong>креатив-серверах</strong> игроки получают бесконечные ресурсы, доступ к плотам и инструментам WorldEdit для создания масштабных построек.</p>'
  },
  {
    id: 7,
    type: 'mode',
    slug: 'pvp',
    name: 'PvP и Арены',
    h1: 'Серверы Майнкрафт с PvP и дуэлями',
    seo_title: 'PvP серверы Minecraft — дуэли, кланы, рейды и турниры',
    seo_description: 'Топ PvP-серверов Minecraft Java и Bedrock: дуэли, фракции, арены и сезонные рейтинги.',
    seo_text: '<p>Любите сражения? В этой подборке собраны <strong>PvP-серверы</strong> с честным балансом, кастомными чарами, дуэлями и клановыми войнами.</p>'
  },
  {
    id: 8,
    type: 'mode',
    slug: 'bedwars',
    name: 'BedWars',
    h1: 'Серверы Майнкрафт с BedWars',
    seo_title: 'Серверы Minecraft BedWars — мониторинг мини-игр и арен',
    seo_description: 'Лучшие серверы с мини-игрой BedWars для Minecraft Java и Bedrock. Защищайте кровать и побеждайте!',
    seo_text: '<p><strong>BedWars</strong> — культовая командная мини-игра, где нужно защищать свою кровать и уничтожать базы соперников.</p>'
  },
  {
    id: 9,
    type: 'mode',
    slug: 'anarchy',
    name: 'Анархия',
    h1: 'Серверы Майнкрафт с анархией',
    seo_title: 'Серверы Minecraft Анархия — топ серверов без лишних правил',
    seo_description: 'Рейтинг серверов с режимом анархии и гриферского выживания.',
    seo_text: '<p>На серверах <strong>анархии</strong> действуют минимальные ограничения — выживайте любым способом, объединяйтесь в кланы и сражайтесь за ресурсы.</p>'
  },
  {
    id: 10,
    type: 'mod',
    slug: 'create',
    name: 'Create',
    h1: 'Серверы Майнкрафт с модом Create',
    seo_title: 'Серверы Minecraft с модом Create — инженерия и автоматизация',
    seo_description: 'Топ серверов Minecraft с модом Create: шестерёнки, поезда, фабрики и механизмы.',
    seo_text: '<p>Мод <strong>Create</strong> превращает Minecraft в настоящий инженерный конструктор с кинетической энергией, конвейерами, поездами и автоматическими заводами.</p>'
  },
  {
    id: 11,
    type: 'mod',
    slug: 'applied-energistics',
    name: 'Applied Energistics 2',
    h1: 'Серверы Майнкрафт с Applied Energistics 2',
    seo_title: 'Модовые серверы Minecraft с AE2 — техно-сборки и онлайн',
    seo_description: 'Лучшие технические серверы с модом Applied Energistics 2 для хранения ресурсов и автокрафта.',
    seo_text: '<p><strong>Applied Energistics 2 (AE2)</strong> — незаменимый технический мод для создания МЭ-сетей, хранения миллионов предметов и сложного автокрафта.</p>'
  },
  {
    id: 12,
    type: 'mod',
    slug: 'industrial-craft',
    name: 'IndustrialCraft 2',
    h1: 'Серверы Майнкрафт с IndustrialCraft 2',
    seo_title: 'Серверы Minecraft с модом IndustrialCraft 2 (IC2)',
    seo_description: 'Классические индустриальные серверы Minecraft с модом IC2.',
    seo_text: '<p><strong>IndustrialCraft 2</strong> — легендарный индустриальный мод с реакторами, дробителями, электричеством и квантовой бронёй.</p>'
  }
];

// Pivot table server_tags with composite uniqueness on (tag_id, server_id)
export const serverTags = new Set([
  '1:1', '5:1',
  '1:2', '6:2',
  '1:3', '7:3',
  '3:4', '10:4', '11:4',
  '2:5', '5:5',
  '2:6', '7:6', '8:6'
]);

// Pricing plans (tariffs) for VIP / top server highlights
export const pricingPlans = [
  {
    code: 'highlight_7d',
    name_ru: 'Старт (7 дней)',
    name_en: 'Starter (7 days)',
    name_pl: 'Start (7 dni)',
    days: 7,
    amount: 14.0,
    discount_percent: 0
  },
  {
    code: 'highlight_14d',
    name_ru: 'Популярный (14 дней)',
    name_en: 'Popular (14 days)',
    name_pl: 'Popularny (14 dni)',
    days: 14,
    amount: 25.0,
    discount_percent: 11
  },
  {
    code: 'highlight_30d',
    name_ru: 'Максимум (30 дней)',
    name_en: 'Maximum (30 days)',
    name_pl: 'Maksimum (30 dni)',
    days: 30,
    amount: 48.0,
    discount_percent: 20
  }
];

// Gateway-agnostic payments history matching database/payments_schema.sql
// status: 'pending' | 'paid' | 'expired'
export const payments = [
  {
    id: 1,
    server_id: 1,
    user_id: 1,
    gateway: 'manual_stub',
    tariff: 'highlight_30d',
    days: 30,
    amount: 48.0,
    currency: 'USD',
    status: 'paid',
    external_id: null,
    note: 'Активация выделения администратором',
    paid_at: daysAgo(12),
    expires_at: daysFromNow(18),
    created_at: daysAgo(12),
    updated_at: daysAgo(12)
  },
  {
    id: 2,
    server_id: 2,
    user_id: 1,
    gateway: 'manual_stub',
    tariff: 'highlight_14d',
    days: 14,
    amount: 25.0,
    currency: 'USD',
    status: 'paid',
    external_id: null,
    note: 'Продление VIP-статуса вручную',
    paid_at: daysAgo(5),
    expires_at: daysFromNow(9),
    created_at: daysAgo(5),
    updated_at: daysAgo(5)
  },
  {
    id: 3,
    server_id: 5,
    user_id: 1,
    gateway: 'manual_stub',
    tariff: 'highlight_30d',
    days: 30,
    amount: 48.0,
    currency: 'USD',
    status: 'paid',
    external_id: null,
    note: 'Выделение Bedrock-сервера',
    paid_at: daysAgo(6),
    expires_at: daysFromNow(24),
    created_at: daysAgo(6),
    updated_at: daysAgo(6)
  },
  {
    id: 4,
    server_id: 3,
    user_id: 2,
    gateway: 'manual_stub',
    tariff: 'highlight_7d',
    days: 7,
    amount: 14.0,
    currency: 'USD',
    status: 'expired',
    external_id: null,
    note: 'Прошлый заказ (истёк)',
    paid_at: daysAgo(16),
    expires_at: daysAgo(9),
    created_at: daysAgo(16),
    updated_at: daysAgo(9)
  },
  {
    id: 5,
    server_id: 6,
    user_id: 2,
    gateway: 'manual_stub',
    tariff: 'highlight_7d',
    days: 7,
    amount: 14.0,
    currency: 'USD',
    status: 'pending',
    external_id: null,
    note: 'Ожидает подтверждения администратором',
    paid_at: null,
    expires_at: null,
    created_at: hoursAgo(3),
    updated_at: hoursAgo(3)
  }
];

export const counters = {
  users: users.length,
  servers: servers.length,
  comments: comments.length,
  blogPosts: blogPosts.length,
  reports: 0,
  tags: tags.length,
  payments: payments.length
};

export function tagUrlPrefix(type) {
  if (type === 'version') return '/version';
  if (type === 'mode') return '/mode';
  if (type === 'mod') return '/mods';
  return '/mode';
}

export function getTagUrl(tag) {
  return `${tagUrlPrefix(tag.type)}/${encodeURIComponent(tag.slug)}/`;
}

export function slugifyTag(raw) {
  return String(raw || '')
    .trim()
    .toLowerCase()
    .replace(/\./g, '-')
    .replace(/[^a-z0-9а-яё-]+/gi, '-')
    .replace(/-+/g, '-')
    .replace(/^-|-$/g, '')
    .slice(0, 100);
}

/**
 * Extract a clean Minecraft version string (e.g., "1.21.4", "1.20.1", "1.21.50")
 * from raw server query responses such as "Paper 1.21.4" or "Spigot 1.16.5".
 */
export function extractMinecraftVersion(rawVersion) {
  const match = String(rawVersion || '').match(/\b(1\.\d{1,2}(?:\.\d{1,3})?)\b/);
  return match ? match[1] : null;
}

export function linkServerTag(tagId, serverId) {
  if (!tagId || !serverId) return;
  serverTags.add(`${tagId}:${serverId}`);
}

export function unlinkServerTag(tagId, serverId) {
  serverTags.delete(`${tagId}:${serverId}`);
}

export function unlinkAllForTag(tagId) {
  const prefix = `${tagId}:`;
  for (const key of [...serverTags]) {
    if (key.startsWith(prefix)) serverTags.delete(key);
  }
}

export function setServerTagsByType(serverId, type, tagIds) {
  const allowedIds = new Set(
    tagIds
      .map((id) => Number.parseInt(String(id), 10))
      .filter((id) => tags.some((t) => t.id === id && t.type === type))
  );
  for (const tag of tags) {
    if (tag.type !== type) continue;
    const key = `${tag.id}:${serverId}`;
    if (allowedIds.has(tag.id)) serverTags.add(key);
    else serverTags.delete(key);
  }
}

export function getTagsForServer(serverId, type = null) {
  return tags.filter((t) => {
    if (type && t.type !== type) return false;
    return serverTags.has(`${t.id}:${serverId}`);
  });
}

export function countActiveServersForTag(tagId) {
  return servers.filter(
    (s) => s.active && !s.private && serverTags.has(`${tagId}:${s.id}`)
  ).length;
}

export function getServersForTag(tagId) {
  return servers
    .filter((s) => s.active && !s.private && serverTags.has(`${tagId}:${s.id}`))
    .sort((a, b) => {
      // Strictly: active VIP (highlight) -> votes -> online players
      if (a.highlight !== b.highlight) return b.highlight - a.highlight;
      if (a.votes !== b.votes) return b.votes - a.votes;
      const playersA = a.status ? a.players : 0;
      const playersB = b.status ? b.players : 0;
      return playersB - playersA;
    });
}

/**
 * Automatically extract the Minecraft version from a server's version field,
 * create the matching version tag if it does not yet exist, and link it in serverTags.
 */
export function syncServerVersionTag(server) {
  if (!server || !server.id) return null;
  const parsed = extractMinecraftVersion(server.version);
  if (!parsed) return null;
  const slug = slugifyTag(parsed);
  if (!slug) return null;

  let versionTag = tags.find((t) => t.type === 'version' && t.slug === slug);
  if (!versionTag) {
    const isBedrock = server.platform === 'bedrock' || server.protocol === 'minecraft_bedrock';
    versionTag = {
      id: ++counters.tags,
      type: 'version',
      slug,
      name: parsed,
      h1: `Серверы Minecraft ${isBedrock ? 'Bedrock ' : ''}${parsed}`,
      seo_title: `Мониторинг серверов Майнкрафт ${parsed} — IP адреса, онлайн и рейтинг`,
      seo_description: `Лучшие серверы Minecraft ${parsed} с актуальным онлайном, голосами и отзывами игроков.`,
      seo_text: `<p>Актуальный список серверов <strong>Minecraft ${parsed}</strong>, отсортированный по рейтингу, голосам и онлайну.</p>`
    };
    tags.push(versionTag);
  }

  // Replace previous auto-linked version tags with the newly detected version
  setServerTagsByType(server.id, 'version', [versionTag.id]);
  return versionTag;
}

export function getPlayerStatistics(server) {
  const result = [];
  for (let i = 6; i >= 0; i--) {
    const d = new Date(Date.now() - i * 86400 * 1000);
    const factor = 0.65 + ((i * 17 + server.id * 13) % 35) / 100;
    const base = server.status ? server.players : 0;
    const avg = Math.round(base * factor);
    const peak = Math.min(server.max_players || 100, Math.round(base * (factor + 0.25)));
    result.push({
      date: d.toISOString().slice(0, 10),
      avg_players: avg,
      max_players: peak
    });
  }
  return result;
}

export function hydrateServer(server) {
  const owner = users.find((u) => u.id === server.user_id);
  const cats = (server.category_ids || [server.category_id])
    .map((cid) => categories.find((c) => c.id === cid))
    .filter(Boolean)
    .map((c) => ({ category_id: c.id, category_name: c.name, url: c.url }));

  return {
    ...server,
    owner_username: owner ? owner.username : 'unknown',
    categories: cats,
    tags: getTagsForServer(server.id).map((t) => ({ ...t, url: getTagUrl(t) }))
  };
}

export function hydrateComment(comment) {
  const author = users.find((u) => u.id === comment.user_id);
  return {
    ...comment,
    username: author ? author.username : 'unknown',
    name: author ? author.name : 'Unknown'
  };
}

export function hydrateBlogPost(post) {
  const author = users.find((u) => u.id === post.user_id);
  return {
    ...post,
    username: author ? author.username : 'unknown',
    name: author ? author.name : 'Unknown'
  };
}

export function getPlanDisplayName(plan, langCode = 'russian') {
  if (!plan) return '';
  if (langCode === 'english') return plan.name_en;
  if (langCode === 'polish') return plan.name_pl;
  return plan.name_ru;
}

export function calculateHighlightAmount(tariffCode, requestedDays) {
  const plan = pricingPlans.find((p) => p.code === tariffCode);
  if (plan) {
    return {
      tariff: plan.code,
      days: plan.days,
      amount: Number(plan.amount.toFixed(2))
    };
  }
  const minDays = Math.max(1, Number(settings.minimum_days || 1));
  const maxDays = Math.max(minDays, Number(settings.maximum_days || 30));
  const days = Math.min(maxDays, Math.max(minDays, Math.floor(Number(requestedDays) || minDays)));
  const amount = Number((days * Number(settings.per_day_cost || 2)).toFixed(2));
  return { tariff: 'custom', days, amount };
}

/**
 * Activate or extend a server's VIP/top highlight starting from max(now, currentExpiry).
 * If paymentId is provided, updates that order record to `paid` with the computed `expires_at`.
 */
export function activateServerHighlight(serverId, days, paymentId = null) {
  const server = servers.find((s) => s.id === serverId);
  if (!server) return null;

  const safeDays = Math.max(1, Math.min(365, Math.floor(Number(days) || 1)));
  const nowMs = Date.now();
  const currentExpiryMs = server.highlight_expires_at ? Date.parse(server.highlight_expires_at) : 0;
  const baseMs = Number.isFinite(currentExpiryMs) && currentExpiryMs > nowMs ? currentExpiryMs : nowMs;
  const expiresAtIso = new Date(baseMs + safeDays * 86400 * 1000).toISOString();
  const nowIso = new Date(nowMs).toISOString();

  server.highlight = 1;
  server.highlight_expires_at = expiresAtIso;

  if (paymentId) {
    const payment = payments.find((p) => p.id === paymentId);
    if (payment) {
      payment.status = 'paid';
      payment.paid_at = nowIso;
      payment.expires_at = expiresAtIso;
      payment.updated_at = nowIso;
    }
  }

  return { server, expiresAt: expiresAtIso };
}

/**
 * Immediately revoke a server's VIP/highlight status and mark its active paid orders as expired.
 */
export function revokeServerHighlight(serverId, paymentId = null) {
  const nowIso = new Date().toISOString();
  if (paymentId) {
    const payment = payments.find((p) => p.id === paymentId);
    if (payment && payment.status !== 'expired') {
      payment.status = 'expired';
      payment.expires_at = nowIso;
      payment.updated_at = nowIso;
    }
  }

  const server = servers.find((s) => s.id === serverId);
  if (!server) return false;

  if (paymentId) {
    // Check if another non-expired paid payment still covers this server
    const activeOther = payments.find(
      (p) =>
        p.server_id === serverId &&
        p.id !== paymentId &&
        p.status === 'paid' &&
        p.expires_at &&
        Date.parse(p.expires_at) > Date.now()
    );
    if (activeOther) {
      server.highlight = 1;
      server.highlight_expires_at = activeOther.expires_at;
      return true;
    }
  } else {
    for (const p of payments) {
      if (p.server_id === serverId && p.status === 'paid') {
        p.status = 'expired';
        p.expires_at = nowIso;
        p.updated_at = nowIso;
      }
    }
  }

  server.highlight = 0;
  server.highlight_expires_at = null;
  return true;
}

/**
 * Automatic expiration sweep (Node.js replacement for PHP cron.php).
 * Marks elapsed `paid` orders as `expired` and revokes `server.highlight` when no active paid order remains.
 */
export function expireVipHighlights(referenceNow = Date.now()) {
  const nowMs = Number(referenceNow);
  const nowIso = new Date(nowMs).toISOString();
  let expiredPaymentsCount = 0;
  let revokedServersCount = 0;

  for (const payment of payments) {
    if (payment.status !== 'paid' || !payment.expires_at) continue;
    const expMs = Date.parse(payment.expires_at);
    if (Number.isFinite(expMs) && expMs <= nowMs) {
      payment.status = 'expired';
      payment.updated_at = nowIso;
      expiredPaymentsCount++;
    }
  }

  for (const server of servers) {
    if (!server.highlight) continue;
    const activePayment = payments
      .filter(
        (p) =>
          p.server_id === server.id &&
          p.status === 'paid' &&
          p.expires_at &&
          Date.parse(p.expires_at) > nowMs
      )
      .sort((a, b) => Date.parse(b.expires_at) - Date.parse(a.expires_at))[0];

    if (activePayment) {
      server.highlight_expires_at = activePayment.expires_at;
      continue;
    }

    const serverExpMs = server.highlight_expires_at ? Date.parse(server.highlight_expires_at) : 0;
    if (!Number.isFinite(serverExpMs) || serverExpMs <= nowMs) {
      server.highlight = 0;
      server.highlight_expires_at = null;
      revokedServersCount++;
    }
  }

  return { expiredPaymentsCount, revokedServersCount, checkedAt: nowIso };
}

export function hydratePayment(payment, langCode = 'russian') {
  const server = servers.find((s) => s.id === payment.server_id);
  const user = users.find((u) => u.id === payment.user_id);
  const plan = pricingPlans.find((p) => p.code === payment.tariff);
  return {
    ...payment,
    server_name: server ? server.name : `#${payment.server_id}`,
    server_address: server ? `${server.address}:${server.port}` : '',
    server_highlight: server ? server.highlight : 0,
    username: user ? user.username : '—',
    tariff_label: plan ? getPlanDisplayName(plan, langCode) : payment.tariff
  };
}
