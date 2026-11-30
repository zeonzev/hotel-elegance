<?php
// Nacionalidad y ciudad de procedencia como desplegables (evita «boliviano», «boliviana», «bolivia»…)
$prefijo ??= '';
$atr ??= 'name';
$col ??= 'col-md-6';
$telefonoId ??= '';
$paisSel = (int) anterior('id_pais', $idPais ?? \App\Repositorios\UbicacionRepositorio::BOLIVIA);
$ciudadSel = (string) anterior('id_ciudad', $idCiudad ?? '');
$idCiudadCampo = $prefijo . 'id_ciudad';
?>
<div class="<?= e($col) ?>">
    <label class="form-label" for="<?= e($prefijo) ?>id_pais">Nacionalidad *</label>
    <select class="form-select<?= clase_error('id_pais') ?>" id="<?= e($prefijo) ?>id_pais" <?= $atr ?>="id_pais"<?= $atr === 'name' ? ' required' : '' ?><?= $telefonoId ? ' data-nacionalidad="' . e($telefonoId) . '"' : '' ?>>
        <?php foreach (\App\Repositorios\UbicacionRepositorio::paises() as $p): ?>
            <option value="<?= (int) $p['id_pais'] ?>"<?= seleccionado($paisSel, $p['id_pais']) ?>><?= e($p['gentilicio']) ?> (<?= e($p['nombre']) ?>)</option>
        <?php endforeach; ?>
    </select>
    <?= mensaje_error('id_pais') ?>
</div>
<div class="<?= e($col) ?>">
    <label class="form-label" for="<?= e($idCiudadCampo) ?>">Ciudad de procedencia *</label>
    <select class="form-select<?= clase_error('id_ciudad') ?>" id="<?= e($idCiudadCampo) ?>" <?= $atr ?>="id_ciudad"<?= $atr === 'name' ? ' required' : '' ?> data-ciudad="<?= e($idCiudadCampo) ?>">
        <option value="">Seleccione la ciudad…</option>
        <?php foreach (\App\Repositorios\UbicacionRepositorio::ciudadesPorPais() as $pais => $ciudades): ?>
            <optgroup label="<?= e($pais) ?>">
                <?php foreach ($ciudades as $c): ?><option value="<?= (int) $c['id_ciudad'] ?>"<?= seleccionado($ciudadSel, $c['id_ciudad']) ?>><?= e($c['nombre']) ?></option><?php endforeach; ?>
            </optgroup>
        <?php endforeach; ?>
        <option value="otra"<?= seleccionado($ciudadSel, 'otra') ?>>Otra ciudad (no está en la lista)…</option>
    </select>
    <?= mensaje_error('id_ciudad') ?>
</div>
<div class="<?= e($col) ?> campo-ciudad-otra d-none">
    <label class="form-label" for="<?= e($idCiudadCampo) ?>-otra">Nombre de la ciudad *</label>
    <input class="form-control<?= clase_error('ciudad_otra') ?>" id="<?= e($idCiudadCampo) ?>-otra" <?= $atr ?>="ciudad_otra" value="<?= e(anterior('ciudad_otra', '')) ?>" maxlength="80" pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñçÇãõâêôàèìòù' .\-]{3,80}" placeholder="Se registra en el país de la nacionalidad">
    <?= mensaje_error('ciudad_otra') ?>
</div>
