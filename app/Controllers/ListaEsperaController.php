<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Autenticacion;
use App\Core\BaseDatos;
use App\Core\ExcepcionHttp;
use App\Core\ExcepcionValidacion;
use App\Core\Respuesta;
use App\Servicios\DisponibilidadServicio;

final class ListaEsperaController extends Controlador
{
    public function index(): Respuesta
    {
        $verTodas = $this->solicitud->consulta('ver') === 'todas';
        $filas = BaseDatos::filas(
            "SELECT le.*, CONCAT(h.nombres, ' ', h.apellidos) AS huesped, h.nro_documento, h.telefono,
                    c.nombre AS categoria, r.codigo, u.nombre_usuario
               FROM lista_espera le
               JOIN huesped h ON h.id_huesped = le.id_huesped
               JOIN categoria_habitacion c ON c.id_categoria = le.id_categoria
               LEFT JOIN reserva r ON r.id_reserva = le.id_reserva
               LEFT JOIN usuario u ON u.id_usuario = le.id_usuario
              WHERE " . ($verTodas ? '1 = 1' : "le.estado IN ('EN_ESPERA', 'AVISAR') AND le.fecha_salida > CURDATE()") . "
              ORDER BY le.estado = 'AVISAR' DESC, le.fecha_ingreso, le.fecha_registro"
        );
        foreach ($filas as &$f) {
            $f['libres'] = 0;
            if (in_array($f['estado'], ['EN_ESPERA', 'AVISAR'], true) && $f['fecha_salida'] > date('Y-m-d')) {
                $desde = max($f['fecha_ingreso'], date('Y-m-d'));
                $f['libres'] = count(DisponibilidadServicio::habitacionesDisponibles($desde, $f['fecha_salida'], (int) $f['id_categoria']));
            }
        }
        unset($f);
        return $this->vista('espera/index', [
            'titulo' => 'Lista de espera', 'filas' => $filas, 'verTodas' => $verTodas,
            'categorias' => BaseDatos::filas('SELECT id_categoria, nombre FROM categoria_habitacion WHERE estado = 1 ORDER BY tarifa_base'),
        ]);
    }

    public function guardar(): Respuesta
    {
        $d = $this->validar([
            'nro_documento' => 'requerido|documento', 'id_categoria' => 'requerido|entero',
            'fecha_ingreso' => 'requerido|fecha', 'fecha_salida' => 'requerido|fecha|despues:fecha_ingreso',
            'cantidad_personas' => 'requerido|entero|minimo:1|maximo:8', 'observaciones' => 'opcional|max:255',
        ], ['nro_documento' => 'documento del huésped', 'id_categoria' => 'categoría']);
        if ($d['fecha_ingreso'] < date('Y-m-d')) {
            throw ExcepcionValidacion::campo('fecha_ingreso', 'La fecha de ingreso no puede ser anterior a hoy.');
        }
        $huesped = BaseDatos::fila('SELECT id_huesped, nombres, apellidos FROM huesped WHERE nro_documento = ? LIMIT 1', [strtoupper((string) $d['nro_documento'])]);
        if (!$huesped) {
            throw ExcepcionValidacion::campo('nro_documento', 'No hay un huésped con ese documento. Regístrelo primero en Huéspedes.');
        }
        BaseDatos::insertar('lista_espera', [
            'id_huesped' => (int) $huesped['id_huesped'], 'id_categoria' => (int) $d['id_categoria'],
            'fecha_ingreso' => $d['fecha_ingreso'], 'fecha_salida' => $d['fecha_salida'],
            'cantidad_personas' => (int) $d['cantidad_personas'], 'observaciones' => $d['observaciones'] ?: null,
            'id_usuario' => Autenticacion::id(),
        ]);
        $this->bitacora('Reservas', 'Agregar a lista de espera', "{$huesped['nombres']} {$huesped['apellidos']} · " . fecha((string) $d['fecha_ingreso']) . ' al ' . fecha((string) $d['fecha_salida']));
        return $this->redirigir('/panel/lista-espera', "{$huesped['nombres']} {$huesped['apellidos']} quedó en la lista de espera.");
    }

    public function atender(string $id): Respuesta
    {
        $f = $this->registro((int) $id);
        return $this->redirigir('/panel/reservas/nueva?' . http_build_query([
            'huesped' => $f['id_huesped'], 'ingreso' => max($f['fecha_ingreso'], date('Y-m-d')), 'salida' => $f['fecha_salida'], 'espera' => $f['id_espera'],
        ]));
    }

    public function descartar(string $id): Respuesta
    {
        $this->registro((int) $id);
        BaseDatos::actualizar('lista_espera', ['estado' => 'DESCARTADA'], 'id_espera = :id', ['id' => (int) $id]);
        return $this->volver('Se quitó de la lista de espera.', 'info');
    }

    public function eliminar(string $id): Respuesta
    {
        BaseDatos::fila('SELECT 1 FROM lista_espera WHERE id_espera = ?', [(int) $id]) ?? throw new ExcepcionHttp(404);
        BaseDatos::consulta('DELETE FROM lista_espera WHERE id_espera = ?', [(int) $id]);
        $this->bitacora('Reservas', 'Eliminar de lista de espera', 'Registro #' . $id);
        return $this->volver('Registro eliminado.');
    }

    private function registro(int $id): array
    {
        $f = BaseDatos::fila('SELECT * FROM lista_espera WHERE id_espera = ?', [$id]) ?? throw new ExcepcionHttp(404);
        if (!in_array($f['estado'], ['EN_ESPERA', 'AVISAR'], true)) {
            throw ExcepcionValidacion::campo('estado', 'Ese registro ya no está en espera.');
        }
        return $f;
    }
}
