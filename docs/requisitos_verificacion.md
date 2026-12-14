# Verificación de requisitos

Cada requisito del PDF «Proyecto Dragon Ball» y del prompt maestro, con su evidencia.
Pruebas ejecutadas: `php artisan test` → **98 pruebas, 473 aserciones, todas OK**; `npm run e2e` → **21 comprobaciones de navegador (Chromium real), todas OK**.

## A. Requerimientos funcionales del PDF
| # | Requisito | Estado | Evidencia |
|---|---|---|---|
| M1 | Registrar cuenta (nombre, correo, contraseña) | ✅ | `AutenticacionTest` (hash bcrypt, correo duplicado sin importar mayúsculas, contraseñas inválidas, confirmación distinta, sin escalada de privilegios) |
| M1 | Login con correo y contraseña (cuentas creadas por registro) | ✅ | `AutenticacionTest`; e2e: registro → logout → login |
| M1 | Cerrar sesión de forma segura | ✅ | Solo `POST` con CSRF (GET → 405), sesión invalidada y token regenerado; rutas privadas redirigen a login |
| M1 | Restringir administración a usuarios autenticados y autorizados | ✅ | Middleware `admin`: anónimo → login; usuario normal → **403** en URLs y acciones (`PermisosTest`); e2e |
| M2 | Registrar peleador con los 8 datos | ✅ | `PeleadoresTest` (persistencia, datos incompletos, edad inválida, catálogos, alias único) |
| M2 | Listar, ver, editar | ✅ | búsqueda, 4 filtros, orden, paginación, detalle con récord real |
| M2 | Eliminar o dar de baja | ✅ | Baja lógica + reactivar; eliminar solo sin duelos (FK `RESTRICT` y mensaje); modal de confirmación |
| M3 | Duelo: peleador 1 y 2, fecha, hora, arena, ronda, estado | ✅ | `DuelosTest` |
| M3 | Consultar todos; próximos vs concluidos | ✅ | Pestañas por estado con contadores, filtros (estado, fecha, arena, ronda, búsqueda), orden por fecha/hora |
| M4 | Resultado: ganador, tipo, duración, observaciones, estado final | ✅ | `ResultadosTest` |
| M4 | Ganador ∈ {peleador 1, peleador 2}; sin resultados en duelos cancelados | ✅ | Validado en el modelo (`Resultado::registrar`) **y** por un trigger SQLite (`test_base_de_datos_garantiza_…`) |

## B. Requerimientos técnicos del PDF
| # | Requisito | Estado | Evidencia |
|---|---|---|---|
| 1 | Laravel o Django | ✅ | Laravel 13 |
| 2 | BD relacional | ✅ | SQLite + Eloquent; FK, UNIQUE, índices y triggers (ver `diagrama_er.md`) |
| 3 | Modelos de usuarios, peleadores, duelos y resultados | ✅ | `User`, `Peleador`, `Duelo`, `Resultado` |
| 4 | Rutas y vistas por módulo | ✅ | `routes/web.php`, `resources/views` |
| 5 | Validación en servidor y en el formulario | ✅ | `FormRequest`s + atributos HTML (`required`, `min`, `maxlength`, `type=email/date/time/number`) y JS (contraseñas, peleador ≠ rival, ganador del duelo) |
| 6 | CRUD | ✅ | Peleadores y duelos completos; resultados: crear, consultar, corregir (no se elimina: historial) |
| 7 | Plantillas HTML y CSS consistentes | ✅ | Blade: layout + componentes; `public/css/app.css` |
| 8 | Rutas privadas y administración protegidas | ✅ | `auth` + `admin` en `routes/web.php` |
| 9 | Mensajes de confirmación o error | ✅ | Notificaciones, errores por campo, modales de confirmación |
| 10 | Documentar instalación y ejecución | ✅ | `README.md`, `docs/instalacion.md` |

## C. Entregables del PDF
| Entregable | Estado | Ubicación |
|---|---|---|
| Código fuente Laravel | ✅ | este repositorio |
| Diagrama entidad-relación | ✅ | `docs/diagrama_er.md` (Mermaid), `.png`, `.svg` |
| Capturas de pantalla | ✅ reales | `docs/capturas/` (19 imágenes generadas con `npm run capturas` desde la aplicación en ejecución, con datos de demostración) |
| Documento de instalación | ✅ | `docs/instalacion.md` |
| Comparación de frameworks | ✅ documental | `docs/comparacion_laravel_vs_django.md` |

## D. Reglas del prompt maestro (resumen)
| Regla | Estado | Evidencia |
|---|---|---|
| Dashboard con 8 estadísticas reales | ✅ | `SistemaTest::test_dashboard_estadisticas_reales_y_se_actualizan` |
| Roles: usuario nuevo sin privilegios; admin por comando | ✅ | `test_no_se_puede_elevar_privilegios_por_post`, `test_comando_crear_admin` (`is_admin` no es asignable en masa) |
| Duelo: no consigo mismo / inexistente / inactivo / fecha-hora válidas / arena y ronda no vacías | ✅ | `DuelosTest` |
| Sin combates simultáneos del mismo peleador | ✅ (ventana configurable, 60 min) | `test_conflicto_de_horario_del_mismo_peleador`, `test_duelo_cancelado_libera_el_horario` |
| Zona `America/Mexico_City` | ✅ | `config/app.php`; `test_zona_horaria_ciudad_de_mexico` |
| Transiciones: Prog→Curso/Canc., Curso→Final.(vía resultado)/Canc.; finalizado y cancelado inmutables | ✅ | `DuelosTest` (estados) |
| Resultado 1:1, atómico con el cambio de estado del duelo | ✅ | `test_atomicidad_*` (un fallo simulado no deja nada a medias) |
| Corrección de resultados con revalidación y confirmación | ✅ | `test_correccion_*` |
| Eliminar peleador/duelo sin romper historial | ✅ | FK `RESTRICT` + controladores; `test_no_elimina_*` |
| Datos demo idempotentes | ✅ | `test_demo_idempotente` |
| Seguridad: CSRF, XSS, SQLi, cabeceras, 403/404/419/500 personalizados, `.env.example`, cookies | ✅ | `SistemaTest` (XSS escapado, 500 sin fuga, cabeceras, open-redirect) |
| Interfaz: navegación, formularios, modales, filtros, paginación, mensajes, responsive, consola sin errores, sin solicitudes fallidas | ✅ en Chromium | `npm run e2e` |

## E. Flujo de integración de 28 pasos
| Pasos | Verificado con |
|---|---|
| 1–26 (hasta cerrar sesión) | `tests/e2e/flujo.mjs` (navegador real) |
| 27–28 (reiniciar el servidor y comprobar persistencia en SQLite) | `scripts/capturas.mjs`: detiene y vuelve a arrancar `php artisan serve` y comprueba peleadores, duelos y resultados |

## F. Limitaciones y decisiones (transparencia)
- **Consultar requiere iniciar sesión** (el PDF habla de «usuario registrado normal»); la portada es pública y muestra cifras reales.
- «Combates simultáneos»: dos duelos no cancelados del mismo peleador con menos de `DUELO_VENTANA_MINUTOS` (60) de diferencia de inicio.
- Un duelo programado no puede crearse/editarse con fecha y hora en el pasado.
- La «operación administrativa excepcional» sobre el historial es la **corrección de resultados**; un duelo finalizado no se reabre ni se cancela.
- Las reglas CHECK/triggers de integridad están escritas para **SQLite** (el motor elegido); con otro motor habría que adaptarlas (las validaciones de aplicación y las FK siguen vigentes).
- **No implementado** (fuera del alcance del PDF): recuperación/cambio de contraseña, verificación de correo, subida de fotos, otros idiomas.
- **No probado**: la protección CSRF por pruebas automatizadas (Laravel la desactiva en `phpunit`; se comprobó que los formularios incluyen `_token` y que el navegador real funciona con ella activa), Firefox/Safari, dispositivos físicos (responsivo verificado en Chromium a 375, 390, 768 y 1440 px), lectores de pantalla, carga/concurrencia reales, Windows/macOS (solo Linux, PHP 8.3).
- Las capturas usan datos de demostración sembrados con `DemoCompletoSeeder`.
