// Saves a static copy of the front page from a running local WordPress
// (WordPress Playground) into docs/, for GitHub Pages.
// Run: node tools/export-static.mjs [http://127.0.0.1:9400]
//
// The copy looks the same but has no PHP behind it, so the enquiry form is
// swapped for a note that points to the live WordPress demo.
import { writeFileSync, mkdirSync, rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const BASE = (process.argv[2] || 'http://127.0.0.1:9400').replace(/\/$/, '');
const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const OUT = join(ROOT, 'docs');
const PLAYGROUND = 'https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/bryanrumuy/wrenfield-row/main/blueprint.json';

async function get(url, asText = true) {
  // Playground logs visitors in on their first request; this cookie skips that.
  const res = await fetch(url, { headers: { cookie: 'playground_auto_login_already_happened=1' } });
  if (!res.ok) throw new Error(`${res.status} for ${url}`);
  return asText ? res.text() : Buffer.from(await res.arrayBuffer());
}

function escapeRegExp(s) {
  return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

const html = await get(`${BASE}/`);
const base = escapeRegExp(BASE);

// Every theme asset the page points at, without query strings.
const assets = [...new Set([...html.matchAll(new RegExp(`${base}/(wp-content/[^'"\\s)?]+)`, 'g'))].map((m) => m[1]))];

rmSync(OUT, { recursive: true, force: true });
for (const path of assets) {
  const file = join(OUT, path);
  mkdirSync(dirname(file), { recursive: true });
  writeFileSync(file, await get(`${BASE}/${path}`, false));
}

const formNote = `<div class="wr-form__done" role="status"><p class="wr-form__done-title">Static preview</p><p>This copy of the site has no server behind it, so the form does not send. The working form, and the admin where prices and availability are edited, run in the <a href="${PLAYGROUND}">live WordPress demo</a>.</p></div>`;

let page = html
  // Head links that only make sense on a live WordPress install.
  .replace(/<link[^>]+(rel="(EditURI|https:\/\/api\.w\.org\/|alternate|shortlink)"|rel='dns-prefetch')[^>]*>\s*/g, '')
  .replace(/\/\*# sourceURL=[^*]*\*\//g, '')
  .replace(/<script type="speculationrules">[\s\S]*?<\/script>\s*/g, '')
  // The enquiry form posts to admin-post.php, which does not exist here.
  .replace(/<form class="wr-form"[\s\S]*?<\/form>/, formNote)
  .replace('Drawings are illustrative.', `Drawings are illustrative. This page is a static copy; <a href="${PLAYGROUND}">open the WordPress demo</a> to see it running.`)
  .replace(new RegExp(`${base}/(wp-content/[^'"\\s)?]+)(\\?ver=[^'"\\s)]*)?`, 'g'), './$1')
  .replace(new RegExp(`href="${base}/?"`, 'g'), 'href="./"');

if (page.includes(BASE)) {
  const left = page.match(new RegExp(`.{0,60}${base}.{0,60}`))[0];
  throw new Error(`Unrewritten local URL left in page: ${left}`);
}

writeFileSync(join(OUT, 'index.html'), page);
writeFileSync(join(OUT, '.nojekyll'), '');
console.log(`docs/index.html written with ${assets.length} assets`);
