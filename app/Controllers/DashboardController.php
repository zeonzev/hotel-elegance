<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Respuesta;
use App\Servicios\DashboardServicio;
use App\Servicios\ReservaServicio;

final class DashboardController extends Controlador
{
    public function index(): Respuesta
    {
        ReservaServicio::procesarNoShowVencidos();
        return $this->vista('dashboard/index', ['titulo' => 'Dashboard'] + DashboardServicio::datos());
    }
}
