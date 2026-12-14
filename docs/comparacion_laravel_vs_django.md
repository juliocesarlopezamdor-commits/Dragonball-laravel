# Comparación breve de frameworks (material académico)

El proyecto se implementó en **Laravel** (el documento permite elegir Laravel o Django). La etapa 4 del PDF pide «comparar frameworks»; esta tabla es solo documental: **no hay código de otro framework en este repositorio**.

| Aspecto | Laravel (PHP) — lo implementado | Django (Python) |
|---|---|---|
| **Patrón** | MVC: Model – View – Controller | MTV: Model – Template – View |
| **Estructura** | Una aplicación con carpetas por tipo: `app/Models`, `app/Http/Controllers`, `resources/views`, `routes/` | Un *proyecto* compuesto de *apps* reutilizables, cada una con sus modelos, vistas y URLs |
| **Modelos / ORM** | Eloquent (Active Record); relaciones `hasMany`, `belongsTo`; *casts* a Enums de PHP | Django ORM con `QuerySet`; restricciones (`CheckConstraint`) en el modelo |
| **Migraciones** | Se **escriben** con el Schema Builder (`database/migrations`) y se aplican con `artisan migrate` | Se **generan** a partir de los modelos (`makemigrations`) y se aplican con `migrate` |
| **Rutas** | `routes/web.php` con `Route::get/post…`, nombres con `->name()`, *route model binding* (`{peleador}`) | `urls.py` por app con `path()` y nombres de ruta |
| **Controladores / vistas** | Controladores con métodos `index/show/create/store/edit/update/destroy` | Vistas de función o de clase (`ListView`, `CreateView`…) |
| **Plantillas** | Blade (`@extends`, `@foreach`, componentes `<x-…>`); escape automático `{{ }}` | Django Template Language; autoescape |
| **Validación** | `FormRequest` (reglas + mensajes) y `Validator`; los formularios HTML se escriben a mano | `Form/ModelForm` generan campos y validan en servidor |
| **Autenticación** | `Auth` facade, *guards*, `Hash` (bcrypt); starter kits opcionales (aquí se implementó a mano) | `django.contrib.auth` incluido |
| **Autorización** | *Middleware*, *Gates* y *Policies* (aquí, middleware `admin` → 403) | Mixins/decoradores y permisos |
| **Seguridad por defecto** | CSRF (`@csrf`), XSS (Blade), SQLi (Eloquent/PDO), *mass assignment* (`$fillable`), limitador de intentos (`RateLimiter`) | CSRF, XSS, SQLi, clickjacking, validadores de contraseña |
| **Pruebas** | PHPUnit/Pest con `php artisan test`, `RefreshDatabase`, `actingAs()` | `TestCase` con cliente de pruebas |
| **Datos iniciales** | *Seeders* y comandos Artisan (`torneo:cargar-demo`) | *Fixtures* y comandos de gestión |
| **CLI** | `artisan` | `manage.py` |

**Conclusión.** Laravel ofrece una sintaxis expresiva, un ecosistema amplio (Eloquent, Blade, colas, starter kits) y un enfoque convencional MVC; en este proyecto exigió escribir a mano la autenticación y los formularios, a cambio de control total. Ambos frameworks cubren los fundamentos que pide el proyecto: rutas, vistas, modelos y persistencia.
