<?php
/** @var \App\Core\Vista $this */
$acciones = '<a class="btn btn-claro" href="' . url('/panel/sobreventa/historial') . '"><i class="bi bi-clock-history"></i> Historial</a>';
if (puede('sobreventa.calcular')) {
    $acciones .= '<form method="post" action="' . url('/panel/sobreventa/tasas') . '">' . csrf_campo() . '<button class="btn btn-claro" type="submit"><i class="bi bi-arrow-repeat"></i> Recalcular tasas</button></form>';
}
echo $this->parcial('parciales/encabezado', [
    'titulo' => 'Política de sobreventa',
    'cu' => 'CU-09',
    'descripcion' => 'Teoría de Decisiones: ¿conviene aceptar reservas de más cuando el hotel está lleno, sabiendo que algunos huéspedes no se presentan?',
    'migas' => [['Inteligencia', null], ['Sobreventa', null]],
    'acciones' => $acciones,
]);
$aceptar = $e['decision'] === 'ACEPTAR';
$pct = fn ($v, $d = 1) => numero($v * 100, $d) . ' %';
$n = $e['reservas'];
$cap = $e['capacidad'];
$q = $e['q'];
$p = $e['p_ausencia'];
?>
<div class="tarjeta mb-4">
    <form class="tarjeta-cuerpo row g-3 align-items-end" method="get">
        <div class="col-md-6 col-xl-3"><label class="form-label" for="fecha">Noche a evaluar</label><input type="date" class="form-control" id="fecha" name="fecha" value="<?= e($e['fecha']) ?>"></div>
        <div class="col-md-6 col-xl-3"><label class="form-label" for="ingreso">Ingreso de la reserva adicional (Bs)</label><input type="number" step="0.01" min="1" class="form-control" id="ingreso" name="ingreso" value="<?= e(number_format($e['ingreso'], 2, '.', '')) ?>"></div>
        <div class="col-md-6 col-xl-3"><label class="form-label" for="fuente">Probabilidades de ausencia</label>
            <select class="form-select" id="fuente" name="fuente">
                <option value="HISTORICO"<?= $e['fuente'] === 'HISTORICO' ? ' selected' : '' ?>>Tasa mensual histórica</option>
                <option value="MARKOV"<?= $e['fuente'] === 'MARKOV' ? ' selected' : '' ?>>Cadena de Markov (absorción)</option>
            </select></div>
        <div class="col-md-3 col-xl-1"><label class="form-label" for="alfa" title="Coeficiente de optimismo de Hurwicz">α Hurwicz</label><input type="number" step="0.05" min="0" max="1" class="form-control" id="alfa" name="alfa" value="<?= e(number_format($e['criterios']['alfa'], 2, '.', '')) ?>"></div>
        <div class="col-md-3 col-xl-2"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-calculator"></i> Evaluar</button></div>
        <div class="col-12">
            <div class="form-label">Noches que superan el umbral (<?= numero($config['umbral_ocupacion']) ?> %)</div>
            <div class="d-flex flex-wrap gap-1">
                <?php foreach (array_slice($alertas, 0, 12, true) as $f => $a): ?>
                    <a href="<?= url('/panel/sobreventa', ['fecha' => $f] + ($e['fuente'] === 'MARKOV' ? ['fuente' => 'MARKOV'] : [])) ?>" class="insignia <?= $f === $e['fecha'] ? 'insignia-oro' : 'insignia-rojo' ?>"><?= e(fecha($f, 'dia')) ?> · <?= numero($a['porcentaje'], 0) ?> %</a>
                <?php endforeach; ?>
                <?php if (!$alertas): ?><span class="fs-sm texto-tenue">Ninguna en los próximos 30 días.</span><?php endif; ?>
            </div>
        </div>
    </form>
</div>

<div class="veredicto <?= $aceptar ? 'veredicto-aceptar' : 'veredicto-rechazar' ?> mb-4 animar-entrada">
    <span class="icono-chip"><i class="bi <?= $aceptar ? 'bi-hand-thumbs-up' : 'bi-hand-thumbs-down' ?>"></i></span>
    <div class="flex-grow-1">
        <div class="sobretitulo" style="color:inherit">Recomendación del modelo · <?= e(fecha($e['fecha'], 'larga')) ?></div>
        <h3><?= $aceptar ? 'ACEPTAR una reserva adicional' : 'RECHAZAR la reserva adicional' ?></h3>
        <div class="fs-sm mt-1"><?= e($e['motivo']) ?> VE(aceptar) = <strong><?= e(bs($e['ve_aceptar'])) ?></strong> frente a VE(rechazar) = Bs 0,00. El nivel óptimo es +<?= (int) $e['nivel_optimo'] ?> y esta noche hay <?= $n ?> reservas para <?= $cap ?> habitaciones.</div>
    </div>
    <?php if (puede('sobreventa.calcular')): ?>
        <form method="post" action="<?= url('/panel/sobreventa/evaluar') ?>">
            <?= csrf_campo() ?><input type="hidden" name="fecha" value="<?= e($e['fecha']) ?>"><input type="hidden" name="ingreso" value="<?= e((string) $e['ingreso']) ?>"><input type="hidden" name="fuente" value="<?= e($e['fuente']) ?>">
            <button class="btn btn-claro" type="submit"><i class="bi bi-save"></i> Guardar evaluación</button>
        </form>
    <?php endif; ?>
</div>

<div class="row g-4-5 mb-4">
    <?php foreach ([
        ['Ocupación de la noche', numero($e['ocupacion'], 1) . ' %', "$n reservas / $cap habitaciones", 'bi-buildings', $e['supera_umbral'] ? 'chip-rojo' : 'chip-verde'],
        ['Probabilidad de no-show (p)', $pct($p), $e['fuente'] === 'MARKOV' ? 'Cadena de Markov' : 'Tasa mensual histórica', 'bi-person-x', 'chip-violeta'],
        ['Nivel óptimo de sobreventa', '+' . $e['nivel_optimo'], 'Conviene tener ' . ($cap + $e['nivel_optimo']) . ' reservas; esta noche hay ' . $n, 'bi-bullseye', 'chip-oro'],
        ['Valor esperado de aceptar una más', bs($e['ve_aceptar'], 0), 'Rechazarla vale Bs 0', 'bi-graph-up-arrow', $aceptar ? 'chip-verde' : 'chip-rojo'],
    ] as [$t, $v, $s, $i, $c]): ?>
        <div class="col-sm-6 col-xl-3"><div class="tarjeta kpi"><div class="kpi-cabecera"><span class="kpi-titulo"><?= e($t) ?></span><span class="icono-chip <?= $c ?>"><i class="bi <?= $i ?>"></i></span></div><div class="kpi-valor"><?= e($v) ?></div><div class="kpi-pie"><?= e($s) ?></div></div></div>
    <?php endforeach; ?>
</div>

<?php
$cr = $e['criterios'];
$K = count($e['prob_estados']) - 1;
$nombresCriterio = ['ve' => 'Valor esperado (bajo riesgo)', 'maximax' => 'Maximax (optimista)', 'maximin' => 'Maximin (pesimista)', 'laplace' => 'Laplace (equiprobable)', 'hurwicz' => 'Hurwicz (α = ' . numero($cr['alfa'], 2) . ')', 'savage' => 'Savage (mínimo arrepentimiento)'];
$etiquetaEstado = fn ($j) => 'E' . $j . ': ' . ($j === $K ? $j . ' o más' : $j) . ' no-show';
?>
<div class="row g-4-5 mb-4">
    <div class="col-xxl-6">
        <div class="tarjeta h-100">
            <div class="tarjeta-encabezado"><div><h2>1. Matriz de pagos</h2><div class="subtitulo">Hotel lleno: ¿cuántas reservas extra aceptar? · Pago = I·mín(k, j) − C·máx(0, k − j) · en Bs</div></div><span class="insignia insignia-oro"><i class="bi bi-bullseye"></i>A<?= $cr['elegida']['ve'] ?></span></div>
            <div class="tabla-contenedor">
                <table class="matriz">
                    <thead><tr><th>Alternativa</th><?php foreach ($e['prob_estados'] as $j => $pj): ?><th><?= e($etiquetaEstado($j)) ?></th><?php endforeach; ?><th>VE</th></tr></thead>
                    <tbody>
                    <?php foreach ($cr['filas'] as $k => $f): ?>
                        <tr class="<?= $k === $cr['elegida']['ve'] ? 'optima' : '' ?>">
                            <td>A<?= $k ?>: <?= $k === 0 ? 'no aceptar extra' : 'aceptar ' . $k . ' extra' ?></td>
                            <?php foreach ($f['pagos'] as $v): ?><td class="tabular <?= $v < 0 ? 'negativo' : ($v > 0 ? 'positivo' : '') ?>"><?= numero($v, 0) ?></td><?php endforeach; ?>
                            <td class="tabular ve"><?= numero($f['ve'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                        <tr><td class="ve">Probabilidad P(E<sub>j</sub>)</td><?php foreach ($e['prob_estados'] as $pj): ?><td class="ve tabular"><?= numero($pj, 4) ?></td><?php endforeach; ?><td class="ve">1</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="tarjeta-cuerpo pt-3 fs-sm texto-suave">
                I = <?= e(bs($e['ingreso'])) ?> (tarifa de la noche) · C = <?= e(bs($e['costo'])) ?> (reubicar a un huésped) · P(E<sub>j</sub>) = probabilidad de que falten j de los <?= $cap ?> huéspedes, Binomial(<?= $cap ?>; p = <?= numero($p, 4) ?>).
                VE = Σ P(E<sub>j</sub>) × pago: se elige la alternativa con el mayor VE.
            </div>
        </div>
    </div>
    <div class="col-xxl-6">
        <div class="tarjeta h-100">
            <div class="tarjeta-encabezado"><div><h2>2. Criterios de decisión</h2><div class="subtitulo">Bajo riesgo y bajo incertidumbre · valor de cada alternativa en Bs</div></div></div>
            <div class="tabla-contenedor">
                <table class="matriz">
                    <thead><tr><th>Criterio</th><?php foreach ($cr['filas'] as $k => $_): ?><th>A<?= $k ?></th><?php endforeach; ?><th>Elige</th></tr></thead>
                    <tbody>
                    <?php foreach ($nombresCriterio as $c => $nombre): ?>
                        <tr>
                            <td><?= e($nombre) ?></td>
                            <?php foreach ($cr['filas'] as $k => $f): ?><td class="tabular<?= $k === $cr['elegida'][$c] ? ' ve' : '' ?>"><?= numero($f[$c], in_array($c, ['ve', 'laplace'], true) ? 1 : 0) ?></td><?php endforeach; ?>
                            <td class="ve">A<?= $cr['elegida'][$c] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="tarjeta-cuerpo pt-3 fs-sm">
                <strong>VEIP = <?= e(bs($cr['veip'])) ?></strong> por noche (VE con información perfecta <?= e(bs($cr['ve_ci'])) ?> − VE de la mejor alternativa): es lo máximo que valdría saber de antemano quién no llegará.
            </div>
        </div>
    </div>
</div>

<div class="row g-4-5">
    <div class="col-xl-7">
        <div class="tarjeta h-100">
            <div class="tarjeta-encabezado"><div><h2>3. Nivel óptimo de sobreventa</h2><div class="subtitulo">Ganancia esperada de la noche según cuántas reservas extra se acepten</div></div><span class="insignia insignia-oro"><i class="bi bi-bullseye"></i>x* = <?= (int) $e['nivel_optimo'] ?></span></div>
            <div class="tabla-contenedor">
                <table class="matriz">
                    <thead><tr><th>Reservas extra (x)</th><th>Total</th><th>P(desborde)</th><th>Reubicados esperados</th><th>Ganancia esperada (Bs)</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($e['niveles'], 0, 4) as $nv): ?>
                        <tr class="<?= $nv['extra'] === $e['nivel_optimo'] ? 'optima' : '' ?>">
                            <td><?= $nv['extra'] === 0 ? 'Sin sobreventa' : '+' . $nv['extra'] ?><?= $nv['extra'] === $e['nivel_optimo'] ? ' <i class="bi bi-star-fill texto-oro"></i>' : '' ?></td>
                            <td class="tabular"><?= $nv['total'] ?></td>
                            <td class="tabular"><?= $pct($nv['p_desborde']) ?></td>
                            <td class="tabular"><?= numero($nv['reubicados'], 2) ?></td>
                            <td class="tabular <?= $nv['extra'] === $e['nivel_optimo'] ? 've' : '' ?>"><?= numero($nv['ganancia'], 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="tarjeta-cuerpo pt-3 fs-sm texto-suave">La recomendación compara la noche con este nivel: si ya tiene <?= $cap + (int) $e['nivel_optimo'] ?> reservas o más, aceptar otra baja la ganancia esperada y se recomienda rechazarla.</div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="tarjeta" id="configuracion">
            <div class="tarjeta-encabezado"><div><h2>Parámetros de la política</h2><div class="subtitulo"><?= puede('sobreventa.configurar') ? 'Cada cambio queda guardado con su fecha y usuario' : 'Sólo el administrador puede modificarlos' ?></div></div>
                <span class="insignia insignia-violeta">No-show vigente <?= $pct($vigente['p_no_show']) ?></span></div>
            <form method="post" action="<?= url('/panel/sobreventa/configuracion') ?>">
                <?= csrf_campo() ?>
                <fieldset class="tarjeta-cuerpo row g-3"<?= puede('sobreventa.configurar') ? '' : ' disabled' ?>>
                    <div class="col-6"><label class="form-label" for="umbral_ocupacion">Umbral de alerta (%)</label><input type="number" step="0.5" min="50" max="100" class="form-control<?= clase_error('umbral_ocupacion') ?>" id="umbral_ocupacion" name="umbral_ocupacion" value="<?= e((string) (float) $config['umbral_ocupacion']) ?>"><?= mensaje_error('umbral_ocupacion') ?></div>
                    <div class="col-6"><label class="form-label" for="costo_reubicacion">Costo de reubicación (Bs)</label><input type="number" step="1" min="1" class="form-control<?= clase_error('costo_reubicacion') ?>" id="costo_reubicacion" name="costo_reubicacion" value="<?= e((string) (float) $config['costo_reubicacion']) ?>"><?= mensaje_error('costo_reubicacion') ?></div>
                    <div class="col-6"><label class="form-label" for="max_reservas_extra">Máximo de reservas extra</label><input type="number" min="0" max="10" class="form-control<?= clase_error('max_reservas_extra') ?>" id="max_reservas_extra" name="max_reservas_extra" value="<?= (int) $config['max_reservas_extra'] ?>"><?= mensaje_error('max_reservas_extra') ?></div>
                    <div class="col-6"><label class="form-label" for="meses_historial">Meses de historial</label><input type="number" min="1" max="36" class="form-control<?= clase_error('meses_historial') ?>" id="meses_historial" name="meses_historial" value="<?= (int) $config['meses_historial'] ?>"><?= mensaje_error('meses_historial') ?></div>
                    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="incluir_cancelaciones" name="incluir_cancelaciones" value="1"<?= marcado($config['incluir_cancelaciones']) ?>><label class="form-check-label fs-sm" for="incluir_cancelaciones">Sumar la tasa de cancelación a la probabilidad de ausencia</label></div></div>
                    <?php if (puede('sobreventa.configurar')): ?><div class="col-12 text-end"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar parámetros</button></div><?php endif; ?>
                </fieldset>
            </form>
        </div>
    </div>
</div>
