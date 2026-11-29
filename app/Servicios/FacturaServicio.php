<?php

declare(strict_types=1);

namespace App\Servicios;

use App\Core\Autenticacion;
use App\Core\BaseDatos;
use App\Core\ExcepcionHttp;
use App\Core\Paginador;

/**
 * Gestión de pagos y facturas.
 *
 * La emisión y la anulación las hacen los procedimientos almacenados
 * sp_emitir_factura y sp_anular_factura. Los disparadores impiden borrar una
 * factura o modificarla después de emitida.
 */
final class FacturaServicio
{
    public const CONCEPTOS_PAGO = ['ANTICIPO' => 'Anticipo', 'HOSPEDAJE' => 'Hospedaje', 'CONSUMO' => 'Consumo', 'PENALIDAD' => 'Penalidad'];

    /** CU-16: emite la factura de una reserva finalizada. Devuelve id_factura, numero y total. */
    public static function emitir(int $idReserva, string $nitCi, string $razonSocial): array
    {
        $fila = BaseDatos::llamar('sp_emitir_factura', [
            $idReserva, mb_substr(trim($nitCi), 0, 20), mb_substr(trim($razonSocial), 0, 120), Autenticacion::id(),
        ], 'nit_ci');
        BitacoraServicio::registrar('Facturas', 'Emitir factura', "Factura {$fila[0]['numero']} por " . bs($fila[0]['total']) . " · NIT/CI $nitCi");
        return $fila[0];
    }

    /** Anula una factura vigente (la bitácora la escribe el disparador trg_factura_anulada_bitacora). */
    public static function anular(int $idFactura, string $motivo): array
    {
        return BaseDatos::llamar('sp_anular_factura', [$idFactura, mb_substr(trim($motivo), 0, 255), Autenticacion::id()], 'motivo')[0];
    }

    /** Elimina un pago registrado por error. No se permite en reservas finalizadas (disparador). */
    public static function eliminarPago(int $idPago): int
    {
        // Si el disparador trg_pago_validar_eliminacion lo rechaza, llamar() muestra su mensaje
        return (int) BaseDatos::llamar('sp_eliminar_pago', [$idPago, Autenticacion::id()], 'monto')[0]['id_reserva'];
    }

    public static function obtener(int $idFactura): array
    {
        $f = BaseDatos::fila('SELECT * FROM vw_factura WHERE id_factura = ?', [$idFactura]) ?? throw new ExcepcionHttp(404, 'La factura no existe.');
        $f['detalle'] = BaseDatos::filas(
            'SELECT concepto, cantidad, precio_unitario, cantidad * precio_unitario AS importe
               FROM detalle_factura WHERE id_factura = ? ORDER BY id_detalle_factura',
            [$idFactura]
        );
        return $f;
    }

    public static function deReserva(int $idReserva): array
    {
        return BaseDatos::filas('SELECT * FROM vw_factura WHERE id_reserva = ? ORDER BY id_factura DESC', [$idReserva]);
    }

    public static function listar(array $f, int $pagina): array
    {
        [$where, $p] = self::filtroFechas($f, 'f.fecha_emision');
        if (!empty($f['estado'])) {
            $where .= ' AND f.estado = :estado';
            $p['estado'] = $f['estado'];
        }
        if (!empty($f['q'])) {
            $where .= ' AND (f.numero LIKE :q OR f.nit_ci LIKE :q2 OR f.razon_social LIKE :q3 OR f.reserva LIKE :q4)';
            $p += ['q' => "%{$f['q']}%", 'q2' => "%{$f['q']}%", 'q3' => "%{$f['q']}%", 'q4' => "%{$f['q']}%"];
        }
        $resumen = BaseDatos::fila(
            "SELECT COUNT(*) AS cantidad, COALESCE(SUM(IF(f.estado = 'VIGENTE', f.total, 0)), 0) AS facturado,
                    COALESCE(SUM(f.estado = 'ANULADA'), 0) AS anuladas
               FROM vw_factura f WHERE $where",
            $p
        );
        $paginador = new Paginador((int) $resumen['cantidad'], $pagina, 20);
        $filas = BaseDatos::filas(
            "SELECT f.* FROM vw_factura f WHERE $where ORDER BY f.fecha_emision DESC, f.id_factura DESC
              LIMIT {$paginador->porPagina} OFFSET {$paginador->desplazamiento}",
            $p
        );
        return [$filas, $paginador, $resumen];
    }

    /** Pagos de todas las reservas con totales por método de pago. */
    public static function pagos(array $f, int $pagina): array
    {
        [$where, $p] = self::filtroFechas($f, 'p.fecha');
        if (!empty($f['metodo'])) {
            $where .= ' AND p.id_metodo_pago = :metodo';
            $p['metodo'] = (int) $f['metodo'];
        }
        if (!empty($f['concepto']) && isset(self::CONCEPTOS_PAGO[$f['concepto']])) {
            $where .= ' AND p.concepto = :concepto';
            $p['concepto'] = $f['concepto'];
        }
        if (!empty($f['q'])) {
            $where .= ' AND (r.codigo LIKE :q OR p.referencia LIKE :q2)';
            $p += ['q' => "%{$f['q']}%", 'q2' => "%{$f['q']}%"];
        }
        $desde = 'FROM pago p JOIN reserva r ON r.id_reserva = p.id_reserva JOIN metodo_pago m ON m.id_metodo_pago = p.id_metodo_pago';
        $porMetodo = BaseDatos::filas("SELECT m.nombre, COUNT(*) AS cantidad, SUM(p.monto) AS total $desde WHERE $where GROUP BY m.id_metodo_pago, m.nombre ORDER BY total DESC", $p);
        $cantidad = array_sum(array_column($porMetodo, 'cantidad'));
        $paginador = new Paginador((int) $cantidad, $pagina, 25);
        // Para exportar a CSV se devuelven todos los pagos del filtro
        $limite = empty($f['_todos']) ? "LIMIT {$paginador->porPagina} OFFSET {$paginador->desplazamiento}" : 'LIMIT 20000';
        $filas = BaseDatos::filas(
            "SELECT p.*, r.codigo, r.estado AS estado_reserva, m.nombre AS metodo, u.nombre_usuario,
                    CONCAT(h.nombres, ' ', h.apellidos) AS huesped
               $desde JOIN huesped h ON h.id_huesped = r.id_huesped LEFT JOIN usuario u ON u.id_usuario = p.id_usuario
              WHERE $where ORDER BY p.fecha DESC, p.id_pago DESC $limite",
            $p
        );
        return [$filas, $paginador, $porMetodo];
    }

    /** Filtro común de fechas (por defecto, el mes actual). */
    private static function filtroFechas(array $f, string $columna): array
    {
        $desde = !empty($f['desde']) ? $f['desde'] : date('Y-m-01');
        $hasta = !empty($f['hasta']) ? $f['hasta'] : date('Y-m-d');
        return ["$columna >= :desde AND $columna < :hasta + INTERVAL 1 DAY", ['desde' => $desde, 'hasta' => $hasta]];
    }
}
