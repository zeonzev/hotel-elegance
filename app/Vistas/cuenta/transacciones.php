<?php
/** @var \App\Core\Vista $this */
echo $this->parcial('cuenta/menu', ['cliente' => $cliente, 'encabezado' => 'Pagos y facturas', 'bajada' => count($pagos) . ' pago(s) por un total de ' . bs($total) . ' (≈ ' . usd($total) . ')']);
?>
<section class="seccion pt-5">
    <div class="contenedor">
        <div class="row g-4">
            <div class="col-lg-8">
                <h2 class="h3 mb-3">Mis transacciones</h2>
                <div class="tarjeta">
                    <?php if ($pagos): ?>
                        <div class="tabla-contenedor"><table class="tabla">
                            <thead><tr><th>Fecha</th><th>Reserva</th><th>Concepto</th><th>Método</th><th class="text-end">Monto</th></tr></thead>
                            <tbody>
                            <?php foreach ($pagos as $p): ?>
                                <tr data-href="<?= url('/cuenta/reservas/' . $p['codigo']) ?>">
                                    <td class="tabular"><?= e(fecha($p['fecha'], 'hora')) ?></td>
                                    <td><a href="<?= url('/cuenta/reservas/' . $p['codigo']) ?>"><?= e($p['codigo']) ?></a></td>
                                    <td><?= e(ucfirst(strtolower($p['concepto']))) ?></td>
                                    <td><?= e($p['metodo']) ?><?= $p['referencia'] ? '<div class="celda-secundaria font-monospace">' . e($p['referencia']) . '</div>' : '' ?></td>
                                    <td class="text-end tabular"><?= bs((float) $p['monto']) ?><?php if ($p['moneda'] === 'USD'): ?><div class="celda-secundaria">pagó <?= e(usd_texto((float) $p['monto_moneda'])) ?> · TC <?= e(number_format((float) $p['tipo_cambio'], 2, ',', '.')) ?></div><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    <?php else: ?>
                        <?= $this->parcial('parciales/vacio', ['icono' => 'bi-receipt', 'titulo' => 'Sin pagos', 'texto' => 'Aún no hay pagos registrados a su nombre.']) ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-4">
                <h2 class="h3 mb-3">Mis facturas</h2>
                <div class="tarjeta"><div class="tarjeta-cuerpo">
                    <?php foreach ($facturas as $f): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div><a class="fw-semibold" href="<?= url('/cuenta/facturas/' . $f['id_factura']) ?>" target="_blank" rel="noopener"><?= e($f['numero']) ?></a> <?= insignia($f['estado']) ?><div class="fs-xs texto-tenue"><?= e(fecha($f['fecha_emision'])) ?> · reserva <?= e($f['reserva']) ?></div></div>
                            <span class="tabular"><?= bs((float) $f['total']) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$facturas): ?><p class="texto-suave fs-sm mb-0">Todavía no tiene facturas emitidas.</p><?php endif; ?>
                </div></div>
            </div>
        </div>
    </div>
</section>
