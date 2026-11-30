<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseDatos;
use App\Core\ExcepcionHttp;
use App\Core\Respuesta;
use App\Core\Sesion;
use App\Servicios\ClienteServicio;
use App\Servicios\ReservaServicio;

// Portal «Mi cuenta» del cliente en el sitio web
final class ClienteController extends Controlador
{
    public function formularioIngreso(): Respuesta
    {
        return $this->vista('cuenta/ingresar', ['titulo' => 'Ingresar a mi cuenta'], 'sitio');
    }

    public function ingresar(): Respuesta
    {
        $d = $this->validar(['correo' => 'requerido|correo', 'contrasena' => 'requerido']);
        ClienteServicio::ingresar((string) $d['correo'], (string) $d['contrasena']);
        $destino = (string) Sesion::obtener('url_deseada_cliente', '/cuenta');
        Sesion::olvidar('url_deseada_cliente');
        return $this->redirigir(str_starts_with($destino, '/cuenta') ? $destino : '/cuenta', 'Bienvenido(a) a su cuenta.');
    }

    public function formularioRegistro(): Respuesta
    {
        return $this->vista('cuenta/registro', [
            'titulo' => 'Crear mi cuenta', 'tipos' => BaseDatos::filas('SELECT * FROM tipo_documento ORDER BY id_tipo_documento'),
        ], 'sitio');
    }

    public function registrar(): Respuesta
    {
        ClienteServicio::registrar($this->solicitud->todo());
        return $this->redirigir('/cuenta', 'Su cuenta fue creada. Aquí verá sus reservas, pagos y facturas.');
    }

    public function salir(): Respuesta
    {
        ClienteServicio::cerrar();
        return $this->redirigir('/', 'Cerró sesión en su cuenta.', 'info');
    }

    public function inicio(): Respuesta
    {
        $c = ClienteServicio::actual();
        $reservas = ClienteServicio::reservas((int) $c['id_huesped']);
        $activas = ['PENDIENTE', 'CONFIRMADA', 'EN_CURSO'];
        $proximas = array_reverse(array_values(array_filter($reservas, fn ($r) => in_array($r['estado'], $activas, true))));
        $historial = array_values(array_filter($reservas, fn ($r) => !in_array($r['estado'], $activas, true)));
        $finalizadas = array_filter($reservas, fn ($r) => $r['estado'] === 'FINALIZADA');
        $resumen = [
            'estadias' => count($finalizadas),
            'noches' => array_sum(array_column($finalizadas, 'noches')),
            'gastado' => array_sum(array_map(fn ($r) => (float) $r['monto_total'] + (float) $r['cargos_extra'], $finalizadas)),
            'saldo' => array_sum(array_map(fn ($r) => max(0, (float) $r['monto_total'] + (float) $r['cargos_extra'] - (float) $r['pagado']), array_filter($reservas, fn ($r) => in_array($r['estado'], $activas, true)))),
        ];
        return $this->vista('cuenta/inicio', [
            'titulo' => 'Mi cuenta', 'cliente' => $c, 'proximas' => $proximas, 'historial' => $historial, 'resumen' => $resumen,
            'solicitudes' => ClienteServicio::solicitudes((int) $c['id_cuenta']),
        ], 'sitio');
    }

    public function reserva(string $codigo): Respuesta
    {
        $c = ClienteServicio::actual();
        $r = ClienteServicio::reserva((int) $c['id_huesped'], $codigo) ?? throw new ExcepcionHttp(404, 'La reserva no existe en su cuenta.');
        return $this->vista('cuenta/reserva', ['titulo' => 'Reserva ' . $r['codigo'], 'cliente' => $c, 'r' => $r], 'sitio');
    }

    public function transacciones(): Respuesta
    {
        $c = ClienteServicio::actual();
        $pagos = ClienteServicio::pagos((int) $c['id_huesped']);
        return $this->vista('cuenta/transacciones', [
            'titulo' => 'Mis pagos y facturas', 'cliente' => $c, 'pagos' => $pagos,
            'facturas' => ClienteServicio::facturas((int) $c['id_huesped']), 'total' => array_sum(array_column($pagos, 'monto')),
        ], 'sitio');
    }

    public function factura(string $id): Respuesta
    {
        $c = ClienteServicio::actual();
        $f = ClienteServicio::factura((int) $c['id_huesped'], (int) $id) ?? throw new ExcepcionHttp(404, 'La factura no existe en su cuenta.');
        return $this->vista('facturas/ver', ['titulo' => 'Factura ' . $f['numero'], 'f' => $f, 'r' => ReservaServicio::obtener((int) $f['id_reserva'])], 'impresion');
    }

    public function perfil(): Respuesta
    {
        return $this->vista('cuenta/perfil', ['titulo' => 'Mis datos', 'cliente' => ClienteServicio::actual()], 'sitio');
    }

    public function actualizarPerfil(): Respuesta
    {
        ClienteServicio::actualizarPerfil(ClienteServicio::actual(), $this->solicitud->todo());
        return $this->redirigir('/cuenta/perfil', 'Sus datos de contacto se actualizaron.');
    }

    public function cambiarContrasena(): Respuesta
    {
        $d = $this->solicitud->todo();
        ClienteServicio::cambiarContrasena(ClienteServicio::actual(), (string) ($d['contrasena_actual'] ?? ''), (string) ($d['contrasena'] ?? ''), (string) ($d['contrasena_confirmacion'] ?? ''));
        return $this->redirigir('/cuenta/perfil', 'Su contraseña se cambió correctamente.');
    }

    public function cancelarSolicitud(string $id): Respuesta
    {
        ClienteServicio::cancelarSolicitud((int) ClienteServicio::actual()['id_cuenta'], (int) $id);
        return $this->redirigir('/cuenta', 'Solicitud cancelada.', 'info');
    }
}
