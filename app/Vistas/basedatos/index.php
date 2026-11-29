<?php
/** @var \App\Core\Vista $this */
use App\Controllers\BaseDatosController;

echo $this->parcial('parciales/encabezado', [
    'titulo' => 'Base de datos',
    'descripcion' => 'Procedimientos almacenados, funciones, disparadores y vistas que existen en MySQL, leídos en vivo desde information_schema, con el lugar del sistema donde se usa cada uno.',
    'migas' => [['Administración', null], ['Base de datos', null]],
    'acciones' => puede('respaldo.descargar') ? '<a class="btn btn-primary" href="' . url('/panel/base-datos/respaldo') . '"><i class="bi bi-download"></i> Descargar respaldo</a>' : '',
]);

/** Bloque de código SQL plegable. */
$codigo = fn (string $sql) => '<details class="codigo-sql"><summary><i class="bi bi-code-slash"></i> Ver código SQL</summary><pre>' . e(trim($sql)) . '</pre></details>';
/** Descripción y dónde se usa. */
$uso = fn (array $o) => ($o['descripcion'] ? '<p class="mb-1">' . e($o['descripcion']) . '</p>' : '')
    . ($o['uso'] ? '<p class="fs-sm texto-suave mb-2"><i class="bi bi-signpost-split"></i> <strong>Dónde se usa:</strong> ' . e($o['uso']) . '</p>' : '');
?>
<div class="segmentos mb-3 flex-wrap">
    <?php foreach (BaseDatosController::PESTANAS as $clave => [$texto, $icono]): ?>
        <a class="<?= $pestana === $clave ? 'active' : '' ?>" href="<?= url('/panel/base-datos', ['pestana' => $clave]) ?>"><i class="bi <?= $icono ?>"></i> <?= $texto ?><?php if (isset($conteo[$clave])): ?> <span class="cuenta"><?= $conteo[$clave] ?></span><?php endif; ?></a>
    <?php endforeach; ?>
</div>

<?php if ($pestana === 'programacion'): ?>
    <div class="tarjeta mb-3">
        <div class="tarjeta-encabezado"><div><h2><i class="bi bi-play-circle"></i> Probar un procedimiento almacenado</h2><div class="subtitulo">Ejecuta <code>CALL sp_calcular_tasa_mensual(año, mes)</code> en MySQL y muestra lo que devuelve (CU-17).</div></div></div>
        <form class="tarjeta-cuerpo d-flex flex-wrap gap-2 align-items-end" method="post" action="<?= url('/panel/base-datos/tasa') ?>">
            <?= csrf_campo() ?>
            <div><label class="form-label" for="anio">Año</label><input class="form-control" type="number" id="anio" name="anio" min="2020" max="2100" value="<?= e(date('Y', strtotime('first day of last month'))) ?>" required></div>
            <div><label class="form-label" for="mes">Mes</label><select class="form-select" id="mes" name="mes"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>"<?= seleccionado((int) date('n', strtotime('first day of last month')), $m) ?>><?= $m ?></option><?php endfor; ?></select></div>
            <button class="btn btn-primario" type="submit"<?= puede('sobreventa.calcular') ? '' : ' disabled' ?>><i class="bi bi-lightning"></i> Ejecutar CALL</button>
        </form>
    </div>
    <?php foreach ($rutinas as $r): ?>
        <div class="tarjeta mb-3"><div class="tarjeta-cuerpo">
            <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                <span class="icono-chip <?= $r['tipo'] === 'PROCEDURE' ? 'chip-violeta' : 'chip-azul' ?>" style="width:30px;height:30px;font-size:.85rem;border-radius:8px"><i class="bi <?= $r['tipo'] === 'PROCEDURE' ? 'bi-gear' : 'bi-calculator' ?>"></i></span>
                <strong class="font-monospace"><?= e($r['nombre']) ?></strong>
                <span class="etiqueta-codigo"><?= $r['tipo'] === 'PROCEDURE' ? 'PROCEDIMIENTO' : 'FUNCIÓN' ?></span>
                <span class="fs-xs texto-tenue font-monospace">(<?= e(implode(', ', $r['parametros'])) ?>)<?= $r['tipo'] === 'FUNCTION' ? ' → ' . e($r['retorno']) : '' ?></span>
            </div>
            <?= $uso($r) ?>
            <?= $codigo((string) $r['codigo']) ?>
        </div></div>
    <?php endforeach; ?>

<?php elseif ($pestana === 'disparadores'): ?>
    <?php foreach ($disparadores as $t): ?>
        <div class="tarjeta mb-3"><div class="tarjeta-cuerpo">
            <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                <span class="icono-chip chip-ambar" style="width:30px;height:30px;font-size:.85rem;border-radius:8px"><i class="bi bi-lightning-charge"></i></span>
                <strong class="font-monospace"><?= e($t['nombre']) ?></strong>
                <span class="etiqueta-codigo"><?= e($t['momento'] . ' ' . $t['evento']) ?></span>
                <span class="fs-xs texto-tenue">en la tabla <code><?= e($t['tabla']) ?></code></span>
            </div>
            <?= $uso($t) ?>
            <?= $codigo((string) $t['codigo']) ?>
        </div></div>
    <?php endforeach; ?>

    <h2 class="h5 mt-4 mb-3">Actividad reciente de los disparadores</h2>
    <div class="row g-3">
        <div class="col-lg-4"><div class="tarjeta h-100">
            <div class="tarjeta-encabezado"><div><h3>trg_habitacion_historial</h3><div class="subtitulo">Últimos cambios de estado registrados</div></div></div>
            <?php foreach ($actividad['historial'] as $h): ?>
                <div class="item-lista"><div class="min-w-0"><div class="fw-medio">Hab. <?= e($h['numero']) ?>: <?= e(strtolower($h['estado_anterior'])) ?> → <?= e(strtolower($h['estado_nuevo'])) ?></div><div class="fs-xs texto-tenue"><?= e(fecha($h['fecha'], 'hora')) ?> · <?= e($h['motivo'] ?? '') ?></div></div></div>
            <?php endforeach; ?>
        </div></div>
        <div class="col-lg-4"><div class="tarjeta h-100">
            <div class="tarjeta-encabezado"><div><h3>trg_pago_bitacora</h3><div class="subtitulo">Pagos que el disparador dejó en la bitácora</div></div></div>
            <?php if ($actividad['pagos']): foreach ($actividad['pagos'] as $p): ?>
                <div class="item-lista"><div class="min-w-0"><div class="fw-medio"><?= e($p['descripcion']) ?></div><div class="fs-xs texto-tenue"><?= e(fecha($p['fecha'], 'hora')) ?><?= $p['nombre_usuario'] ? ' · @' . e($p['nombre_usuario']) : '' ?></div></div></div>
            <?php endforeach; else: ?>
                <div class="tarjeta-cuerpo texto-tenue fs-sm">Todavía no se registraron pagos desde que se instaló la base. Registre un pago en una reserva y aparecerá aquí.</div>
            <?php endif; ?>
        </div></div>
        <div class="col-lg-4"><div class="tarjeta h-100">
            <div class="tarjeta-encabezado"><div><h3>trg_cancelacion_reserva</h3><div class="subtitulo">Cancelaciones y el estado que dejó en la reserva</div></div></div>
            <?php foreach ($actividad['cancelaciones'] as $c): ?>
                <div class="item-lista"><div class="min-w-0"><div class="fw-medio"><?= e($c['codigo']) ?> <?= insignia($c['estado']) ?></div><div class="fs-xs texto-tenue"><?= e(fecha($c['fecha'], 'hora')) ?></div></div></div>
            <?php endforeach; ?>
        </div></div>
    </div>

<?php elseif ($pestana === 'vistas'): ?>
    <?php foreach ($vistas as $v): ?>
        <div class="tarjeta mb-3"><div class="tarjeta-cuerpo">
            <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                <span class="icono-chip chip-verde" style="width:30px;height:30px;font-size:.85rem;border-radius:8px"><i class="bi bi-eye"></i></span>
                <strong class="font-monospace"><?= e($v['nombre']) ?></strong>
                <span class="etiqueta-codigo">VISTA</span>
            </div>
            <?= $uso($v) ?>
            <?= $codigo((string) $v['codigo']) ?>
        </div></div>
    <?php endforeach; ?>

<?php elseif ($pestana === 'tablas'): ?>
    <div class="tarjeta">
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead><tr><th>Tabla</th><th class="text-end">Columnas</th><th class="text-end">Registros</th><th>Claves foráneas</th></tr></thead>
                <tbody>
                <?php foreach ($tablas as $t): ?>
                    <tr>
                        <td class="font-monospace fw-medio"><?= e($t['nombre']) ?></td>
                        <td class="text-end tabular"><?= numero($t['columnas']) ?></td>
                        <td class="text-end tabular"><?= numero($t['filas']) ?></td>
                        <td class="fs-xs texto-suave font-monospace"><?= e(implode(' · ', $t['foraneas'])) ?: '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="tarjeta-pie fs-sm texto-suave"><?= count($tablas) ?> tablas, <?= count($vistas) ?> vistas, <?= $conteo['programacion'] ?> procedimientos y funciones, <?= $conteo['disparadores'] ?> disparadores.</div>
    </div>

<?php else: ?>
    <?php
    $cambios = [
        ['1FN', 'Valores atómicos', 'categoria_habitacion.comodidades guardaba una lista «Wi-Fi|Minibar|…» en un solo campo.', 'Tabla comodidad (una fila por comodidad) y tabla intermedia categoria_comodidad (muchos a muchos con la categoría).'],
        ['3FN', 'Ciudad → país', 'huesped y solicitud_reserva guardaban la nacionalidad y la ciudad como texto («Lima, Perú»): el país se repetía y dependía de la ciudad.', 'Tablas pais y ciudad. El huésped guarda solo id_pais (nacionalidad) e id_ciudad (procedencia). Vista vw_huesped para mostrarlos en texto.'],
        ['3FN', 'Noches y precio por noche', 'detalle_reserva guardaba noches (sale de las fechas de la reserva) y precio_noche (sale de subtotal / noches).', 'Se quitaron: se calculan en la consulta. Se conserva el subtotal porque es el precio pactado.'],
        ['3FN', 'Monto total de la reserva', 'reserva.monto_total repetía la suma de los subtotales del detalle.', 'Función fn_monto_reserva() y vista vw_reserva.'],
        ['3FN', 'Cargos extra sin detalle', 'reserva.cargos_extra era un número suelto: no se sabía qué se consumió.', 'Tabla consumo (concepto, cantidad, precio unitario) y función fn_consumos_reserva().'],
        ['3FN', 'Total del recibo', 'recibo.total repetía el monto de la reserva.', 'Tablas factura y detalle_factura; el total lo calcula fn_total_factura(). El detalle es una copia de lo facturado porque la factura es un documento que no debe cambiar.'],
        ['3FN', 'Tasas mensuales', 'tasa_historica guardaba tasa_cancelacion y tasa_no_show, que dependen de otras columnas de la misma fila.', 'Se guardan solo los conteos; la vista vw_tasa_historica calcula las tasas.'],
    ];
    ?>
    <div class="tarjeta mb-3"><div class="tarjeta-cuerpo">
        <p class="mb-2">El modelo cumple la <strong>primera</strong>, <strong>segunda</strong> y <strong>tercera forma normal</strong>: todos los valores son atómicos (1FN), cada atributo depende de la clave completa (2FN; las tablas intermedias usan clave compuesta solo cuando la relación lo exige) y ningún atributo depende de otro que no sea clave (3FN).</p>
        <p class="fs-sm texto-suave mb-0">Los datos calculados se obtienen con funciones almacenadas y vistas, en lugar de guardarse repetidos.</p>
    </div></div>
    <div class="tarjeta">
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead><tr><th>Forma</th><th>Problema</th><th>Antes</th><th>Ahora</th></tr></thead>
                <tbody>
                <?php foreach ($cambios as [$forma, $problema, $antes, $ahora]): ?>
                    <tr>
                        <td><span class="etiqueta-codigo"><?= e($forma) ?></span></td>
                        <td class="fw-medio"><?= e($problema) ?></td>
                        <td class="texto-suave fs-sm"><?= e($antes) ?></td>
                        <td class="fs-sm"><?= e($ahora) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
