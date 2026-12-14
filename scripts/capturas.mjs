// Genera las capturas REALES de la aplicación en docs/capturas/ y verifica la persistencia tras reiniciar el servidor.
// Usa una base SQLite temporal (no toca database/database.sqlite). Uso:  npm run capturas
import assert from 'node:assert/strict';
import { readdirSync, unlinkSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { RAIZ, Servidor, artisan, chromium, iniciarSesion, nuevaPagina, opcionesNavegador, prepararBD } from '../tests/e2e/util.mjs';

const ADMIN = 'admin@demo.test', USER = 'usuario@demo.test', CLAVE = 'Torneo#Demo2026';
const destino = join(RAIZ, 'docs', 'capturas');
mkdirSync(destino, { recursive: true });
for (const f of readdirSync(destino)) if (f.endsWith('.png')) unlinkSync(join(destino, f));

const env = prepararBD('dbz_capturas_');
artisan(env, ['db:seed', '--class=DemoCompletoSeeder', '--force']);
const puerto = Number(process.env.PUERTO_CAPTURAS || 8795);
let srv = await new Servidor(env, puerto).iniciar();
const base = srv.url;
const navegador = await chromium.launch(opcionesNavegador());

async function cap(page, nombre, completa = true) {
  await page.waitForLoadState('networkidle');
  await page.evaluate("document.querySelectorAll('.toast').forEach(t => t.remove())");
  await page.screenshot({ path: join(destino, `${nombre}.png`), fullPage: completa });
  console.log('  ✔ docs/capturas/' + nombre + '.png');
}

try {
  const page = await nuevaPagina(navegador, { ancho: 1366, alto: 860, escala: 2 });
  await page.goto(base + '/'); await cap(page, '01_inicio', false);
  await page.goto(base + '/cuentas/registro'); await cap(page, '02_registro', false);
  await page.goto(base + '/cuentas/iniciar-sesion'); await cap(page, '03_login', false);
  await iniciarSesion(page, base, ADMIN, CLAVE); await cap(page, '04_dashboard');
  await page.goto(base + '/peleadores'); await cap(page, '05_peleadores_listado');
  await page.goto(base + '/peleadores/nuevo'); await cap(page, '06_peleador_nuevo');
  await page.goto(base + '/peleadores/1'); await cap(page, '07_peleador_detalle');
  await page.goto(base + '/duelos'); await cap(page, '08_duelos_listado');
  await page.goto(base + '/duelos/nuevo'); await cap(page, '09_duelo_programar');
  await page.goto(base + '/resultados/nuevo'); await cap(page, '10_resultado_registrar');
  await page.goto(base + '/resultados'); await cap(page, '11_resultados_listado');
  await page.goto(base + '/duelos/1'); await cap(page, '12_duelo_detalle_con_resultado');

  const m = await nuevaPagina(navegador, { ancho: 390, alto: 844, escala: 2, movil: true });
  await m.goto(base + '/'); await cap(m, '13_movil_inicio', false);
  await iniciarSesion(m, base, ADMIN, CLAVE);
  await m.goto(base + '/duelos'); await cap(m, '14_movil_duelos', false);
  await m.goto(base + '/peleadores'); await cap(m, '15_movil_peleadores', false);
  await m.click('#menu-toggle'); await m.waitForTimeout(350); await cap(m, '16_movil_menu', false);

  const n = await nuevaPagina(navegador, { ancho: 1366, alto: 860, escala: 2 });
  await iniciarSesion(n, base, USER, CLAVE);
  await n.goto(base + '/peleadores'); await cap(n, '17_usuario_normal_peleadores', false);
  await n.goto(base + '/panel'); await cap(n, '18_error_403', false);
  await n.goto(base + '/no-existe'); await cap(n, '19_error_404', false);
  const inesperados = [...page.consola, ...m.consola, ...n.consola].filter((e) => !/status of 40[34]/.test(e));
  console.log('Errores de consola durante las capturas:', inesperados.length ? inesperados : 'ninguno');
  for (const p of [page, m, n]) await p.ctx.close();

  // Persistencia: se reinicia el servidor y los datos deben seguir en SQLite
  srv.detener();
  await new Promise((r) => setTimeout(r, 800));
  srv = await new Servidor(env, puerto).iniciar();
  const p2 = await nuevaPagina(navegador);
  await iniciarSesion(p2, base, ADMIN, CLAVE);
  await p2.goto(base + '/duelos/1');
  const texto = await p2.innerText('body');
  assert.ok(texto.includes('Son Goku VS Vegeta') && texto.includes('Finalizado') && texto.includes('Kamehameha'), 'Los datos no persistieron');
  await p2.goto(base + '/peleadores');
  assert.ok((await p2.innerText('body')).includes('Krilin'));
  console.log('✔ Persistencia verificada tras reiniciar el servidor');
} catch (e) {
  console.error('✘ FALLÓ:', e.message); process.exitCode = 1;
} finally {
  await navegador.close(); srv.detener();
}
