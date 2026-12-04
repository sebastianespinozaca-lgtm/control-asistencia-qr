<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Database.php';

$fecha = $_GET['fecha'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    http_response_code(400);
    echo 'Fecha inválida. Usa el formato YYYY-MM-DD.';
    exit;
}

try {
    $sentencia = Database::conexion()->prepare(
        'SELECT * FROM vw_reporte_asistencia WHERE fecha = :fecha ORDER BY hora_entrada'
    );
    $sentencia->execute([':fecha' => $fecha]);
    $registros = $sentencia->fetchAll();
} catch (Throwable $excepcion) {
    http_response_code(500);
    echo 'No se pudo generar el reporte.';
    exit;
}

$nombreArchivo = 'asistencia-' . $fecha . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Pragma: no-cache');
header('Expires: 0');

$salida = fopen('php://output', 'w');

// BOM para que Excel reconozca los acentos (UTF-8).
fwrite($salida, "\xEF\xBB\xBF");

fputcsv(
    $salida,
    ['Fecha', 'DNI', 'Trabajador', 'Área', 'Hora de entrada', 'Hora oficial', 'Tardanza (min)', 'Puerta'],
    ';'
);

foreach ($registros as $registro) {
    fputcsv(
        $salida,
        [
            $registro['fecha'],
            $registro['dni'],
            $registro['trabajador'],
            $registro['area'] ?? 'Sin área',
            substr((string) $registro['hora_entrada'], 0, 5),
            substr((string) $registro['hora_oficial'], 0, 5),
            (int) $registro['minutos_tardanza'],
            $registro['puerta'],
        ],
        ';'
    );
}

fclose($salida);
