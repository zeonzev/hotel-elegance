<?php

declare(strict_types=1);

namespace Pruebas;

use App\Repositorios\HuespedRepositorio;

/**
 * Pruebas con PDO de la búsqueda de huéspedes por documento de identidad.
 * Es el mismo caso que obtenerApPaterno($pdo, $codigo): se busca un dato
 * en la base de datos a partir de un código.
 */
final class HuespedDocumentoTest extends PruebaBaseDatos
{
    public function testEncuentraLosApellidosDeUnHuespedPorSuCi(): void
    {
        // 1 = CI. Tomamos un huésped real directamente con PDO
        $nro = (string) $this->valor('SELECT nro_documento FROM huesped WHERE id_tipo_documento = 1 LIMIT 1');
        $apellidos = (string) $this->valor('SELECT apellidos FROM huesped WHERE id_tipo_documento = 1 AND nro_documento = ?', [$nro]);

        $huesped = HuespedRepositorio::porDocumento(1, $nro);

        $this->assertNotNull($huesped);
        $this->assertSame($apellidos, $huesped['apellidos']);
    }

    public function testDocumentoQueNoExisteDevuelveNull(): void
    {
        $this->assertNull(HuespedRepositorio::porDocumento(1, '00000000-NO-EXISTE'));
    }

    public function testElMismoNumeroConOtroTipoDeDocumentoNoEsElMismoHuesped(): void
    {
        $nro = (string) $this->valor('SELECT nro_documento FROM huesped WHERE id_tipo_documento = 1 LIMIT 1');

        // 2 = Pasaporte: ese número es de un CI, no de un pasaporte
        $this->assertNull(HuespedRepositorio::porDocumento(2, $nro));
    }

    public function testEncuentraUnHuespedRecienRegistrado(): void
    {
        $this->pdo->prepare(
            'INSERT INTO huesped (id_tipo_documento, nro_documento, nombres, apellidos) VALUES (?, ?, ?, ?)'
        )->execute([1, '99887766', 'Prueba', 'Unitaria Pérez']);

        $huesped = HuespedRepositorio::porDocumento(1, '99887766');

        $this->assertSame('Prueba', $huesped['nombres']);
        $this->assertSame('Unitaria Pérez', $huesped['apellidos']);
    }
}
