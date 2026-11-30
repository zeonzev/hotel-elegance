<?php /** @var \App\Core\Vista $this */ ?>
<section class="cabecera-pagina pb-5">
    <div class="contenedor"><span class="sobretitulo">Mi cuenta</span><h1>Ingresar</h1><p>Consulte sus reservas, pagos y facturas del Hotel Elegance.</p></div>
</section>
<section class="seccion pt-5">
    <div class="contenedor">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="tarjeta"><div class="tarjeta-cuerpo p-4">
                    <form method="post" action="<?= url('/cuenta/ingresar') ?>" class="validar" novalidate>
                        <?= csrf_campo() ?>
                        <div class="mb-3">
                            <label class="form-label" for="correo">Correo electrónico</label>
                            <input type="email" class="form-control<?= clase_error('correo') ?>" id="correo" name="correo" value="<?= e(anterior('correo')) ?>" required autocomplete="email" autofocus>
                            <?= mensaje_error('correo') ?><div class="invalid-feedback">Ingrese su correo.</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="contrasena">Contraseña</label>
                            <input type="password" class="form-control<?= clase_error('contrasena') ?>" id="contrasena" name="contrasena" required autocomplete="current-password">
                            <?= mensaje_error('contrasena') ?><div class="invalid-feedback">Ingrese su contraseña.</div>
                        </div>
                        <button class="btn btn-oro w-100" type="submit"><i class="bi bi-box-arrow-in-right"></i> Ingresar</button>
                    </form>
                    <hr class="my-4">
                    <p class="text-center mb-0 texto-suave">¿Aún no tiene cuenta? <a href="<?= url('/cuenta/registro') ?>" class="fw-semibold">Crear mi cuenta</a></p>
                </div></div>
                <p class="text-center fs-sm texto-tenue mt-3">¿Es parte del personal del hotel? <a href="<?= url('/login') ?>">Acceso del personal</a></p>
            </div>
        </div>
    </div>
</section>
