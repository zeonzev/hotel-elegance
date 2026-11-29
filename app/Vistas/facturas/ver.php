<?php
/**
 * Factura imprimible (CU-16).
 * @var \App\Core\Vista $this
 * @var array $f factura (vw_factura + detalle)
 * @var array $r reserva
 */
?>
<div class="documento">
    <?= $this->parcial('parciales/membrete') ?>
    <?php if ($f['estado'] === 'ANULADA'): ?>
        <div class="mb-4 p-3 rounded-3 fw-semibold text-center" style="border:2px solid #B4553F;color:#B4553F;letter-spacing:.12em">
            FACTURA ANULADA el <?= e(fecha($f['fecha_anulacion'], 'hora')) ?> · <?= e((string) $f['motivo_anulacion']) ?>
        </div>
    <?php endif; ?>
    <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
        <div>
            <div class="sobretitulo">Factura</div>
            <h1 class="serif mb-0" style="font-size:2.2rem"><?= e($f['numero']) ?></h1>
            <div class="fs-sm" style="color:#5E6675">Emitida el <?= e(fecha($f['fecha_emision'], 'hora')) ?> · reserva <?= e($f['reserva']) ?></div>
        </div>
        <div class="text-end">
            <div class="fs-xs text-uppercase" style="letter-spacing:.12em;color:#8D93A0">Señor(es)</div>
            <div class="fw-semibold fs-5"><?= e($f['razon_social']) ?></div>
            <div class="fs-sm" style="color:#5E6675">NIT/CI: <?= e($f['nit_ci']) ?></div>
            <div class="fs-sm" style="color:#5E6675">Huésped: <?= e($r['huesped']) ?></div>
        </div>
    </div>
    <table class="mb-4">
        <thead><tr><th>Concepto</th><th class="text-center">Cantidad</th><th class="text-end">Precio unitario</th><th class="text-end">Importe</th></tr></thead>
        <tbody>
            <?php foreach ($f['detalle'] as $d): ?>
                <tr><td><?= e($d['concepto']) ?></td><td class="text-center"><?= (int) $d['cantidad'] ?></td><td class="text-end"><?= e(bs($d['precio_unitario'])) ?></td><td class="text-end"><?= e(bs($d['importe'])) ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="row justify-content-end">
        <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-baseline pt-2" style="border-top:2px solid #1A2230"><span class="fw-semibold">Total Bs</span><span class="serif fw-semibold" style="font-size:1.8rem"><?= e(bs($f['total'])) ?></span></div>
        </div>
    </div>
    <div class="d-flex justify-content-between align-items-end mt-5 pt-4 fs-xs" style="color:#8D93A0;border-top:1px dashed #E7E2D8">
        <span>Documento académico generado por el Sistema de Administración Web de Reservas — Hotel Elegance.<br>No tiene validez fiscal ante el Servicio de Impuestos Nacionales.</span>
        <span class="text-center" style="min-width:180px"><span class="d-block" style="border-top:1px solid #8D93A0;padding-top:.3rem">Emitida por<?= $f['nombre_usuario'] ? ' @' . e($f['nombre_usuario']) : '' ?></span></span>
    </div>
</div>
