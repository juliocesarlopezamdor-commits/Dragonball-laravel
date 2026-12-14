// Pruebas de navegador (Chromium real): flujo completo del torneo, consola/solicitudes y diseño responsivo.
// Ejecutar con:  npm run e2e     (usa una base SQLite temporal; no toca database/database.sqlite)
import assert from 'node:assert/strict';
import { PASS, Servidor, artisan, chromium, contar, esperarTexto, hoyMas, iniciarSesion, nuevaPagina, opcionesNavegador, prepararBD } from './util.mjs';

const env = prepararBD();
const PUERTO = Number(process.env.E2E_PUERTO || 8791);
const srv = await new Servidor(env, PUERTO).iniciar();
const base = srv.url;
const navegador = await chromium.launch(opcionesNavegador());
let pruebas = 0;
const ok = (nombre) => { pruebas++; console.log('  ✔', nombre); };

try {
  artisan(env, ['torneo:crear-admin', 'admin@example.com', 'Admin Torneo', `--password=${PASS}`]);

  // ==================== FLUJO COMPLETO ====================
  console.log('Flujo completo');
  const page = await nuevaPagina(navegador);
  const salir = async () => { await page.click("header form[action$='/cerrar-sesion'] button"); await esperarTexto(page, '.toast', /Cerraste sesión/); };

  // 1-2. Portada
  await page.goto(base + '/');
  await esperarTexto(page, 'h1', /dragon ball/i);
  ok('1-2 portada pública');

  // 3-4. Registro (validación del navegador y del servidor)
  await page.goto(base + '/cuentas/registro');
  await page.fill('#id_nombre', 'Bulma');
  await page.fill('#id_email', 'bulma@example.com');
  await page.fill('#id_password', PASS);
  await page.fill('#id_password_confirmation', 'otra-distinta');
  assert.equal(await page.evaluate("document.getElementById('id_password_confirmation').validity.valid"), false);
  await page.fill('#id_password_confirmation', PASS);
  await page.click("button[type=submit]:has-text('Crear cuenta')");
  await esperarTexto(page, '.toast--success', /cuenta fue creada/);
  ok('3-4 registro de cuenta nueva');

  // 5-6. Usuario normal: consulta pero no administra
  await page.click('nav >> text=Peleadores');
  await esperarTexto(page, 'h1', /^Peleadores$/);
  await contar(page, 'a:has-text("Nuevo peleador")', 0);
  await page.goto(base + '/peleadores/nuevo');
  await esperarTexto(page, 'h1', /Acceso denegado/);
  await page.goto(base + '/panel');
  await esperarTexto(page, '.error-page .code', /403/);
  await salir();
  ok('5-6 usuario normal no puede administrar (403)');

  // 7. Administrador
  await iniciarSesion(page, base, 'admin@example.com');
  assert.match(page.url(), /\/panel$/);
  await esperarTexto(page, '[data-stat=total-peleadores]', /^0$/);
  ok('7 login de administrador → dashboard');

  // 8-9. Registrar peleadores
  const registrar = async (nombre, alias, raza, cat, exp, edad) => {
    await page.goto(base + '/peleadores/nuevo');
    await page.fill('#id_nombre', nombre); await page.fill('#id_alias', alias);
    await page.fill('#id_procedencia', 'Universo 7'); await page.fill('#id_raza', raza); await page.fill('#id_edad', String(edad));
    await page.selectOption('#id_categoria', cat); await page.selectOption('#id_experiencia', exp);
    await page.click("button[type=submit]:has-text('Registrar peleador')");
    await esperarTexto(page, '.toast--success', /se registró correctamente/);
  };
  await registrar('Goku', 'Kakarotto', 'Saiyajin', 'libre', 'maestro', 37);
  await registrar('Vegeta', 'Príncipe', 'Saiyajin', 'libre', 'maestro', 39);
  await registrar('Piccolo', 'Namekiano', 'Namekiano', 'pesado', 'avanzado', 45);

  await page.goto(base + '/peleadores/nuevo');           // validación de servidor (edad 0) conserva lo escrito
  await page.fill('#id_nombre', 'Inválido'); await page.fill('#id_alias', 'Inv'); await page.fill('#id_procedencia', 'X'); await page.fill('#id_raza', 'Y');
  await page.selectOption('#id_categoria', 'libre'); await page.selectOption('#id_experiencia', 'maestro');
  await page.evaluate("document.getElementById('id_edad').removeAttribute('min'); document.querySelector('form[data-validate]').noValidate = true");
  await page.fill('#id_edad', '0');
  await page.click("button[type=submit]:has-text('Registrar peleador')");
  await esperarTexto(page, '.error-text', /mayor que cero/);
  assert.equal(await page.inputValue('#id_nombre'), 'Inválido');
  ok('8-9 registro de peleadores + validación de servidor conserva valores');

  // 10. Consultar y filtrar
  await page.goto(base + '/peleadores');
  await contar(page, 'tbody tr', 3);
  await page.fill('#f-q', 'kakar'); await page.click('button:has-text("Filtrar")');
  await contar(page, 'tbody tr', 1);
  await page.goto(base + '/peleadores?categoria=pesado');
  await contar(page, 'tbody tr', 1);
  ok('10 listado, búsqueda y filtros');

  // 11. Editar a Vegeta
  await page.goto(base + '/peleadores');
  await page.locator('tr', { hasText: 'Vegeta' }).getByRole('link', { name: 'Editar' }).click();
  await page.fill('#id_edad', '41');
  await page.click("button[type=submit]:has-text('Guardar cambios')");
  await esperarTexto(page, '.toast--success', /se actualizaron/);
  await esperarTexto(page, '.kv', /41 años/);
  ok('11 edición de peleador');

  // 12-14. Programar Goku VS Vegeta
  await page.goto(base + '/duelos/nuevo');
  await page.selectOption('#id_peleador_1_id', { label: 'Goku (Kakarotto)' });
  await page.selectOption('#id_peleador_2_id', { label: 'Goku (Kakarotto)' });
  assert.equal(await page.evaluate("document.getElementById('id_peleador_2_id').validity.valid"), false);
  await page.selectOption('#id_peleador_2_id', { label: 'Vegeta (Príncipe)' });
  await page.fill('#id_fecha', hoyMas(3)); await page.fill('#id_hora', '18:30');
  await page.fill('#id_arena', 'Arena del Torneo del Poder'); await page.fill('#id_ronda', 'Final');
  await page.click("button[type=submit]:has-text('Programar duelo')");
  await esperarTexto(page, '.toast--success', /Programado/);
  await esperarTexto(page, 'h1', /^Goku VS Vegeta$/);
  const dueloUrl = page.url();
  ok('12-14 duelo programado (no contra sí mismo, fecha/hora/arena/ronda)');

  // 15. Iniciar (con ventana de confirmación)
  await page.click("button:has-text('Iniciar combate')");
  await page.locator('#confirm-modal').waitFor({ state: 'visible' });
  await page.click('[data-modal-ok]');
  await esperarTexto(page, '.toast--success', /En curso/);
  ok('15 iniciar combate con modal de confirmación');

  // 16-19. Resultado: el selector solo ofrece a los dos peleadores del duelo
  await page.goto(base + '/resultados/nuevo');
  await contar(page, '#id_ganador_id option', 3);
  await page.selectOption('#id_ganador_id', { label: 'Goku (Kakarotto)' });
  await page.selectOption('#id_tipo_victoria', 'nocaut');
  await page.fill('#id_duracion_minutos', '25');
  await page.fill('#id_observaciones', 'Kamehameha definitivo');
  await page.click("button[type=submit]:has-text('Guardar resultado')");
  await esperarTexto(page, '.toast--success', /Goku ganó/);
  await esperarTexto(page, '.result-card .winner-line', /Goku/);
  await esperarTexto(page, '.badge', /finalizado/i);
  ok('16-19 resultado registrado y duelo finalizado');

  // 20-21. Historial
  await page.goto(base + '/resultados');
  await contar(page, '.result-card', 1);
  await esperarTexto(page, '.result-card .is-winner', /Goku/);
  ok('20-21 historial con ganador destacado');

  // 22. Segundo resultado para el mismo duelo (se fuerza desde el navegador; el servidor lo rechaza)
  const idDuelo = dueloUrl.split('/').pop();
  await page.goto(base + '/duelos/nuevo');
  await page.selectOption('#id_peleador_1_id', { label: 'Piccolo (Namekiano)' });
  await page.selectOption('#id_peleador_2_id', { label: 'Vegeta (Príncipe)' });
  await page.fill('#id_fecha', hoyMas(5)); await page.fill('#id_hora', '10:00');
  await page.fill('#id_arena', 'Arena Norte'); await page.fill('#id_ronda', 'Semifinal');
  await page.selectOption('#id_estado', 'en_curso');
  await page.click("button[type=submit]:has-text('Programar duelo')");
  await esperarTexto(page, 'h1', /^Piccolo VS Vegeta$/);
  const segundoUrl = page.url();
  const idDe = async (q) => page.evaluate(async (nombre) => {
    const t = await (await fetch('/peleadores?q=' + nombre)).text(); return (t.match(/peleadores\/(\d+)"/) || [])[1];
  }, q);
  const forzar = async (duelo, ganadorId) => {
    await page.goto(base + '/resultados/nuevo');
    await page.evaluate(([d, g]) => {
      const s = document.getElementById('id_duelo_id'); s.add(new Option('forzado', d)); s.value = d;
      const gan = document.getElementById('id_ganador_id'); gan.add(new Option('forzado', g)); gan.value = g;
    }, [String(duelo), String(ganadorId)]);
    await page.selectOption('#id_tipo_victoria', 'rendicion'); await page.fill('#id_duracion_minutos', '5');
    await page.click("button[type=submit]:has-text('Guardar resultado')");
  };
  await forzar(idDuelo, await idDe('Goku'));
  await esperarTexto(page, '.error-text', /Este duelo ya tiene un resultado registrado/);
  ok('22 segundo resultado rechazado');

  // 23. Ganador ajeno
  await registrar('Krilin', 'Monje', 'Humano', 'ligero', 'intermedio', 38);
  const segundoId = segundoUrl.split('/').pop();
  await forzar(segundoId, await idDe('Krilin'));
  await esperarTexto(page, '.error-text', /El ganador debe ser uno de los dos peleadores del duelo/);
  ok('23 ganador ajeno rechazado');

  // 24-25. Cancelar y comprobar que no admite resultado
  await page.goto(segundoUrl);
  await page.click("button:has-text('Cancelar duelo')");
  await page.click('[data-modal-ok]');
  await esperarTexto(page, '.toast--success', /cancelado/);
  await forzar(segundoId, await idDe('Piccolo'));
  await esperarTexto(page, '.error-text', /duelo cancelado/);
  ok('24-25 duelo cancelado no admite resultado');

  await page.goto(base + '/panel');                      // dashboard con cifras reales
  await esperarTexto(page, '[data-stat=total-peleadores]', /^4$/);
  await esperarTexto(page, '[data-stat=finalizados]', /^1$/);
  await esperarTexto(page, '[data-stat=cancelados]', /^1$/);
  ok('dashboard con cifras reales');

  // 26. Cerrar sesión y acceso posterior bloqueado
  await salir();
  await page.goto(base + '/panel');
  assert.match(page.url(), /\/cuentas\/iniciar-sesion$/);
  ok('26 logout y rutas privadas bloqueadas');

  // Consola limpia: solo los 2 mensajes esperados por los HTTP 403 provocados a propósito
  const inesperados = page.consola.filter((e) => !/status of 403/.test(e));
  assert.deepEqual(inesperados, []);
  assert.equal(page.consola.length - inesperados.length, 2);
  assert.deepEqual(page.fallos, []);
  ok('consola sin errores y sin solicitudes fallidas');
  await page.ctx.close();

  // ==================== RESPONSIVO ====================
  console.log('Diseño responsivo');
  for (const [ancho, alto] of [[375, 812], [768, 1024], [1440, 900]]) {
    const p = await nuevaPagina(navegador, { ancho, alto });
    await iniciarSesion(p, base, 'admin@example.com');
    for (const ruta of ['/', '/panel', '/peleadores', '/peleadores/nuevo', '/duelos', '/duelos/nuevo', '/resultados', '/resultados/nuevo', '/cuentas/perfil']) {
      await p.goto(base + ruta);
      const desborda = await p.evaluate('document.documentElement.scrollWidth > document.documentElement.clientWidth + 1');
      assert.equal(desborda, false, `Desbordamiento horizontal en ${ruta} a ${ancho}px`);
    }
    if (ancho === 375) {
      await p.goto(base + '/panel');
      assert.equal(await p.locator('#main-nav').isVisible(), false);
      await p.click('#menu-toggle');
      await p.locator('#main-nav').waitFor({ state: 'visible' });
      await esperarTexto(p, '#main-nav', /registrar resultado/i);
    }
    assert.deepEqual(p.consola, []); assert.deepEqual(p.fallos, []);
    await p.ctx.close();
    ok(`sin desbordamiento horizontal a ${ancho}px`);
  }

  // ==================== PAGINACIÓN Y ERRORES ====================
  console.log('Paginación y errores');
  for (let i = 0; i < 25; i++) artisan(env, ['tinker', `--execute=App\\Models\\Peleador::create(['nombre'=>'Luchador ${String(i).padStart(2, '0')}','alias'=>'L${i}','procedencia'=>'X','raza'=>'Y','edad'=>20,'categoria'=>'libre','experiencia'=>'maestro','estado'=>'activo']);`]);
  const m = await nuevaPagina(navegador, { ancho: 390, alto: 844 });
  await iniciarSesion(m, base, 'admin@example.com');
  await m.goto(base + '/peleadores');
  await contar(m, 'tbody tr', 10);
  await m.click('.pages >> text=2');
  assert.match(m.url(), /page=2/);
  await m.goto(base + '/ruta-inexistente');
  await esperarTexto(m, '.error-page .code', /404/);
  await m.ctx.close();
  ok('paginación en móvil y página 404');

  console.log(`\n✔ ${pruebas} comprobaciones de navegador OK`);
} catch (e) {
  console.error('\n✘ FALLÓ:', e.message);
  process.exitCode = 1;
} finally {
  await navegador.close();
  srv.detener();
}
