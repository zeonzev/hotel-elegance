<?php

declare(strict_types=1);

namespace App\Repositorios;

use App\Core\BaseDatos;

/**
 * Comodidades de cada categoría (normalización 1FN).
 *
 * Antes se guardaban como texto «Wi-Fi|Minibar|...» en un solo campo; ahora cada
 * comodidad es una fila de la tabla comodidad y se relaciona con la categoría en
 * categoria_comodidad (relación muchos a muchos).
 */
final class ComodidadRepositorio
{
    /** Nombres de las comodidades de una categoría, en su orden. */
    public static function deCategoria(int $idCategoria): array
    {
        return BaseDatos::consulta(
            'SELECT c.nombre FROM categoria_comodidad cc JOIN comodidad c ON c.id_comodidad = cc.id_comodidad
              WHERE cc.id_categoria = ? ORDER BY cc.orden, c.nombre',
            [$idCategoria]
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** Reemplaza las comodidades de la categoría. Las comodidades nuevas se registran una vez. */
    public static function guardar(int $idCategoria, array $nombres): void
    {
        BaseDatos::consulta('DELETE FROM categoria_comodidad WHERE id_categoria = ?', [$idCategoria]);
        $orden = 0;
        foreach (array_unique(array_filter(array_map(fn ($n) => mb_substr(trim((string) $n), 0, 80), $nombres))) as $nombre) {
            $id = BaseDatos::valor('SELECT id_comodidad FROM comodidad WHERE nombre = ?', [$nombre])
                ?: BaseDatos::insertar('comodidad', ['nombre' => $nombre]);
            BaseDatos::insertar('categoria_comodidad', ['id_categoria' => $idCategoria, 'id_comodidad' => (int) $id, 'orden' => ++$orden]);
        }
        // Las comodidades que ya no usa ninguna categoría se eliminan del catálogo
        BaseDatos::consulta('DELETE FROM comodidad WHERE id_comodidad NOT IN (SELECT id_comodidad FROM categoria_comodidad)');
    }
}
