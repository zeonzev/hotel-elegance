<?php
/** @var \App\Core\Vista $this */
echo $this->parcial('cuenta/menu', ['cliente' => $cliente]);
$fila = function (array $r) {
    $total = (float) $r['monto_total'] + (float) $r['cargos_extra'];
    return '<tr data-href="' . url('/cuenta/reservas/' . $r['codigo']) . '">'
        . '<td><div class="celda-principal">' . e($r['codigo']) . '</div><div class="celda-secundaria">' . e($r['categorias'] ?? '') . '</div></td>'
        . '<td class="tabular">' . e(fecha($r['fecha_ingreso'])) . ' → ' . e(fecha($r['fecha_salida'])) . '<div class="celda-secundaria">' . (int) $r['noches'] . ' noche(s)</div></td>'
        . '<td>' . insignia($r['estado']) . '</td>'
        . '<td class="text-end tabular">' . bs($total) . '<div class="celda-secundaria">≈ ' . usd($total) . '</div></td>'
        . '<td class="text-end tabular">' . bs((float) $r['pagado']) . '</td>'
        . '<td class="text-end"><a class="btn btn-sm btn-claro" href="' . url('/cuenta/reservas/' . $r['codigo']) . '">Ver</a></td></tr>';
};
?>
<section class="seccion pt-5">
    <div class="contenedor">
        <div class="row g-3 mb-5">
            <?php foreach ([['bi-moon-stars', $resumen['estadias'], 'Estadías'], ['bi-calendar3', $resumen['noches'], 'Noches con nosotros'], ['bi-wallet2', bs($resumen['gastado']), 'Total de estadías'], ['bi-hourglass-split', bs($resumen['saldo']), 'Saldo por pagar']] as [$ico, $valor, $texto]): ?>
                <div class="col-6 col-lg-3"><div class="servicio h-100"><i class="bi <?= $ico ?>"></i><h3 class="mb-1 tabular" style="font-size:1.5rem"><?= is_string($valor) ? $valor : (int) $valor ?></h3><p><?= e($texto) ?></p></div></div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h2 class="h3 mb-0">Próximas reservas</h2>
            <a href="<?= url('/reservar') ?>" class="btn btn-oro"><i class="bi bi-plus-lg"></i> Nueva solicitud de reserva</a>
        </div>
        <div class="tarjeta mb-5">
            <?php if ($proximas): ?>
                <div class="tabla-contenedor"><table class="tabla">
                    <thead><tr><th>Reserva</th><th>Fechas</th><th>Estado</th><th class="text-end">Total</th><th class="text-end">Pagado</th><th></th></tr></thead>
                    <tbody><?php foreach ($proximas as $r) { echo $fila($r); } ?></tbody>
                </table></div>
            <?php else: ?>
                <?= $this->parcial('parciales/vacio', ['icono' => 'bi-calendar2-plus', 'titulo' => 'No tiene reservas próximas', 'texto' => 'Cuando reserve, aquí verá sus fechas, habitación y saldo.']) ?>
            <?php endif; ?>
        </div>

        <?php if ($solicitudes): ?>
            <h2 class="h3 mb-3">Solicitudes enviadas desde la web</h2>
            <div class="tarjeta mb-5"><div class="tabla-contenedor"><table class="tabla">
                <thead><tr><th>Enviada</th><th>Habitación</th><th>Fechas</th><th>Estado</th><th class="text-end">Estimado</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($solicitudes as $s): ?>
                    <tr>
                        <td class="tabular"><?= e(fecha($s['fecha'], 'hora')) ?></td>
                        <td><?= e($s['categoria']) ?> · <?= (int) $s['cantidad_personas'] ?> pers.</td>
                        <td class="tabular"><?= e(fecha($s['fecha_ingreso'])) ?> → <?= e(fecha($s['fecha_salida'])) ?></td>
                        <td><?= $s['estado'] === 'ATENDIDA' && $s['codigo'] ? '<span class="insignia insignia-verde"><i class="bi bi-check2"></i>Reserva ' . e($s['codigo']) . '</span>' : insignia($s['estado'] === 'NUEVA' ? 'PENDIENTE' : 'CANCELADA') ?></td>
                        <td class="text-end tabular"><?= $s['monto_estimado'] !== null ? bs((float) $s['monto_estimado']) : '—' ?></td>
                        <td class="text-end">
                            <?php if ($s['estado'] === 'NUEVA'): ?>
                                <form method="post" action="<?= url('/cuenta/solicitudes/' . $s['id_solicitud'] . '/cancelar') ?>" data-confirmar="¿Cancelar esta solicitud?" data-confirmar-texto="La recepción ya no la atenderá." data-confirmar-boton="Cancelar solicitud"><?= csrf_campo() ?><button class="btn btn-sm btn-peligro-suave" type="submit">Cancelar</button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div></div>
        <?php endif; ?>

        <h2 class="h3 mb-3">Historial de reservas</h2>
        <div class="tarjeta">
            <?php if ($historial): ?>
                <div class="tabla-contenedor"><table class="tabla">
                    <thead><tr><th>Reserva</th><th>Fechas</th><th>Estado</th><th class="text-end">Total</th><th class="text-end">Pagado</th><th></th></tr></thead>
                    <tbody><?php foreach ($historial as $r) { echo $fila($r); } ?></tbody>
                </table></div>
            <?php else: ?>
                <?= $this->parcial('parciales/vacio', ['icono' => 'bi-clock-history', 'titulo' => 'Aún no tiene estadías', 'texto' => 'Sus estadías terminadas o canceladas aparecerán aquí.']) ?>
            <?php endif; ?>
        </div>
        <p class="fs-sm texto-tenue mt-3">Para cambiar o cancelar una reserva confirmada comuníquese con recepción: <?= e(ajuste('hotel_telefono')) ?> · WhatsApp <?= e(ajuste('hotel_whatsapp')) ?>.</p>
    </div>
</section>
