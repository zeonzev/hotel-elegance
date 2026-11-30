<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseDatos;
use App\Core\ExcepcionHttp;
use App\Core\Respuesta;
use App\Servicios\HabitacionServicio;

final class LimpiezaController extends Controlador
{
    public function index(): Respuesta
    {
        $llegadas = [];
        foreach (BaseDatos::filas(
            "SELECT d.id_habitacion, r.codigo, CONCAT(h.nombres, ' ', h.apellidos) AS huesped
               FROM reserva r JOIN detalle_reserva d ON d.id_reserva = r.id_reserva JOIN huesped h ON h.id_huesped = r.id_huesped
              WHERE r.estado IN ('PENDIENTE', 'CONFIRMADA') AND r.fecha_ingreso = CURDATE() AND d.id_habitacion IS NOT NULL"
        ) as $l) {
            $llegadas[(int) $l['id_habitacion']] = $l;
        }

        $porLimpiar = BaseDatos::filas(
            "SELECT h.id_habitacion, h.numero, h.piso, c.nombre AS categoria,
                    (SELECT MAX(he.fecha) FROM historial_estado_habitacion he
                      WHERE he.id_habitacion = h.id_habitacion AND he.estado_nuevo = 'LIMPIEZA') AS desde
               FROM habitacion h JOIN categoria_habitacion c ON c.id_categoria = h.id_categoria
              WHERE h.estado = 'LIMPIEZA' AND h.eliminado = 0 ORDER BY h.piso, h.numero"
        );
        foreach ($porLimpiar as &$h) {
            $h['llegada'] = $llegadas[(int) $h['id_habitacion']] ?? null;
        }
        unset($h);
        usort($porLimpiar, fn ($a, $b) => [$b['llegada'] !== null, $a['numero']] <=> [$a['llegada'] !== null, $b['numero']]);

        $salidas = BaseDatos::filas(
            "SELECT h.id_habitacion, h.numero, h.piso, r.id_reserva, r.codigo, CONCAT(hu.nombres, ' ', hu.apellidos) AS huesped
               FROM reserva r JOIN detalle_reserva d ON d.id_reserva = r.id_reserva
               JOIN habitacion h ON h.id_habitacion = d.id_habitacion JOIN huesped hu ON hu.id_huesped = r.id_huesped
              WHERE r.estado = 'EN_CURSO' AND r.fecha_salida <= CURDATE() ORDER BY h.numero"
        );

        $disponibles = BaseDatos::filas(
            "SELECT h.id_habitacion, h.numero, h.piso, c.nombre AS categoria
               FROM habitacion h JOIN categoria_habitacion c ON c.id_categoria = h.id_categoria
              WHERE h.estado = 'DISPONIBLE' AND h.eliminado = 0 ORDER BY h.piso, h.numero"
        );
        foreach ($disponibles as &$h) {
            $h['llegada'] = $llegadas[(int) $h['id_habitacion']] ?? null;
        }
        unset($h);

        $hechas = BaseDatos::filas(
            "SELECT he.fecha, h.numero, u.nombre_usuario
               FROM historial_estado_habitacion he JOIN habitacion h ON h.id_habitacion = he.id_habitacion
               LEFT JOIN usuario u ON u.id_usuario = he.id_usuario
              WHERE he.estado_anterior = 'LIMPIEZA' AND he.estado_nuevo = 'DISPONIBLE' AND DATE(he.fecha) = CURDATE()
              ORDER BY he.fecha DESC"
        );

        return $this->vista('limpieza/index', [
            'titulo' => 'Limpieza', 'porLimpiar' => $porLimpiar, 'salidas' => $salidas,
            'disponibles' => $disponibles, 'hechas' => $hechas,
            'mantenimiento' => (int) BaseDatos::valor("SELECT COUNT(*) FROM habitacion WHERE estado = 'MANTENIMIENTO' AND eliminado = 0"),
        ]);
    }

    public function terminar(string $id): Respuesta
    {
        $h = $this->habitacion((int) $id, 'LIMPIEZA');
        HabitacionServicio::cambiarEstado((int) $id, 'DISPONIBLE', 'Limpieza terminada');
        $this->bitacora('Habitaciones', 'Limpieza terminada', 'Habitación ' . $h['numero']);
        return $this->volver("Habitación {$h['numero']} lista para recibir huéspedes.");
    }

    public function enviar(string $id): Respuesta
    {
        $h = $this->habitacion((int) $id, 'DISPONIBLE');
        HabitacionServicio::cambiarEstado((int) $id, 'LIMPIEZA', 'Enviada a limpieza desde el tablero');
        return $this->volver("Habitación {$h['numero']} enviada a limpieza.", 'info');
    }

    private function habitacion(int $id, string $estado): array
    {
        $h = BaseDatos::fila('SELECT id_habitacion, numero, estado FROM habitacion WHERE id_habitacion = ? AND eliminado = 0', [$id]) ?? throw new ExcepcionHttp(404);
        if ($h['estado'] !== $estado) {
            throw \App\Core\ExcepcionValidacion::campo('estado', "La habitación {$h['numero']} ya no está en " . strtolower($estado) . '.');
        }
        return $h;
    }
}
