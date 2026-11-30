<?php
// Teléfono = código de país (desplegable) + número; el servidor valida los dígitos según el país
$nombre ??= 'telefono';
$id ??= $nombre;
$atr ??= 'name';
$etiqueta ??= 'Teléfono';
$requerido ??= false;
[$paisGuardado, $numeroGuardado] = \App\Core\Telefono::separar($valor ?? '', (int) ($paisSugerido ?? 1));
$paisSel = (int) anterior($nombre . '_pais', $paisGuardado);
$numero = (string) anterior($nombre, $numeroGuardado);
?>
<label class="form-label" for="<?= e($id) ?>"><?= e($etiqueta) ?><?= $requerido ? ' *' : ' <span class="opcional">(opcional)</span>' ?></label>
<div class="input-group">
    <select class="form-select flex-grow-0" style="width: 9.5rem" <?= $atr ?>="<?= e($nombre) ?>_pais" data-tel-pais="<?= e($id) ?>" aria-label="Código de país">
        <?php foreach (\App\Repositorios\UbicacionRepositorio::paises() as $p): ?>
            <option value="<?= (int) $p['id_pais'] ?>" data-min="<?= (int) $p['digitos_min'] ?>" data-max="<?= (int) $p['digitos_max'] ?>" data-prefijo="<?= e($p['prefijo_telefono']) ?>"<?= seleccionado($paisSel, $p['id_pais']) ?>><?= e($p['prefijo_telefono'] . ' ' . $p['nombre']) ?></option>
        <?php endforeach; ?>
    </select>
    <input class="form-control<?= clase_error($nombre) ?>" id="<?= e($id) ?>" <?= $atr ?>="<?= e($nombre) ?>" value="<?= e($numero) ?>" inputmode="tel" autocomplete="tel-national"<?= $requerido && $atr === 'name' ? ' required' : '' ?>>
</div>
<?= mensaje_error($nombre) ?>
<div class="form-text" id="<?= e($id) ?>-ayuda"></div>
