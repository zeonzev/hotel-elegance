<?php

declare(strict_types=1);

namespace App\Repositorios;

use App\Core\BaseDatos;
use App\Core\ExcepcionValidacion;

/**
 * Catálogos de país y ciudad (normalización 3FN del huésped).
 *
 * Los formularios siguen pidiendo la nacionalidad y la ciudad en texto, pero en
 * la base de datos se guardan solo las claves: id_pais (nacionalidad) e
 * id_ciudad (procedencia). Una ciudad nueva se registra una sola vez.
 */
final class UbicacionRepositorio
{
    public const BOLIVIA = 1;

    /** Nacionalidades para la lista desplegable. */
    public static function gentilicios(): array
    {
        return BaseDatos::consulta('SELECT gentilicio FROM pais ORDER BY id_pais')->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** Ciudades registradas, con el país si no es Bolivia («Lima, Perú»). */
    public static function ciudades(): array
    {
        return BaseDatos::consulta(
            'SELECT IF(c.id_pais = ' . self::BOLIVIA . ", c.nombre, CONCAT(c.nombre, ', ', p.nombre))
               FROM ciudad c JOIN pais p ON p.id_pais = c.id_pais
              ORDER BY c.id_pais <> " . self::BOLIVIA . ', p.nombre, c.nombre'
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** País a partir de la nacionalidad («Peruana») o del nombre del país («Perú»). */
    public static function idPais(string $texto): ?int
    {
        $texto = trim($texto);
        $id = BaseDatos::valor('SELECT id_pais FROM pais WHERE gentilicio = ? OR nombre = ? LIMIT 1', [$texto, $texto]);
        return $id === null || $id === false ? null : (int) $id;
    }

    /**
     * Ciudad a partir del texto del formulario. Acepta «Cochabamba» o «Lima, Perú».
     * Si la ciudad no existe se registra en el país indicado (o en el de la
     * nacionalidad del huésped).
     */
    public static function idCiudad(string $texto, int $idPaisNacionalidad): int
    {
        $partes = array_map('trim', explode(',', $texto, 2));
        $nombre = mb_substr($partes[0], 0, 80);
        $idPais = isset($partes[1]) && $partes[1] !== '' ? self::idPais($partes[1]) : null;

        if ($idPais !== null) {
            $id = BaseDatos::valor('SELECT id_ciudad FROM ciudad WHERE id_pais = ? AND nombre = ?', [$idPais, $nombre]);
        } else {
            // Sin país escrito: primero en el país de la nacionalidad, luego en Bolivia, luego en cualquiera
            $id = BaseDatos::valor(
                'SELECT id_ciudad FROM ciudad WHERE nombre = ? ORDER BY id_pais = ? DESC, id_pais = ? DESC LIMIT 1',
                [$nombre, $idPaisNacionalidad, self::BOLIVIA]
            );
        }
        if ($id) {
            return (int) $id;
        }
        return BaseDatos::insertar('ciudad', ['id_pais' => $idPais ?? $idPaisNacionalidad, 'nombre' => $nombre]);
    }

    /**
     * Convierte los campos de texto «nacionalidad» y «ciudad_procedencia» en
     * las claves id_pais e id_ciudad que se guardan en la tabla.
     */
    public static function resolver(array $d): array
    {
        $idPais = self::idPais((string) ($d['nacionalidad'] ?? ''));
        if ($idPais === null) {
            throw ExcepcionValidacion::campo('nacionalidad', 'Elija una nacionalidad de la lista.');
        }
        $ciudad = trim((string) ($d['ciudad_procedencia'] ?? ''));
        $d['id_pais'] = $idPais;
        $d['id_ciudad'] = $ciudad === '' ? null : self::idCiudad($ciudad, $idPais);
        unset($d['nacionalidad'], $d['ciudad_procedencia']);
        return $d;
    }
}
