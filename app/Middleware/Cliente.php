<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Respuesta;
use App\Core\Sesion;
use App\Core\Solicitud;
use App\Servicios\ClienteServicio;

// Rutas de «Mi cuenta»: exigen que el cliente haya ingresado
final class Cliente implements Middleware
{
    public function manejar(Solicitud $solicitud, callable $siguiente, ?string $argumento = null): Respuesta
    {
        if (ClienteServicio::actual() === null) {
            Sesion::flash('info', 'Ingrese a su cuenta para continuar.');
            if ($solicitud->metodo() === 'GET') {
                Sesion::establecer('url_deseada_cliente', $solicitud->ruta());
            }
            return Respuesta::redirigir('/cuenta/ingresar');
        }
        return $siguiente($solicitud);
    }
}
