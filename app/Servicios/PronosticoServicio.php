<?php

declare(strict_types=1);

namespace App\Servicios;

use App\Core\BaseDatos;
use DateTimeImmutable;

/**
 * Pronóstico de ocupación por el método de pickup aditivo:
 *   pronóstico(d) = reservas en libros hoy para d + (ocupación final de d−364 − reservas que tenía d−364 a la misma anticipación)
 */
final class PronosticoServicio
{
    public static function calcular(int $dias = 30): array
    {
        $capacidad = (int) BaseDatos::valor('SELECT COUNT(*) FROM habitacion');
        $umbral = (float) (BaseDatos::valor('SELECT umbral_ocupacion FROM configuracion_sobreventa WHERE vigente = 1 ORDER BY id_configuracion DESC LIMIT 1') ?? 90);
        $hoy = new DateTimeImmutable('today');
        $corte = $hoy->modify('-364 days')->format('Y-m-d');
        $filas = [];

        for ($i = 0; $i < $dias; $i++) {
            $fecha = $hoy->modify("+$i days");
            $anterior = $fecha->modify('-364 days')->format('Y-m-d');
            $enLibros = self::contar(
                "r.estado IN ('PENDIENTE', 'CONFIRMADA', 'EN_CURSO')",
                $fecha->format('Y-m-d')
            );
            $final = self::contar("r.estado IN ('FINALIZADA', 'EN_CURSO')", $anterior);
            $librosAnterior = self::contar(
                'DATE(r.fecha_registro) <= :corte AND (ca.fecha IS NULL OR DATE(ca.fecha) > :corte2)',
                $anterior,
                ['corte' => $corte, 'corte2' => $corte]
            );
            $pickup = $final - $librosAnterior;
            $pronostico = max(0, min($capacidad, $enLibros + $pickup));
            $filas[] = [
                'fecha' => $fecha->format('Y-m-d'),
                'anticipacion' => $i,
                'en_libros' => $enLibros,
                'pickup' => $pickup,
                'pronostico' => $pronostico,
                'ocupacion_libros' => $capacidad ? $enLibros / $capacidad * 100 : 0,
                'ocupacion' => $capacidad ? $pronostico / $capacidad * 100 : 0,
                'anio_anterior' => $capacidad ? $final / $capacidad * 100 : 0,
                'alerta' => $capacidad && $pronostico / $capacidad * 100 >= $umbral,
            ];
        }

        $noches = count($filas) * $capacidad;
        return [
            'filas' => $filas,
            'capacidad' => $capacidad,
            'umbral' => $umbral,
            'resumen' => [
                'ocupacion' => $noches ? array_sum(array_column($filas, 'pronostico')) / $noches * 100 : 0,
                'libros' => $noches ? array_sum(array_column($filas, 'en_libros')) / $noches * 100 : 0,
                'por_vender' => max(0, array_sum(array_column($filas, 'pronostico')) - array_sum(array_column($filas, 'en_libros'))),
                'alertas' => count(array_filter($filas, fn ($f) => $f['alerta'])),
            ],
        ];
    }

    /** Habitaciones-noche ocupadas en una fecha por las reservas que cumplen la condición. */
    private static function contar(string $condicion, string $fecha, array $parametros = []): int
    {
        return (int) BaseDatos::valor(
            "SELECT COUNT(*) FROM detalle_reserva d
               JOIN reserva r ON r.id_reserva = d.id_reserva
               LEFT JOIN cancelacion ca ON ca.id_reserva = r.id_reserva
              WHERE r.fecha_ingreso <= :fecha AND r.fecha_salida > :fecha2 AND $condicion",
            ['fecha' => $fecha, 'fecha2' => $fecha] + $parametros
        );
    }
}
