# Dragon Ball — Sistema de Torneos de Artes Marciales (Laravel)

Aplicación web **Laravel 13 + SQLite** para gestionar un torneo de artes marciales inspirado en Dragon Ball: usuarios con roles, peleadores, duelos y resultados, con validaciones, permisos en el backend, persistencia real y diseño responsivo.
Proyecto académico basado en el documento «Proyecto Dragon Ball».

![Dashboard](docs/capturas/04_dashboard.png)

> **Diseño visual:** estética de página de manga (papel con trama de puntos, tinta negra, paneles con sombra dura y naranja de gi). Los títulos y la marca usan la tipografía **Saiyan Sans** (`public/fonts/`, freeware de Ben Palmer, ver `public/fonts/LEEME-SaiyanSans.txt`); como solo trae letras, los acentos y las cifras caen en una negrita del sistema. Las esferas de 1 a 7 estrellas, el radar, la cápsula, el pergamino, la arena, la onda de energía y el fondo de portada son SVG originales con sombreado en capas (`node scripts/generar_ilustraciones.mjs`); Shenlong y la nube voladora son las imágenes aportadas para el proyecto (`public/img/ilustraciones/*.webp`).
>
> **Imágenes de los peleadores (API de Dragon Ball):** al registrar un peleador sin imagen propia, el sistema busca al personaje en <https://www.dragonball-api.com/api> comparando nombre, alias, raza y procedencia (con sinónimos como Krilin/Krillin y sin asignar nada si la coincidencia es ambigua), descarga su imagen y la guarda en `public/uploads/peleadores/`. La búsqueda se hace en el servidor contra la lista completa de personajes (en caché 12 h), así que los datos del peleador no salen a la red; solo se descargan imágenes `https` del host `dragonball-api.com`, sin redirecciones, de máximo 5 MB y verificando que sean WebP/PNG/JPEG. Si la API falla o no hay coincidencia, el peleador se registra igual con un retrato ilustrado generado (`app/Support/Retrato.php`). El administrador también puede subir su propia imagen (JPG/PNG/WebP, máx. 2 MB, mínimo 100×100 px, sin SVG), que tiene prioridad, o usar el botón «Buscar imagen en la API» del detalle del peleador.
>
> Los 6 peleadores de demostración traen su imagen incluida en `public/img/personajes/`, por lo que funcionan sin red. Para completar peleadores ya registrados: `php artisan torneo:imagenes-api` (`--forzar` reemplaza las existentes). Para desactivar la consulta a la API: `TORNEO_API_IMAGENES=false` en `.env`. Requiere `php artisan migrate` (columna `imagen`).

## Inicio rápido
```bash
composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan torneo:crear-admin admin@correo.com "Tu Nombre"   # crea el administrador (pide la contraseña)
php artisan torneo:cargar-demo                                 # opcional: 6 peleadores de demostración
php artisan serve                                              # http://127.0.0.1:8000/
```
Guía completa, versiones y solución de problemas: [`docs/instalacion.md`](docs/instalacion.md).

## Funcionalidades
- **Cuentas:** registro (nombre, correo, contraseña con políticas), login por correo, logout por POST con CSRF, perfil. Hash bcrypt, sesión regenerada al entrar, bloqueo de 60 s tras 5 intentos fallidos.
- **Roles:** *Administrador* (gestiona todo) y *usuario registrado* (solo consulta). Los registros nuevos nunca son administradores; la protección está en el backend (middleware `admin`: 403 en acceso directo por URL o por POST).
- **Peleadores:** CRUD, búsqueda por nombre/alias, filtros (raza, categoría, experiencia, estado), orden, paginación, detalle con récord calculado, **baja lógica** y reactivación; eliminación definitiva solo si no tiene duelos (`restrictOnDelete`).
- **Duelos:** programación con validaciones (no contra sí mismo, solo peleadores activos, sin combates simultáneos, zona `America/Mexico_City`), estados *programado → en curso → finalizado / cancelado* con reglas de transición, filtros por estado/fecha/arena/ronda.
- **Resultados:** ganador (solo uno de los dos contendientes), tipo de victoria, duración, observaciones; relación 1:1 con el duelo; registro y cambio de estado en **una transacción atómica**; corrección administrativa con confirmación.
- **Dashboard** administrativo con estadísticas calculadas en vivo con Eloquent.
- **Interfaz** oscura con identidad de torneo (naranja/dorado/azul), tablas que se apilan en móvil, modales de confirmación, notificaciones, estados vacíos, páginas 403/404/419/500.

## Rutas principales
| Ruta | Nombre | Acceso |
|---|---|---|
| `/` | `inicio` | público |
| `/panel` | `dashboard` | administrador |
| `/cuentas/registro` · `/cuentas/iniciar-sesion` · `/cuentas/cerrar-sesion` (POST) · `/cuentas/perfil` | `registro` · `login` · `logout` · `perfil` | invitado / autenticado |
| `/peleadores` · `/peleadores/{id}` | `peleadores.index` · `peleadores.show` | autenticado |
| `/peleadores/nuevo` · `{id}/editar` · `POST {id}/baja` · `POST {id}/reactivar` · `DELETE {id}` | `peleadores.create/edit/baja/reactivar/destroy` | administrador |
| `/duelos` · `/duelos/{id}` | `duelos.index` · `duelos.show` | autenticado |
| `/duelos/nuevo` · `{id}/editar` · `POST {id}/iniciar` · `POST {id}/cancelar` · `DELETE {id}` | `duelos.create/edit/iniciar/cancelar/destroy` | administrador |
| `/resultados` | `resultados.index` | autenticado |
| `/resultados/nuevo` · `/resultados/{id}/editar` | `resultados.create` · `resultados.edit` | administrador |

Las acciones destructivas o de cambio de estado solo aceptan `POST`/`PUT`/`DELETE` (con CSRF); un `GET` a esas URLs responde 405.

## Modelo de datos
`users` · `peleadores` · `duelos` (2 FK a peleadores) · `resultados` (1:1 con duelos, FK al ganador). Diagrama: [`docs/diagrama_er.md`](docs/diagrama_er.md) (también `.png` y `.svg`).

## Pruebas
```bash
php artisan test        # 98 pruebas de servidor
npm install && npx playwright install chromium && npm run e2e   # 21 comprobaciones de navegador (opcional)
```

## Documentación
- [`docs/instalacion.md`](docs/instalacion.md) — instalación y ejecución
- [`docs/diagrama_er.md`](docs/diagrama_er.md) — diagrama entidad-relación
- [`docs/requisitos_verificacion.md`](docs/requisitos_verificacion.md) — cumplimiento requisito por requisito y limitaciones
- [`docs/comparacion_laravel_vs_django.md`](docs/comparacion_laravel_vs_django.md) — comparación académica (solo documental)
- [`docs/capturas/`](docs/capturas) — capturas reales (regenerables con `npm run capturas`)

*Proyecto académico; Dragon Ball es propiedad de sus titulares. No se usan imágenes protegidas: las ilustraciones SVG son originales, los iconos son Lucide (ISC) y las imágenes de los personajes provienen de la API pública dragonball-api.com; la tipografía Saiyan Sans es freeware de Ben Palmer. Los peleadores cargados son datos de demostración.*
# Dragonball-laravel
