<?php
/** @var \App\Core\Vista $this */
echo $this->parcial('parciales/encabezado', [
    'titulo' => 'Lista de espera',
    'descripcion' => 'Huéspedes que quieren una habitación en fechas sin disponibilidad. Cuando una cancelación libera lugar, el registro pasa a «Avisar».',
    'migas' => [['Reservas', null], ['Lista de espera', null]],
]);
$gestiona = puede('reservas.gestionar');
?>
<div class="row g-4">
    <?php if ($gestiona): ?>
    <div class="col-xl-4">
        <form class="tarjeta" method="post" action="<?= url('/panel/lista-espera') ?>">
            <?= csrf_campo() ?>
            <div class="tarjeta-encabezado"><h2><i class="bi bi-hourglass-split"></i> Agregar a la lista</h2></div>
            <div class="tarjeta-cuerpo row g-3">
                <div class="col-12"><label class="form-label" for="nro_documento">Documento del huésped *</label><input class="form-control<?= clase_error('nro_documento') ?>" id="nro_documento" name="nro_documento" required value="<?= e(anterior('nro_documento')) ?>"><?= mensaje_error('nro_documento') ?></div>
                <div class="col-12"><label class="form-label" for="id_categoria">Categoría *</label><select class="form-select" id="id_categoria" name="id_categoria"><?php foreach ($categorias as $c): ?><option value="<?= $c['id_categoria'] ?>"<?= seleccionado(anterior('id_categoria'), $c['id_categoria']) ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><label class="form-label" for="fecha_ingreso">Ingreso *</label><input class="form-control<?= clase_error('fecha_ingreso') ?>" type="date" id="fecha_ingreso" name="fecha_ingreso" min="<?= hoy() ?>" required value="<?= e(anterior('fecha_ingreso', hoy())) ?>"><?= mensaje_error('fecha_ingreso') ?></div>
                <div class="col-6"><label class="form-label" for="fecha_salida">Salida *</label><input class="form-control<?= clase_error('fecha_salida') ?>" type="date" id="fecha_salida" name="fecha_salida" required value="<?= e(anterior('fecha_salida', date('Y-m-d', strtotime('+2 days')))) ?>"><?= mensaje_error('fecha_salida') ?></div>
                <div class="col-12"><label class="form-label" for="cantidad_personas">Personas *</label><input class="form-control" type="number" min="1" max="8" id="cantidad_personas" name="cantidad_personas" value="<?= e(anterior('cantidad_personas', '2')) ?>"></div>
                <div class="col-12"><label class="form-label" for="observaciones">Observaciones</label><input class="form-control" id="observaciones" name="observaciones" maxlength="255" value="<?= e(anterior('observaciones')) ?>"></div>
                <div class="col-12"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-plus-lg"></i> Agregar</button></div>
            </div>
        </form>
    </div>
    <?php endif; ?>
    <div class="<?= $gestiona ? 'col-xl-8' : 'col-12' ?>">
        <div class="tarjeta">
            <div class="filtros">
                <div class="segmentos">
                    <a class="<?= $verTodas ? '' : 'active' ?>" href="<?= url('/panel/lista-espera') ?>">En espera</a>
                    <a class="<?= $verTodas ? 'active' : '' ?>" href="<?= url('/panel/lista-espera', ['ver' => 'todas']) ?>">Todas</a>
                </div>
            </div>
            <?php foreach ($filas as $f): $activa = in_array($f['estado'], ['EN_ESPERA', 'AVISAR'], true); ?>
                <div class="item-lista align-items-start flex-wrap">
                    <span class="avatar"><?= e(iniciales($f['huesped'])) ?></span>
                    <div class="flex-grow-1 min-w-0" style="flex-basis: 260px">
                        <div class="d-flex flex-wrap gap-2 align-items-center"><strong><?= e($f['huesped']) ?></strong><?= insignia($f['estado']) ?><?php if ($f['codigo']): ?><a class="etiqueta-codigo" href="<?= url('/panel/reservas/' . $f['id_reserva']) ?>"><?= e($f['codigo']) ?></a><?php endif; ?></div>
                        <div class="fs-sm mt-1"><?= e($f['categoria']) ?> · <?= e(fecha($f['fecha_ingreso'], 'dia')) ?> → <?= e(fecha($f['fecha_salida'], 'dia')) ?> · <?= (int) $f['cantidad_personas'] ?> persona(s)</div>
                        <div class="fs-xs texto-tenue">Doc. <?= e($f['nro_documento']) ?> · <?= e($f['telefono'] ?: 'sin teléfono') ?> · registrado el <?= e(fecha($f['fecha_registro'])) ?></div>
                        <?php if ($f['observaciones']): ?><div class="fs-xs texto-suave mt-1">«<?= e($f['observaciones']) ?>»</div><?php endif; ?>
                        <?php if ($activa): ?><div class="fs-xs mt-1 <?= $f['libres'] ? 'text-success fw-semibold' : 'texto-tenue' ?>"><?= $f['libres'] ? '<i class="bi bi-check-circle"></i> Hay ' . $f['libres'] . ' habitación(es) libre(s) para esas fechas' : 'Todavía sin disponibilidad' ?></div><?php endif; ?>
                    </div>
                    <?php if ($gestiona): ?>
                        <div class="d-flex gap-2">
                            <?php if ($activa): ?>
                                <form method="post" action="<?= url('/panel/lista-espera/' . $f['id_espera'] . '/atender') ?>"><?= csrf_campo() ?><button class="btn btn-sm <?= $f['libres'] ? 'btn-primary' : 'btn-claro' ?>" type="submit"<?= $f['libres'] ? '' : ' disabled' ?>><i class="bi bi-calendar-plus"></i> Reservar</button></form>
                                <form method="post" action="<?= url('/panel/lista-espera/' . $f['id_espera'] . '/descartar') ?>" data-confirmar="¿Quitar de la lista de espera?" data-confirmar-boton="Quitar"><?= csrf_campo() ?><button class="btn btn-sm btn-claro" type="submit">Quitar</button></form>
                            <?php else: ?>
                                <form method="post" action="<?= url('/panel/lista-espera/' . $f['id_espera'] . '/eliminar') ?>" data-confirmar="¿Eliminar este registro?" data-confirmar-boton="Eliminar"><?= csrf_campo() ?><button class="btn btn-sm btn-peligro-suave" type="submit"><i class="bi bi-trash3"></i></button></form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if (!$filas): ?><div class="tarjeta-cuerpo texto-suave">No hay huéspedes en la lista de espera.</div><?php endif; ?>
        </div>
    </div>
</div>
