<?php
$ruta = \App\Core\Solicitud::rutaActual();
$opciones = [['/cuenta', 'bi-calendar2-week', 'Mis reservas'], ['/cuenta/pagos', 'bi-receipt', 'Pagos y facturas'], ['/cuenta/perfil', 'bi-person-gear', 'Mis datos']];
?>
<section class="cabecera-pagina pb-4">
    <div class="contenedor">
        <span class="sobretitulo">Mi cuenta</span>
        <h1><?= e($encabezado ?? ('Hola, ' . explode(' ', $cliente['nombres'])[0])) ?></h1>
        <p><?= e($bajada ?? ($cliente['sigla'] . ' ' . $cliente['nro_documento'] . ' · ' . $cliente['correo_cuenta'])) ?></p>
        <div class="cuenta-pestanas">
            <?php foreach ($opciones as [$enlace, $icono, $texto]): ?>
                <a href="<?= url($enlace) ?>" class="<?= $ruta === $enlace || ($enlace === '/cuenta' && str_starts_with($ruta, '/cuenta/reservas')) ? 'activo' : '' ?>"><i class="bi <?= $icono ?>"></i> <?= e($texto) ?></a>
            <?php endforeach; ?>
            <form method="post" action="<?= url('/cuenta/salir') ?>" class="ms-auto"><?= csrf_campo() ?><button class="btn btn-sm btn-outline-light" type="submit"><i class="bi bi-box-arrow-right"></i> Salir</button></form>
        </div>
    </div>
</section>
