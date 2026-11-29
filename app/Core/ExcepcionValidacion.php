<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class ExcepcionValidacion extends RuntimeException
{
    public ?array $existente = null;

    public function __construct(private array $errores, string $mensaje = 'Revise los datos marcados en el formulario.')
    {
        parent::__construct($mensaje, 422);
    }

    public function errores(): array
    {
        return $this->errores;
    }

    public static function campo(string $campo, string $mensaje): self
    {
        return new self([$campo => $mensaje], $mensaje);
    }
}
