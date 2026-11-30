<?php

declare(strict_types=1);

namespace App\Core;

// Valida un teléfono según las reglas del país (tabla pais) y lo deja como «+591 71523480»
final class Telefono
{
    private static ?array $paises = null;

    public static function paises(): array
    {
        if (self::$paises === null) {
            self::$paises = [];
            foreach (BaseDatos::filas('SELECT id_pais, nombre, prefijo_telefono, digitos_min, digitos_max FROM pais ORDER BY id_pais') as $p) {
                self::$paises[(int) $p['id_pais']] = $p;
            }
        }
        return self::$paises;
    }

    // Devuelve [true, número normalizado] o [false, mensaje de error]
    public static function validar(string $texto, mixed $idPais = null): array
    {
        $paises = self::paises();
        $texto = trim($texto);
        if (preg_match('/[^0-9\s\-()+.]/', $texto)) {
            return [false, 'El teléfono solo admite números (sin letras).'];
        }
        $pais = $paises[(int) $idPais] ?? null;
        $digitos = preg_replace('/\D/', '', $texto);
        if (str_starts_with($texto, '+')) {
            // Escribió el código: se busca el país con el prefijo más largo que coincida
            $elegido = null;
            foreach ($paises as $p) {
                $codigo = substr($p['prefijo_telefono'], 1);
                if (str_starts_with($digitos, $codigo) && ($elegido === null || strlen($codigo) > strlen(substr($elegido['prefijo_telefono'], 1)))) {
                    $elegido = $p;
                }
            }
            if ($elegido === null) {
                return [false, 'El código de país del teléfono no es válido.'];
            }
            if ($pais === null || $pais['prefijo_telefono'] !== $elegido['prefijo_telefono']) {
                $pais = $elegido;
            }
            $digitos = substr($digitos, strlen($pais['prefijo_telefono']) - 1);
        }
        $pais ??= $paises[1] ?? null;
        if ($pais === null) {
            return [false, 'Seleccione el código de país.'];
        }
        $min = (int) $pais['digitos_min'];
        $max = (int) $pais['digitos_max'];
        $largo = strlen($digitos);
        if ($largo < $min || $largo > $max) {
            $cuantos = $min === $max ? "$min dígitos" : "entre $min y $max dígitos";
            return [false, "Un teléfono de {$pais['nombre']} ({$pais['prefijo_telefono']}) debe tener $cuantos."];
        }
        // Bolivia: fijos empiezan con 2, 3 o 4 y celulares con 6 o 7
        if ($pais['prefijo_telefono'] === '+591' && !preg_match('/^[2-46-7]/', $digitos)) {
            return [false, 'Un teléfono de Bolivia empieza con 2, 3 o 4 (fijo) o con 6 o 7 (celular).'];
        }
        if (preg_match('/^(\d)\1+$/', $digitos)) {
            return [false, 'El teléfono no puede ser un solo dígito repetido.'];
        }
        return [true, $pais['prefijo_telefono'] . ' ' . $digitos];
    }

    // País de un número ya guardado, para preseleccionar el código en el formulario
    public static function separar(?string $telefono, int $porDefecto = 1): array
    {
        $telefono = trim((string) $telefono);
        if ($telefono === '' || !str_starts_with($telefono, '+')) {
            return [$porDefecto, preg_replace('/\D/', '', $telefono)];
        }
        [$ok, $normal] = self::validar($telefono);
        if (!$ok) {
            return [$porDefecto, preg_replace('/\D/', '', $telefono)];
        }
        [$prefijo, $numero] = explode(' ', $normal, 2);
        // +1 lo comparten varios países: si coincide con el país sugerido, se respeta
        if ((self::paises()[$porDefecto]['prefijo_telefono'] ?? null) === $prefijo) {
            return [$porDefecto, $numero];
        }
        foreach (self::paises() as $id => $p) {
            if ($p['prefijo_telefono'] === $prefijo) {
                return [$id, $numero];
            }
        }
        return [$porDefecto, $numero];
    }
}
