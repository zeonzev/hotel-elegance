<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Respuesta;
use App\Core\Solicitud;
use App\Servicios\ClienteServicio;

// Ingreso y registro de clientes: si ya ingresó, va directo a su cuenta
final class ClienteInvitado implements Middleware
{
    public function manejar(Solicitud $solicitud, callable $siguiente, ?string $argumento = null): Respuesta
    {
        if (ClienteServicio::actual() !== null) {
            return Respuesta::redirigir('/cuenta');
        }
        return $siguiente($solicitud);
    }
}
