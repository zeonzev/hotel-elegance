<?php

declare(strict_types=1);

namespace Pruebas;

use App\Core\ExcepcionValidacion;
use App\Core\Validador;
use PHPUnit\Framework\TestCase;

/**
 * Pruebas del Validador: la política de contraseñas seguras y la validación
 * de correos que usa el sistema en los formularios.
 */
final class ValidadorTest extends TestCase
{
    public function testContrasenaSeguraEsAceptada(): void
    {
        // null significa que no hay ningún error
        $this->assertNull(Validador::contrasenaSegura('Admin123*'));
    }

    public function testContrasenaCortaEsRechazada(): void
    {
        $this->assertNotNull(Validador::contrasenaSegura('Ab1*'));
    }

    public function testContrasenaSinMayusculaEsRechazada(): void
    {
        $this->assertNotNull(Validador::contrasenaSegura('admin123*'));
    }

    public function testContrasenaSinNumeroEsRechazada(): void
    {
        $this->assertNotNull(Validador::contrasenaSegura('Admin****'));
    }

    public function testContrasenaSinSimboloEsRechazada(): void
    {
        $this->assertNotNull(Validador::contrasenaSegura('Admin1234'));
    }

    public function testCorreoValidoDevuelveElDatoLimpio(): void
    {
        $datos = Validador::validar(['correo' => '  ana@hotel.bo  '], ['correo' => 'requerido|correo']);

        $this->assertSame('ana@hotel.bo', $datos['correo']);
    }

    public function testCorreoInvalidoLanzaError(): void
    {
        $this->expectException(ExcepcionValidacion::class);

        Validador::validar(['correo' => 'hola'], ['correo' => 'requerido|correo']);
    }

    public function testCampoRequeridoVacioLanzaError(): void
    {
        $this->expectException(ExcepcionValidacion::class);

        Validador::validar(['correo' => ''], ['correo' => 'requerido|correo']);
    }
}
