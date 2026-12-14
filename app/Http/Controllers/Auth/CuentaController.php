<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistroRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CuentaController extends Controller
{
    public function registroForm()
    {
        return view('auth.register');
    }

    public function registro(RegistroRequest $request)
    {
        $d = $request->validated();
        $usuario = new User(['nombre' => trim($d['nombre']), 'email' => $d['email'], 'password' => $d['password']]);
        $usuario->save(); // is_admin = false por defecto: los registros nuevos nunca son administradores
        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('inicio')->with('success', 'Tu cuenta fue creada y ya iniciaste sesión. ¡Bienvenido al torneo!');
    }

    public function loginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $datos = $request->validate(
            ['email' => ['required', 'email'], 'password' => ['required', 'string']],
            [
                'email.required' => 'Ingresa tu correo electrónico.',
                'email.email' => 'Ingresa un correo electrónico válido.',
                'password.required' => 'Ingresa tu contraseña.',
            ]
        );
        $email = Str::lower(trim($datos['email']));
        $llave = 'login|'.$email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($llave, 5)) {
            $seg = RateLimiter::availableIn($llave);
            throw ValidationException::withMessages(['email' => "Demasiados intentos fallidos. Inténtalo de nuevo en $seg segundos."]);
        }

        $usuario = User::where('email', $email)->first();
        if ($usuario && ! $usuario->is_active && password_verify($datos['password'], $usuario->password)) {
            throw ValidationException::withMessages(['email' => 'Esta cuenta está desactivada. Contacta a un administrador.']);
        }
        if (! Auth::attempt(['email' => $email, 'password' => $datos['password'], 'is_active' => true])) {
            RateLimiter::hit($llave, 60);
            throw ValidationException::withMessages(['email' => 'Correo o contraseña incorrectos. Verifica tus datos e inténtalo de nuevo.']);
        }
        RateLimiter::clear($llave);
        $request->session()->regenerate(); // protege contra fijación de sesión
        $usuario = Auth::user();

        return redirect()->intended($usuario->esAdministrador() ? route('dashboard') : route('inicio'))
            ->with('success', '¡Bienvenido, '.$usuario->nombreCorto().'!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('inicio')->with('info', 'Cerraste sesión correctamente.');
    }

    public function perfil()
    {
        return view('auth.profile');
    }

    public function actualizarPerfil(Request $request)
    {
        $d = $request->validate(['nombre' => ['required', 'string', 'max:150']], ['nombre.required' => 'El nombre no puede estar vacío.']);
        $request->user()->update(['nombre' => trim($d['nombre'])]);

        return redirect()->route('perfil')->with('success', 'Tu perfil se actualizó correctamente.');
    }
}
