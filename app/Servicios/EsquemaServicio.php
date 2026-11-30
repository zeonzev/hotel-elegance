<?php

declare(strict_types=1);

namespace App\Servicios;

use App\Core\BaseDatos;

final class EsquemaServicio
{
    public const USOS = [
        // Funciones
        'fn_monto_reserva'    => ['Monto del hospedaje = suma de los subtotales del detalle de la reserva.', 'Vistas vw_reserva, vw_historial_huesped y vw_reporte_cancelaciones → Reservas, Recepción, Cobros y Reportes.'],
        'fn_consumos_reserva' => ['Consumos de la estadía = Σ cantidad × precio unitario.', 'Vista vw_reserva → saldo de la reserva y check-out.'],
        'fn_total_factura'    => ['Total de una factura = Σ cantidad × precio unitario de su detalle.', 'Vista vw_factura → Facturas, detalle de la reserva y factura impresa.'],
        'fn_pagado_reserva'   => ['Total pagado por una reserva.', 'Vista vw_historial_huesped → historial del huésped (CU-07).'],
        // Procedimientos
        'sp_calcular_tasa_mensual'     => ['CU-17: cuenta reservas, cancelaciones y no-show del mes, guarda los conteos y devuelve las tasas.', 'SobreventaServicio::calcularTasa() · botón «Recalcular tasas» en Política de sobreventa y la prueba de esta pantalla.'],
        'sp_cambiar_estado_habitacion' => ['CU-10: valida y cambia el estado de una habitación (no deja liberar una habitación con huésped alojado).', 'HabitacionServicio::cambiarEstado() · Habitaciones, check-in y check-out.'],
        'sp_registrar_pago'            => ['Registra un pago (en Bs o en USD con su tipo de cambio) validando el estado de la reserva, el saldo pendiente y la referencia que pide el método de pago.', 'ReservaServicio::insertarPago() · anticipo al reservar, «Registrar pago» en la reserva y cobro del check-out.'],
        'sp_emitir_factura'            => ['CU-16: emite la factura de una reserva finalizada (una sola vigente) copiando el hospedaje y los consumos.', 'FacturaServicio::emitir() · check-out y «Emitir factura» en la reserva.'],
        'sp_anular_factura'            => ['Anula una factura vigente con su motivo.', 'FacturaServicio::anular() · botón «Anular factura» en la reserva.'],
        'sp_eliminar_huesped'          => ['Borrado lógico de un huésped registrado por error, solo si no tiene reservas.', 'HuespedController::eliminar() · botón «Eliminar» en la ficha del huésped.'],
        'sp_eliminar_pago'             => ['Borrado lógico de un pago registrado por error (deja de sumar en el saldo).', 'FacturaServicio::eliminarPago() · papelera en la lista de pagos de la reserva.'],
        'sp_borrado_logico'            => ['Marca un registro como eliminado (o lo restaura) en las tablas permitidas, con SQL dinámico.', 'PapeleraServicio · todos los botones «Eliminar» y la pantalla Papelera.'],
        // Disparadores
        'trg_detalle_reserva_antitraslape_ins' => ['Rechaza asignar una habitación que ya está reservada en esas fechas.', 'ReservaServicio::registrar(): si se cruza, PHP traduce el error HABITACION_NO_DISPONIBLE.'],
        'trg_detalle_reserva_antitraslape_upd' => ['Igual que el anterior, al cambiar la habitación de una línea.', 'ReservaServicio::asignarHabitacion() (reservas en sobreventa).'],
        'trg_reserva_antitraslape_upd'         => ['Rechaza cambiar las fechas de una reserva si se cruzan con otra.', 'ReservaServicio::modificar() (CU-13).'],
        'trg_cancelacion_reserva'              => ['Al registrar la cancelación, cambia la reserva a CANCELADA.', 'ReservaServicio::cancelar() solo inserta la cancelación (CU-14).'],
        'trg_cancelacion_lista_espera'         => ['Cuando se cancela una reserva, marca «Avisar» a quienes esperan esa categoría en fechas que se cruzan.', 'ReservaServicio::cancelar() → Reservas → Lista de espera.'],
        'trg_habitacion_historial'             => ['Escribe el historial de cada cambio de estado de una habitación.', 'Lo activa sp_cambiar_estado_habitacion → historial en el detalle de la habitación.'],
        'trg_pago_bitacora'                    => ['Deja cada pago en la bitácora de auditoría, aunque se inserte por fuera del sistema.', 'Bitácora → módulo «Pagos», IP «BD».'],
        'trg_factura_no_eliminar'              => ['Impide borrar una factura: si tiene un error se anula.', 'Protege la tabla factura aunque se intente borrar desde phpMyAdmin.'],
        'trg_factura_proteger'                 => ['Impide modificar los datos de una factura emitida o cualquier dato de una anulada.', 'Solo deja pasar la anulación que hace sp_anular_factura.'],
        'trg_factura_anulada_bitacora'         => ['Deja la anulación de una factura en la bitácora.', 'Bitácora → módulo «Facturas», IP «BD».'],
        'trg_pago_validar_eliminacion'         => ['Impide marcar como eliminado un pago de una reserva finalizada (ya cobrada y facturada).', 'Se activa con sp_eliminar_pago.'],
        'trg_pago_eliminado_bitacora'          => ['Deja en la bitácora cada pago eliminado o restaurado con su monto.', 'Bitácora → módulo «Pagos», acción «Eliminar pago».'],
        'trg_huesped_eliminado_bitacora'       => ['Deja en la bitácora cada huésped eliminado o restaurado.', 'Bitácora → módulo «Huéspedes», acción «Eliminar huésped».'],
        'trg_cuenta_cliente_sin_borrado' => ['Impide el borrado físico (DELETE) en cuenta_cliente: solo se permite el borrado lógico.', 'Protege las cuentas del portal del cliente.'],
        'trg_usuario_ultimo_admin'             => ['Impide eliminar, deshabilitar, bloquear o quitar el rol al último administrador activo.', 'CuentaServicio (Usuarios y roles, Personal y bloqueo por intentos fallidos).'],
        'trg_empleado_sin_borrado' => ['Impide el borrado físico (DELETE) en empleado: solo se permite el borrado lógico.', 'Protege la tabla aunque se intente borrar desde phpMyAdmin.'],
        'trg_usuario_sin_borrado' => ['Impide el borrado físico (DELETE) en usuario: solo se permite el borrado lógico.', 'Protege la tabla aunque se intente borrar desde phpMyAdmin.'],
        'trg_huesped_sin_borrado' => ['Impide el borrado físico (DELETE) en huesped: solo se permite el borrado lógico.', 'Protege la tabla aunque se intente borrar desde phpMyAdmin.'],
        'trg_categoria_habitacion_sin_borrado' => ['Impide el borrado físico (DELETE) en categoria_habitacion: solo se permite el borrado lógico.', 'Protege la tabla aunque se intente borrar desde phpMyAdmin.'],
        'trg_habitacion_sin_borrado' => ['Impide el borrado físico (DELETE) en habitacion: solo se permite el borrado lógico.', 'Protege la tabla aunque se intente borrar desde phpMyAdmin.'],
        'trg_pago_sin_borrado' => ['Impide el borrado físico (DELETE) en pago: solo se permite el borrado lógico.', 'Protege la tabla aunque se intente borrar desde phpMyAdmin.'],
        'trg_temporada_sin_borrado' => ['Impide el borrado físico (DELETE) en temporada: solo se permite el borrado lógico.', 'Protege la tabla aunque se intente borrar desde phpMyAdmin.'],
        'trg_solicitud_reserva_sin_borrado' => ['Impide el borrado físico (DELETE) en solicitud_reserva: solo se permite el borrado lógico.', 'Protege la tabla aunque se intente borrar desde phpMyAdmin.'],
        'trg_lista_espera_sin_borrado' => ['Impide el borrado físico (DELETE) en lista_espera: solo se permite el borrado lógico.', 'Protege la tabla aunque se intente borrar desde phpMyAdmin.'],
        'trg_mensaje_contacto_sin_borrado' => ['Impide el borrado físico (DELETE) en mensaje_contacto: solo se permite el borrado lógico.', 'Protege la tabla aunque se intente borrar desde phpMyAdmin.'],

        // Vistas
        'vw_huesped'            => ['Huésped con nacionalidad y ciudad en texto (une huesped, pais y ciudad).', 'Huéspedes, Reservas, Recepción, Dashboard y Reportes.'],
        'vw_reserva'            => ['Reserva con su monto y consumos calculados por funciones.', 'Todas las pantallas que muestran montos y saldos.'],
        'vw_solicitud_reserva'  => ['Solicitud del sitio web con nacionalidad y ciudad en texto.', 'Solicitudes web y Nueva reserva (datos precargados).'],
        'vw_factura'            => ['Factura con su total calculado y la reserva.', 'Facturas, Pagos y detalle de la reserva.'],
        'vw_tasa_historica'     => ['Tasas de cancelación y no-show calculadas a partir de los conteos.', 'Política de sobreventa (CU-17, CU-18).'],
        'vw_historial_huesped'  => ['Historial de reservas y estadías de un huésped.', 'Huéspedes → detalle (CU-07).'],
        'vw_ingresos_mensuales' => ['Ingresos por mes y categoría.', 'Reporte de ingresos (CU-23).'],
        'vw_reporte_cancelaciones' => ['Cancelaciones con motivo, anticipación y huésped.', 'Reporte de cancelaciones (CU-24).'],
    ];

    public static function tablas(): array
    {
        $tablas = BaseDatos::filas(
            "SELECT TABLE_NAME AS nombre FROM information_schema.TABLES
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME"
        );
        $claves = [];
        foreach (BaseDatos::filas(
            "SELECT TABLE_NAME AS tabla, COLUMN_NAME AS columna, REFERENCED_TABLE_NAME AS referencia
               FROM information_schema.KEY_COLUMN_USAGE
              WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL"
        ) as $c) {
            $claves[$c['tabla']][] = $c['columna'] . ' → ' . $c['referencia'];
        }
        foreach ($tablas as &$t) {
            $t['filas'] = (int) BaseDatos::valor('SELECT COUNT(*) FROM `' . str_replace('`', '', $t['nombre']) . '`');
            $t['columnas'] = (int) BaseDatos::valor('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$t['nombre']]);
            $t['foraneas'] = $claves[$t['nombre']] ?? [];
        }
        return $tablas;
    }

    public static function vistas(): array
    {
        $vistas = BaseDatos::filas(
            'SELECT TABLE_NAME AS nombre, VIEW_DEFINITION AS codigo FROM information_schema.VIEWS
              WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME'
        );
        $bd = (string) BaseDatos::valor('SELECT DATABASE()');
        foreach ($vistas as &$v) {
            $v['codigo'] = self::formatear(str_replace(['`' . $bd . '`.', '`'], '', (string) $v['codigo']));
        }
        return self::conUso($vistas);
    }

    public static function rutinas(): array
    {
        $rutinas = BaseDatos::filas(
            'SELECT ROUTINE_NAME AS nombre, ROUTINE_TYPE AS tipo, DTD_IDENTIFIER AS retorno, ROUTINE_DEFINITION AS codigo
               FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() ORDER BY ROUTINE_TYPE, ROUTINE_NAME'
        );
        $parametros = [];
        foreach (BaseDatos::filas(
            'SELECT SPECIFIC_NAME AS rutina, PARAMETER_MODE AS modo, PARAMETER_NAME AS nombre, DTD_IDENTIFIER AS tipo
               FROM information_schema.PARAMETERS
              WHERE SPECIFIC_SCHEMA = DATABASE() AND PARAMETER_NAME IS NOT NULL ORDER BY SPECIFIC_NAME, ORDINAL_POSITION'
        ) as $p) {
            $parametros[$p['rutina']][] = trim(($p['modo'] ?? '') . ' ' . $p['nombre'] . ' ' . $p['tipo']);
        }
        foreach ($rutinas as &$r) {
            $r['parametros'] = $parametros[$r['nombre']] ?? [];
        }
        return self::conUso($rutinas);
    }

    public static function disparadores(): array
    {
        return self::conUso(BaseDatos::filas(
            'SELECT TRIGGER_NAME AS nombre, ACTION_TIMING AS momento, EVENT_MANIPULATION AS evento,
                    EVENT_OBJECT_TABLE AS tabla, ACTION_STATEMENT AS codigo
               FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() ORDER BY EVENT_OBJECT_TABLE, TRIGGER_NAME'
        ));
    }

    public static function actividad(): array
    {
        return [
            'historial' => BaseDatos::filas(
                'SELECT he.fecha, h.numero, he.estado_anterior, he.estado_nuevo, he.motivo, u.nombre_usuario
                   FROM historial_estado_habitacion he JOIN habitacion h ON h.id_habitacion = he.id_habitacion
                   LEFT JOIN usuario u ON u.id_usuario = he.id_usuario
                  ORDER BY he.fecha DESC, he.id_historial DESC LIMIT 6'
            ),
            'pagos' => BaseDatos::filas(
                "SELECT b.fecha, b.descripcion, u.nombre_usuario FROM bitacora b LEFT JOIN usuario u ON u.id_usuario = b.id_usuario
                  WHERE b.modulo = 'Pagos' AND b.ip = 'BD' ORDER BY b.fecha DESC, b.id_bitacora DESC LIMIT 6"
            ),
            'cancelaciones' => BaseDatos::filas(
                'SELECT ca.fecha, r.codigo, r.estado FROM cancelacion ca JOIN reserva r ON r.id_reserva = ca.id_reserva
                  ORDER BY ca.fecha DESC LIMIT 6'
            ),
        ];
    }

    private static function conUso(array $objetos): array
    {
        foreach ($objetos as &$o) {
            [$o['descripcion'], $o['uso']] = self::USOS[$o['nombre']] ?? ['', ''];
        }
        return $objetos;
    }

    private static function formatear(string $sql): string
    {
        return trim((string) preg_replace('/\s+(from|join|left join|where|group by|order by)\s+/i', "\n$1 ", $sql));
    }
}
