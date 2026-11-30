<?php

declare(strict_types=1);

namespace App\Repositorios;

use App\Core\BaseDatos;
use App\Core\ExcepcionValidacion;

final class UbicacionRepositorio
{
    public const BOLIVIA = 1;

    private static ?array $paises = null;

    // Países para el desplegable de nacionalidad: Bolivia primero y luego en orden alfabético
    public static function paises(): array
    {
        return self::$paises ??= BaseDatos::filas(
            'SELECT id_pais, nombre, gentilicio, prefijo_telefono, digitos_min, digitos_max FROM pais
              ORDER BY id_pais <> ' . self::BOLIVIA . ', nombre'
        );
    }

    // Ciudades agrupadas por país para el desplegable de procedencia
    public static function ciudadesPorPais(): array
    {
        $grupos = [];
        foreach (BaseDatos::filas(
            'SELECT c.id_ciudad, c.nombre, c.id_pais, p.nombre AS pais FROM ciudad c JOIN pais p ON p.id_pais = c.id_pais
              ORDER BY c.id_pais <> ' . self::BOLIVIA . ', p.nombre, c.nombre'
        ) as $c) {
            $grupos[$c['pais']][] = $c;
        }
        return $grupos;
    }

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

    // Ciudad escrita en «Otra ciudad»: solo letras, con mayúscula inicial («la paz» → «La Paz»)
    public static function normalizarCiudad(string $texto): string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto));
        if (!preg_match("/^[\p{L}\s'.\-]{3,80}$/u", $texto)) {
            throw ExcepcionValidacion::campo('ciudad_otra', 'Escriba el nombre de la ciudad solo con letras (mínimo 3).');
        }
        $menores = ['de', 'del', 'la', 'las', 'los', 'el', 'y'];
        $palabras = explode(' ', mb_strtolower($texto));
        foreach ($palabras as $i => &$p) {
            if ($i === 0 || !in_array($p, $menores, true)) {
                $p = mb_strtoupper(mb_substr($p, 0, 1)) . mb_substr($p, 1);
            }
        }
        return implode(' ', $palabras);
    }

    // Convierte lo que llega del formulario en id_pais e id_ciudad
    // (desplegables id_pais / id_ciudad / ciudad_otra, o el texto antiguo nacionalidad / ciudad_procedencia)
    public static function resolver(array $d): array
    {
        $idPais = !empty($d['id_pais']) ? (int) $d['id_pais'] : self::idPais((string) ($d['nacionalidad'] ?? ''));
        if (!$idPais || !BaseDatos::valor('SELECT 1 FROM pais WHERE id_pais = ?', [$idPais])) {
            throw ExcepcionValidacion::campo(isset($d['id_pais']) ? 'id_pais' : 'nacionalidad', 'Elija una nacionalidad de la lista.');
        }
        $ciudad = $d['id_ciudad'] ?? null;
        if ($ciudad === 'otra') {
            $idCiudad = self::idCiudad(self::normalizarCiudad((string) ($d['ciudad_otra'] ?? '')), $idPais);
        } elseif ($ciudad !== null && $ciudad !== '') {
            if (!ctype_digit((string) $ciudad) || !BaseDatos::valor('SELECT 1 FROM ciudad WHERE id_ciudad = ?', [(int) $ciudad])) {
                throw ExcepcionValidacion::campo('id_ciudad', 'Elija una ciudad de la lista.');
            }
            $idCiudad = (int) $ciudad;
        } else {
            $texto = trim((string) ($d['ciudad_procedencia'] ?? ''));
            if ($texto === '') {
                throw ExcepcionValidacion::campo(array_key_exists('id_ciudad', $d) ? 'id_ciudad' : 'ciudad_procedencia', 'Elija la ciudad de procedencia.');
            }
            $idCiudad = self::idCiudad($texto, $idPais);
        }
        $d['id_pais'] = $idPais;
        $d['id_ciudad'] = $idCiudad;
        unset($d['nacionalidad'], $d['ciudad_procedencia'], $d['ciudad_otra']);
        return $d;
    }
}
