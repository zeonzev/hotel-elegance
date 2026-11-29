<?php

declare(strict_types=1);

namespace App\Repositorios;

use App\Core\BaseDatos;
use App\Core\ExcepcionValidacion;

final class UbicacionRepositorio
{
    public const BOLIVIA = 1;

    public static function gentilicios(): array
    {
        return BaseDatos::consulta('SELECT gentilicio FROM pais ORDER BY id_pais')->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function ciudades(): array
    {
        return BaseDatos::consulta(
            'SELECT IF(c.id_pais = ' . self::BOLIVIA . ", c.nombre, CONCAT(c.nombre, ', ', p.nombre))
               FROM ciudad c JOIN pais p ON p.id_pais = c.id_pais
              ORDER BY c.id_pais <> " . self::BOLIVIA . ', p.nombre, c.nombre'
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function idPais(string $texto): ?int
    {
        $texto = trim($texto);
        $id = BaseDatos::valor('SELECT id_pais FROM pais WHERE gentilicio = ? OR nombre = ? LIMIT 1', [$texto, $texto]);
        return $id === null || $id === false ? null : (int) $id;
    }

    public static function idCiudad(string $texto, int $idPaisNacionalidad): int
    {
        $partes = array_map('trim', explode(',', $texto, 2));
        $nombre = mb_substr($partes[0], 0, 80);
        $idPais = isset($partes[1]) && $partes[1] !== '' ? self::idPais($partes[1]) : null;

        if ($idPais !== null) {
            $id = BaseDatos::valor('SELECT id_ciudad FROM ciudad WHERE id_pais = ? AND nombre = ?', [$idPais, $nombre]);
        } else {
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
