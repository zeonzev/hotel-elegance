<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Respuesta;
use App\Servicios\PapeleraServicio;

final class PapeleraController extends Controlador
{
    public function index(): Respuesta
    {
        $tipo = (string) $this->solicitud->consulta('tipo', '');
        if (!isset(PapeleraServicio::TIPOS[$tipo])) {
            $tipo = '';
        }
        return $this->vista('papelera/index', [
            'titulo' => 'Papelera', 'tipo' => $tipo, 'registros' => PapeleraServicio::listar($tipo),
            'conteos' => PapeleraServicio::conteos(),
        ]);
    }

    public function restaurar(string $tabla, string $id): Respuesta
    {
        return $this->volver(PapeleraServicio::restaurar($tabla, (int) $id));
    }
}
