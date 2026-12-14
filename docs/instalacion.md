# Instalación y ejecución

Guía para reproducir el proyecto en una computadora nueva (Linux, macOS o Windows).

## 1. Requisitos previos
- **PHP 8.3 o superior** con las extensiones `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `curl` (vienen activas en las distribuciones habituales; en Linux: `sudo apt install php8.3-cli php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip`).
- **Composer 2** (https://getcomposer.org).
- Un navegador moderno. **No** se requiere Node para usar la aplicación ni internet para ejecutarla (iconos y fuentes son locales), ni Docker, ni servicios de pago.
- Opcional, solo para las pruebas de navegador y las capturas: Node 18+.

## 2. Versiones utilizadas
| Componente | Versión |
|---|---|
| PHP | 8.3 |
| Laravel | 13.x (`laravel/framework ^13.17`, fijada en `composer.lock`) |
| Base de datos | SQLite 3 |
| Pruebas | PHPUnit 12 (`php artisan test`) |
| Iconos | [Lucide](https://lucide.dev) (licencia ISC), sprite SVG local `public/img/icons.svg` |
| Solo pruebas de navegador | Playwright ≥ 1.45 + Chromium |

## 3. Dependencias
```bash
cd dragonball_laravel
composer install
```

## 4. Variables de entorno y clave de la aplicación
```bash
cp .env.example .env              # Windows: copy .env.example .env
php artisan key:generate
```
Para desarrollo basta dejar `APP_DEBUG=true`. En producción usa `APP_DEBUG=false` (ver sección 13).

## 5. Base de datos y migraciones
```bash
touch database/database.sqlite    # Windows: type nul > database\database.sqlite
php artisan migrate
```
Crea las tablas `users`, `peleadores`, `duelos` y `resultados` con sus claves foráneas, índices y reglas de integridad.

## 6. Crear un administrador
Los usuarios que se registran desde la web son **usuarios normales** (solo consulta). Un administrador se crea únicamente por terminal:
```bash
php artisan torneo:crear-admin admin@correo.com "Nombre Apellido"
# pedirá la contraseña de forma oculta (también: --password=...). Aplica las políticas de contraseña.
```
Si el correo ya existe, el comando ofrece promover esa cuenta a administrador.

## 7. Datos de ejemplo (opcional)
```bash
php artisan torneo:cargar-demo
```
Carga 6 peleadores de **demostración** (Goku, Vegeta, Piccolo, Gohan, Krilin, Trunks). Se puede repetir sin crear duplicados (se identifican por alias).
Para una demo completa (usuarios, duelos y resultados): `php artisan db:seed --class=DemoCompletoSeeder` (crea `admin@demo.test` y `usuario@demo.test`, contraseña `Torneo#Demo2026`; **solo para demostraciones**).

## 8. Ejecutar el servidor
```bash
php artisan serve
```

## 9. Abrir en el navegador
http://127.0.0.1:8000/

## 10. Pruebas
```bash
php artisan test            # 98 pruebas de servidor (base SQLite en memoria; no tocan tus datos)
```
Pruebas de navegador (opcionales; abren un Chromium real contra una base temporal):
```bash
npm install
npx playwright install chromium     # o: export PLAYWRIGHT_CHROMIUM_PATH=/ruta/a/chromium
npm run e2e                         # flujo completo + responsivo + paginación + errores
npm run capturas                    # regenera docs/capturas/ y verifica la persistencia al reiniciar el servidor
```

## 11. Estructura del proyecto
```
dragonball_laravel/
├── app/
│   ├── Enums/                 Categoria, Experiencia, EstadoPeleador, EstadoDuelo, TipoVictoria
│   ├── Models/                User, Peleador, Duelo (estados y horarios), Resultado (registro atómico)
│   ├── Http/Controllers/      Inicio (home+dashboard), Auth/CuentaController, Peleador, Duelo, Resultado
│   ├── Http/Requests/         RegistroRequest, PeleadorRequest, DueloRequest, ResultadoRequest (validación)
│   ├── Http/Middleware/       SoloAdministradores (403), CuentaActiva, CabecerasSeguras
│   ├── Rules/ContrasenaSegura.php
│   └── Console/Commands/      torneo:crear-admin, torneo:cargar-demo
├── bootstrap/app.php          alias de middleware y redirecciones
├── config/                    app.php (zona horaria/idioma), torneo.php (ventana de horarios)
├── database/migrations/       users, peleadores, duelos, resultados (+ triggers SQLite)
├── database/seeders/          DatabaseSeeder, DemoCompletoSeeder
├── lang/es/                   mensajes en español
├── public/                    css/app.css, js/app.js, fonts/ (Saiyan Sans), img/ (esfera, favicon, sprite Lucide, ilustraciones/), personajes/ (imágenes de los personajes de demostración), uploads/peleadores/ (imágenes subidas o descargadas de la API)
├── resources/views/           layouts/app, components/ (icon, badge, campo, versus, mensajes…),
│                              auth/, peleadores/, duelos/, resultados/, errors/ (403, 404, 419, 500, 503)
├── routes/web.php
├── tests/Feature/             AutenticacionTest, PermisosTest, PeleadoresTest, DuelosTest, ResultadosTest, SistemaTest
├── tests/e2e/ · scripts/      pruebas de navegador y generador de capturas (Node + Playwright)
└── docs/                      diagrama_er.md/.png/.svg, instalacion.md, requisitos_verificacion.md, comparacion_laravel_vs_django.md, capturas/
```

## 12. Rutas
Ver tabla en el `README.md` o ejecutar `php artisan route:list`.

## 13. Producción (resumen)
1. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tu-dominio`, `SESSION_SECURE_COOKIE=true` (con HTTPS).
2. `composer install --no-dev --optimize-autoloader`
3. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
4. Servir `public/` con Nginx/Apache + PHP-FPM (apuntando el *document root* a `public/`); `php artisan serve` es solo para desarrollo.
5. Permisos de escritura para `storage/` y `bootstrap/cache/`, y para `database/database.sqlite` y su carpeta.

## 14. Solución de problemas
| Síntoma | Solución |
|---|---|
| `No application encryption key has been specified` | `php artisan key:generate` |
| `could not find driver` | Instala/activa `php-sqlite3` y `php-pdo-sqlite` (`php -m \| grep sqlite`). |
| `Database file ... does not exist` | `touch database/database.sqlite` y `php artisan migrate`. |
| `Vendor autoload not found` | `composer install` |
| 419 «Formulario expirado» | Recarga la página (el token CSRF expiró); verifica `SESSION_DOMAIN`/cookies. |
| `Permission denied` en `storage/` | `chmod -R ug+rwX storage bootstrap/cache` |
| Cambié `.env` y no se refleja | `php artisan config:clear` |
| No puedo iniciar sesión tras registrarme | Usa el **correo** y la contraseña; 5 intentos fallidos bloquean 60 s esa combinación correo+IP. |
| «No hay duelos en curso» al registrar resultado | Primero **inicia** el duelo programado («Iniciar combate»). |
| Puerto ocupado | `php artisan serve --port=8001` |
