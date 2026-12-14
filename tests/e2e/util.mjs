// Utilidades compartidas por las pruebas de navegador y el generador de capturas.
// Requiere: Node 18+, `npm install` (playwright) y un Chromium (`npx playwright install chromium`
// o la variable PLAYWRIGHT_CHROMIUM_PATH con la ruta de un Chromium/Chrome instalado).
import { spawn, spawnSync } from 'node:child_process';
import { createRequire } from 'node:module';
import { existsSync, mkdtempSync, mkdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
export const { chromium } = require('playwright');
export const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..');
export const PASS = 'Torneo#Segura2026';

export function opcionesNavegador() {
  const ruta = process.env.PLAYWRIGHT_CHROMIUM_PATH || (existsSync('/opt/pw-browsers/chromium') ? '/opt/pw-browsers/chromium' : null);
  return { args: ['--no-sandbox'], ...(ruta ? { executablePath: ruta } : {}) };
}

/** Base de datos SQLite temporal + migraciones. Devuelve el entorno para los procesos hijos. */
export function prepararBD(prefijo = 'dbz_e2e_') {
  const dir = mkdtempSync(join(tmpdir(), prefijo));
  const env = { ...process.env, DB_CONNECTION: 'sqlite', DB_DATABASE: join(dir, 'e2e.sqlite'), APP_ENV: 'local', APP_DEBUG: 'true',
    SESSION_DRIVER: 'file', CACHE_STORE: 'array', TORNEO_API_IMAGENES: 'false',
    APP_KEY: process.env.APP_KEY || 'base64:' + Buffer.alloc(32, 7).toString('base64') };
  spawnSync('touch', [env.DB_DATABASE]);
  const m = spawnSync('php', ['artisan', 'migrate', '--force', '--no-interaction'], { cwd: RAIZ, env, encoding: 'utf8' });
  if (m.status !== 0) throw new Error('migrate falló: ' + m.stdout + m.stderr);
  return env;
}

export function artisan(env, args) {
  const r = spawnSync('php', ['artisan', ...args, '--no-interaction'], { cwd: RAIZ, env, encoding: 'utf8' });
  if (r.status !== 0) throw new Error(`artisan ${args.join(' ')} falló: ${r.stdout}${r.stderr}`);
  return r.stdout;
}

export class Servidor {
  constructor(env, puerto) { this.env = env; this.puerto = puerto; this.url = `http://127.0.0.1:${puerto}`; }
  async iniciar() {
    this.proc = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${this.puerto}`, '--no-reload'], { cwd: RAIZ, env: { ...this.env, PHP_CLI_SERVER_WORKERS: '4' }, stdio: 'ignore' });
    for (let i = 0; i < 80; i++) {
      try { const r = await fetch(this.url + '/'); if (r.ok) return this; } catch { /* aún no arranca */ }
      await new Promise((r) => setTimeout(r, 250));
    }
    throw new Error('El servidor no arrancó');
  }
  detener() { this.proc?.kill('SIGTERM'); }
}

export async function nuevaPagina(navegador, { ancho = 1280, alto = 900, escala = 1, movil = false } = {}) {
  const ctx = await navegador.newContext({ viewport: { width: ancho, height: alto }, deviceScaleFactor: escala, locale: 'es-MX',
    timezoneId: 'America/Mexico_City', isMobile: movil, hasTouch: movil });
  ctx.setDefaultTimeout(8000);
  const page = await ctx.newPage();
  page.consola = []; page.fallos = [];
  page.on('console', (m) => { if (m.type() === 'error') page.consola.push(m.text()); });
  page.on('pageerror', (e) => page.consola.push('pageerror: ' + e));
  // ERR_ABORTED = el navegador cancela una carga porque se navegó a otra página (no es un error del sitio).
  page.on('requestfailed', (r) => { if (!String(r.failure()?.errorText).includes('ERR_ABORTED')) page.fallos.push(`${r.url()} ${r.failure()?.errorText}`); });
  page.on('response', (r) => { if (r.status() >= 400 && r.request().resourceType() !== 'document') page.fallos.push(`${r.status()} ${r.url()}`); });
  page.ctx = ctx;
  return page;
}

export async function iniciarSesion(page, base, email, clave = PASS) {
  await page.goto(base + '/cuentas/iniciar-sesion');
  await page.fill('#id_email', email);
  await page.fill('#id_password', clave);
  await page.click("button[type=submit]:has-text('Entrar')");
  await page.waitForLoadState('networkidle');
}

/** Espera (con reintentos) a que el texto de un selector cumpla un patrón. */
export async function esperarTexto(page, selector, patron, ms = 8000) {
  const fin = Date.now() + ms;
  let ultimo = '';
  while (Date.now() < fin) {
    try { ultimo = await page.locator(selector).first().innerText({ timeout: 500 }); if (patron.test(ultimo)) return ultimo; } catch { /* reintenta */ }
    await new Promise((r) => setTimeout(r, 120));
  }
  throw new Error(`«${selector}» no coincidió con ${patron}. Texto actual: «${ultimo}»`);
}

export async function contar(page, selector, esperado, ms = 6000) {
  const fin = Date.now() + ms; let n = -1;
  while (Date.now() < fin) { n = await page.locator(selector).count(); if (n === esperado) return n; await new Promise((r) => setTimeout(r, 120)); }
  throw new Error(`«${selector}»: se esperaban ${esperado} elementos y hay ${n}`);
}

export const hoyMas = (dias) => new Date(Date.now() + dias * 864e5).toLocaleDateString('en-CA', { timeZone: 'America/Mexico_City' });
export { mkdirSync };
