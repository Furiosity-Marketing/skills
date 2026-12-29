#!/usr/bin/env node
import fs from 'node:fs/promises';
import path from 'node:path';
import net from 'node:net';
import { pathToFileURL } from 'node:url';
import { chromium } from 'playwright-core';
import lighthouse from 'lighthouse';

const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 FSM-Lighthouse-Sampler/1.0';
const CATEGORIES = ['performance', 'accessibility', 'best-practices', 'seo'];

function usage() {
  console.log(`Usage:
  node lighthouse-sampler.mjs --url https://example.org/ [options]

Required:
  --url <url>               Public site base URL, or a full first URL

Selection:
  --urls <a,b,c>            Comma-separated absolute or root-relative URLs
  --urls-file <path>        One URL per line; blank lines and # comments ignored
  --sample-size <n>         Auto-discovered sample size (default: 8)
  --no-discover             Do not auto-discover; audit only --url/--urls
  --print-urls-only         Print the selected URL list and exit without auditing
  --include-taxonomies      Allow category/tag/archive taxonomy URLs in auto-discovery

Run shape:
  --runs <n>                Lighthouse runs per URL/form factor (default: 1)
  --form-factor <mode>      mobile, desktop, or both (default: mobile)
  --out <dir>               Output directory (default: ./reports/lighthouse-<host>-<timestamp>)
  --timeout-ms <ms>         Navigation/audit patience hint (default: 60000)
  --chrome-arg <arg>        Extra Chrome launch argument; repeat for multiple args
  --skip-header-probes      Do not perform supplemental non-browser HEAD probes
  --help                    Show this help
`);
}

function parseArgs(argv) {
  const args = {
    sampleSize: 8,
    runs: 1,
    formFactor: 'mobile',
    discover: true,
    timeoutMs: 60000,
    urls: [],
    chromeArgs: [],
    skipHeaderProbes: false,
  };
  for (let i = 0; i < argv.length; i += 1) {
    const arg = argv[i];
    const value = () => {
      i += 1;
      if (i >= argv.length) throw new Error(`Missing value for ${arg}`);
      return argv[i];
    };
    if (arg === '--help' || arg === '-h') args.help = true;
    else if (arg === '--url') args.url = value();
    else if (arg === '--urls') args.urls.push(...value().split(',').map((v) => v.trim()).filter(Boolean));
    else if (arg === '--urls-file') args.urlsFile = value();
    else if (arg === '--sample-size') args.sampleSize = Number.parseInt(value(), 10);
    else if (arg === '--runs') args.runs = Number.parseInt(value(), 10);
    else if (arg === '--form-factor') args.formFactor = value().toLowerCase();
    else if (arg === '--out') args.out = value();
    else if (arg === '--timeout-ms') args.timeoutMs = Number.parseInt(value(), 10);
    else if (arg === '--chrome-arg') args.chromeArgs.push(value());
    else if (arg === '--skip-header-probes') args.skipHeaderProbes = true;
    else if (arg === '--no-discover') args.discover = false;
    else if (arg === '--print-urls-only') args.printUrlsOnly = true;
    else if (arg === '--include-taxonomies') args.includeTaxonomies = true;
    else throw new Error(`Unknown argument: ${arg}`);
  }
  if (!['mobile', 'desktop', 'both'].includes(args.formFactor)) throw new Error('--form-factor must be mobile, desktop, or both');
  if (!Number.isFinite(args.sampleSize) || args.sampleSize < 1) throw new Error('--sample-size must be at least 1');
  if (!Number.isFinite(args.runs) || args.runs < 1) throw new Error('--runs must be at least 1');
  return args;
}

function xmlDecode(value) {
  return value
    .replace(/&amp;/g, '&')
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/&quot;/g, '"')
    .replace(/&#39;/g, "'");
}

function extractLocs(xml) {
  const locs = [];
  const pattern = /<loc>\s*([^<]+?)\s*<\/loc>/gi;
  let match;
  while ((match = pattern.exec(xml)) !== null) locs.push(xmlDecode(match[1].trim()));
  return locs;
}

async function fetchText(url, timeoutMs = 15000) {
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), timeoutMs);
  try {
    const response = await fetch(url, {
      redirect: 'follow',
      signal: controller.signal,
      headers: {
        'user-agent': USER_AGENT,
        accept: 'application/xml,text/xml,text/html;q=0.9,*/*;q=0.8',
      },
    });
    if (!response.ok) throw new Error(`${response.status} ${response.statusText}`);
    return await response.text();
  } finally {
    clearTimeout(timeout);
  }
}

async function probeHeaders(url, timeoutMs = 15000) {
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), timeoutMs);
  try {
    const response = await fetch(url, {
      method: 'HEAD',
      redirect: 'follow',
      signal: controller.signal,
      headers: { 'user-agent': USER_AGENT },
    });
    return {
      probeStatus: response.status,
      probeFinalUrl: response.url,
      cfCacheStatus: response.headers.get('cf-cache-status'),
      kinstaCache: response.headers.get('x-kinsta-cache'),
      kiCfCacheStatus: response.headers.get('ki-cf-cache-status'),
      probeError: null,
    };
  } catch (error) {
    return {
      probeStatus: null,
      probeFinalUrl: null,
      cfCacheStatus: null,
      kinstaCache: null,
      kiCfCacheStatus: null,
      probeError: error?.message || String(error),
    };
  } finally {
    clearTimeout(timeout);
  }
}

function stripUrlHash(url) {
  url.hash = '';
  return url;
}

function normalizeUrl(input, baseUrl) {
  const url = stripUrlHash(new URL(input, baseUrl));
  if (!['http:', 'https:'].includes(url.protocol)) throw new Error(`Unsupported URL protocol: ${url.protocol}`);
  const base = new URL(baseUrl);
  if (url.protocol === 'http:' && base.protocol === 'https:' && url.hostname === base.hostname) url.protocol = 'https:';
  url.hostname = url.hostname.toLowerCase();
  return url.toString();
}

function isProbablyHtmlPage(urlString, baseUrl) {
  const url = new URL(urlString);
  const base = new URL(baseUrl);
  if (url.origin !== base.origin) return false;
  const pathname = url.pathname.toLowerCase();
  const blocked = [
    '/wp-admin', '/wp-login.php', '/xmlrpc.php', '/wp-json', '/feed',
    '/cart', '/checkout', '/my-account', '/wp-content/uploads',
  ];
  if (blocked.some((part) => pathname === part || pathname.startsWith(`${part}/`))) return false;
  if (pathname.endsWith('/feed') || pathname.endsWith('/feed/') || pathname.includes('/comments/feed')) return false;
  if (/\.(xml|jpg|jpeg|png|gif|webp|svg|pdf|zip|css|js|json|ico)$/i.test(pathname)) return false;
  if (url.searchParams.has('preview') || url.searchParams.has('logout') || url.searchParams.has('add-to-cart') || url.searchParams.has('ical') || url.searchParams.has('outlook-ical')) return false;
  return true;
}

function sitemapPriority(sitemapUrl) {
  const lower = sitemapUrl.toLowerCase();
  if (lower.includes('page-sitemap')) return 0;
  if (lower.includes('post-sitemap')) return 1;
  if (/(topics|providers|initiatives|teammembers|careers|services|locations)/.test(lower)) return 2;
  if (/(event|tribe_events)/.test(lower)) return 3;
  if (/(category|_cat\b|tag|author|venue|organizer|series)/.test(lower)) return 8;
  return 5;
}

function sourceNameFromSitemap(sitemapUrl) {
  const file = new URL(sitemapUrl).pathname.split('/').filter(Boolean).pop() || 'urls';
  return file.replace(/\.xml$/i, '').replace(/-sitemap$/, '') || 'pages';
}

async function readSitemap(url, timeoutMs) {
  try {
    const xml = await fetchText(url, timeoutMs);
    return extractLocs(xml);
  } catch {
    return [];
  }
}

function extractHrefs(html) {
  const hrefs = [];
  const pattern = /href\s*=\s*["']([^"']+)["']/gi;
  let match;
  while ((match = pattern.exec(html)) !== null) hrefs.push(xmlDecode(match[1].trim()));
  return hrefs;
}

function pathDepth(urlString) {
  return new URL(urlString).pathname.split('/').filter(Boolean).length;
}

function pageKeywordScore(urlString) {
  const pathname = new URL(urlString).pathname.toLowerCase();
  if (pathname === '/') return -100;
  if (/(thank-you|privacy|terms-of|cookie|temp-|temporary|test-page)/.test(pathname)) return 100;
  const highValueTerms = [
    'help', 'crisis', 'contact', 'provider', 'service', 'event', 'training', 'topic',
    'career', 'job', 'staff', 'team', 'about', 'impact', 'news', 'blog', 'resource', 'get-involved',
  ];
  for (let index = 0; index < highValueTerms.length; index += 1) {
    if (pathname.includes(highValueTerms[index])) return index;
  }
  return 40;
}

function sourcePriorityForSampling(source) {
  if (source === 'seed') return -3;
  if (source === 'navigation') return -2;
  if (source === 'sitemap' || source === 'page' || source === 'pages') return 0;
  return sitemapPriority(source);
}

function isTaxonomySource(source) {
  return /(category|_cat\b|tag|author|venue|organizer|series)/.test(source.toLowerCase());
}

async function discoverUrls(baseUrl, sampleSize, timeoutMs, includeTaxonomies = false) {
  const base = new URL(baseUrl);
  const entries = [];
  const seen = new Set();
  const add = (urlString, source) => {
    try {
      const normalized = normalizeUrl(urlString, baseUrl);
      if (!seen.has(normalized) && isProbablyHtmlPage(normalized, baseUrl)) {
        seen.add(normalized);
        entries.push({ url: normalized, source, order: entries.length });
      }
    } catch {}
  };

  add(base.toString(), 'seed');

  try {
    const homepageHtml = await fetchText(base.toString(), timeoutMs);
    extractHrefs(homepageHtml).slice(0, 250).forEach((url) => add(url, 'navigation'));
  } catch {}

  const sitemapSeeds = [
    new URL('/wp-sitemap.xml', base).toString(),
    new URL('/sitemap_index.xml', base).toString(),
  ];

  let childSitemaps = [];
  let directUrls = [];
  for (const sitemapUrl of sitemapSeeds) {
    const locs = await readSitemap(sitemapUrl, timeoutMs);
    if (!locs.length) continue;
    const xmlLocs = locs.filter((loc) => /\.xml(\?|$)/i.test(loc));
    if (xmlLocs.length) childSitemaps.push(...xmlLocs);
    else directUrls.push(...locs);
    if (childSitemaps.length || directUrls.length) break;
  }

  directUrls.forEach((url) => add(url, 'sitemap'));

  const sortedSitemaps = [...new Set(childSitemaps)]
    .sort((a, b) => sitemapPriority(a) - sitemapPriority(b) || a.localeCompare(b));
  const nonTaxonomySitemaps = sortedSitemaps.filter((url) => sitemapPriority(url) < 8);
  const sitemapsToRead = (includeTaxonomies ? sortedSitemaps : nonTaxonomySitemaps).slice(0, 12);

  for (const child of sitemapsToRead) {
    const locs = await readSitemap(child, timeoutMs);
    const source = sourceNameFromSitemap(child);
    locs.slice(0, 80).forEach((url) => add(url, source));
  }

  if (!entries.length) return [normalizeUrl(baseUrl, baseUrl)];

  const bySource = new Map();
  for (const entry of entries) {
    if (!bySource.has(entry.source)) bySource.set(entry.source, []);
    bySource.get(entry.source).push(entry.url);
  }

  for (const [source, urls] of bySource.entries()) {
    if (source !== 'navigation' && source !== 'seed') {
      urls.sort((a, b) => pageKeywordScore(a) - pageKeywordScore(b));
    }
  }

  const sample = [];
  const selected = new Set();
  const select = (url) => {
    if (!url || selected.has(url) || sample.length >= sampleSize) return false;
    selected.add(url);
    sample.push(url);
    return true;
  };

  select(entries.find((entry) => entry.source === 'seed')?.url);

  const navigationUrls = entries
    .filter((entry) => entry.source === 'navigation' && pageKeywordScore(entry.url) < 60)
    .sort((a, b) => a.order - b.order)
    .map((entry) => entry.url);
  const navigationSlots = Math.max(1, Math.ceil(sampleSize / 2));
  for (const url of navigationUrls.slice(0, navigationSlots)) select(url);

  const contentSources = [...bySource.keys()]
    .filter((source) => !['seed', 'navigation', 'sitemap', 'page', 'pages'].includes(source))
    .filter((source) => includeTaxonomies || !isTaxonomySource(source))
    .sort((a, b) => sourcePriorityForSampling(a) - sourcePriorityForSampling(b) || a.localeCompare(b));

  for (const source of contentSources) {
    if (sample.length >= sampleSize) break;
    const urls = bySource.get(source) || [];
    select(urls.find((url) => pathDepth(url) > 1) || urls[0]);
  }

  while (sample.length < sampleSize) {
    let added = false;
    for (const source of contentSources) {
      const candidate = (bySource.get(source) || []).find((url) => !selected.has(url));
      if (select(candidate)) added = true;
      if (sample.length >= sampleSize) break;
    }
    if (!added) break;
  }

  const pageCandidates = entries
    .filter((entry) => ['navigation', 'sitemap', 'page', 'pages'].includes(entry.source))
    .map((entry) => entry.url)
    .sort((a, b) => pageKeywordScore(a) - pageKeywordScore(b));
  for (const url of pageCandidates) {
    if (sample.length >= sampleSize) break;
    select(url);
  }

  if (includeTaxonomies) {
    const taxonomyCandidates = entries
      .filter((entry) => isTaxonomySource(entry.source))
      .map((entry) => entry.url);
    for (const url of taxonomyCandidates) {
      if (sample.length >= sampleSize) break;
      select(url);
    }
  }

  return sample.length ? sample : entries.slice(0, sampleSize).map((entry) => entry.url);
}

async function readUrlsFile(file, baseUrl) {
  const text = await fs.readFile(file, 'utf8');
  return text
    .split(/\r?\n/)
    .map((line) => line.trim())
    .filter((line) => line && !line.startsWith('#'))
    .map((line) => normalizeUrl(line, baseUrl));
}

function uniqueUrls(urls) {
  return [...new Set(urls)];
}

function slugFor(urlString) {
  const url = new URL(urlString);
  const pathPart = url.pathname.replace(/^\/+|\/+$/g, '').replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '') || 'home';
  const queryPart = url.search ? `-q-${url.search.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '').slice(0, 40)}` : '';
  return `${pathPart}${queryPart}`.slice(0, 120);
}

async function getFreePort() {
  return new Promise((resolve, reject) => {
    const server = net.createServer();
    server.unref();
    server.on('error', reject);
    server.listen(0, '127.0.0.1', () => {
      const { port } = server.address();
      server.close(() => resolve(port));
    });
  });
}

async function waitForDevtools(port, timeoutMs = 15000) {
  const started = Date.now();
  let lastError;
  while (Date.now() - started < timeoutMs) {
    try {
      const response = await fetch(`http://127.0.0.1:${port}/json/version`);
      if (response.ok) return true;
    } catch (error) {
      lastError = error;
    }
    await new Promise((resolve) => setTimeout(resolve, 250));
  }
  throw new Error(`Chrome DevTools endpoint did not become ready on port ${port}${lastError ? `: ${lastError.message}` : ''}`);
}

async function launchBrowser(port, extraArgs = []) {
  const args = [
    `--remote-debugging-port=${port}`,
    '--no-first-run',
    '--no-default-browser-check',
    '--disable-extensions',
    '--disable-background-networking',
    '--disable-component-update',
    ...extraArgs,
  ];
  try {
    return {
      browser: await chromium.launch({ channel: 'chrome', headless: true, args }),
      browserDescription: 'system Chrome via playwright-core',
    };
  } catch (error) {
    return {
      browser: await chromium.launch({ headless: true, args }),
      browserDescription: `playwright Chromium fallback after Chrome launch failed: ${error.message}`,
    };
  }
}

async function lighthouseWithTimeout(url, flags, timeoutMs) {
  const lighthousePromise = lighthouse(url, flags);
  lighthousePromise.catch(() => {});
  let timer;
  const timeoutPromise = new Promise((_, reject) => {
    timer = setTimeout(() => reject(new Error(`Lighthouse audit timed out after ${timeoutMs}ms`)), timeoutMs);
  });
  try {
    return await Promise.race([lighthousePromise, timeoutPromise]);
  } finally {
    clearTimeout(timer);
  }
}

function numericAudit(lhr, id) {
  const value = lhr.audits?.[id]?.numericValue;
  return Number.isFinite(value) ? value : null;
}

function scoreCategory(lhr, id) {
  const score = lhr.categories?.[id]?.score;
  return Number.isFinite(score) ? Math.round(score * 100) : null;
}

function extractResponseCacheHeaders(lhr) {
  const items = lhr.audits?.['network-requests']?.details?.items;
  if (!Array.isArray(items)) return {};
  const first = items.find((item) => item.url === lhr.finalDisplayedUrl || item.url === lhr.finalUrl) || items[0];
  const headers = first?.responseHeaders;
  if (!headers) return {};
  const lookup = {};
  if (Array.isArray(headers)) {
    for (const header of headers) lookup[String(header.name || '').toLowerCase()] = header.value;
  } else {
    for (const [name, value] of Object.entries(headers)) lookup[name.toLowerCase()] = value;
  }
  return {
    cfCacheStatus: lookup['cf-cache-status'] || null,
    kinstaCache: lookup['x-kinsta-cache'] || null,
    kiCfCacheStatus: lookup['ki-cf-cache-status'] || null,
  };
}

function extractResult(lhr, url, formFactor, runNumber) {
  const networkItems = lhr.audits?.['network-requests']?.details?.items;
  return {
    url,
    finalUrl: lhr.finalDisplayedUrl || lhr.finalUrl || url,
    formFactor,
    run: runNumber,
    fetchTime: lhr.fetchTime,
    performance: scoreCategory(lhr, 'performance'),
    accessibility: scoreCategory(lhr, 'accessibility'),
    bestPractices: scoreCategory(lhr, 'best-practices'),
    seo: scoreCategory(lhr, 'seo'),
    fcpMs: numericAudit(lhr, 'first-contentful-paint'),
    lcpMs: numericAudit(lhr, 'largest-contentful-paint'),
    tbtMs: numericAudit(lhr, 'total-blocking-time'),
    cls: numericAudit(lhr, 'cumulative-layout-shift'),
    speedIndexMs: numericAudit(lhr, 'speed-index'),
    ttfbMs: numericAudit(lhr, 'server-response-time'),
    interactiveMs: numericAudit(lhr, 'interactive'),
    totalBytes: numericAudit(lhr, 'total-byte-weight'),
    requestCount: Array.isArray(networkItems) ? networkItems.length : null,
    lighthouseVersion: lhr.lighthouseVersion || null,
    ...extractResponseCacheHeaders(lhr),
  };
}

function quantile(sorted, q) {
  if (!sorted.length) return null;
  const pos = (sorted.length - 1) * q;
  const base = Math.floor(pos);
  const rest = pos - base;
  if (sorted[base + 1] !== undefined) return sorted[base] + rest * (sorted[base + 1] - sorted[base]);
  return sorted[base];
}

function summarizeNumbers(values) {
  const clean = values.filter((value) => Number.isFinite(value)).sort((a, b) => a - b);
  if (!clean.length) return { count: 0, mean: null, median: null, min: null, max: null };
  const mean = clean.reduce((sum, value) => sum + value, 0) / clean.length;
  return {
    count: clean.length,
    mean,
    median: quantile(clean, 0.5),
    min: clean[0],
    max: clean[clean.length - 1],
  };
}

function round(value, digits = 1) {
  return Number.isFinite(value) ? Number(value.toFixed(digits)) : null;
}

function summarizeRow(rows) {
  const keys = ['performance', 'accessibility', 'bestPractices', 'seo', 'fcpMs', 'lcpMs', 'tbtMs', 'cls', 'speedIndexMs', 'ttfbMs', 'interactiveMs', 'totalBytes', 'requestCount'];
  const out = {};
  for (const key of keys) out[key] = summarizeNumbers(rows.map((row) => row[key]));
  return out;
}

function medianRow(rows, dimensions) {
  const summary = summarizeRow(rows);
  const result = { ...dimensions, runCount: rows.length };
  for (const [key, stats] of Object.entries(summary)) result[key] = stats.median;
  return result;
}

function csvEscape(value) {
  if (value === null || value === undefined) return '';
  const text = String(value);
  return /[",\n]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
}

function writeCsv(rows, file) {
  const headers = [
    'url', 'finalUrl', 'formFactor', 'run', 'fetchTime', 'performance', 'accessibility', 'bestPractices', 'seo',
    'fcpMs', 'lcpMs', 'tbtMs', 'cls', 'speedIndexMs', 'ttfbMs', 'interactiveMs', 'totalBytes', 'requestCount',
    'cfCacheStatus', 'kinstaCache', 'kiCfCacheStatus', 'probeStatus', 'probeError', 'lighthouseVersion',
  ];
  const lines = [headers.join(',')];
  for (const row of rows) lines.push(headers.map((header) => csvEscape(row[header])).join(','));
  return fs.writeFile(file, `${lines.join('\n')}\n`, 'utf8');
}

function fmtMs(value) {
  return Number.isFinite(value) ? `${Math.round(value)} ms` : '—';
}

function fmtSec(value) {
  return Number.isFinite(value) ? `${(value / 1000).toFixed(2)} s` : '—';
}

function fmtCls(value) {
  return Number.isFinite(value) ? value.toFixed(3) : '—';
}

function fmtScore(value) {
  return Number.isFinite(value) ? String(Math.round(value)) : '—';
}

function fmtBytes(value) {
  if (!Number.isFinite(value)) return '—';
  if (value >= 1024 * 1024) return `${(value / 1024 / 1024).toFixed(2)} MB`;
  return `${Math.round(value / 1024)} KB`;
}

function aggregateMarkdownTable(aggregates) {
  const labels = [
    ['performance', 'Performance score', fmtScore],
    ['accessibility', 'Accessibility score', fmtScore],
    ['bestPractices', 'Best-practices score', fmtScore],
    ['seo', 'SEO score', fmtScore],
    ['fcpMs', 'FCP', fmtMs],
    ['lcpMs', 'LCP', fmtMs],
    ['tbtMs', 'TBT', fmtMs],
    ['cls', 'CLS', fmtCls],
    ['speedIndexMs', 'Speed Index', fmtMs],
    ['ttfbMs', 'TTFB', fmtMs],
    ['totalBytes', 'Total bytes', fmtBytes],
    ['requestCount', 'Requests', (v) => (Number.isFinite(v) ? v.toFixed(1) : '—')],
  ];
  const lines = ['| Metric | Mean | Median | Min | Max |', '| --- | ---: | ---: | ---: | ---: |'];
  for (const [key, label, formatter] of labels) {
    const stats = aggregates[key];
    lines.push(`| ${label} | ${formatter(stats.mean)} | ${formatter(stats.median)} | ${formatter(stats.min)} | ${formatter(stats.max)} |`);
  }
  return lines.join('\n');
}

function perPageMarkdownTable(rows) {
  const lines = [
    '| URL | Runs | Perf | LCP | TBT | CLS | TTFB | FCP | Speed Index | Weight | Requests |',
    '| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |',
  ];
  for (const row of rows) {
    lines.push(`| ${row.url} | ${row.runCount} | ${fmtScore(row.performance)} | ${fmtSec(row.lcpMs)} | ${fmtMs(row.tbtMs)} | ${fmtCls(row.cls)} | ${fmtMs(row.ttfbMs)} | ${fmtSec(row.fcpMs)} | ${fmtSec(row.speedIndexMs)} | ${fmtBytes(row.totalBytes)} | ${Number.isFinite(row.requestCount) ? Math.round(row.requestCount) : '—'} |`);
  }
  return lines.join('\n');
}

async function writeMarkdownReport(outDir, payload) {
  const lines = [];
  lines.push(`# Lighthouse sampling report`);
  lines.push('');
  lines.push(`- Target: ${payload.target}`);
  lines.push(`- Generated: ${payload.generatedAt}`);
  lines.push(`- Form factor(s): ${payload.formFactors.join(', ')}`);
  lines.push(`- Requested runs per URL/form factor: ${payload.runs}`);
  lines.push(`- Browser: ${payload.browserDescription}`);
  lines.push(`- Lighthouse version: ${payload.lighthouseVersion || 'unknown'}`);
  lines.push(`- Method: lab Lighthouse runs launched through Playwright-controlled Chrome; per-page values are medians across repeated runs; site averages summarize those per-page medians.`);
  lines.push('');
  lines.push('## Sampled URLs');
  lines.push('');
  payload.sampledUrls.forEach((url) => lines.push(`- ${url}`));
  lines.push('');

  for (const formFactor of payload.formFactors) {
    const aggregate = payload.aggregates[formFactor];
    const perRows = payload.perPage.filter((row) => row.formFactor === formFactor);
    if (!aggregate || !perRows.length) continue;
    lines.push(`## ${formFactor === 'mobile' ? 'Mobile' : 'Desktop'} site-level summary`);
    lines.push('');
    lines.push(aggregateMarkdownTable(aggregate));
    lines.push('');
    lines.push(`## ${formFactor === 'mobile' ? 'Mobile' : 'Desktop'} per-page medians`);
    lines.push('');
    lines.push(perPageMarkdownTable(perRows));
    lines.push('');
  }

  if (payload.failures.length) {
    lines.push('## Failed audits');
    lines.push('');
    for (const failure of payload.failures) lines.push(`- ${failure.url} (${failure.formFactor}, run ${failure.run}): ${failure.error}`);
    lines.push('');
  }

  lines.push('## Interpretation notes');
  lines.push('');
  lines.push('- Lighthouse lab runs do not directly measure INP; TBT is the responsiveness proxy in this report.');
  lines.push('- Compare only with a later run using the same URLs, form factor, run count, throttling method, and similar cache methodology.');
  lines.push('- Individual runs can vary. Use the aggregate medians and broad movement rather than small single-page fluctuations.');
  lines.push('- Raw Lighthouse JSON/HTML and run-level CSV are in this output directory.');
  lines.push('');

  await fs.writeFile(path.join(outDir, 'lighthouse-summary.md'), `${lines.join('\n')}\n`, 'utf8');
}

async function ensureDir(dir) {
  await fs.mkdir(dir, { recursive: true });
}

async function main() {
  const args = parseArgs(process.argv.slice(2));
  if (args.help) {
    usage();
    return;
  }
  if (!args.url) throw new Error('--url is required');

  const baseUrl = new URL(args.url).toString();
  if (args.urlsFile) args.urls.push(...await readUrlsFile(args.urlsFile, baseUrl));
  args.urls = args.urls.map((url) => normalizeUrl(url, baseUrl));

  let sampledUrls;
  if (args.urls.length) {
    sampledUrls = uniqueUrls(args.urls);
    if (!args.urls.includes(baseUrl) && args.discover) sampledUrls = uniqueUrls([baseUrl, ...sampledUrls]);
  } else if (args.discover) {
    sampledUrls = await discoverUrls(baseUrl, args.sampleSize, Math.min(args.timeoutMs, 20000), args.includeTaxonomies === true);
  } else {
    sampledUrls = [normalizeUrl(baseUrl, baseUrl)];
  }
  sampledUrls = sampledUrls.filter((url) => isProbablyHtmlPage(url, baseUrl));
  if (!sampledUrls.length) throw new Error('No auditable same-origin HTML URLs were selected');

  if (args.printUrlsOnly) {
    console.log(sampledUrls.join('\n'));
    return;
  }

  const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
  const host = new URL(baseUrl).hostname.replace(/[^a-z0-9.-]+/gi, '-');
  const outDir = path.resolve(args.out || path.join('reports', `lighthouse-${host}-${timestamp}`));
  await ensureDir(outDir);
  await ensureDir(path.join(outDir, 'raw'));
  await fs.writeFile(path.join(outDir, 'sampled-urls.txt'), `${sampledUrls.join('\n')}\n`, 'utf8');

  const formFactors = args.formFactor === 'both' ? ['mobile', 'desktop'] : [args.formFactor];
  const port = await getFreePort();
  const initialBrowser = await launchBrowser(port, args.chromeArgs);
  let browser = initialBrowser.browser;
  const browserDescription = initialBrowser.browserDescription;
  const restartBrowser = async () => {
    await browser.close().catch(() => {});
    const relaunched = await launchBrowser(port, args.chromeArgs);
    browser = relaunched.browser;
    await waitForDevtools(port);
  };
  const results = [];
  const failures = [];
  const headerProbes = new Map();

  console.log(`Auditing ${sampledUrls.length} URL(s), ${formFactors.join('/')}, ${args.runs} run(s) each`);
  console.log(`Output: ${outDir}`);

  try {
    await waitForDevtools(port);

    for (const formFactor of formFactors) {
      for (const url of sampledUrls) {
        if (!args.skipHeaderProbes && !headerProbes.has(url)) headerProbes.set(url, await probeHeaders(url, Math.min(args.timeoutMs, 15000)));
        for (let run = 1; run <= args.runs; run += 1) {
          const slug = `${formFactor}-${slugFor(url)}-run-${run}`;
          const flags = {
            port,
            logLevel: 'error',
            output: ['json', 'html'],
            onlyCategories: CATEGORIES,
            formFactor,
            maxWaitForLoad: args.timeoutMs,
            screenEmulation: formFactor === 'desktop'
              ? { mobile: false, width: 1440, height: 900, deviceScaleFactor: 1, disabled: false }
              : { mobile: true, width: 360, height: 640, deviceScaleFactor: 2, disabled: false },
          };

          try {
            process.stdout.write(`Lighthouse ${formFactor} ${run}/${args.runs}: ${url} ... `);
            const runnerResult = await lighthouseWithTimeout(url, flags, Math.max(args.timeoutMs + 45000, 90000));
            const lhr = runnerResult.lhr;
            await fs.writeFile(path.join(outDir, 'raw', `${slug}.json`), JSON.stringify(lhr, null, 2), 'utf8');
            const reports = Array.isArray(runnerResult.report) ? runnerResult.report : [runnerResult.report];
            const htmlReport = reports.find((report) => typeof report === 'string' && report.trim().startsWith('<'));
            if (htmlReport) await fs.writeFile(path.join(outDir, 'raw', `${slug}.html`), htmlReport, 'utf8');
            const extracted = extractResult(lhr, url, formFactor, run);
            const cacheProbe = headerProbes.get(url) || {};
            results.push({
              ...extracted,
              cfCacheStatus: cacheProbe.cfCacheStatus || extracted.cfCacheStatus,
              kinstaCache: cacheProbe.kinstaCache || extracted.kinstaCache,
              kiCfCacheStatus: cacheProbe.kiCfCacheStatus || extracted.kiCfCacheStatus,
              probeStatus: cacheProbe.probeStatus || null,
              probeError: cacheProbe.probeError || null,
            });
            console.log('done');
          } catch (error) {
            const message = error?.message || String(error);
            failures.push({ url, formFactor, run, error: message });
            console.log(`failed: ${message}`);
            if (/timed out|browser|target|crash|closed/i.test(message)) await restartBrowser();
          }
        }
      }
    }
  } finally {
    await browser.close().catch(() => {});
  }

  const perPage = [];
  const aggregates = {};
  for (const formFactor of formFactors) {
    const formRows = results.filter((row) => row.formFactor === formFactor);
    for (const url of sampledUrls) {
      const rows = formRows.filter((row) => row.url === url);
      if (rows.length) perPage.push(medianRow(rows, { url, formFactor }));
    }
    aggregates[formFactor] = summarizeRow(perPage.filter((row) => row.formFactor === formFactor));
  }

  const lighthouseVersion = results.find((row) => row.lighthouseVersion)?.lighthouseVersion || null;
  const payload = {
    target: baseUrl,
    generatedAt: new Date().toISOString(),
    sampledUrls,
    runs: args.runs,
    formFactors,
    cacheProbes: Object.fromEntries(headerProbes),
    browserDescription,
    chromeArgs: args.chromeArgs,
    headerProbesSkipped: args.skipHeaderProbes,
    lighthouseVersion,
    results,
    perPage,
    aggregates,
    failures,
    methodology: {
      runner: 'furiosity-divi5-migration lighthouse-sampler 1.0.0',
      note: 'Per-page metrics are medians across runs. Site-level aggregates summarize per-page medians. Lab Lighthouse does not directly measure INP.',
    },
  };

  await fs.writeFile(path.join(outDir, 'lighthouse-summary.json'), JSON.stringify(payload, null, 2), 'utf8');
  await writeCsv(results, path.join(outDir, 'lighthouse-runs.csv'));
  await writeMarkdownReport(outDir, payload);

  console.log(`Completed: ${results.length} audit(s), ${failures.length} failure(s)`);
  console.log(`Summary: ${path.join(outDir, 'lighthouse-summary.md')}`);
}

const isMain = process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href;
if (isMain) {
  main().catch((error) => {
    console.error(error?.stack || error?.message || String(error));
    process.exitCode = 1;
  });
}
