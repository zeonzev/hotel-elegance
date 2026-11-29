<?php

declare(strict_types=1);

namespace App\Servicios;

use App\Core\BaseDatos;

final class RespaldoServicio
{
    private const LOTE = 200;

    public static function generar(): string
    {
        $pdo = BaseDatos::conexion();
        $bd = (string) BaseDatos::valor('SELECT DATABASE()');
        $sql = [
            '-- Respaldo de la base de datos `' . $bd . '` · Hotel Elegance',
            '-- Generado el ' . date('d/m/Y H:i:s'),
            '-- Para restaurar: phpMyAdmin > Importar (sin seleccionar base) o mysql -u root < archivo.sql',
            '',
            'SET NAMES utf8mb4;',
            "SET time_zone = '-04:00';",
            'SET FOREIGN_KEY_CHECKS = 0;',
            'CREATE DATABASE IF NOT EXISTS `' . $bd . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;',
            'USE `' . $bd . '`;',
            '',
        ];

        foreach (self::nombres('VIEW') as $vista) {
            $sql[] = "DROP VIEW IF EXISTS `$vista`;";
        }
        foreach (self::nombres('BASE TABLE') as $tabla) {
            $sql[] = '';
            $sql[] = "DROP TABLE IF EXISTS `$tabla`;";
            $sql[] = BaseDatos::fila("SHOW CREATE TABLE `$tabla`")['Create Table'] . ';';
            $filas = $pdo->query("SELECT * FROM `$tabla`")->fetchAll();
            foreach (array_chunk($filas, self::LOTE) as $bloque) {
                $columnas = '`' . implode('`, `', array_keys($bloque[0])) . '`';
                $valores = array_map(fn ($f) => '(' . implode(', ', array_map(fn ($v) => self::valor($pdo, $v), $f)) . ')', $bloque);
                $sql[] = "INSERT INTO `$tabla` ($columnas) VALUES\n" . implode(",\n", $valores) . ';';
            }
        }

        $sql[] = '';
        $sql[] = 'DELIMITER $$';
        foreach (BaseDatos::filas("SELECT ROUTINE_NAME AS nombre FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'FUNCTION' ORDER BY ROUTINE_NAME") as $f) {
            $sql[] = "DROP FUNCTION IF EXISTS `{$f['nombre']}`$$";
            $sql[] = self::sinDefiner(BaseDatos::fila("SHOW CREATE FUNCTION `{$f['nombre']}`")['Create Function']) . '$$';
        }
        $sql[] = 'DELIMITER ;';
        foreach (self::nombres('VIEW') as $vista) {
            $sql[] = self::sinDefiner(BaseDatos::fila("SHOW CREATE VIEW `$vista`")['Create View']) . ';';
        }
        $sql[] = 'DELIMITER $$';
        foreach (BaseDatos::filas("SELECT ROUTINE_NAME AS nombre FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'PROCEDURE' ORDER BY ROUTINE_NAME") as $p) {
            $sql[] = "DROP PROCEDURE IF EXISTS `{$p['nombre']}`$$";
            $sql[] = self::sinDefiner(BaseDatos::fila("SHOW CREATE PROCEDURE `{$p['nombre']}`")['Create Procedure']) . '$$';
        }
        foreach (BaseDatos::filas('SELECT TRIGGER_NAME AS nombre FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() ORDER BY TRIGGER_NAME') as $t) {
            $sql[] = self::sinDefiner(BaseDatos::fila("SHOW CREATE TRIGGER `{$t['nombre']}`")['SQL Original Statement']) . '$$';
        }
        $sql[] = 'DELIMITER ;';
        $sql[] = '';
        $sql[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        return implode("\n", $sql) . "\n";
    }

    public static function archivo(): string
    {
        return 'respaldo_hotel_elegance_' . date('Ymd_His') . '.sql';
    }

    private static function nombres(string $tipo): array
    {
        return BaseDatos::consulta(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = ? ORDER BY TABLE_NAME',
            [$tipo]
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    private static function valor(\PDO $pdo, mixed $v): string
    {
        return match (true) {
            $v === null => 'NULL',
            is_int($v), is_float($v) => (string) $v,
            default => $pdo->quote((string) $v),
        };
    }

    private static function sinDefiner(string $sql): string
    {
        return (string) preg_replace('/\s*DEFINER\s*=\s*`[^`]*`@`[^`]*`/i', '', $sql);
    }
}
