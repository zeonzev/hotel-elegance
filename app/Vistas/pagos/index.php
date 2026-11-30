<?php
/** @var \App\Core\Vista $this */
use App\Servicios\FacturaServicio;

echo $this->parcial('parciales/encabezado', [
    'titulo' => 'Pagos',
    'descripcion' => 'Todos los cobros registrados en las reservas: anticipos, hospedaje, consumos y penalidades. Cada pago lo valida el procedimiento sp_registrar_pago.',
    'migas' => [['Reservas', null], ['Pagos', null]],
    'acciones' => '<a class="btn btn-claro" href="' . url('/panel/pagos', ['formato' => 'csv'] + array_filter($filtros)) . '"><i class="bi bi-filetype-csv"></i> Exportar CSV</a>',
]);
$total = array_sum(array_map(fn ($m) => (float) $m['total'], $porMetodo));
?>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="tarjeta h-100"><div class="tarjeta-cuerpo">
        <div class="fs-xs texto-tenue text-uppercase">Total cobrado</div>
        <div class="serif fw-semibold" style="font-size:1.9rem"><?= e(bs($total, 0)) ?></div>
        <div class="fs-xs texto-suave"><?= numero($paginador->total) ?> pagos del <?= e(fecha($filtros['desde'])) ?> al <?= e(fecha($filtros['hasta'])) ?></div>
    </div></div></div>
    <?php foreach (array_slice($porMetodo, 0, 3) as $m): ?>
        <div class="col-sm-6 col-xl-3"><div class="tarjeta h-100"><div class="tarjeta-cuerpo">
            <div class="fs-xs texto-tenue text-uppercase"><?= e($m['nombre']) ?></div>
            <div class="fw-semibold fs-4 tabular"><?= e(bs($m['total'], 0)) ?></div>
            <div class="fs-xs texto-suave"><?= numero($m['cantidad']) ?> pagos · <?= $total > 0 ? numero($m['total'] / $total * 100, 1) : '0' ?> %</div>
        </div></div></div>
    <?php endforeach; ?>
</div>

<div class="tarjeta">
    <form class="filtros" method="get">
        <div class="con-icono buscar-tabla"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="<?= e($filtros['q']) ?>" placeholder="Código de reserva o referencia"></div>
        <select class="form-select w-auto" name="metodo" data-autoenviar><option value="">Todos los métodos</option><?php foreach ($metodos as $m): ?><option value="<?= $m['id_metodo_pago'] ?>"<?= seleccionado($filtros['metodo'], $m['id_metodo_pago']) ?>><?= e($m['nombre']) ?></option><?php endforeach; ?></select>
        <select class="form-select w-auto" name="concepto" data-autoenviar><option value="">Todos los conceptos</option><?php foreach (FacturaServicio::CONCEPTOS_PAGO as $v => $t): ?><option value="<?= $v ?>"<?= seleccionado($filtros['concepto'], $v) ?>><?= $t ?></option><?php endforeach; ?></select>
        <input type="date" class="form-control w-auto" name="desde" value="<?= e($filtros['desde']) ?>" aria-label="Desde">
        <input type="date" class="form-control w-auto" name="hasta" value="<?= e($filtros['hasta']) ?>" aria-label="Hasta">
        <button class="btn btn-claro" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
    </form>
    <?php if ($pagos): ?>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead><tr><th>Fecha</th><th>Reserva</th><th>Huésped</th><th>Concepto</th><th>Método</th><th>Referencia</th><th class="text-end">Monto</th><th>Usuario</th></tr></thead>
                <tbody>
                <?php foreach ($pagos as $p): ?>
                    <tr>
                        <td class="tabular text-nowrap"><?= e(fecha($p['fecha'], 'hora')) ?></td>
                        <td><a class="etiqueta-codigo" href="<?= url('/panel/reservas/' . $p['id_reserva']) ?>"><?= e($p['codigo']) ?></a></td>
                        <td><?= e($p['huesped']) ?></td>
                        <td><?= e(FacturaServicio::CONCEPTOS_PAGO[$p['concepto']] ?? $p['concepto']) ?></td>
                        <td><?= e($p['metodo']) ?></td>
                        <td class="font-monospace fs-xs"><?= e($p['referencia'] ?? '—') ?></td>
                        <td class="text-end tabular fw-semibold"><?= e(bs($p['monto'])) ?><?php if ($p['moneda'] === 'USD'): ?><div class="celda-secundaria fw-normal">pagó <?= e(usd_texto((float) $p['monto_moneda'])) ?> · TC <?= e(number_format((float) $p['tipo_cambio'], 2, ',', '.')) ?></div><?php endif; ?></td>
                        <td class="fs-sm texto-suave"><?= $p['nombre_usuario'] ? '@' . e($p['nombre_usuario']) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $this->parcial('parciales/paginacion', ['paginador' => $paginador, 'etiqueta' => 'pagos']) ?>
    <?php else: ?>
        <div class="tarjeta-cuerpo texto-suave">No hay pagos con esos filtros.</div>
    <?php endif; ?>
</div>
