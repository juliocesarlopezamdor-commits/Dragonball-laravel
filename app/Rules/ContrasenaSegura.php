<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** Políticas de contraseña: longitud mínima, no solo numérica, no común y no parecida a los datos de la cuenta. */
class ContrasenaSegura implements DataAwareRule, ValidationRule
{
    private array $data = [];

    private const COMUNES = [
        'password', 'password1', 'password123', '12345678', '123456789', '1234567890', 'qwertyui', 'qwerty123', 'qwertyuiop',
        'abc12345', 'iloveyou', 'contrasena', 'contraseña', 'contrasena1', 'admin123', 'administrador', 'letmein1',
        'welcome1', 'monkey123', 'dragonball', 'dragonball1', 'goku1234', 'superman', 'football', 'baseball', '11111111',
        '00000000', 'asdfghjk', 'zxcvbnm1', '87654321', 'internet', 'whatever', 'sunshine', 'trustno1', 'princess',
    ];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $valor = (string) $value;
        if (mb_strlen($valor) < 8) {
            $fail('Esta contraseña es demasiado corta: debe tener al menos 8 caracteres.');

            return;
        }
        if (ctype_digit($valor)) {
            $fail('Esta contraseña es totalmente numérica.');
        }
        if (in_array(mb_strtolower($valor), self::COMUNES, true)) {
            $fail('Esta contraseña es muy común.');
        }
        $parecidos = array_filter([
            strstr((string) ($this->data['email'] ?? ''), '@', true) ?: ($this->data['email'] ?? ''),
            $this->data['nombre'] ?? '',
        ]);
        foreach ($parecidos as $dato) {
            $dato = mb_strtolower((string) $dato);
            if ($dato !== '' && mb_strlen($dato) >= 4) {
                similar_text(mb_strtolower($valor), $dato, $porcentaje);
                if ($porcentaje >= 70 || str_contains(mb_strtolower($valor), $dato)) {
                    $fail('Esta contraseña se parece demasiado a tus datos personales.');
                    break;
                }
            }
        }
    }
}
