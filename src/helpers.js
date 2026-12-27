import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import sanitizeHtml from 'sanitize-html';
import { getCountryName } from './data/countries.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const russianLang = JSON.parse(
  fs.readFileSync(path.join(__dirname, 'data', 'lang-russian.json'), 'utf8')
);
const englishLang = JSON.parse(
  fs.readFileSync(path.join(__dirname, 'data', 'lang-english.json'), 'utf8')
);
const polishLang = JSON.parse(
  fs.readFileSync(path.join(__dirname, 'data', 'lang-polish.json'), 'utf8')
);

export const LANGUAGES = {
  russian: russianLang,
  english: englishLang,
  polish: polishLang
};

export const LANGUAGE_LABELS = {
  russian: 'Русский',
  english: 'English',
  polish: 'Polski'
};

export const DEFAULT_LANGUAGE = Object.prototype.hasOwnProperty.call(
  LANGUAGES,
  process.env.DEFAULT_LANGUAGE || ''
)
  ? process.env.DEFAULT_LANGUAGE
  : 'russian';

const INTL_LOCALES = {
  russian: 'ru-RU',
  english: 'en-US',
  polish: 'pl-PL'
};

export function getAvailableLanguages() {
  return Object.keys(LANGUAGES);
}

export function translate(language, key, fallback = null) {
  const dict = LANGUAGES[language] || LANGUAGES[DEFAULT_LANGUAGE] || LANGUAGES.english;
  const parts = String(key).split('.');
  let current = dict;
  for (const part of parts) {
    if (current && typeof current === 'object' && Object.prototype.hasOwnProperty.call(current, part)) {
      current = current[part];
    } else {
      current = undefined;
      break;
    }
  }
  if (typeof current === 'string') return current;

  if (language !== 'english') {
    let enCurrent = LANGUAGES.english;
    for (const part of parts) {
      if (enCurrent && typeof enCurrent === 'object' && Object.prototype.hasOwnProperty.call(enCurrent, part)) {
        enCurrent = enCurrent[part];
      } else {
        enCurrent = undefined;
        break;
      }
    }
    if (typeof enCurrent === 'string') return enCurrent;
  }

  return fallback !== null ? fallback : key;
}

export function sanitize(input) {
  if (input === null || input === undefined) return '';
  return String(input)
    .trim()
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function escapeXml(input) {
  if (input === null || input === undefined) return '';
  return String(input)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&apos;');
}

export function safeJson(value) {
  return JSON.stringify(value)
    .replace(/</g, '\\u003c')
    .replace(/>/g, '\\u003e')
    .replace(/&/g, '\\u0026')
    .replace(/\u2028/g, '\\u2028')
    .replace(/\u2029/g, '\\u2029');
}

export function stripTags(input) {
  if (!input) return '';
  return sanitizeHtml(String(input), { allowedTags: [], allowedAttributes: {} })
    .replace(/\s+/g, ' ')
    .trim();
}

export function cleanHtml(input) {
  if (!input) return '';
  return sanitizeHtml(String(input), {
    allowedTags: [
      'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'del',
      'ul', 'ol', 'li', 'blockquote', 'code', 'pre',
      'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'a', 'img', 'span'
    ],
    allowedAttributes: {
      a: ['href', 'title', 'target', 'rel'],
      img: ['src', 'alt', 'title', 'width', 'height'],
      span: ['class'],
      code: ['class']
    },
    allowedSchemes: ['http', 'https'],
    allowedSchemesByTag: {
      img: ['http', 'https']
    },
    allowProtocolRelative: false,
    disallowedTagsMode: 'discard',
    transformTags: {
      a: (tagName, attribs) => {
        const next = { ...attribs };
        if (next.target === '_blank') {
          next.rel = 'noopener noreferrer nofollow';
        } else {
          next.rel = 'nofollow';
        }
        return { tagName, attribs: next };
      }
    }
  });
}

export function displayHtml(input) {
  return cleanHtml(input);
}

export function timeAgo(dateInput, language = DEFAULT_LANGUAGE) {
  if (!dateInput) return translate(language, 'unknown', 'unknown');
  const ts = dateInput instanceof Date ? dateInput.getTime() : Date.parse(dateInput);
  if (Number.isNaN(ts)) return translate(language, 'unknown', 'unknown');
  const diffSec = Math.max(0, Math.floor((Date.now() - ts) / 1000));
  if (diffSec < 60) return translate(language, 'just_now', 'just now');
  if (diffSec < 3600) {
    const mins = Math.floor(diffSec / 60);
    return sprintf(translate(language, 'minutes_ago', '%d minutes ago'), mins);
  }
  if (diffSec < 86400) {
    const hours = Math.floor(diffSec / 3600);
    return sprintf(translate(language, 'hours_ago', '%d hours ago'), hours);
  }
  if (diffSec < 2629440) {
    const days = Math.floor(diffSec / 86400);
    return sprintf(translate(language, 'days_ago', '%d days ago'), days);
  }
  const locale = INTL_LOCALES[language] || 'en-US';
  return new Date(ts).toLocaleDateString(locale, { month: 'short', day: 'numeric', year: 'numeric' });
}

export function formatDate(dateInput, language = DEFAULT_LANGUAGE) {
  if (!dateInput) return '';
  const d = dateInput instanceof Date ? dateInput : new Date(dateInput);
  if (Number.isNaN(d.getTime())) return '';
  const locale = INTL_LOCALES[language] || 'en-US';
  return d.toLocaleDateString(locale, { month: 'short', day: 'numeric', year: 'numeric' });
}

export function normalizePlatform(input) {
  const val = String(input || '').trim().toLowerCase();
  if (val === 'bedrock' || val === 'minecraft_bedrock' || val === 'mcpe') {
    return 'bedrock';
  }
  return 'java';
}

export function getDefaultPort(platformOrProtocol) {
  return normalizePlatform(platformOrProtocol) === 'bedrock' ? 19132 : 25565;
}

export function platformLabel(platformOrProtocol, langFn) {
  return normalizePlatform(platformOrProtocol) === 'bedrock'
    ? langFn('platform_bedrock', 'Bedrock Edition')
    : langFn('platform_java', 'Java Edition');
}

export function protocolLabel(protocol, langFn) {
  if (normalizePlatform(protocol) === 'bedrock') {
    return langFn('protocol_minecraft_bedrock', 'Minecraft Bedrock');
  }
  return langFn('protocol_minecraft_java', 'Minecraft Java');
}

export function sprintf(template, ...args) {
  let i = 0;
  return String(template).replace(/%[sd]/g, () => (i < args.length ? String(args[i++]) : ''));
}

export function numberFormat(num, language = DEFAULT_LANGUAGE) {
  const locale = INTL_LOCALES[language] || 'en-US';
  return Number(num || 0).toLocaleString(locale);
}

export function isValidHttpUrl(urlString) {
  if (!urlString || typeof urlString !== 'string') return false;
  try {
    const parsed = new URL(urlString);
    return parsed.protocol === 'http:' || parsed.protocol === 'https:';
  } catch {
    return false;
  }
}

export function isValidServerAddress(address) {
  if (!address || typeof address !== 'string') return false;
  const trimmed = address.trim();
  if (trimmed.length < 3 || trimmed.length > 253) return false;
  // IPv4 check
  const ipv4 = /^(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}$/;
  if (ipv4.test(trimmed)) return true;
  // Domain / hostname check (must not contain protocols, spaces, quotes, HTML, slashes)
  const hostname = /^(?=.{1,253}$)(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,63}$/;
  return hostname.test(trimmed);
}

export function isValidEmail(email) {
  if (!email || typeof email !== 'string') return false;
  return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.trim()) && email.length <= 254;
}

export function isValidYouTubeId(id) {
  if (!id) return true;
  return /^[A-Za-z0-9_-]{6,20}$/.test(String(id).trim());
}

export { getCountryName };
