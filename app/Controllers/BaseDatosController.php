<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Respuesta;
use App\Servicios\EsquemaServicio;
use App\Servicios\RespaldoServicio;
use App\Servicios\SobreventaServicio;

/**
 * Pantalla «Base de datos»: muestra las tablas, vistas, funciones,
 * procedimientos almacenados y disparadores que existen en MySQL, con su
 * código, dónde los usa el sistema y su actividad reciente.
 */
final class BaseDatosController extends Controlador
{
    public const PESTANAS = [
        'programacion' => ['Procedimientos y funciones', 'bi-gear'],
        'disparadores' => ['Disparadores', 'bi-lightning-charge'],
        'vistas'       => ['Vistas', 'bi-eye'],
        'tablas'       => ['Tablas', 'bi-table'],
        'normalizacion' => ['Normalización', 'bi-diagram-3'],
    ];

    public function index(): Respuesta
    {
        $pestana = (string) $this->solicitud->consulta('pestana', 'programacion');
        if (!isset(self::PESTANAS[$pestana])) {
            $pestana = 'programacion';
        }
        $rutinas = EsquemaServicio::rutinas();
        $disparadores = EsquemaServicio::disparadores();
        $vistas = EsquemaServicio::vistas();
        return $this->vista('basedatos/index', [
            'titulo' => 'Base de datos', 'pestana' => $pestana,
            'rutinas' => $rutinas, 'disparadores' => $disparadores, 'vistas' => $vistas,
            'tablas' => $pestana === 'tablas' ? EsquemaServicio::tablas() : [],
            'actividad' => $pestana === 'disparadores' ? EsquemaServicio::actividad() : [],
            'conteo' => [
                'programacion' => count($rutinas), 'disparadores' => count($disparadores), 'vistas' => count($vistas),
            ],
        ]);
    }

    /** Ejecuta sp_calcular_tasa_mensual para el mes elegido y muestra el resultado. */
    public function probarTasa(): Respuesta
    {
        $d = $this->validar(['anio' => 'requerido|entero|minimo:2020|maximo:2100', 'mes' => 'requerido|entero|minimo:1|maximo:12'], ['anio' => 'año']);
        $t = SobreventaServicio::calcularTasa((int) $d['anio'], (int) $d['mes']);
        $periodo = sprintf('%02d/%d', (int) $d['mes'], (int) $d['anio']);
        if ($t === null) {
            return $this->redirigir('/panel/base-datos', "CALL sp_calcular_tasa_mensual: no hay reservas con ingreso en $periodo (flujo 2a).", 'aviso');
        }
        $this->bitacora('Base de datos', 'Ejecutar procedimiento', "sp_calcular_tasa_mensual($periodo)");
        return $this->redirigir('/panel/base-datos', sprintf(
            'CALL sp_calcular_tasa_mensual(%d, %d) → %d reservas, %d cancelaciones (%.1f %%) y %d no-show (%.1f %%).',
            $t['anio'], $t['mes'], $t['total_reservas'], $t['cancelaciones'], $t['tasa_cancelacion'] * 100, $t['no_show'], $t['tasa_no_show'] * 100
        ));
    }

    public function respaldo(): Respuesta
    {
        $archivo = RespaldoServicio::archivo();
        $contenido = RespaldoServicio::generar();
        $this->bitacora('Base de datos', 'Descargar respaldo', $archivo . ' (' . number_format(strlen($contenido) / 1048576, 1) . ' MB)');
        return Respuesta::descarga($contenido, $archivo, 'application/sql; charset=UTF-8');
    }
}
