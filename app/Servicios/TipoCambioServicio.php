<?php

declare(strict_types=1);

namespace App\Servicios;

use App\Core\BaseDatos;
use App\Core\ExcepcionValidacion;

// Tipo de cambio oficial Bs/USD: se consulta al Banco Central de Bolivia una vez al día y se guarda en la tabla tipo_cambio.
// Sin internet se usa el último valor guardado o el valor manual de Configuración.
final class TipoCambioServicio
{
    public const URL_BCB = 'https://www.bcb.gob.bo/bcb_tco_publico_ultima_cotizacion.php';
    public const URL_JSON = 'https://allratestoday.com/api/open/central-bank/bcbol';
    private const ESPERA_REINTENTO = 1800; // si falló la consulta, no se reintenta en 30 minutos

    private static ?array $actual = null;

    // ['valor' => 11.90, 'fecha' => '2026-11-30', 'fuente' => '...', 'origen' => 'hoy|guardado|manual']
    public static function actual(): array
    {
        if (self::$actual !== null) {
            return self::$actual;
        }
        if (ajuste('tc_modo', 'automatico') === 'manual') {
            return self::$actual = self::manual();
        }
        $hoy = BaseDatos::fila("SELECT * FROM tipo_cambio WHERE moneda = 'USD' AND fecha = CURDATE()");
        if (!$hoy && time() - (int) ajuste('tc_ultimo_intento', '0') > self::ESPERA_REINTENTO) {
            self::guardarAjuste('tc_ultimo_intento', (string) time());
            $consulta = self::consultar();
            if ($consulta) {
                self::guardar($consulta['valor'], $consulta['fuente']);
                $hoy = BaseDatos::fila("SELECT * FROM tipo_cambio WHERE moneda = 'USD' AND fecha = CURDATE()");
            }
        }
        if ($hoy) {
            return self::$actual = ['valor' => (float) $hoy['valor'], 'fecha' => $hoy['fecha'], 'fuente' => $hoy['fuente'], 'origen' => 'hoy'];
        }
        $ultimo = BaseDatos::fila("SELECT * FROM tipo_cambio WHERE moneda = 'USD' ORDER BY fecha DESC LIMIT 1");
        if ($ultimo) {
            return self::$actual = ['valor' => (float) $ultimo['valor'], 'fecha' => $ultimo['fecha'], 'fuente' => $ultimo['fuente'], 'origen' => 'guardado'];
        }
        return self::$actual = self::manual();
    }

    // Consulta en línea: primero la página oficial del BCB y, si falla, el servicio JSON con las tasas del BCB
    public static function consultar(): ?array
    {
        $html = self::descargar(self::URL_BCB);
        if ($html !== null && ($valor = self::leerPaginaBcb($html)) !== null) {
            return ['valor' => $valor, 'fuente' => 'Banco Central de Bolivia (bcb.gob.bo)'];
        }
        $json = self::descargar(self::URL_JSON);
        if ($json !== null && ($valor = self::leerJson($json)) !== null) {
            return ['valor' => $valor, 'fuente' => 'Tasas del BCB vía AllRatesToday (API JSON)'];
        }
        return null;
    }

    // En la página del BCB aparece «Última cotización … Bs 11,90/$us»
    public static function leerPaginaBcb(string $html): ?float
    {
        $texto = html_entity_decode(strip_tags(preg_replace('#<(style|script)\b.*?</\1>#is', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = preg_replace('/\s+/u', ' ', $texto);
        if (preg_match('/[ÚU]ltima cotizaci[óo]n\s*Bs\.?\s*([0-9]{1,3}(?:[.,][0-9]{1,4})?)\s*\/\s*\$us/iu', $texto, $m)) {
            return self::numeroValido($m[1]);
        }
        return null;
    }

    public static function leerJson(string $json): ?float
    {
        $datos = json_decode($json, true);
        foreach ((array) ($datos['rates'] ?? []) as $tasa) {
            if (($tasa['base'] ?? '') === 'USD' && ($tasa['quote'] ?? '') === 'BOB') {
                return self::numeroValido((string) ($tasa['value'] ?? ''));
            }
        }
        return null;
    }

    public static function guardar(float $valor, string $fuente): void
    {
        BaseDatos::consulta(
            "INSERT INTO tipo_cambio (fecha, moneda, valor, fuente) VALUES (CURDATE(), 'USD', ?, ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor), fuente = VALUES(fuente), consultado_en = NOW()",
            [round($valor, 4), mb_substr($fuente, 0, 120)]
        );
        self::$actual = null;
    }

    // Botón «Consultar ahora» de Configuración
    public static function actualizarAhora(): array
    {
        $consulta = self::consultar();
        if (!$consulta) {
            throw ExcepcionValidacion::campo('general', 'No se pudo consultar el tipo de cambio (¿hay internet?). Se sigue usando el último valor guardado.');
        }
        self::guardar($consulta['valor'], $consulta['fuente']);
        return $consulta;
    }

    public static function historial(int $dias = 15): array
    {
        return BaseDatos::filas("SELECT * FROM tipo_cambio WHERE moneda = 'USD' ORDER BY fecha DESC LIMIT " . max(1, $dias));
    }

    public static function aDolares(float $bolivianos): float
    {
        return round($bolivianos / self::actual()['valor'], 2);
    }

    public static function reiniciar(): void
    {
        self::$actual = null;
    }

    private static function manual(): array
    {
        $valor = self::numeroValido((string) ajuste('tc_manual', '11.90')) ?? 11.90;
        return ['valor' => $valor, 'fecha' => date('Y-m-d'), 'fuente' => 'Valor manual de Configuración', 'origen' => 'manual'];
    }

    // Acepta «11,90» o «11.90»; un valor fuera de 1–100 se descarta por ser un error de lectura
    private static function numeroValido(string $texto): ?float
    {
        $valor = (float) str_replace(',', '.', trim($texto));
        return $valor >= 1 && $valor <= 100 ? round($valor, 4) : null;
    }

    private static function descargar(string $url): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $c = curl_init($url);
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5,
            CURLOPT_USERAGENT => 'HotelElegance/1.0 (sistema academico)',
        ]);
        $respuesta = curl_exec($c);
        $codigo = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        curl_close($c);
        return is_string($respuesta) && $codigo === 200 ? $respuesta : null;
    }

    private static function guardarAjuste(string $clave, string $valor): void
    {
        BaseDatos::consulta('INSERT INTO configuracion (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)', [$clave, $valor]);
    }
}
