<?php
/** @var \App\Core\Vista $this */
echo $this->parcial('parciales/encabezado', [
    'titulo' => 'Facturas',
    'cu' => 'CU-08',
    'descripcion' => 'Facturas emitidas en el check-out con NIT/CI y razón social. Una factura no se elimina: si tiene un error se anula y se emite otra.',
    'migas' => [['Reservas', null], ['Facturas', null]],
]);
?>
<div class="row g-3 mb-4">
    <?php foreach ([['Facturado (vigentes)', bs($resumen['facturado'], 0), 'bi-receipt', 'chip-verde'], ['Facturas emitidas', numero($resumen['cantidad']), 'bi-files', 'chip-azul'], ['Anuladas', numero($resumen['anuladas']), 'bi-slash-circle', 'chip-rojo']] as [$t, $v, $i, $c]): ?>
        <div class="col-md-4"><div class="tarjeta h-100"><div class="tarjeta-cuerpo d-flex gap-3 align-items-center">
            <span class="icono-chip <?= $c ?>"><i class="bi <?= $i ?>"></i></span>
            <div><div class="fs-xs texto-tenue text-uppercase"><?= $t ?></div><div class="fw-semibold fs-4 tabular"><?= e($v) ?></div></div>
        </div></div></div>
    <?php endforeach; ?>
</div>

<div class="tarjeta">
    <form class="filtros" method="get">
        <div class="con-icono buscar-tabla"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="<?= e($filtros['q']) ?>" placeholder="Número, NIT/CI, razón social o reserva"></div>
        <select class="form-select w-auto" name="estado" data-autoenviar><option value="">Vigentes y anuladas</option><?php foreach (['VIGENTE' => 'Vigentes', 'ANULADA' => 'Anuladas'] as $v => $t): ?><option value="<?= $v ?>"<?= seleccionado($filtros['estado'], $v) ?>><?= $t ?></option><?php endforeach; ?></select>
        <input type="date" class="form-control w-auto" name="desde" value="<?= e($filtros['desde']) ?>" aria-label="Desde">
        <input type="date" class="form-control w-auto" name="hasta" value="<?= e($filtros['hasta']) ?>" aria-label="Hasta">
        <button class="btn btn-claro" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
    </form>
    <?php if ($facturas): ?>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead><tr><th>Número</th><th>Fecha</th><th>Reserva</th><th>NIT/CI</th><th>Razón social</th><th class="text-end">Total</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($facturas as $f): ?>
                    <tr>
                        <td class="fw-semibold font-monospace"><?= e($f['numero']) ?></td>
                        <td class="tabular text-nowrap"><?= e(fecha($f['fecha_emision'], 'hora')) ?></td>
                        <td><a class="etiqueta-codigo" href="<?= url('/panel/reservas/' . $f['id_reserva']) ?>"><?= e($f['reserva']) ?></a></td>
                        <td class="font-monospace fs-sm"><?= e($f['nit_ci']) ?></td>
                        <td><?= e($f['razon_social']) ?><?php if ($f['estado'] === 'ANULADA'): ?><div class="fs-xs texto-tenue"><?= e((string) $f['motivo_anulacion']) ?></div><?php endif; ?></td>
                        <td class="text-end tabular fw-semibold"><?= e(bs($f['total'])) ?></td>
                        <td><?= insignia($f['estado']) ?></td>
                        <td class="text-end"><a class="btn btn-sm btn-claro" href="<?= url('/panel/facturas/' . $f['id_factura']) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Ver</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $this->parcial('parciales/paginacion', ['paginador' => $paginador, 'etiqueta' => 'facturas']) ?>
    <?php else: ?>
        <div class="tarjeta-cuerpo texto-suave">No hay facturas con esos filtros.</div>
    <?php endif; ?>
</div>
