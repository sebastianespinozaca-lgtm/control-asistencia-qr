<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Database.php';

header('Content-Type: application/json; charset=utf-8');

$fecha = $_GET['fecha'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    http_response_code(400);
    echo json_encode(
        ['ok' => false, 'error' => 'Formato de fecha inválido. Usa YYYY-MM-DD.'],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

try {
    $sentencia = Database::conexion()->prepare(
        'SELECT * FROM vw_reporte_asistencia WHERE fecha = :fecha ORDER BY hora_entrada'
    );
    $sentencia->execute([':fecha' => $fecha]);
    $datos = $sentencia->fetchAll();

    echo json_encode(
        [
            'ok' => true,
            'fecha' => $fecha,
            'total' => count($datos),
            'datos' => $datos,
        ],
        JSON_UNESCAPED_UNICODE
    );
} catch (Throwable $excepcion) {
    http_response_code(500);
    echo json_encode(
        ['ok' => false, 'error' => $excepcion->getMessage()],
        JSON_UNESCAPED_UNICODE
    );
}
