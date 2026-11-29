<?php
/** @var \App\Core\Vista $this */
echo $this->parcial('parciales/encabezado', [
    'titulo' => 'Tablero de limpieza',
    'cu' => 'CU-10',
    'descripcion' => 'Habitaciones por limpiar, salidas del día y habitaciones listas. Primero aparecen las que reciben huéspedes hoy.',
    'migas' => [['Operación', null], ['Limpieza', null]],
]);
$boton = fn (int $id, string $accion, string $texto, string $clase, string $icono) =>
    '<form method="post" action="' . url("/panel/limpieza/$id/$accion") . '">' . csrf_campo()
    . '<button class="btn btn-sm ' . $clase . '" type="submit"><i class="bi ' . $icono . '"></i> ' . $texto . '</button></form>';
?>
<div class="row g-3 mb-4">
    <?php foreach ([['Por limpiar', count($porLimpiar), 'bi-stars', 'chip-ambar'], ['Salidas pendientes', count($salidas), 'bi-box-arrow-right', 'chip-azul'], ['Listas', count($disponibles), 'bi-check-circle', 'chip-verde'], ['En mantenimiento', $mantenimiento, 'bi-tools', 'chip-rojo']] as [$t, $n, $i, $c]): ?>
        <div class="col-6 col-xl-3"><div class="tarjeta h-100"><div class="tarjeta-cuerpo d-flex gap-3 align-items-center">
            <span class="icono-chip <?= $c ?>"><i class="bi <?= $i ?>"></i></span>
            <div><div class="fs-xs texto-tenue text-uppercase"><?= $t ?></div><div class="fw-semibold fs-4 tabular"><?= $n ?></div></div>
        </div></div></div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-xl-4">
        <div class="tarjeta h-100">
            <div class="tarjeta-encabezado"><div><h2><i class="bi bi-stars texto-oro"></i> Por limpiar</h2><div class="subtitulo">Al terminar, la habitación queda disponible</div></div></div>
            <?php foreach ($porLimpiar as $h): ?>
                <div class="item-lista">
                    <span class="avatar avatar-sm"><?= e($h['numero']) ?></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-medio"><?= e($h['categoria']) ?> · piso <?= (int) $h['piso'] ?></div>
                        <?php if ($h['llegada']): ?><div class="fs-xs text-danger fw-semibold"><i class="bi bi-exclamation-triangle"></i> Llega hoy: <?= e($h['llegada']['huesped']) ?></div><?php endif; ?>
                        <?php if ($h['desde']): ?><div class="fs-xs texto-tenue">Desde <?= e(fecha($h['desde'], 'hora')) ?></div><?php endif; ?>
                    </div>
                    <?= puede('habitaciones.estado') ? $boton((int) $h['id_habitacion'], 'terminar', 'Lista', 'btn-exito', 'bi-check2') : '' ?>
                </div>
            <?php endforeach; ?>
            <?php if (!$porLimpiar): ?><div class="tarjeta-cuerpo texto-suave fs-sm">No hay habitaciones pendientes de limpieza.</div><?php endif; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="tarjeta h-100">
            <div class="tarjeta-encabezado"><div><h2><i class="bi bi-box-arrow-right"></i> Salidas de hoy</h2><div class="subtitulo">Pasarán a limpieza con el check-out</div></div></div>
            <?php foreach ($salidas as $s): ?>
                <div class="item-lista">
                    <span class="avatar avatar-sm avatar-noche"><?= e($s['numero']) ?></span>
                    <div class="flex-grow-1 min-w-0"><div class="fw-medio"><?= e($s['huesped']) ?></div><div class="fs-xs texto-tenue"><?= e($s['codigo']) ?> · piso <?= (int) $s['piso'] ?></div></div>
                    <?php if (puede('recepcion.operar')): ?><a class="btn btn-sm btn-claro" href="<?= url('/panel/reservas/' . $s['id_reserva'] . '/checkout') ?>">Check-out</a><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if (!$salidas): ?><div class="tarjeta-cuerpo texto-suave fs-sm">No quedan salidas pendientes hoy.</div><?php endif; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="tarjeta mb-4">
            <div class="tarjeta-encabezado"><div><h2><i class="bi bi-check-circle text-success"></i> Listas</h2><div class="subtitulo">Disponibles para recibir huéspedes</div></div></div>
            <?php foreach ($disponibles as $h): ?>
                <div class="item-lista">
                    <span class="avatar avatar-sm"><?= e($h['numero']) ?></span>
                    <div class="flex-grow-1 min-w-0"><div class="fw-medio"><?= e($h['categoria']) ?></div>
                        <?php if ($h['llegada']): ?><div class="fs-xs texto-tenue">Llega hoy: <?= e($h['llegada']['huesped']) ?></div><?php endif; ?></div>
                    <?= puede('habitaciones.estado') ? $boton((int) $h['id_habitacion'], 'enviar', 'Limpiar', 'btn-claro', 'bi-stars') : '' ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="tarjeta">
            <div class="tarjeta-encabezado"><h2>Terminadas hoy</h2></div>
            <?php foreach ($hechas as $l): ?>
                <div class="item-lista"><div class="min-w-0">Habitación <strong><?= e($l['numero']) ?></strong><div class="fs-xs texto-tenue"><?= e(fecha($l['fecha'], 'hora')) ?><?= $l['nombre_usuario'] ? ' · @' . e($l['nombre_usuario']) : '' ?></div></div></div>
            <?php endforeach; ?>
            <?php if (!$hechas): ?><div class="tarjeta-cuerpo texto-suave fs-sm">Todavía no se terminó ninguna limpieza hoy.</div><?php endif; ?>
        </div>
    </div>
</div>
