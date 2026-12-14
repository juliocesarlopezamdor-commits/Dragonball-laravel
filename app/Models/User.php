<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['nombre', 'email', 'password'];

    protected $attributes = ['is_admin' => false, 'is_active' => true];

    // is_admin / is_active NO son asignables en masa: un usuario no puede elevar sus privilegios por formulario.
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function setEmailAttribute(string $valor): void
    {
        $this->attributes['email'] = mb_strtolower(trim($valor));
    }

    public function esAdministrador(): bool
    {
        return $this->is_active && $this->is_admin;
    }

    public function nombreCorto(): string
    {
        return explode(' ', trim($this->nombre))[0] ?: $this->email;
    }

    public function inicial(): string
    {
        return mb_strtoupper(mb_substr($this->nombre, 0, 1));
    }
}
