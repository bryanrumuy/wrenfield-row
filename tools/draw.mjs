// Generates the line drawings used by the theme:
//   street-elevation.svg, plan-type-a.svg, plan-type-b.svg
// Run: node tools/draw.mjs
import { writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const OUT = join(dirname(fileURLToPath(import.meta.url)), '..', 'theme', 'wrenfield', 'assets', 'drawings');
mkdirSync(OUT, { recursive: true });

const INK = '#141414';
const BRICK = '#A0533A';
const PAPER = '#FFFFFF';
// Painted front doors, one colour per house.
const DOORS = ['#E0452B', '#2F6B3F', '#7FA9CC', '#E9B730', '#141414', '#E0452B', '#7FA9CC', '#2F6B3F'];
const MUTED = '#5C5C5C';
const FONT = "font-family:Archivo,Helvetica,Arial,sans-serif";

/* ---------- Street elevation ---------- */

function elevation() {
  const houses = ['A', 'B', 'B', 'A', 'A', 'B', 'B', 'A'];
  const widthOf = { A: 200, B: 170 };
  const margin = 70;
  const ground = 470;
  const eaves = 190;
  const ridge = 104;
  const total = houses.reduce((s, t) => s + widthOf[t], 0);
  const W = total + margin * 2;
  const H = 560;
  const parts = [];

  // Brick hatch and ground hatch.
  parts.push(`<defs>
  <pattern id="brick" width="24" height="9" patternUnits="userSpaceOnUse">
    <path d="M0 8.5H24M12 0V4.5M0 4.5H24M0 4.5V8.5M24 4.5V8.5" stroke="${BRICK}" stroke-width="0.6" opacity="0.35" fill="none"/>
  </pattern>
  <pattern id="slate" width="14" height="7" patternUnits="userSpaceOnUse">
    <path d="M0 6.5H14M7 0V6.5" stroke="${INK}" stroke-width="0.5" opacity="0.28" fill="none"/>
  </pattern>
</defs>`);

  // Continuous roof.
  const x0 = margin;
  const x1 = margin + total;
  // Gable ends: the roof face rises almost straight up at both ends.
  parts.push(`<path d="M${x0 - 8} ${eaves} L${x0 - 2} ${ridge} L${x1 + 2} ${ridge} L${x1 + 8} ${eaves} Z" fill="url(#slate)" stroke="${INK}" stroke-width="1.6" stroke-linejoin="round"/>`);

  let x = margin;
  houses.forEach((type, i) => {
    const w = widthOf[type];
    const n = i + 1;
    // Wall.
    parts.push(`<rect x="${x}" y="${eaves}" width="${w}" height="${ground - eaves}" fill="url(#brick)" stroke="${INK}" stroke-width="1.4"/>`);
    // Party-wall chimney on the left boundary (and on the far right).
    const chim = (cx) => parts.push(`<rect x="${cx - 13}" y="${ridge - 44}" width="26" height="44" fill="url(#brick)" stroke="${INK}" stroke-width="1.3"/><rect x="${cx - 16}" y="${ridge - 50}" width="32" height="7" fill="${PAPER}" stroke="${INK}" stroke-width="1.3"/><path d="M${cx - 6} ${ridge - 50}v-9h5v9M${cx + 2} ${ridge - 50}v-11h5v11" fill="none" stroke="${INK}" stroke-width="1.1"/>`);
    if (i > 0) chim(x);
    // Eaves band.
    parts.push(`<path d="M${x} ${eaves + 10}H${x + w}" stroke="${INK}" stroke-width="0.9"/>`);

    const winW = type === 'A' ? 46 : 44;
    const winH = 74;
    const sill = (wx, wy, ww) => `<path d="M${wx - 5} ${wy + winH + 1}H${wx + ww + 5}" stroke="${INK}" stroke-width="2.2"/><path d="M${wx - 3} ${wy - 6}H${wx + ww + 3}" stroke="${INK}" stroke-width="1.2"/>`;
    const window = (wx, wy, ww, wh) => `<rect x="${wx}" y="${wy}" width="${ww}" height="${wh}" fill="${PAPER}" stroke="${INK}" stroke-width="1.4"/><path d="M${wx + ww / 2} ${wy}V${wy + wh}M${wx} ${wy + wh * 0.42}H${wx + ww}" stroke="${INK}" stroke-width="0.9"/>`;

    // First floor windows.
    const fy = eaves + 34;
    if (type === 'A') {
      parts.push(window(x + 28, fy, winW, winH) + sill(x + 28, fy, winW));
      parts.push(window(x + w - 28 - winW, fy, winW, winH) + sill(x + w - 28 - winW, fy, winW));
    } else {
      parts.push(window(x + 26, fy, winW, winH) + sill(x + 26, fy, winW));
      parts.push(window(x + w - 26 - 30, fy + 10, 30, 54) + `<path d="M${x + w - 26 - 33} ${fy + 65}H${x + w - 23}" stroke="${INK}" stroke-width="2"/>`);
    }

    // Ground floor: door on one side, wide window on the other. Mirror every other house.
    const gy = 318;
    const doorW = 40;
    const doorH = ground - gy - 6;
    const mirrored = i % 2 === 1;
    const doorX = mirrored ? x + w - 30 - doorW : x + 30;
    const gwW = type === 'A' ? 82 : 66;
    const gwX = mirrored ? x + 26 : x + w - 26 - gwW;
    parts.push(`<rect x="${doorX}" y="${gy}" width="${doorW}" height="${doorH}" fill="${DOORS[i % DOORS.length]}" stroke="${INK}" stroke-width="1.4"/><rect x="${doorX + 6}" y="${gy + 8}" width="${doorW - 12}" height="16" fill="${PAPER}" stroke="${INK}" stroke-width="0.9"/><circle cx="${mirrored ? doorX + 8 : doorX + doorW - 8}" cy="${gy + doorH * 0.58}" r="2" fill="${INK}"/>`);
    parts.push(`<path d="M${doorX - 8} ${gy - 8}H${doorX + doorW + 8}" stroke="${INK}" stroke-width="2.4"/>`);
    // House number painted on the fanlight.
    parts.push(`<text x="${doorX + doorW / 2}" y="${gy + 20.5}" text-anchor="middle" style="${FONT};font-size:11px;font-weight:600" fill="${INK}">${n}</text>`);
    parts.push(window(gwX, gy + 4, gwW, 86) + `<path d="M${gwX - 6} ${gy + 91}H${gwX + gwW + 6}" stroke="${INK}" stroke-width="2.4"/><path d="M${gwX - 3} ${gy - 2}H${gwX + gwW + 3}" stroke="${INK}" stroke-width="1.2"/>`);
    // Steps.
    parts.push(`<path d="M${doorX - 6} ${ground - 6}H${doorX + doorW + 6}V${ground}" stroke="${INK}" stroke-width="1.2" fill="none"/>`);
    x += w;
  });

  // End chimneys.
  [margin, margin + total].forEach((cx) => parts.push(`<rect x="${cx - 13}" y="${ridge - 44}" width="26" height="44" fill="url(#brick)" stroke="${INK}" stroke-width="1.3"/><rect x="${cx - 16}" y="${ridge - 50}" width="32" height="7" fill="${PAPER}" stroke="${INK}" stroke-width="1.3"/>`));

  // Front garden walls and ground.
  parts.push(`<path d="M20 ${ground}H${W - 20}" stroke="${INK}" stroke-width="2"/>`);
  parts.push(`<path d="M${margin - 10} ${ground + 30}H${W - margin + 10}" stroke="${INK}" stroke-width="1.2"/><path d="M${margin - 10} ${ground + 22}H${W - margin + 10}" stroke="${INK}" stroke-width="0.8" opacity="0.6"/>`);
  // Pavement line and kerb.
  parts.push(`<path d="M0 ${ground + 62}H${W}" stroke="${INK}" stroke-width="1" opacity="0.7"/><path d="M0 ${ground + 70}H${W}" stroke="${INK}" stroke-width="0.6" opacity="0.4"/>`);

  // Street trees at both ends.
  const tree = (tx, s) => `<g fill="none" stroke="${INK}" stroke-width="1.1" opacity="0.9"><path d="M${tx} ${ground + 30}V${ground - 120 * s}"/><path d="M${tx} ${ground - 80 * s}l-${22 * s} -${26 * s}M${tx} ${ground - 96 * s}l${24 * s} -${22 * s}"/><ellipse cx="${tx}" cy="${ground - 150 * s}" rx="${52 * s}" ry="${70 * s}" stroke="${INK}" opacity="0.55"/><ellipse cx="${tx - 18 * s}" cy="${ground - 128 * s}" rx="${30 * s}" ry="${40 * s}" opacity="0.4"/></g>`;
  parts.push(tree(32, 1.05));
  parts.push(tree(W - 32, 0.95));

  // Scale bar.
  parts.push(`<g transform="translate(${W - margin - 160} ${H - 22})" style="${FONT};font-size:11px" fill="${MUTED}"><path d="M0 0H150M0 -4V4M50 -4V4M100 -4V4M150 -4V4" stroke="${MUTED}" stroke-width="1"/><text x="0" y="-9">0</text><text x="145" y="-9">5 m</text></g>`);
  parts.push(`<text x="${margin}" y="${H - 16}" style="${FONT};font-size:11px;letter-spacing:0.08em" fill="${MUTED}">STREET ELEVATION · Nos. 1 to 8</text>`);

  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}" role="img" aria-labelledby="t d"><title id="t">Street elevation of Wrenfield Row</title><desc id="d">Line drawing of eight two-storey brick terraced houses with a continuous slate roof and chimneys, numbered 1 to 8.</desc>${parts.join('\n')}</svg>`;
}

/* ---------- Floor plans ---------- */

const M = 40; // px per metre

function plan({ title, desc, width, depth, floors }) {
  const pad = 56;
  const gap = 84;
  const fw = width * M;
  const fd = depth * M;
  const W = pad * 2 + fw * 2 + gap;
  const H = pad + fd + 86;
  const parts = [];

  floors.forEach((floor, fi) => {
    const ox = pad + fi * (fw + gap);
    const oy = pad;
    parts.push(`<text x="${ox}" y="${oy - 22}" style="${FONT};font-size:12px;letter-spacing:0.1em" fill="${MUTED}">${floor.name.toUpperCase()}</text>`);
    // Outer walls.
    parts.push(`<rect x="${ox}" y="${oy}" width="${fw}" height="${fd}" fill="none" stroke="${INK}" stroke-width="7"/>`);
    // Internal walls.
    floor.walls.forEach(([x1, y1, x2, y2]) => parts.push(`<path d="M${ox + x1 * M} ${oy + y1 * M}L${ox + x2 * M} ${oy + y2 * M}" stroke="${INK}" stroke-width="3.2" stroke-linecap="square"/>`));
    // Openings (gaps painted in paper colour) and doors.
    floor.openings?.forEach(([x1, y1, x2, y2]) => parts.push(`<path d="M${ox + x1 * M} ${oy + y1 * M}L${ox + x2 * M} ${oy + y2 * M}" stroke="${PAPER}" stroke-width="9"/>`));
    floor.doors?.forEach(([hx, hy, r, a0, a1]) => {
      const cx = ox + hx * M;
      const cy = oy + hy * M;
      const rad = r * M;
      const p0 = [cx + rad * Math.cos(a0), cy + rad * Math.sin(a0)];
      const p1 = [cx + rad * Math.cos(a1), cy + rad * Math.sin(a1)];
      parts.push(`<path d="M${cx} ${cy}L${p1[0].toFixed(1)} ${p1[1].toFixed(1)}" stroke="${INK}" stroke-width="1.4"/><path d="M${p0[0].toFixed(1)} ${p0[1].toFixed(1)}A${rad} ${rad} 0 0 1 ${p1[0].toFixed(1)} ${p1[1].toFixed(1)}" fill="none" stroke="${INK}" stroke-width="0.8" stroke-dasharray="3 3"/>`);
    });
    // Stairs.
    if (floor.stairs) {
      const [sx, sy, sw, sd] = floor.stairs;
      const steps = 12;
      parts.push(`<rect x="${ox + sx * M}" y="${oy + sy * M}" width="${sw * M}" height="${sd * M}" fill="none" stroke="${INK}" stroke-width="1"/>`);
      for (let s = 1; s < steps; s += 1) {
        const yy = oy + sy * M + (sd * M * s) / steps;
        parts.push(`<path d="M${ox + sx * M} ${yy.toFixed(1)}H${ox + (sx + sw) * M}" stroke="${INK}" stroke-width="0.6"/>`);
      }
      parts.push(`<path d="M${ox + (sx + sw / 2) * M} ${oy + (sy + sd - 0.2) * M}V${oy + (sy + 0.4) * M}" stroke="${INK}" stroke-width="0.9" marker-end="url(#arrow)"/>`);
    }
    // Windows on outer walls: [x1, y1, x2, y2].
    floor.windows?.forEach(([x1, y1, x2, y2]) => parts.push(`<path d="M${ox + x1 * M} ${oy + y1 * M}L${ox + x2 * M} ${oy + y2 * M}" stroke="${PAPER}" stroke-width="5"/><path d="M${ox + x1 * M} ${oy + y1 * M}L${ox + x2 * M} ${oy + y2 * M}" stroke="${INK}" stroke-width="1"/>`));
    // Room labels.
    floor.rooms.forEach(([label, size, lx, ly]) => {
      parts.push(`<text x="${ox + lx * M}" y="${oy + ly * M}" text-anchor="middle" style="${FONT};font-size:12.5px" fill="${INK}">${label}</text>`);
      if (size) parts.push(`<text x="${ox + lx * M}" y="${oy + ly * M + 16}" text-anchor="middle" style="${FONT};font-size:11px" fill="${MUTED}">${size}</text>`);
    });
    // Garden / street markers.
    parts.push(`<text x="${ox + fw / 2}" y="${oy + fd + 30}" text-anchor="middle" style="${FONT};font-size:10.5px;letter-spacing:0.12em" fill="${MUTED}">STREET</text>`);
    parts.push(`<text x="${ox + fw / 2}" y="${oy - 6}" text-anchor="middle" style="${FONT};font-size:10.5px;letter-spacing:0.12em" fill="${MUTED}">GARDEN</text>`);
  });

  parts.push(`<g transform="translate(${pad} ${H - 22})" style="${FONT};font-size:11px" fill="${MUTED}"><path d="M0 0H${2 * M}M0 -4V4M${M} -4V4M${2 * M} -4V4" stroke="${MUTED}" stroke-width="1"/><text x="${2 * M + 10}" y="4">2 m</text></g>`);

  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}" role="img" aria-labelledby="t d"><title id="t">${title}</title><desc id="d">${desc}</desc><defs><marker id="arrow" viewBox="0 0 8 8" refX="4" refY="4" markerWidth="6" markerHeight="6" orient="auto-start-reverse"><path d="M0 0L8 4L0 8Z" fill="${INK}"/></marker></defs>${parts.join('\n')}</svg>`;
}

// Type A: 6.2 m wide, 9 m deep, three bedrooms. Garden at the top, street at the bottom.
const typeA = plan({
  title: 'Type A floor plans',
  desc: 'Ground floor with kitchen and dining at the garden side and living room at the street side; first floor with three bedrooms and a bathroom.',
  width: 6.2,
  depth: 9,
  floors: [
    {
      name: 'Ground floor',
      walls: [[0, 4.1, 6.2, 4.1], [4.2, 4.1, 4.2, 9], [4.2, 6.2, 6.2, 6.2]],
      // Openings: kitchen to living room, living room to hall, WC to hall, front door.
      openings: [[1.0, 4.1, 3.4, 4.1], [4.2, 7.0, 4.2, 7.9], [4.4, 6.2, 5.0, 6.2], [4.4, 9, 5.0, 9]],
      doors: [[4.2, 7.0, 0.85, Math.PI, Math.PI / 2]],
      stairs: [5.1, 6.3, 1.0, 2.6],
      windows: [[0.8, 0, 5.4, 0], [0.7, 9, 3.5, 9]],
      rooms: [['Kitchen / dining', '6.0 × 3.9 m', 3.1, 2.1], ['Living room', '4.1 × 4.8 m', 2.1, 6.6], ['WC', null, 5.2, 5.2]],
    },
    {
      name: 'First floor',
      // Landing runs from x 3.2 to 4.6 and opens into the stair hall at the front.
      walls: [[0, 4.1, 6.2, 4.1], [3.9, 0, 3.9, 4.1], [3.2, 4.1, 3.2, 9], [4.6, 6.2, 6.2, 6.2], [4.6, 4.1, 4.6, 6.2]],
      // Openings: bedroom 1, bedroom 3, bathroom, bedroom 2, all off the landing.
      openings: [[3.3, 4.1, 3.8, 4.1], [4.0, 4.1, 4.5, 4.1], [4.6, 4.6, 4.6, 5.4], [3.2, 6.6, 3.2, 7.4]],
      stairs: [5.1, 6.3, 1.0, 2.6],
      windows: [[0.6, 0, 3.2, 0], [4.4, 0, 5.7, 0], [0.5, 9, 2.7, 9], [3.8, 9, 4.9, 9]],
      rooms: [['Bedroom 1', '3.8 × 4.0 m', 1.95, 2.0], ['Bedroom 3', '2.2 × 4.0 m', 5.05, 2.0], ['Bedroom 2', '3.1 × 4.8 m', 1.6, 6.6], ['Bath', null, 5.4, 5.25]],
    },
  ],
});

// Type B: 5.2 m wide, 8.3 m deep, two bedrooms.
const typeB = plan({
  title: 'Type B floor plans',
  desc: 'Ground floor with kitchen and dining at the garden side and living room at the street side; first floor with two bedrooms and a bathroom.',
  width: 5.2,
  depth: 8.3,
  floors: [
    {
      name: 'Ground floor',
      walls: [[0, 3.8, 5.2, 3.8], [3.4, 3.8, 3.4, 8.3], [3.4, 5.6, 5.2, 5.6]],
      // Openings: kitchen to living room, living room to hall, WC to hall, front door.
      openings: [[0.9, 3.8, 2.8, 3.8], [3.4, 6.4, 3.4, 7.2], [3.6, 5.6, 4.1, 5.6], [3.5, 8.3, 4.1, 8.3]],
      doors: [[3.4, 6.4, 0.8, Math.PI, Math.PI / 2]],
      stairs: [4.2, 5.7, 0.95, 2.5],
      windows: [[0.7, 0, 4.5, 0], [0.6, 8.3, 2.8, 8.3]],
      rooms: [['Kitchen / dining', '5.0 × 3.6 m', 2.6, 1.9], ['Living room', '3.3 × 4.4 m', 1.7, 6.2], ['WC', null, 4.3, 4.8]],
    },
    {
      name: 'First floor',
      // Landing runs from x 3.0 to 4.0 up to bedroom 1; the bathroom sits beside it.
      walls: [[0, 3.8, 5.2, 3.8], [3.0, 3.8, 3.0, 8.3], [4.0, 3.8, 4.0, 5.6], [4.0, 5.6, 5.2, 5.6]],
      // Openings: bedroom 1, bathroom, bedroom 2, all off the landing.
      openings: [[3.1, 3.8, 3.9, 3.8], [4.0, 4.3, 4.0, 5.0], [3.0, 6.3, 3.0, 7.1]],
      stairs: [4.2, 5.7, 0.95, 2.5],
      windows: [[0.8, 0, 4.4, 0], [0.6, 8.3, 2.5, 8.3]],
      rooms: [['Bedroom 1', '5.0 × 3.6 m', 2.6, 1.9], ['Bedroom 2', '2.9 × 4.4 m', 1.5, 6.2], ['Bath', null, 4.6, 4.8]],
    },
  ],
});

writeFileSync(join(OUT, 'street-elevation.svg'), elevation());
writeFileSync(join(OUT, 'plan-type-a.svg'), typeA);
writeFileSync(join(OUT, 'plan-type-b.svg'), typeB);
console.log('Drawings written to', OUT);
