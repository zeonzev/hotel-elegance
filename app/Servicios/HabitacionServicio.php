<?php

declare(strict_types=1);

namespace App\Servicios;

use App\Core\Autenticacion;
use App\Core\BaseDatos;
use App\Core\ExcepcionValidacion;

/**
 * CU-10 Actualizar estado de habitación, con historial (historial_estado_habitacion).
 * Lo usan también el check-in (OCUPADA) y el check-out (DISPONIBLE / LIMPIEZA).
 */
final class HabitacionServicio
{
    public const ESTADOS = ['DISPONIBLE', 'OCUPADA', 'LIMPIEZA', 'MANTENIMIENTO'];

    /**
     * Cambia el estado y deja el registro en el historial.
     * Devuelve false si el estado elegido es igual al actual (flujo 2a: no hay cambios).
     */
    public static function cambiarEstado(int $idHabitacion, string $nuevo, ?string $motivo = null, bool $desdeRecepcion = false): bool
    {
        // Las validaciones y el cambio los hace el procedimiento almacenado;
        // el historial lo escribe el disparador trg_habitacion_historial.
        $resultado = BaseDatos::llamar('sp_cambiar_estado_habitacion', [
            $idHabitacion, $nuevo, $motivo ? mb_substr($motivo, 0, 255) : null, Autenticacion::id(), $desdeRecepcion ? 1 : 0,
        ], 'estado');
        return (int) ($resultado[0]['cambiado'] ?? 0) === 1;
    }

    public static function estadiaAbierta(int $idHabitacion): ?array
    {
        return BaseDatos::fila(
            "SELECT r.id_reserva, r.codigo, r.fecha_salida, CONCAT(h.nombres, ' ', h.apellidos) AS huesped
               FROM vw_reserva r
               JOIN detalle_reserva d ON d.id_reserva = r.id_reserva
               JOIN vw_huesped h ON h.id_huesped = r.id_huesped
              WHERE d.id_habitacion = ? AND r.estado = 'EN_CURSO' LIMIT 1",
            [$idHabitacion]
        );
    }

    public static function reservasFuturas(int $idHabitacion): int
    {
        return (int) BaseDatos::valor(
            "SELECT COUNT(*) FROM detalle_reserva d JOIN vw_reserva r ON r.id_reserva = d.id_reserva
              WHERE d.id_habitacion = ? AND r.estado IN ('PENDIENTE', 'CONFIRMADA') AND r.fecha_salida > CURDATE()",
            [$idHabitacion]
        );
    }
}
