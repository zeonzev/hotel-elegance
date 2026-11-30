<?php

declare(strict_types=1);

namespace App\Servicios;

use App\Core\BaseDatos;
use App\Core\ExcepcionValidacion;
use App\Core\Sesion;
use App\Core\Validador;
use App\Repositorios\HuespedRepositorio;

// Portal «Mi cuenta» del cliente: registro, ingreso y consulta de sus reservas, pagos y facturas
final class ClienteServicio
{
    private const SESION = 'id_cuenta_cliente';
    private const INTENTOS = 5;
    private const MINUTOS_BLOQUEO = 15;

    private static ?array $actual = null;
    private static bool $cargado = false;

    public const REGLAS_REGISTRO = [
        'id_tipo_documento'       => 'requerido|entero|en:1,2,3',
        'nro_documento'           => 'requerido|documento',
        'nombres'                 => 'requerido|nombre|max:80',
        'apellidos'               => 'requerido|nombre|max:80',
        'id_pais'                 => 'requerido|entero',
        'id_ciudad'               => 'requerido|max:10',
        'ciudad_otra'             => 'opcional|max:80',
        'telefono'                => 'requerido|telefono',
        'correo'                  => 'requerido|correo|max:120',
        'fecha_nacimiento'        => 'opcional|fecha',
        'contrasena'              => 'requerido|contrasena',
        'contrasena_confirmacion' => 'requerido|confirmado:contrasena',
        'acepto'                  => 'requerido',
    ];

    public static function actual(): ?array
    {
        if (!self::$cargado) {
            self::$cargado = true;
            $id = Sesion::obtener(self::SESION);
            if ($id) {
                self::$actual = BaseDatos::fila(
                    "SELECT c.id_cuenta, c.correo AS correo_cuenta, c.ultimo_acceso, c.creado_en AS cuenta_desde, h.*, td.sigla
                       FROM cuenta_cliente c JOIN vw_huesped h ON h.id_huesped = c.id_huesped
                       JOIN tipo_documento td ON td.id_tipo_documento = h.id_tipo_documento
                      WHERE c.id_cuenta = ? AND c.eliminado = 0 AND c.estado = 'ACTIVA'",
                    [(int) $id]
                );
                if (!self::$actual) {
                    Sesion::olvidar(self::SESION);
                }
            }
        }
        return self::$actual;
    }

    public static function cerrar(): void
    {
        Sesion::olvidar(self::SESION);
        self::$actual = null;
        self::$cargado = true;
    }

    private static function iniciar(int $idCuenta): void
    {
        Sesion::regenerar();
        Sesion::establecer(self::SESION, $idCuenta);
        self::$cargado = false;
        self::$actual = null;
    }

    public static function ingresar(string $correo, string $clave): void
    {
        $generico = 'Correo o contraseña incorrectos.';
        $c = BaseDatos::fila('SELECT * FROM cuenta_cliente WHERE correo = ? AND eliminado = 0', [mb_strtolower(trim($correo))]);
        if (!$c) {
            password_verify($clave, '$2y$10$abcdefghijklmnopqrstuuJ0b2C5n8c5mZ0s8Q4n3m2l1k0j9i8h7');
            throw ExcepcionValidacion::campo('correo', $generico);
        }
        if ($c['bloqueada_hasta'] !== null && $c['bloqueada_hasta'] > date('Y-m-d H:i:s')) {
            throw ExcepcionValidacion::campo('correo', 'Por seguridad su cuenta está bloqueada hasta las ' . date('H:i', strtotime($c['bloqueada_hasta'])) . ' por varios intentos fallidos.');
        }
        if ($c['estado'] !== 'ACTIVA') {
            throw ExcepcionValidacion::campo('correo', 'Su cuenta está deshabilitada. Comuníquese con recepción.');
        }
        if (!password_verify($clave, $c['contrasena_hash'])) {
            $intentos = (int) $c['intentos_fallidos'] + 1;
            $bloquear = $intentos >= self::INTENTOS;
            BaseDatos::actualizar('cuenta_cliente', [
                'intentos_fallidos' => $bloquear ? 0 : $intentos,
                'bloqueada_hasta' => $bloquear ? date('Y-m-d H:i:s', time() + self::MINUTOS_BLOQUEO * 60) : null,
            ], 'id_cuenta = :id', ['id' => $c['id_cuenta']]);
            throw ExcepcionValidacion::campo('correo', $bloquear
                ? 'Demasiados intentos fallidos: la cuenta quedó bloqueada ' . self::MINUTOS_BLOQUEO . ' minutos.'
                : $generico);
        }
        BaseDatos::actualizar('cuenta_cliente', ['intentos_fallidos' => 0, 'bloqueada_hasta' => null, 'ultimo_acceso' => date('Y-m-d H:i:s')], 'id_cuenta = :id', ['id' => $c['id_cuenta']]);
        self::iniciar((int) $c['id_cuenta']);
    }

    // Crea la cuenta; si el huésped ya estuvo en el hotel se vincula a su historial (solo si el correo coincide)
    public static function registrar(array $entrada): int
    {
        $d = Validador::validar($entrada, self::REGLAS_REGISTRO, ['contrasena_confirmacion' => 'confirmación', 'acepto' => 'de aceptación']);
        $correo = mb_strtolower((string) $d['correo']);
        $tipo = (int) $d['id_tipo_documento'];
        $documento = strtoupper((string) $d['nro_documento']);
        if ($error = Validador::documentoPorTipo($tipo, $documento)) {
            throw ExcepcionValidacion::campo('nro_documento', $error);
        }
        if (BaseDatos::valor('SELECT 1 FROM cuenta_cliente WHERE correo = ?', [$correo])) {
            throw ExcepcionValidacion::campo('correo', 'Ya existe una cuenta con ese correo. Ingrese con su contraseña.');
        }
        return BaseDatos::transaccion(function () use ($entrada, $d, $correo, $tipo, $documento) {
            $existente = HuespedRepositorio::porDocumento($tipo, $documento);
            if ($existente) {
                $cuenta = BaseDatos::fila('SELECT eliminado FROM cuenta_cliente WHERE id_huesped = ?', [$existente['id_huesped']]);
                if ($cuenta) {
                    throw ExcepcionValidacion::campo('nro_documento', (int) $cuenta['eliminado']
                        ? 'La cuenta de ese documento fue dada de baja. Comuníquese con recepción para reactivarla.'
                        : 'Ese documento ya tiene una cuenta en línea. Ingrese con su correo y contraseña.');
                }
                if (mb_strtolower((string) $existente['correo']) !== $correo) {
                    throw ExcepcionValidacion::campo('correo', 'Ese documento ya está registrado en el hotel con otro correo (o sin correo). Por seguridad, pida en recepción que actualicen su correo y vuelva a intentarlo.');
                }
                $idHuesped = (int) $existente['id_huesped'];
            } else {
                $campos = ['id_tipo_documento', 'nro_documento', 'nombres', 'apellidos', 'id_pais', 'id_ciudad', 'ciudad_otra', 'telefono', 'telefono_pais', 'correo', 'fecha_nacimiento'];
                $idHuesped = HuespedRepositorio::crear(HuespedRepositorio::validar(array_intersect_key($entrada, array_flip($campos))));
            }
            $id = BaseDatos::insertar('cuenta_cliente', [
                'id_huesped' => $idHuesped, 'correo' => $correo,
                'contrasena_hash' => password_hash((string) $d['contrasena'], PASSWORD_DEFAULT), 'ultimo_acceso' => date('Y-m-d H:i:s'),
            ]);
            BitacoraServicio::registrar('Clientes', 'Registro en línea', "Cuenta creada por {$d['nombres']} {$d['apellidos']} ($correo)" . ($existente ? ' · vinculada a su historial' : ''));
            self::iniciar($id);
            return $id;
        });
    }

    public static function actualizarPerfil(array $cliente, array $entrada): void
    {
        $d = Validador::validar($entrada, ['telefono' => 'requerido|telefono', 'correo' => 'requerido|correo|max:120']);
        $correo = mb_strtolower((string) $d['correo']);
        if (BaseDatos::valor('SELECT 1 FROM cuenta_cliente WHERE correo = ? AND id_cuenta <> ?', [$correo, $cliente['id_cuenta']])) {
            throw ExcepcionValidacion::campo('correo', 'Ese correo ya pertenece a otra cuenta.');
        }
        BaseDatos::transaccion(function () use ($cliente, $d, $correo) {
            BaseDatos::actualizar('cuenta_cliente', ['correo' => $correo], 'id_cuenta = :id', ['id' => $cliente['id_cuenta']]);
            BaseDatos::actualizar('huesped', ['telefono' => $d['telefono'], 'correo' => $correo], 'id_huesped = :id', ['id' => $cliente['id_huesped']]);
        });
        self::$cargado = false;
    }

    public static function cambiarContrasena(array $cliente, string $actual, string $nueva, string $confirmacion): void
    {
        $hash = (string) BaseDatos::valor('SELECT contrasena_hash FROM cuenta_cliente WHERE id_cuenta = ?', [$cliente['id_cuenta']]);
        if (!password_verify($actual, $hash)) {
            throw ExcepcionValidacion::campo('contrasena_actual', 'La contraseña actual no es correcta.');
        }
        if ($error = Validador::contrasenaSegura($nueva)) {
            throw ExcepcionValidacion::campo('contrasena', $error);
        }
        if ($nueva !== $confirmacion) {
            throw ExcepcionValidacion::campo('contrasena_confirmacion', 'La confirmación no coincide con la nueva contraseña.');
        }
        BaseDatos::actualizar('cuenta_cliente', ['contrasena_hash' => password_hash($nueva, PASSWORD_DEFAULT)], 'id_cuenta = :id', ['id' => $cliente['id_cuenta']]);
    }

    public static function reservas(int $idHuesped): array
    {
        return BaseDatos::filas('SELECT * FROM vw_historial_huesped WHERE id_huesped = ? ORDER BY fecha_ingreso DESC', [$idHuesped]);
    }

    public static function reserva(int $idHuesped, string $codigo): ?array
    {
        $r = BaseDatos::fila('SELECT * FROM vw_historial_huesped WHERE id_huesped = ? AND codigo = ?', [$idHuesped, $codigo]);
        if (!$r) {
            return null;
        }
        $r['lineas'] = BaseDatos::filas(
            'SELECT d.*, c.nombre AS categoria, h.numero FROM detalle_reserva d JOIN categoria_habitacion c ON c.id_categoria = d.id_categoria
               LEFT JOIN habitacion h ON h.id_habitacion = d.id_habitacion WHERE d.id_reserva = ? ORDER BY d.id_detalle',
            [$r['id_reserva']]
        );
        $r['consumos'] = BaseDatos::filas('SELECT concepto, cantidad, precio_unitario, cantidad * precio_unitario AS importe, fecha FROM consumo WHERE id_reserva = ? ORDER BY fecha', [$r['id_reserva']]);
        $r['pagos'] = ReservaServicio::pagos((int) $r['id_reserva']);
        $r['facturas'] = BaseDatos::filas('SELECT * FROM vw_factura WHERE id_reserva = ? ORDER BY fecha_emision DESC', [$r['id_reserva']]);
        return $r;
    }

    public static function pagos(int $idHuesped): array
    {
        return BaseDatos::filas(
            'SELECT p.fecha, p.concepto, p.monto, p.moneda, p.monto_moneda, p.tipo_cambio, p.referencia, m.nombre AS metodo, r.codigo
               FROM pago p JOIN reserva r ON r.id_reserva = p.id_reserva JOIN metodo_pago m ON m.id_metodo_pago = p.id_metodo_pago
              WHERE r.id_huesped = ? AND p.eliminado = 0 ORDER BY p.fecha DESC',
            [$idHuesped]
        );
    }

    public static function facturas(int $idHuesped): array
    {
        return BaseDatos::filas(
            'SELECT f.* FROM vw_factura f JOIN reserva r ON r.id_reserva = f.id_reserva WHERE r.id_huesped = ? ORDER BY f.fecha_emision DESC',
            [$idHuesped]
        );
    }

    public static function factura(int $idHuesped, int $idFactura): ?array
    {
        $propia = BaseDatos::valor(
            'SELECT 1 FROM factura f JOIN reserva r ON r.id_reserva = f.id_reserva WHERE f.id_factura = ? AND r.id_huesped = ?',
            [$idFactura, $idHuesped]
        );
        return $propia ? FacturaServicio::obtener($idFactura) : null;
    }

    public static function solicitudes(int $idCuenta): array
    {
        return BaseDatos::filas(
            'SELECT s.*, c.nombre AS categoria, r.codigo FROM vw_solicitud_reserva s
               JOIN categoria_habitacion c ON c.id_categoria = s.id_categoria
               LEFT JOIN reserva r ON r.id_reserva = s.id_reserva
              WHERE s.id_cuenta = ? ORDER BY s.fecha DESC LIMIT 20',
            [$idCuenta]
        );
    }

    public static function cancelarSolicitud(int $idCuenta, int $idSolicitud): void
    {
        $filas = BaseDatos::actualizar('solicitud_reserva', ['estado' => 'DESCARTADA'], "id_solicitud = :id AND id_cuenta = :cuenta AND estado = 'NUEVA'", ['id' => $idSolicitud, 'cuenta' => $idCuenta]);
        if (!$filas) {
            throw ExcepcionValidacion::campo('general', 'Solo se pueden cancelar solicitudes que aún no fueron atendidas.');
        }
        BitacoraServicio::registrar('Clientes', 'Cancelar solicitud web', "Solicitud #$idSolicitud cancelada por el cliente desde su cuenta");
    }
}
