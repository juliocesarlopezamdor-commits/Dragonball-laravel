<?php

namespace App\Exceptions;

use RuntimeException;

/** Se lanza cuando una operación viola una regla del torneo (transición inválida, peleador inactivo, etc.). */
class ReglaDeNegocioException extends RuntimeException
{
}
