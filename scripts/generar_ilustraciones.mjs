// Genera las ilustraciones SVG originales de public/img (esferas, radar, cápsula, pergamino, arena, energía, escena).
// Estilo: «cel shading» con contorno de tinta, luces y sombras en capas.
// Uso: node scripts/generar_ilustraciones.mjs
import { writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const raiz = join(dirname(fileURLToPath(import.meta.url)), '..', 'public', 'img');
mkdirSync(join(raiz, 'ilustraciones'), { recursive: true });
const INK = '#2a1409';
const f = (n) => Math.round(n * 100) / 100;
const svg = (vb, cuerpo, aria) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${vb}" role="img" aria-label="${aria}">\n${cuerpo}\n</svg>\n`;
const out = (nombre, contenido) => writeFileSync(join(raiz, nombre), contenido);

function estrella(cx, cy, r, rot = -90, interior = 0.42) {
  const p = [];
  for (let i = 0; i < 10; i++) {
    const a = ((rot + i * 36) * Math.PI) / 180, rad = i % 2 ? r * interior : r;
    p.push(`${f(cx + Math.cos(a) * rad)},${f(cy + Math.sin(a) * rad)}`);
  }
  return p.join(' ');
}

// ============================================================ Esferas del dragón
const DISPOSICION = {
  1: [[0, 0]],
  2: [[-0.27, 0], [0.27, 0]],
  3: [[0, -0.27], [-0.27, 0.2], [0.27, 0.2]],
  4: [[-0.26, -0.26], [0.26, -0.26], [-0.26, 0.26], [0.26, 0.26]],
  5: [[0, -0.34], [-0.33, -0.08], [0.33, -0.08], [-0.2, 0.3], [0.2, 0.3]],
  6: [[-0.3, -0.24], [0, -0.24], [0.3, -0.24], [-0.3, 0.24], [0, 0.24], [0.3, 0.24]],
  7: [[0, -0.34], [-0.3, -0.17], [0.3, -0.17], [0, 0], [-0.3, 0.17], [0.3, 0.17], [0, 0.34]],
};

export function esfera(n, cx, cy, r, id = 'e', sombra = true) {
  const sw = f(r * 0.055);
  const rs = r * (n === 1 ? 0.36 : n <= 3 ? 0.25 : n <= 5 ? 0.22 : 0.17);
  const estrellas = DISPOSICION[n].map(([dx, dy]) => {
    const x = cx + dx * r * 1.5, y = cy + dy * r * 1.5;
    return `<polygon points="${estrella(x + rs * 0.06, y + rs * 0.1, rs)}" fill="#7d0d12" opacity=".55"/>
<polygon points="${estrella(x, y, rs)}" fill="url(#${id}s)" stroke="#6d0a10" stroke-width="${f(rs * 0.12)}" stroke-linejoin="round"/>
<polygon points="${estrella(x - rs * 0.12, y - rs * 0.14, rs * 0.55)}" fill="#ff9d8f" opacity=".55"/>`;
  }).join('\n');
  const P1 = [cx - 0.64 * r, cy - 0.3 * r], P2 = [cx - 0.16 * r, cy - 0.7 * r];
  return `<defs>
<radialGradient id="${id}b" cx=".34" cy=".28" r=".95"><stop offset="0" stop-color="#fff0b0"/><stop offset=".22" stop-color="#ffc13d"/><stop offset=".55" stop-color="#f4780f"/><stop offset="1" stop-color="#a73a05"/></radialGradient>
<radialGradient id="${id}r" cx=".72" cy=".8" r=".5"><stop offset="0" stop-color="#ffd37a" stop-opacity=".7"/><stop offset="1" stop-color="#ffd37a" stop-opacity="0"/></radialGradient>
<linearGradient id="${id}s" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ff5d4d"/><stop offset="1" stop-color="#bd141b"/></linearGradient>
<clipPath id="${id}c"><circle cx="${cx}" cy="${cy}" r="${r}"/></clipPath>
</defs>
${sombra ? `<ellipse cx="${cx}" cy="${f(cy + r * 1.02)}" rx="${f(r * 0.78)}" ry="${f(r * 0.14)}" fill="#2a1409" opacity=".22"/>` : ''}
<circle cx="${cx}" cy="${cy}" r="${r}" fill="url(#${id}b)" stroke="${INK}" stroke-width="${sw}"/>
<g clip-path="url(#${id}c)">
<circle cx="${cx}" cy="${cy}" r="${r}" fill="url(#${id}r)"/>
<path d="M${f(cx + r * 0.95)} ${f(cy - r * 0.3)} A${r} ${r} 0 0 1 ${f(cx - r * 0.3)} ${f(cy + r * 0.95)} A${f(r * 1.25)} ${f(r * 1.25)} 0 0 0 ${f(cx + r * 0.95)} ${f(cy - r * 0.3)}Z" fill="#6b2203" opacity=".28"/>
</g>
${estrellas}
<path d="M${f(P1[0])} ${f(P1[1])} A${f(r * 0.74)} ${f(r * 0.74)} 0 0 1 ${f(P2[0])} ${f(P2[1])} A${f(r * 0.5)} ${f(r * 0.5)} 0 0 0 ${f(P1[0])} ${f(P1[1])}Z" fill="#fff" opacity=".85"/>
<circle cx="${f(cx - r * 0.07)}" cy="${f(cy - r * 0.76)}" r="${f(r * 0.045)}" fill="#fff" opacity=".9"/>`;
}

for (let n = 1; n <= 7; n++) out(`ilustraciones/esfera-${n}.svg`, svg('0 0 200 215', esfera(n, 100, 98, 88), `Esfera del dragón de ${n} estrella${n > 1 ? 's' : ''}`));
out('esfera.svg', svg('0 0 200 215', esfera(4, 100, 98, 88), 'Esfera del dragón de cuatro estrellas'));
out('favicon.svg', svg('0 0 64 64', esfera(4, 32, 32, 29, 'f', false), 'Esfera del dragón'));

// ============================================================ Radar del dragón
out('ilustraciones/radar.svg', svg('0 0 220 262', `
<defs>
<linearGradient id="cuerpo" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#e6f2fb"/><stop offset=".5" stop-color="#a9c8e0"/><stop offset="1" stop-color="#6b93b5"/></linearGradient>
<radialGradient id="pantalla" cx=".4" cy=".35" r=".8"><stop offset="0" stop-color="#d9ffd9"/><stop offset=".45" stop-color="#58d982"/><stop offset="1" stop-color="#14793f"/></radialGradient>
<linearGradient id="aro" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1b2a38"/><stop offset="1" stop-color="#4b6479"/></linearGradient>
<radialGradient id="bR" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#ff9a8a"/><stop offset="1" stop-color="#c4161c"/></radialGradient>
<radialGradient id="bY" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#fff1a0"/><stop offset="1" stop-color="#e8a50b"/></radialGradient>
<radialGradient id="bB" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#9cc8ff"/><stop offset="1" stop-color="#1f4fa8"/></radialGradient>
<clipPath id="cp"><circle cx="110" cy="112" r="58"/></clipPath>
</defs>
<ellipse cx="110" cy="250" rx="78" ry="9" fill="${INK}" opacity=".22"/>
<rect x="88" y="6" width="44" height="26" rx="8" fill="#5d7f9c" stroke="${INK}" stroke-width="5"/>
<rect x="96" y="10" width="28" height="6" rx="3" fill="#cfe6f7" opacity=".7"/>
<rect x="18" y="22" width="184" height="222" rx="40" fill="url(#cuerpo)" stroke="${INK}" stroke-width="6"/>
<rect x="26" y="30" width="168" height="206" rx="33" fill="none" stroke="#fff" stroke-width="3" opacity=".55"/>
<path d="M24 190 Q110 214 196 190 L196 204 Q196 238 160 238 L60 238 Q24 238 24 204Z" fill="#3d6283" opacity=".28"/>
<circle cx="110" cy="112" r="74" fill="url(#aro)" stroke="${INK}" stroke-width="6"/>
<circle cx="110" cy="112" r="64" fill="#0f1c26" stroke="${INK}" stroke-width="3"/>
<circle cx="110" cy="112" r="58" fill="url(#pantalla)"/>
<g clip-path="url(#cp)">
<path d="M110 112 L110 54 A58 58 0 0 1 164 90Z" fill="#fff" opacity=".3"/>
<g fill="none" stroke="#167a40" stroke-width="2" opacity=".75"><circle cx="110" cy="112" r="19"/><circle cx="110" cy="112" r="38"/><circle cx="110" cy="112" r="58"/><line x1="110" y1="52" x2="110" y2="172"/><line x1="50" y1="112" x2="170" y2="112"/><line x1="68" y1="70" x2="152" y2="154" stroke-width="1"/><line x1="152" y1="70" x2="68" y2="154" stroke-width="1"/></g>
</g>
<circle cx="110" cy="112" r="4" fill="${INK}"/>
<g stroke="${INK}" stroke-width="2.5">
<circle cx="146" cy="82" r="13" fill="#ffb347" opacity=".35" stroke="none"/><circle cx="146" cy="82" r="6.5" fill="#ff7a1a"/><circle cx="144" cy="80" r="2" fill="#fff" stroke="none"/>
<circle cx="76" cy="130" r="13" fill="#ffb347" opacity=".35" stroke="none"/><circle cx="76" cy="130" r="6.5" fill="#ff7a1a"/><circle cx="74" cy="128" r="2" fill="#fff" stroke="none"/>
<circle cx="126" cy="150" r="10" fill="#ffb347" opacity=".35" stroke="none"/><circle cx="126" cy="150" r="5" fill="#ff7a1a"/>
<circle cx="92" cy="86" r="10" fill="#ffb347" opacity=".35" stroke="none"/><circle cx="92" cy="86" r="5" fill="#ff7a1a"/>
</g>
<path d="M62 78 A58 58 0 0 1 112 54 A64 64 0 0 0 66 92Z" fill="#fff" opacity=".55"/>
<g stroke="${INK}" stroke-width="4">
<circle cx="64" cy="214" r="12" fill="url(#bR)"/><circle cx="110" cy="214" r="12" fill="url(#bY)"/><circle cx="156" cy="214" r="12" fill="url(#bB)"/>
</g>
<g fill="#fff" opacity=".85"><circle cx="60" cy="210" r="3"/><circle cx="106" cy="210" r="3"/><circle cx="152" cy="210" r="3"/></g>`, 'Radar del dragón'));

// ============================================================ Cápsula
out('ilustraciones/capsula.svg', svg('0 0 240 150', `
<defs>
<linearGradient id="bl" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".55" stop-color="#dfe8f0"/><stop offset="1" stop-color="#9eb0c2"/></linearGradient>
<linearGradient id="ro" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ff8a78"/><stop offset=".5" stop-color="#e03030"/><stop offset="1" stop-color="#8f1219"/></linearGradient>
<linearGradient id="or" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#a8780c"/><stop offset=".45" stop-color="#ffe27a"/><stop offset="1" stop-color="#b98510"/></linearGradient>
<clipPath id="pil"><rect x="30" y="46" width="180" height="64" rx="32"/></clipPath>
</defs>
<ellipse cx="124" cy="132" rx="84" ry="8" fill="${INK}" opacity=".22"/>
<g transform="rotate(-14 120 78)">
<g clip-path="url(#pil)">
<rect x="30" y="46" width="90" height="64" fill="url(#bl)"/>
<rect x="120" y="46" width="90" height="64" fill="url(#ro)"/>
<path d="M30 92 Q120 112 210 92 L210 112 L30 112Z" fill="#2a1409" opacity=".14"/>
</g>
<rect x="30" y="46" width="180" height="64" rx="32" fill="none" stroke="${INK}" stroke-width="5"/>
<rect x="112" y="45" width="16" height="66" fill="url(#or)" stroke="${INK}" stroke-width="4"/>
<circle cx="120" cy="78" r="8" fill="#ffd34d" stroke="${INK}" stroke-width="3.5"/><circle cx="118" cy="76" r="2.5" fill="#fff"/>
<rect x="46" y="53" width="58" height="9" rx="4.5" fill="#fff" opacity=".9"/>
<rect x="138" y="53" width="52" height="8" rx="4" fill="#fff" opacity=".6"/>
<circle cx="50" cy="68" r="3" fill="#fff" opacity=".9"/>
</g>
<g stroke="${INK}" stroke-width="2.5" stroke-linejoin="round">
<polygon points="${estrella(214, 28, 12)}" fill="#ffd34d"/><polygon points="${estrella(30, 34, 8)}" fill="#ffd34d"/><polygon points="${estrella(222, 62, 6)}" fill="#fff"/>
</g>`, 'Cápsula'));

// ============================================================ Pergamino del torneo
const trazos = [
  'M62 70 q12-12 24 0 t24 0 t24 0 t24 0 t18 -2', 'M62 92 q10 10 22 0 t22 0 t22 0 t22 0 t26 2', 'M62 114 q14-10 26 0 t26 0 t26 0 t22 2',
  'M62 136 q10 10 20 0 t20 0 t20 0 t20 0 t20 0 t22 0',
].map((d) => `<path d="${d}" fill="none" stroke="#3a2415" stroke-width="5" stroke-linecap="round" opacity=".9"/>`).join('');
out('ilustraciones/pergamino.svg', svg('0 0 240 224', `
<defs>
<linearGradient id="papel" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff6dc"/><stop offset=".6" stop-color="#f0dca8"/><stop offset="1" stop-color="#d9bd7e"/></linearGradient>
<linearGradient id="rod" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#8a3d0c"/><stop offset=".3" stop-color="#f4a24a"/><stop offset=".5" stop-color="#ffd08a"/><stop offset=".75" stop-color="#e0822a"/><stop offset="1" stop-color="#7a3309"/></linearGradient>
<radialGradient id="sello" cx=".35" cy=".3" r=".9"><stop offset="0" stop-color="#ff7467"/><stop offset="1" stop-color="#a50f17"/></radialGradient>
<linearGradient id="somb" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#6b4a1b" stop-opacity=".45"/><stop offset="1" stop-color="#6b4a1b" stop-opacity="0"/></linearGradient>
</defs>
<ellipse cx="122" cy="212" rx="92" ry="8" fill="${INK}" opacity=".22"/>
<path d="M44 26 Q122 14 200 26 L198 188 Q122 200 46 188Z" fill="url(#papel)" stroke="${INK}" stroke-width="5" stroke-linejoin="round"/>
<path d="M50 30 L72 30 L72 186 L50 186Z" fill="url(#somb)"/>
<g fill="#b8923f" opacity=".25"><circle cx="160" cy="48" r="14"/><circle cx="92" cy="170" r="10"/><circle cx="178" cy="150" r="7"/></g>
<path d="M62 42 l116 0" stroke="${INK}" stroke-width="4" stroke-linecap="round" opacity=".5"/>
${trazos}
<g transform="rotate(-9 164 170)"><rect x="140" y="147" width="46" height="46" rx="9" fill="url(#sello)" stroke="${INK}" stroke-width="4"/><polygon points="${estrella(163, 171, 15)}" fill="#fff4d6" stroke="#6d0a10" stroke-width="2" stroke-linejoin="round"/><rect x="146" y="152" width="14" height="5" rx="2.5" fill="#fff" opacity=".4"/></g>
<g stroke="${INK}" stroke-width="5">
<rect x="22" y="14" width="30" height="186" rx="15" fill="url(#rod)"/><rect x="190" y="14" width="30" height="186" rx="15" fill="url(#rod)"/>
</g>
<g fill="#ffd34d" stroke="${INK}" stroke-width="4"><ellipse cx="37" cy="14" rx="12" ry="7"/><ellipse cx="37" cy="200" rx="12" ry="7"/><ellipse cx="205" cy="14" rx="12" ry="7"/><ellipse cx="205" cy="200" rx="12" ry="7"/></g>
<g fill="#fff" opacity=".55"><rect x="29" y="30" width="5" height="60" rx="2.5"/><rect x="197" y="30" width="5" height="60" rx="2.5"/></g>`, 'Pergamino del torneo'));

// ============================================================ Arena del torneo (isométrica)
const T = [150, 28], R = [276, 92], L = [24, 92], B = [150, 156], ESP = 28;
const P = (u, v, dz = 0) => [T[0] + u * (R[0] - T[0]) + v * (L[0] - T[0]), T[1] + u * (R[1] - T[1]) + v * (L[1] - T[1]) + dz];
const pts = (...a) => a.map((p) => `${f(p[0])},${f(p[1])}`).join(' ');
let losas = '';
const N = 8;
for (let i = 0; i < N; i++) for (let j = 0; j < N; j++) {
  const c = (i + j) % 2 ? '#d8d1c3' : '#c4bcab';
  losas += `<polygon points="${pts(P(i / N, j / N), P((i + 1) / N, j / N), P((i + 1) / N, (j + 1) / N), P(i / N, (j + 1) / N))}" fill="${c}" stroke="#8d8372" stroke-width="1"/>`;
}
const ladoI = [], ladoD = [];
for (let k = 1; k < 8; k++) {
  const a = P(0, k / 8), a2 = P(k / 8, 1);
  ladoI.push(`<line x1="${f(L[0] + (B[0] - L[0]) * k / 8)}" y1="${f(L[1] + (B[1] - L[1]) * k / 8)}" x2="${f(L[0] + (B[0] - L[0]) * k / 8)}" y2="${f(L[1] + (B[1] - L[1]) * k / 8 + ESP)}" stroke="#5f5648" stroke-width="1.2"/>`);
  ladoD.push(`<line x1="${f(B[0] + (R[0] - B[0]) * k / 8)}" y1="${f(B[1] + (R[1] - B[1]) * k / 8)}" x2="${f(B[0] + (R[0] - B[0]) * k / 8)}" y2="${f(B[1] + (R[1] - B[1]) * k / 8 + ESP)}" stroke="#4a4237" stroke-width="1.2"/>`);
}
const bandera = (p, color) => `<g stroke="${INK}" stroke-width="3" stroke-linejoin="round"><line x1="${p[0]}" y1="${p[1]}" x2="${p[0]}" y2="${p[1] - 44}"/><path d="M${p[0]} ${p[1] - 44} L${p[0] + 26} ${p[1] - 36} L${p[0]} ${p[1] - 26}Z" fill="${color}"/><circle cx="${p[0]}" cy="${p[1] - 46}" r="3.5" fill="#ffd34d"/></g>`;
out('ilustraciones/arena.svg', svg('0 -36 300 266', `
<defs>
<linearGradient id="gi" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#9a917f"/><stop offset="1" stop-color="#5d5546"/></linearGradient>
<linearGradient id="gd" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7d7463"/><stop offset="1" stop-color="#443d32"/></linearGradient>
</defs>
<ellipse cx="150" cy="190" rx="138" ry="26" fill="${INK}" opacity=".18"/>
${bandera(L, '#d62828')}${bandera(T, '#1f4fa8')}
<polygon points="${pts(L, B, [B[0], B[1] + ESP], [L[0], L[1] + ESP])}" fill="url(#gi)" stroke="${INK}" stroke-width="4" stroke-linejoin="round"/>
<polygon points="${pts(B, R, [R[0], R[1] + ESP], [B[0], B[1] + ESP])}" fill="url(#gd)" stroke="${INK}" stroke-width="4" stroke-linejoin="round"/>
${ladoI.join('')}${ladoD.join('')}
<polygon points="${pts(T, R, B, L)}" fill="#c9c1b0" stroke="${INK}" stroke-width="4" stroke-linejoin="round"/>
${losas}
<polygon points="${pts(P(0.06, 0.06), P(0.94, 0.06), P(0.94, 0.94), P(0.06, 0.94))}" fill="none" stroke="#a42a1b" stroke-width="3.5"/>
<ellipse cx="150" cy="92" rx="52" ry="26" fill="none" stroke="#a42a1b" stroke-width="3"/>
<polygon points="${estrella(150, 92, 17)}" fill="#ffc61a" stroke="${INK}" stroke-width="3" stroke-linejoin="round" transform="translate(0 0)"/>
<polygon points="${pts(T, R, B, L)}" fill="none" stroke="${INK}" stroke-width="4" stroke-linejoin="round"/>
${bandera(R, '#f26a1b')}${bandera(B, '#2f8f5b')}`, 'Arena del torneo'));

// ============================================================ Onda de energía
function ondas(x0, x1, cy, h0, h1, zig, fase) {
  const arriba = [], abajo = [];
  const pasos = 16;
  for (let i = 0; i <= pasos; i++) {
    const t = i / pasos, x = x0 + (x1 - x0) * t, h = h0 + (h1 - h0) * Math.pow(t, 0.8);
    const z = (i % 2 ? zig : -zig) * (0.4 + t) * (fase ? 1 : -1);
    arriba.push([x, cy - h + z]); abajo.push([x, cy + h - z]);
  }
  return [...arriba, [x1 + 14, cy], ...abajo.reverse()];
}
const capa = (h0, h1, zig, color, ancho, fase = 1) => `<polygon points="${pts(...ondas(90, 288, 94, h0, h1, zig, fase))}" fill="${color}" stroke="${ancho ? INK : 'none'}" stroke-width="${ancho}" stroke-linejoin="round"/>`;
const rayos = Array.from({ length: 14 }, (_, i) => {
  const a = (i * 360 / 14) * Math.PI / 180, r1 = 34, r2 = i % 2 ? 50 : 62;
  return `${f(66 + Math.cos(a) * r2)},${f(94 + Math.sin(a) * r2)} ${f(66 + Math.cos(a + 0.22) * r1)},${f(94 + Math.sin(a + 0.22) * r1)}`;
}).join(' ');
out('ilustraciones/energia.svg', svg('0 0 300 188', `
<defs>
<radialGradient id="esf" cx=".4" cy=".35" r=".7"><stop offset="0" stop-color="#ffffff"/><stop offset=".45" stop-color="#bff0ff"/><stop offset="1" stop-color="#2f8dff"/></radialGradient>
<filter id="glow" x="-20%" y="-30%" width="140%" height="160%"><feGaussianBlur stdDeviation="7"/></filter>
</defs>
<g filter="url(#glow)" opacity=".7">${capa(20, 52, 6, '#46b4ff', 0)}</g>
${capa(22, 54, 7, '#2f7dff', 4)}
${capa(15, 40, 6, '#62c8ff', 0, 0)}
${capa(9, 26, 5, '#b5ecff', 0)}
${capa(4, 12, 3, '#ffffff', 0, 0)}
<polygon points="${(() => { const a = []; for (let i = 0; i < 14; i++) { const t = (i * 360 / 14) * Math.PI / 180, r = i % 2 ? 40 : 58; a.push(`${f(64 + Math.cos(t) * r)},${f(94 + Math.sin(t) * r)}`); } return a.join(' '); })()}" fill="#8fdcff" stroke="${INK}" stroke-width="3.5" stroke-linejoin="round"/>
<circle cx="64" cy="94" r="36" fill="url(#esf)" stroke="${INK}" stroke-width="4"/>
<circle cx="52" cy="80" r="9" fill="#fff" opacity=".85"/>
<g stroke="${INK}" stroke-width="2" stroke-linejoin="round"><polygon points="${estrella(120, 22, 9)}" fill="#fff"/><polygon points="${estrella(214, 168, 8)}" fill="#bff0ff"/><polygon points="${estrella(278, 30, 7)}" fill="#fff"/><polygon points="${estrella(22, 150, 6)}" fill="#bff0ff"/></g>`, 'Onda de energía'));

// ============================================================ Fondo de la escena de portada
const rayosFondo = (() => {
  let s = '';
  const cx = 320, cy = 330, n = 30;
  for (let i = 0; i < n; i++) {
    const a1 = (i * 360 / n) * Math.PI / 180, a2 = ((i + 0.5) * 360 / n) * Math.PI / 180, L2 = 1000;
    s += `<polygon points="${cx},${cy} ${f(cx + Math.cos(a1) * L2)},${f(cy + Math.sin(a1) * L2)} ${f(cx + Math.cos(a2) * L2)},${f(cy + Math.sin(a2) * L2)}" fill="${i % 2 ? '#ffb11f' : '#ffd95e'}"/>`;
  }
  return s;
})();
out('ilustraciones/escena.svg', svg('0 0 500 600', `
<defs>
<linearGradient id="cielo" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f26a1b"/><stop offset=".55" stop-color="#ffb11f"/><stop offset="1" stop-color="#ffe9a0"/></linearGradient>
<radialGradient id="sol" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff9d6"/><stop offset=".5" stop-color="#ffe9a0" stop-opacity=".7"/><stop offset="1" stop-color="#ffe9a0" stop-opacity="0"/></radialGradient>
<linearGradient id="m1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#b8693a"/><stop offset="1" stop-color="#8a4420"/></linearGradient>
<linearGradient id="m2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7a3a1c"/><stop offset="1" stop-color="#4d2410"/></linearGradient>
<clipPath id="marco"><rect x="0" y="0" width="500" height="600"/></clipPath>
</defs>
<g clip-path="url(#marco)">
<rect width="500" height="600" fill="url(#cielo)"/>
<g opacity=".65">${rayosFondo}</g>
<circle cx="320" cy="330" r="260" fill="url(#sol)"/>
<path d="M0 420 L70 350 L118 392 L190 316 L262 404 L330 340 L402 412 L450 366 L500 410 L500 600 L0 600Z" fill="url(#m1)" stroke="${INK}" stroke-width="5" stroke-linejoin="round"/>
<path d="M190 316 L262 404 L226 420 L206 372 Z M330 340 L402 412 L360 422 L340 380Z M70 350 L118 392 L90 404Z" fill="#6b3216" opacity=".45"/>
<path d="M190 316 L168 346 L190 336 L204 350Z M330 340 L310 366 L330 358 L346 370Z" fill="#e8a46a" opacity=".6"/>
<path d="M0 500 L80 450 L170 492 L260 440 L350 494 L440 448 L500 480 L500 600 L0 600Z" fill="url(#m2)" stroke="${INK}" stroke-width="5" stroke-linejoin="round"/>
<path d="M80 450 L110 470 L96 486 L70 468Z M260 440 L292 464 L270 478 L246 460Z M440 448 L470 466 L452 480Z" fill="#9a5028" opacity=".5"/>
<g stroke="${INK}" stroke-width="2.5" stroke-linejoin="round"><polygon points="${estrella(420, 190, 7)}" fill="#fff4c2"/><polygon points="${estrella(36, 230, 8)}" fill="#fff4c2"/></g>
</g>
<rect x="3" y="3" width="494" height="594" rx="6" fill="none" stroke="${INK}" stroke-width="6"/>`, 'Fondo de la escena del torneo'));

console.log('Ilustraciones generadas en', raiz);
