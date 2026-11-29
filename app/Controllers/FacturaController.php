<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Respuesta;
use App\Repositorios\ReservaRepositorio;
use App\Servicios\ExportadorServicio;
use App\Servicios\FacturaServicio;
use App\Servicios\ReservaServicio;

/**
 * Gestión de pagos y facturas: listado de pagos con totales por método,
 * listado de facturas, impresión, emisión y anulación.
 */
final class FacturaController extends Controlador
{
    public function pagos(): Respuesta
    {
        $filtros = $this->filtros(['q', 'metodo', 'concepto']);
        [$pagos, $paginador, $porMetodo] = FacturaServicio::pagos($filtros, $this->entero('pagina', 1));
        if ($this->solicitud->consulta('formato') === 'csv') {
            [$todos] = FacturaServicio::pagos($filtros + ['_todos' => 1], 1);
            return ExportadorServicio::csv('pagos', ['Fecha', 'Reserva', 'Huésped', 'Concepto', 'Método', 'Referencia', 'Monto (Bs)', 'Usuario'], array_map(
                fn ($p) => [$p['fecha'], $p['codigo'], $p['huesped'], $p['concepto'], $p['metodo'], $p['referencia'], (float) $p['monto'], $p['nombre_usuario']],
                $todos
            ));
        }
        return $this->vista('pagos/index', [
            'titulo' => 'Pagos', 'pagos' => $pagos, 'paginador' => $paginador, 'porMetodo' => $porMetodo, 'filtros' => $filtros,
            'metodos' => ReservaRepositorio::metodosPago(),
        ]);
    }

    public function index(): Respuesta
    {
        $filtros = $this->filtros(['q', 'estado']);
        [$facturas, $paginador, $resumen] = FacturaServicio::listar($filtros, $this->entero('pagina', 1));
        return $this->vista('facturas/index', [
            'titulo' => 'Facturas', 'facturas' => $facturas, 'paginador' => $paginador, 'resumen' => $resumen, 'filtros' => $filtros,
        ]);
    }

    /** Factura imprimible. */
    public function ver(string $id): Respuesta
    {
        $factura = FacturaServicio::obtener((int) $id);
        return $this->vista('facturas/ver', [
            'titulo' => 'Factura ' . $factura['numero'], 'f' => $factura, 'r' => ReservaServicio::obtener((int) $factura['id_reserva']),
        ], 'impresion');
    }

    /** Emite la factura de una reserva finalizada (por ejemplo, después de anular una con error). */
    public function emitir(string $idReserva): Respuesta
    {
        $d = $this->validar(['nit_ci' => 'requerido|max:20', 'razon_social' => 'requerido|max:120'], ['nit_ci' => 'NIT o CI', 'razon_social' => 'razón social']);
        $f = FacturaServicio::emitir((int) $idReserva, (string) $d['nit_ci'], (string) $d['razon_social']);
        return $this->redirigir('/panel/reservas/' . $idReserva, "Factura {$f['numero']} emitida por " . bs($f['total']) . '.');
    }

    public function anular(string $id): Respuesta
    {
        $f = FacturaServicio::anular((int) $id, (string) $this->solicitud->entrada('motivo', ''));
        return $this->volver("Factura {$f['numero']} anulada. Puede emitir una nueva desde la reserva.", 'aviso');
    }

    /** Elimina un pago registrado por error (sp_eliminar_pago; los disparadores lo validan y auditan). */
    public function eliminarPago(string $id): Respuesta
    {
        FacturaServicio::eliminarPago((int) $id);
        return $this->volver('Pago eliminado. Quedó registrado en la bitácora.', 'aviso');
    }

    /** Filtros de la petición con el mes actual como rango por defecto. */
    private function filtros(array $campos): array
    {
        $f = $this->solicitud->solo(array_merge($campos, ['desde', 'hasta']));
        $f['desde'] = $f['desde'] ?: date('Y-m-01');
        $f['hasta'] = $f['hasta'] ?: date('Y-m-d');
        return $f;
    }
}
