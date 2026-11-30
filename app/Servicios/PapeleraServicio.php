<?php

declare(strict_types=1);

namespace App\Servicios;

use App\Core\Autenticacion;
use App\Core\BaseDatos;
use App\Core\ExcepcionValidacion;

// Borrado lógico: nada se borra de la base, solo se marca eliminado = 1 (sp_borrado_logico)
final class PapeleraServicio
{
    // tabla => [clave, tipo, módulo, texto que se muestra]
    public const TIPOS = [
        'huesped'              => ['id_huesped', 'Huésped', 'Huéspedes', "CONCAT(nombres, ' ', apellidos, ' · doc. ', nro_documento)"],
        'pago'                 => ['id_pago', 'Pago', 'Pagos', "CONCAT('Bs ', FORMAT(monto, 2), ' · ', LOWER(concepto), ' · reserva ', (SELECT codigo FROM reserva r WHERE r.id_reserva = pago.id_reserva))"],
        'empleado'             => ['id_empleado', 'Empleado', 'Sesiones', "CONCAT(nombres, ' ', apellidos, ' · CI ', ci)"],
        'usuario'              => ['id_usuario', 'Cuenta de usuario', 'Sesiones', "CONCAT('@', nombre_usuario)"],
        'habitacion'           => ['id_habitacion', 'Habitación', 'Habitaciones', "CONCAT('Habitación ', numero, ' · piso ', piso)"],
        'categoria_habitacion' => ['id_categoria', 'Categoría', 'Habitaciones', 'nombre'],
        'temporada'            => ['id_temporada', 'Temporada', 'Tarifas', "CONCAT(nombre, ' · ', DATE_FORMAT(fecha_inicio, '%d/%m/%Y'), ' al ', DATE_FORMAT(fecha_fin, '%d/%m/%Y'))"],
        'lista_espera'         => ['id_espera', 'Lista de espera', 'Reservas', "CONCAT('Registro #', id_espera, ' · ', DATE_FORMAT(fecha_ingreso, '%d/%m/%Y'))"],
        'solicitud_reserva'    => ['id_solicitud', 'Solicitud web', 'Reservas', "CONCAT(nombres, ' ', apellidos, ' · ', DATE_FORMAT(fecha_ingreso, '%d/%m/%Y'))"],
        'mensaje_contacto'     => ['id_mensaje', 'Mensaje', 'Reservas', "CONCAT(asunto, ' · ', nombre)"],
        'cuenta_cliente'       => ['id_cuenta', 'Cuenta de cliente', 'Clientes', 'correo'],
    ];

    public static function eliminar(string $tabla, int $id, string $descripcion = ''): void
    {
        self::tipo($tabla);
        BaseDatos::llamar('sp_borrado_logico', [$tabla, $id, 0, Autenticacion::id()]);
        BitacoraServicio::registrar(self::TIPOS[$tabla][2], 'Eliminar ' . mb_strtolower(self::TIPOS[$tabla][1]), trim($descripcion . ' (borrado lógico)'));
    }

    public static function restaurar(string $tabla, int $id): string
    {
        [$clave, $tipo, $modulo, $texto] = self::tipo($tabla);
        $fila = BaseDatos::fila("SELECT *, $texto AS texto FROM $tabla WHERE $clave = ? AND eliminado = 1", [$id]);
        if (!$fila) {
            throw ExcepcionValidacion::campo('papelera', 'El registro no está en la papelera.');
        }
        if ($tabla === 'habitacion' && BaseDatos::valor('SELECT eliminado FROM categoria_habitacion WHERE id_categoria = ?', [$fila['id_categoria']])) {
            throw ExcepcionValidacion::campo('papelera', 'Primero restaure la categoría de esta habitación.');
        }
        if ($tabla === 'usuario' && BaseDatos::valor('SELECT eliminado FROM empleado WHERE id_empleado = ?', [$fila['id_empleado']])) {
            throw ExcepcionValidacion::campo('papelera', 'Primero restaure al empleado dueño de esta cuenta.');
        }
        if ($tabla === 'pago' && in_array(BaseDatos::valor('SELECT estado FROM reserva WHERE id_reserva = ?', [$fila['id_reserva']]), ['FINALIZADA', 'CANCELADA'], true)) {
            throw ExcepcionValidacion::campo('papelera', 'La reserva de este pago ya está cerrada: no se puede restaurar.');
        }
        if ($tabla === 'pago') {
            $saldo = (float) BaseDatos::valor('SELECT fn_monto_reserva(?) + fn_consumos_reserva(?) - fn_pagado_reserva(?)', [$fila['id_reserva'], $fila['id_reserva'], $fila['id_reserva']]);
            if ((float) $fila['monto'] > $saldo + 0.001) {
                throw ExcepcionValidacion::campo('papelera', 'Si se restaura, el pago superaría el saldo pendiente de la reserva.');
            }
        }
        BaseDatos::llamar('sp_borrado_logico', [$tabla, $id, 1, Autenticacion::id()]);
        BitacoraServicio::registrar($modulo, 'Restaurar ' . mb_strtolower($tipo), $fila['texto'] . ' (desde la papelera)');
        return "$tipo restaurado: {$fila['texto']}.";
    }

    public static function listar(string $filtro = ''): array
    {
        $partes = [];
        foreach (self::TIPOS as $tabla => [$clave, $tipo, $modulo, $texto]) {
            if ($filtro !== '' && $filtro !== $tabla) {
                continue;
            }
            $partes[] = "SELECT '$tabla' AS tabla, '$tipo' AS tipo, '$modulo' AS modulo, $clave AS id, $texto AS texto, fecha_eliminacion
                           FROM $tabla WHERE eliminado = 1";
        }
        return BaseDatos::filas(implode(' UNION ALL ', $partes) . ' ORDER BY fecha_eliminacion DESC LIMIT 300');
    }

    public static function conteos(): array
    {
        $conteos = [];
        foreach (self::TIPOS as $tabla => $t) {
            $conteos[$tabla] = (int) BaseDatos::valor("SELECT COUNT(*) FROM $tabla WHERE eliminado = 1");
        }
        return $conteos;
    }

    private static function tipo(string $tabla): array
    {
        return self::TIPOS[$tabla] ?? throw ExcepcionValidacion::campo('papelera', 'Tipo de registro no válido.');
    }
}
