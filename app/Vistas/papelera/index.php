<?php
/** @var \App\Core\Vista $this */
echo $this->parcial('parciales/encabezado', [
    'titulo' => 'Papelera',
    'descripcion' => 'Borrado lógico: lo que se elimina en el sistema no se borra de la base de datos, solo se marca como eliminado. Aquí se puede revisar y restaurar.',
    'migas' => [['Administración', null], ['Papelera', null]],
]);
$total = array_sum($conteos);
?>
<div class="aviso aviso-azul mb-4">
    <i class="bi bi-database-lock"></i>
    <div><strong>Nada se pierde</strong><span class="fs-sm">Cada tabla tiene la columna <code>eliminado</code>. Los disparadores <code>trg_*_sin_borrado</code> impiden un DELETE aunque se intente desde phpMyAdmin, y el procedimiento <code>sp_borrado_logico</code> elimina o restaura.</span></div>
</div>
<div class="tarjeta">
    <form class="filtros" method="get">
        <select class="form-select w-auto" name="tipo" data-autoenviar>
            <option value="">Todo (<?= $total ?>)</option>
            <?php foreach (\App\Servicios\PapeleraServicio::TIPOS as $tabla => $t): ?>
                <option value="<?= e($tabla) ?>"<?= seleccionado($tipo, $tabla) ?>><?= e($t[1]) ?> (<?= (int) $conteos[$tabla] ?>)</option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php if ($registros): ?>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead><tr><th>Eliminado el</th><th>Tipo</th><th>Registro</th><th>Tabla</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($registros as $r): ?>
                    <tr>
                        <td class="tabular text-nowrap"><?= $r['fecha_eliminacion'] ? e(fecha($r['fecha_eliminacion'], 'hora')) : '—' ?></td>
                        <td><span class="insignia insignia-gris"><?= e($r['tipo']) ?></span><div class="celda-secundaria"><?= e($r['modulo']) ?></div></td>
                        <td class="fw-medio"><?= e($r['texto']) ?></td>
                        <td class="font-monospace fs-xs texto-tenue"><?= e($r['tabla']) ?> #<?= (int) $r['id'] ?></td>
                        <td class="acciones">
                            <form class="d-inline" method="post" action="<?= url('/panel/papelera/' . $r['tabla'] . '/' . $r['id'] . '/restaurar') ?>" data-confirmar="¿Restaurar este registro?" data-confirmar-texto="<?= e($r['texto']) ?> volverá a aparecer en el sistema." data-confirmar-boton="Restaurar" data-confirmar-tipo="normal" data-confirmar-icono="bi-arrow-counterclockwise">
                                <?= csrf_campo() ?><button class="btn btn-sm btn-claro" type="submit"><i class="bi bi-arrow-counterclockwise"></i> Restaurar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <?= $this->parcial('parciales/vacio', ['icono' => 'bi-trash3', 'titulo' => 'La papelera está vacía', 'texto' => 'Cuando se elimine algo en el sistema aparecerá aquí.']) ?>
    <?php endif; ?>
</div>
