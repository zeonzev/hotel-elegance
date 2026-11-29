<?php
/**
 * Tarjeta «Facturación» del detalle de una reserva.
 * @var \App\Core\Vista $this
 * @var array $r reserva
 * @var array $facturas facturas de la reserva (vw_factura)
 * @var array|null $vigente factura vigente
 */
$id = (int) $r['id_reserva'];
?>
<div class="tarjeta mb-4">
    <div class="tarjeta-encabezado"><div><h2>Facturación</h2><div class="subtitulo">Factura con NIT/CI (CU-16)</div></div></div>
    <?php foreach ($facturas as $f): ?>
        <div class="item-lista align-items-start">
            <span class="icono-chip <?= $f['estado'] === 'VIGENTE' ? 'chip-verde' : 'chip-rojo' ?>" style="width:32px;height:32px;font-size:.9rem;border-radius:9px"><i class="bi bi-receipt"></i></span>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex flex-wrap gap-2 align-items-center"><a class="fw-semibold" href="<?= url('/panel/facturas/' . $f['id_factura']) ?>" target="_blank" rel="noopener"><?= e($f['numero']) ?></a><?= insignia($f['estado']) ?></div>
                <div class="fs-xs texto-tenue">NIT/CI <?= e($f['nit_ci']) ?> · <?= e($f['razon_social']) ?></div>
                <div class="fs-xs texto-tenue"><?= e(fecha($f['fecha_emision'], 'hora')) ?><?= $f['estado'] === 'ANULADA' ? ' · ' . e((string) $f['motivo_anulacion']) : '' ?></div>
            </div>
            <span class="tabular fw-semibold"><?= e(bs($f['total'])) ?></span>
        </div>
    <?php endforeach; ?>

    <?php if ($vigente && puede('facturas.anular')): ?>
        <div class="tarjeta-pie">
            <button class="btn btn-sm btn-peligro-suave" type="button" data-bs-toggle="modal" data-bs-target="#modal-anular-factura"><i class="bi bi-slash-circle"></i> Anular factura <?= e($vigente['numero']) ?></button>
        </div>
        <div class="modal fade" id="modal-anular-factura" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="post" action="<?= url('/panel/facturas/' . $vigente['id_factura'] . '/anular') ?>">
                    <?= csrf_campo() ?>
                    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-slash-circle text-danger"></i> Anular factura <?= e($vigente['numero']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                    <div class="modal-body">
                        <p class="fs-sm texto-suave">La factura no se elimina: queda registrada como <strong>anulada</strong> con el motivo, y después se puede emitir otra con los datos correctos.</p>
                        <label class="form-label" for="motivo">Motivo de la anulación *</label>
                        <input class="form-control" id="motivo" name="motivo" minlength="5" maxlength="255" required placeholder="Ej.: NIT del cliente incorrecto">
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-claro" data-bs-dismiss="modal">Volver</button><button class="btn btn-peligro" type="submit"><i class="bi bi-slash-circle"></i> Anular</button></div>
                </form>
            </div>
        </div>
    <?php elseif (!$vigente && $r['estado'] === 'FINALIZADA' && puede('facturas.emitir')): ?>
        <form class="tarjeta-cuerpo<?= $facturas ? ' border-top' : '' ?>" method="post" action="<?= url("/panel/reservas/$id/factura") ?>">
            <?= csrf_campo() ?>
            <p class="fs-sm texto-suave mb-2">La reserva no tiene una factura vigente. Emita una con los datos del cliente:</p>
            <div class="mb-2"><label class="form-label" for="nit_ci">NIT o CI *</label><input class="form-control<?= clase_error('nit_ci') ?>" id="nit_ci" name="nit_ci" maxlength="20" required value="<?= e(anterior('nit_ci', $r['nro_documento'])) ?>"><?= mensaje_error('nit_ci') ?></div>
            <div class="mb-3"><label class="form-label" for="razon_social">Razón social *</label><input class="form-control<?= clase_error('razon_social') ?>" id="razon_social" name="razon_social" maxlength="120" required value="<?= e(anterior('razon_social', $r['huesped'])) ?>"><?= mensaje_error('razon_social') ?></div>
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-receipt"></i> Emitir factura</button>
        </form>
    <?php elseif (!$facturas): ?>
        <div class="tarjeta-cuerpo fs-sm texto-suave">La factura se emite al registrar el check-out.</div>
    <?php endif; ?>
</div>
