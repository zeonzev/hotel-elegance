<?php
/** @var \App\Core\Vista $this */
$total = (float) $r['monto_total'] + (float) $r['cargos_extra'];
$saldo = max(0, $total - (float) $r['pagado']);
echo $this->parcial('cuenta/menu', ['cliente' => $cliente, 'encabezado' => 'Reserva ' . $r['codigo'], 'bajada' => fecha($r['fecha_ingreso']) . ' → ' . fecha($r['fecha_salida']) . ' · ' . $r['noches'] . ' noche(s) · ' . $r['canal']]);
?>
<section class="seccion pt-5">
    <div class="contenedor">
        <a href="<?= url('/cuenta') ?>" class="d-inline-block mb-4"><i class="bi bi-arrow-left"></i> Volver a mis reservas</a>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="tarjeta mb-4">
                    <div class="tarjeta-encabezado"><div><h2>Habitaciones</h2><div class="subtitulo">Estado de la reserva: <?= insignia($r['estado']) ?></div></div></div>
                    <div class="tabla-contenedor"><table class="tabla">
                        <thead><tr><th>Categoría</th><th>Habitación</th><th class="text-end">Promedio por noche</th><th class="text-end">Subtotal</th></tr></thead>
                        <tbody>
                        <?php foreach ($r['lineas'] as $l): ?>
                            <tr><td><?= e($l['categoria']) ?></td><td><?= $l['numero'] ? 'N.º ' . e($l['numero']) : '<span class="texto-tenue">Se asigna al llegar</span>' ?></td>
                                <td class="text-end tabular"><?= bs((float) $l['subtotal'] / max(1, (int) $r['noches'])) ?></td><td class="text-end tabular"><?= bs((float) $l['subtotal']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </div>
                <?php if ($r['consumos']): ?>
                    <div class="tarjeta mb-4">
                        <div class="tarjeta-encabezado"><div><h2>Consumos</h2></div></div>
                        <div class="tabla-contenedor"><table class="tabla">
                            <thead><tr><th>Fecha</th><th>Concepto</th><th class="text-end">Cant.</th><th class="text-end">Importe</th></tr></thead>
                            <tbody><?php foreach ($r['consumos'] as $c): ?><tr><td class="tabular"><?= e(fecha($c['fecha'], 'hora')) ?></td><td><?= e($c['concepto']) ?></td><td class="text-end"><?= (int) $c['cantidad'] ?></td><td class="text-end tabular"><?= bs((float) $c['importe']) ?></td></tr><?php endforeach; ?></tbody>
                        </table></div>
                    </div>
                <?php endif; ?>
                <div class="tarjeta">
                    <div class="tarjeta-encabezado"><div><h2>Pagos realizados</h2><div class="subtitulo">Transacciones registradas por el hotel para esta reserva</div></div></div>
                    <?php if ($r['pagos']): ?>
                        <div class="tabla-contenedor"><table class="tabla">
                            <thead><tr><th>Fecha</th><th>Concepto</th><th>Método</th><th>Referencia</th><th class="text-end">Monto</th></tr></thead>
                            <tbody><?php foreach ($r['pagos'] as $p): ?><tr><td class="tabular"><?= e(fecha($p['fecha'], 'hora')) ?></td><td><?= e(ucfirst(strtolower($p['concepto']))) ?></td><td><?= e($p['metodo']) ?></td><td class="font-monospace fs-xs"><?= e($p['referencia'] ?: '—') ?></td><td class="text-end tabular"><?= bs((float) $p['monto']) ?><?php if ($p['moneda'] === 'USD'): ?><div class="celda-secundaria">pagó <?= e(usd_texto((float) $p['monto_moneda'])) ?></div><?php endif; ?></td></tr><?php endforeach; ?></tbody>
                        </table></div>
                    <?php else: ?>
                        <?= $this->parcial('parciales/vacio', ['icono' => 'bi-wallet2', 'titulo' => 'Sin pagos registrados', 'texto' => 'Puede pagar el anticipo por QR o transferencia; recepción lo registrará aquí.']) ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="tarjeta mb-4"><div class="tarjeta-cuerpo">
                    <h2 class="h5 mb-3">Resumen</h2>
                    <dl class="row mb-0 fs-sm">
                        <dt class="col-7 fw-normal texto-suave">Hospedaje</dt><dd class="col-5 text-end tabular"><?= bs((float) $r['monto_total']) ?></dd>
                        <dt class="col-7 fw-normal texto-suave">Consumos</dt><dd class="col-5 text-end tabular"><?= bs((float) $r['cargos_extra']) ?></dd>
                        <dt class="col-7">Total</dt><dd class="col-5 text-end tabular fw-semibold"><?= bs($total) ?></dd>
                        <dt class="col-7 fw-normal texto-suave">Pagado</dt><dd class="col-5 text-end tabular"><?= bs((float) $r['pagado']) ?></dd>
                        <dt class="col-7">Saldo</dt><dd class="col-5 text-end tabular fw-semibold <?= $saldo > 0 ? 'texto-oro' : '' ?>"><?= bs($saldo) ?></dd>
                    </dl>
                    <div class="fs-xs texto-tenue mt-2">En dólares: total ≈ <?= usd($total) ?> · saldo ≈ <?= usd($saldo) ?> (tipo de cambio oficial de hoy: Bs <?= e(number_format(\App\Servicios\TipoCambioServicio::actual()['valor'], 2, ',', '.')) ?>).</div>
                </div></div>
                <div class="tarjeta"><div class="tarjeta-cuerpo">
                    <h2 class="h5 mb-3">Facturas</h2>
                    <?php foreach ($r['facturas'] as $f): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div><a class="fw-semibold" href="<?= url('/cuenta/facturas/' . $f['id_factura']) ?>" target="_blank" rel="noopener"><?= e($f['numero']) ?></a> <?= insignia($f['estado']) ?><div class="fs-xs texto-tenue"><?= e(fecha($f['fecha_emision'])) ?></div></div>
                            <span class="tabular"><?= bs((float) $f['total']) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$r['facturas']): ?><p class="texto-suave fs-sm mb-0">La factura se emite al hacer el check-out.</p><?php endif; ?>
                </div></div>
            </div>
        </div>
    </div>
</section>
