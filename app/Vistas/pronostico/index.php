<?php
/** @var \App\Core\Vista $this */
echo $this->parcial('parciales/encabezado', [
    'titulo' => 'Pronóstico de ocupación',
    'descripcion' => 'Ocupación esperada de las próximas noches con el método de pickup: reservas que ya están en libros más las que el año anterior llegaron con la misma anticipación.',
    'migas' => [['Inteligencia', null], ['Pronóstico', null]],
]);
?>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['Ocupación pronosticada', numero($resumen['ocupacion'], 1) . ' %', 'promedio de ' . $dias . ' noches', 'bi-graph-up-arrow', 'chip-azul'],
        ['En libros hoy', numero($resumen['libros'], 1) . ' %', 'reservas ya registradas', 'bi-journal-check', 'chip-verde'],
        ['Por vender', numero($resumen['por_vender']), 'habitaciones-noche esperadas', 'bi-door-open', 'chip-oro'],
        ['Noches sobre el umbral', numero($resumen['alertas']), 'umbral de sobreventa: ' . numero($umbral, 0) . ' %', 'bi-exclamation-triangle', 'chip-rojo'],
    ] as [$t, $v, $s, $i, $c]): ?>
        <div class="col-sm-6 col-xl-3"><div class="tarjeta h-100"><div class="tarjeta-cuerpo">
            <div class="d-flex justify-content-between align-items-start"><span class="fs-xs texto-tenue text-uppercase"><?= $t ?></span><span class="icono-chip <?= $c ?>"><i class="bi <?= $i ?>"></i></span></div>
            <div class="fw-semibold fs-3 tabular"><?= $v ?></div>
            <div class="fs-xs texto-suave"><?= $s ?></div>
        </div></div></div>
    <?php endforeach; ?>
</div>

<div class="tarjeta mb-4">
    <div class="tarjeta-encabezado">
        <div><h2>Próximas <?= $dias ?> noches</h2><div class="subtitulo">Capacidad: <?= $capacidad ?> habitaciones</div></div>
        <div class="segmentos">
            <?php foreach ([14, 30, 60] as $n): ?><a class="<?= $dias === $n ? 'active' : '' ?>" href="<?= url('/panel/pronostico', ['dias' => $n]) ?>"><?= $n ?> días</a><?php endforeach; ?>
        </div>
    </div>
    <div class="tarjeta-cuerpo"><div class="grafico grafico-lg"><canvas id="g-pronostico"></canvas></div></div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="tarjeta">
            <div class="tabla-contenedor">
                <table class="tabla tabla-compacta">
                    <thead><tr><th>Noche</th><th class="text-end">En libros</th><th class="text-end">Pickup</th><th class="text-end">Pronóstico</th><th class="text-end">Ocupación</th><th class="text-end">Año anterior</th></tr></thead>
                    <tbody>
                    <?php foreach ($filas as $f): ?>
                        <tr>
                            <td class="text-nowrap"><?= e(fecha($f['fecha'], 'dia')) ?></td>
                            <td class="text-end tabular"><?= $f['en_libros'] ?></td>
                            <td class="text-end tabular <?= $f['pickup'] < 0 ? 'text-danger' : '' ?>"><?= $f['pickup'] > 0 ? '+' : '' ?><?= $f['pickup'] ?></td>
                            <td class="text-end tabular fw-semibold"><?= $f['pronostico'] ?></td>
                            <td class="text-end tabular"><?= $f['alerta'] ? '<span class="insignia insignia-rojo">' . numero($f['ocupacion'], 1) . ' %</span>' : numero($f['ocupacion'], 1) . ' %' ?></td>
                            <td class="text-end tabular texto-suave"><?= numero($f['anio_anterior'], 1) ?> %</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="tarjeta"><div class="tarjeta-cuerpo">
            <h2 class="h6">¿Cómo se calcula?</h2>
            <pre class="fs-xs mb-3" style="white-space:pre-wrap">pickup(d) = ocupación final(d − 364)
          − en libros(d − 364, a la misma anticipación)

pronóstico(d) = en libros hoy(d) + pickup(d)
                (entre 0 y la capacidad)</pre>
            <p class="fs-sm texto-suave mb-2">Se compara con la misma noche del año anterior (364 días antes, así coincide el día de la semana). El pickup es lo que se sumó desde esa anticipación hasta la noche; puede ser negativo si hubo cancelaciones o no-show.</p>
            <p class="fs-sm texto-suave mb-0">Las noches que superan el umbral aparecen en rojo: conviene revisar la <a href="<?= url('/panel/sobreventa') ?>">política de sobreventa</a> y las <a href="<?= url('/panel/tarifas/sugerencia') ?>">tarifas sugeridas</a>.</p>
        </div></div>
    </div>
</div>

<?php $this->seccion('scripts') ?>
<script src="<?= vendor('chartjs/chart.umd.min.js') ?>"></script>
<script>
(function () {
    var filas = <?= json_encode(array_map(fn ($f) => ['f' => $f['fecha'], 'l' => round($f['ocupacion_libros'], 1), 'p' => round($f['ocupacion'], 1), 'a' => round($f['anio_anterior'], 1)], $filas)) ?>;
    var umbral = <?= json_encode($umbral) ?>;
    var lienzo = document.getElementById('g-pronostico');
    HE.grafico(lienzo, function (c) {
        return { type: 'bar',
            data: { labels: filas.map(function (x) { var d = new Date(x.f + 'T12:00:00'); return d.getDate() + '/' + (d.getMonth() + 1); }),
                datasets: [
                    { type: 'line', label: 'Pronóstico', data: filas.map(function (x) { return x.p; }), borderColor: c.oro, backgroundColor: c.oro, tension: .3, pointRadius: 2, order: 0 },
                    { type: 'line', label: 'Año anterior', data: filas.map(function (x) { return x.a; }), borderColor: HE.alfa(c.texto, .45), borderDash: [4, 4], pointRadius: 0, tension: .3, order: 1 },
                    { type: 'line', label: 'Umbral', data: filas.map(function () { return umbral; }), borderColor: HE.alfa('#B4553F', .7), borderWidth: 1, pointRadius: 0, order: 2 },
                    { label: 'En libros', data: filas.map(function (x) { return x.l; }), backgroundColor: HE.alfa(c.oscuro ? '#7FB0E3' : '#1F3452', .75), borderRadius: 4, order: 3 }
                ] },
            options: { plugins: { tooltip: { callbacks: { label: function (x) { return x.dataset.label + ': ' + x.parsed.y.toFixed(1) + ' %'; } } } },
                scales: { y: { min: 0, max: 100, ticks: { callback: function (v) { return v + ' %'; } }, grid: { color: c.rejilla } }, x: { grid: { display: false }, ticks: { autoSkipPadding: 12, maxRotation: 0 } } } } };
    });
})();
</script>
<?php $this->fin() ?>
