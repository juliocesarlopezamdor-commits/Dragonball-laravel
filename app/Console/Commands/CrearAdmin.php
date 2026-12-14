<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Rules\ContrasenaSegura;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CrearAdmin extends Command
{
    protected $signature = 'torneo:crear-admin {email : Correo electrónico} {nombre : Nombre completo (entre comillas)} {--password= : Contraseña (si se omite, se pide de forma oculta)}';

    protected $description = 'Crea un administrador (o promueve a una cuenta existente). Es el único procedimiento para crear administradores.';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $nombre = trim($this->argument('nombre'));
        $existente = User::where('email', $email)->first();

        if ($existente) {
            if (! $this->confirm("Ya existe una cuenta con $email. ¿Promoverla a administrador?")) {
                return self::FAILURE;
            }
            $existente->forceFill(['is_admin' => true, 'is_active' => true])->save();
            $this->info("La cuenta $email ahora es administradora.");

            return self::SUCCESS;
        }

        $password = $this->option('password') ?: $this->secret('Contraseña');
        if (! $this->option('password') && $password !== $this->secret('Confirmar contraseña')) {
            $this->error('Las contraseñas no coinciden.');

            return self::FAILURE;
        }
        $v = Validator::make(
            compact('email', 'nombre', 'password'),
            ['email' => ['required', 'email'], 'nombre' => ['required', 'max:150'], 'password' => ['required', new ContrasenaSegura]]
        );
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }
        $usuario = new User(['nombre' => $nombre, 'email' => $email, 'password' => $password]);
        $usuario->forceFill(['is_admin' => true])->save();
        $this->info("Administrador creado: $email");

        return self::SUCCESS;
    }
}
