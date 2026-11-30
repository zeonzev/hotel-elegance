<?php
/** @var \App\Core\Vista $this */
echo $this->parcial('cuenta/menu', ['cliente' => $cliente, 'encabezado' => 'Mis datos']);
?>
<section class="seccion pt-5">
    <div class="contenedor">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="tarjeta"><div class="tarjeta-cuerpo p-4">
                    <h2 class="h4 mb-3">Datos personales</h2>
                    <dl class="row fs-sm mb-4">
                        <dt class="col-5 fw-normal texto-suave">Nombre</dt><dd class="col-7"><?= e($cliente['nombres'] . ' ' . $cliente['apellidos']) ?></dd>
                        <dt class="col-5 fw-normal texto-suave">Documento</dt><dd class="col-7"><?= e($cliente['sigla'] . ' ' . $cliente['nro_documento']) ?></dd>
                        <dt class="col-5 fw-normal texto-suave">Nacionalidad</dt><dd class="col-7"><?= e($cliente['nacionalidad']) ?></dd>
                        <dt class="col-5 fw-normal texto-suave">Procedencia</dt><dd class="col-7"><?= e($cliente['ciudad_procedencia'] ?: '—') ?></dd>
                        <dt class="col-5 fw-normal texto-suave">Cliente desde</dt><dd class="col-7"><?= e(fecha($cliente['cuenta_desde'])) ?></dd>
                    </dl>
                    <p class="fs-xs texto-tenue">Para corregir su nombre o documento comuníquese con recepción.</p>
                    <form method="post" action="<?= url('/cuenta/perfil') ?>" class="validar" novalidate>
                        <?= csrf_campo() ?>
                        <h3 class="h5 mb-3">Contacto</h3>
                        <div class="mb-3"><?= $this->parcial('parciales/campo-telefono', ['etiqueta' => 'Teléfono / WhatsApp', 'requerido' => true, 'valor' => $cliente['telefono'], 'paisSugerido' => (int) $cliente['id_pais']]) ?></div>
                        <div class="mb-3"><label class="form-label" for="correo">Correo (para ingresar) *</label><input type="email" class="form-control<?= clase_error('correo') ?>" id="correo" name="correo" value="<?= e(anterior('correo', $cliente['correo_cuenta'])) ?>" required maxlength="120"><?= mensaje_error('correo') ?></div>
                        <button class="btn btn-oro" type="submit"><i class="bi bi-check2"></i> Guardar</button>
                    </form>
                </div></div>
            </div>
            <div class="col-lg-6">
                <div class="tarjeta"><div class="tarjeta-cuerpo p-4">
                    <h2 class="h4 mb-3">Cambiar contraseña</h2>
                    <form method="post" action="<?= url('/cuenta/perfil/contrasena') ?>" class="validar" novalidate>
                        <?= csrf_campo() ?>
                        <div class="mb-3"><label class="form-label" for="contrasena_actual">Contraseña actual</label><input type="password" class="form-control<?= clase_error('contrasena_actual') ?>" id="contrasena_actual" name="contrasena_actual" required autocomplete="current-password"><?= mensaje_error('contrasena_actual') ?></div>
                        <div class="mb-3"><label class="form-label" for="contrasena">Nueva contraseña</label><input type="password" class="form-control<?= clase_error('contrasena') ?>" id="contrasena" name="contrasena" required minlength="8" autocomplete="new-password"><?= mensaje_error('contrasena') ?><div class="form-text">Mínimo 8 caracteres con mayúscula, minúscula, número y símbolo.</div></div>
                        <div class="mb-4"><label class="form-label" for="contrasena_confirmacion">Repita la nueva contraseña</label><input type="password" class="form-control<?= clase_error('contrasena_confirmacion') ?>" id="contrasena_confirmacion" name="contrasena_confirmacion" required autocomplete="new-password"><?= mensaje_error('contrasena_confirmacion') ?></div>
                        <button class="btn btn-claro" type="submit"><i class="bi bi-key"></i> Cambiar contraseña</button>
                    </form>
                    <p class="fs-xs texto-tenue mt-3 mb-0">Último ingreso: <?= $cliente['ultimo_acceso'] ? e(fecha($cliente['ultimo_acceso'], 'hora')) : '—' ?></p>
                </div></div>
            </div>
        </div>
    </div>
</section>
