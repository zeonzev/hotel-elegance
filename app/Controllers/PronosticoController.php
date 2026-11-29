<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Respuesta;
use App\Servicios\PronosticoServicio;

final class PronosticoController extends Controlador
{
    public function index(): Respuesta
    {
        $dias = in_array($this->entero('dias', 30), [14, 30, 60], true) ? $this->entero('dias', 30) : 30;
        return $this->vista('pronostico/index', ['titulo' => 'Pronóstico de ocupación', 'dias' => $dias] + PronosticoServicio::calcular($dias));
    }
}
