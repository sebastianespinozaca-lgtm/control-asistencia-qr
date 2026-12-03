<?php

declare(strict_types=1);

/**
 * Carga las variables de un archivo .env en el entorno del proceso.
 * No sobreescribe variables que ya existan en el sistema.
 */
function cargar_env(string $ruta): void
{
    if (!is_file($ruta)) {
        return;
    }

    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);

        if ($linea === '' || str_starts_with($linea, '#')) {
            continue;
        }

        [$clave, $valor] = array_pad(explode('=', $linea, 2), 2, '');
        $clave = trim($clave);
        $valor = trim(trim($valor), "\"'");

        if ($clave === '' || getenv($clave) !== false) {
            continue;
        }

        putenv("{$clave}={$valor}");
        $_ENV[$clave] = $valor;
    }
}

/**
 * Devuelve una variable de entorno o su valor por defecto.
 */
function env(string $clave, string $porDefecto = ''): string
{
    $valor = getenv($clave);

    return $valor === false ? $porDefecto : $valor;
}

cargar_env(dirname(__DIR__) . '/.env');

// XAMPP trae por defecto la zona Europe/Berlin; la alineamos con la hora local.
date_default_timezone_set(env('APP_TIMEZONE', 'America/Lima'));
