<?php /** @var \App\Core\Vista $this */ ?>
<section class="cabecera-pagina pb-5">
    <div class="contenedor"><span class="sobretitulo">Mi cuenta</span><h1>Crear mi cuenta</h1><p>Si ya se hospedó con nosotros, use el mismo documento y correo que dio en recepción: verá todo su historial.</p></div>
</section>
<section class="seccion pt-5">
    <div class="contenedor">
        <form method="post" action="<?= url('/cuenta/registro') ?>" class="validar" novalidate>
            <?= csrf_campo() ?>
            <div class="row g-5">
                <div class="col-lg-8">
                    <h2 class="h3 mb-3">1. Sus datos</h2>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6"><label class="form-label" for="nombres">Nombres *</label><input class="form-control<?= clase_error('nombres') ?>" id="nombres" name="nombres" value="<?= e(anterior('nombres')) ?>" required maxlength="80"><?= mensaje_error('nombres') ?><div class="invalid-feedback">Ingrese sus nombres.</div></div>
                        <div class="col-md-6"><label class="form-label" for="apellidos">Apellidos *</label><input class="form-control<?= clase_error('apellidos') ?>" id="apellidos" name="apellidos" value="<?= e(anterior('apellidos')) ?>" required maxlength="80"><?= mensaje_error('apellidos') ?><div class="invalid-feedback">Ingrese sus apellidos.</div></div>
                        <div class="col-md-4"><label class="form-label" for="id_tipo_documento">Documento *</label><select class="form-select" id="id_tipo_documento" name="id_tipo_documento" data-tipo-doc="nro_documento"><?php foreach ($tipos as $t): ?><option value="<?= $t['id_tipo_documento'] ?>"<?= seleccionado(anterior('id_tipo_documento', 1), $t['id_tipo_documento']) ?>><?= e($t['nombre']) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label" for="nro_documento">Número *</label><input class="form-control<?= clase_error('nro_documento') ?>" id="nro_documento" name="nro_documento" value="<?= e(anterior('nro_documento')) ?>" required maxlength="20" pattern="\d{5,10}(-[0-9A-Za-z]{1,2})?"><?= mensaje_error('nro_documento') ?><div class="invalid-feedback">Revise el formato del documento.</div></div>
                        <div class="col-md-4"><label class="form-label" for="fecha_nacimiento">Fecha de nacimiento <span class="opcional">(opcional)</span></label><input type="date" class="form-control<?= clase_error('fecha_nacimiento') ?>" id="fecha_nacimiento" name="fecha_nacimiento" value="<?= e(anterior('fecha_nacimiento')) ?>" max="<?= date('Y-m-d', strtotime('-16 years')) ?>" min="<?= date('Y-m-d', strtotime('-110 years')) ?>"><?= mensaje_error('fecha_nacimiento') ?></div>
                        <?= $this->parcial('parciales/campo-procedencia', ['col' => 'col-md-4', 'telefonoId' => 'telefono']) ?>
                        <div class="col-md-6"><?= $this->parcial('parciales/campo-telefono', ['etiqueta' => 'Teléfono / WhatsApp', 'requerido' => true]) ?></div>
                    </div>
                    <h2 class="h3 mb-3">2. Acceso</h2>
                    <div class="row g-3">
                        <div class="col-md-12"><label class="form-label" for="correo">Correo electrónico *</label><input type="email" class="form-control<?= clase_error('correo') ?>" id="correo" name="correo" value="<?= e(anterior('correo')) ?>" required maxlength="120" autocomplete="email"><?= mensaje_error('correo') ?><div class="invalid-feedback">Correo no válido.</div><div class="form-text">Con este correo ingresará a su cuenta.</div></div>
                        <div class="col-md-6"><label class="form-label" for="contrasena">Contraseña *</label><input type="password" class="form-control<?= clase_error('contrasena') ?>" id="contrasena" name="contrasena" required minlength="8" autocomplete="new-password"><?= mensaje_error('contrasena') ?><div class="form-text">Mínimo 8 caracteres con mayúscula, minúscula, número y símbolo.</div></div>
                        <div class="col-md-6"><label class="form-label" for="contrasena_confirmacion">Repita la contraseña *</label><input type="password" class="form-control<?= clase_error('contrasena_confirmacion') ?>" id="contrasena_confirmacion" name="contrasena_confirmacion" required autocomplete="new-password"><?= mensaje_error('contrasena_confirmacion') ?></div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input<?= clase_error('acepto') ?>" type="checkbox" id="acepto" name="acepto" value="1" required<?= anterior('acepto') ? ' checked' : '' ?>>
                                <label class="form-check-label" for="acepto">Acepto que el hotel use mis datos solo para gestionar mis reservas.</label>
                                <?= mensaje_error('acepto') ?>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-oro btn-lg mt-4" type="submit"><i class="bi bi-person-plus"></i> Crear mi cuenta</button>
                </div>
                <div class="col-lg-4">
                    <div class="servicio">
                        <i class="bi bi-shield-check"></i>
                        <h3>¿Qué verá en su cuenta?</h3>
                        <ul class="lista-limpia texto-suave fs-sm mb-0">
                            <li class="mb-2"><i class="bi bi-calendar2-week texto-oro"></i> Sus reservas próximas y el historial de estadías.</li>
                            <li class="mb-2"><i class="bi bi-receipt texto-oro"></i> Sus pagos (transacciones) y facturas para imprimir.</li>
                            <li class="mb-2"><i class="bi bi-send texto-oro"></i> El estado de las solicitudes que envía desde la web.</li>
                            <li><i class="bi bi-currency-exchange texto-oro"></i> Los montos también en dólares al tipo de cambio oficial del día.</li>
                        </ul>
                    </div>
                    <p class="text-center mt-3 texto-suave">¿Ya tiene cuenta? <a href="<?= url('/cuenta/ingresar') ?>" class="fw-semibold">Ingresar</a></p>
                </div>
            </div>
        </form>
    </div>
</section>
