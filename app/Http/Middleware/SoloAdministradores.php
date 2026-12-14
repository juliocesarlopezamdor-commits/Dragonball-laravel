<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Anónimo -> inicio de sesión; usuario normal -> HTTP 403; administrador -> continúa.
 * Se aplica en el backend: ocultar botones no basta.
 */
class SoloAdministradores
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();
        if (! $usuario) {
            return redirect()->guest(route('login'));
        }
        if (! $usuario->esAdministrador()) {
            abort(403, 'Necesitas permisos de administrador para realizar esta acción.');
        }

        return $next($request);
    }
}
