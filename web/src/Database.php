<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Conexión única (singleton) a la base de datos MySQL mediante PDO.
 */
final class Database
{
    private static ?PDO $conexion = null;

    private function __construct()
    {
    }

    public static function conexion(): PDO
    {
        if (self::$conexion instanceof PDO) {
            return self::$conexion;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('DB_HOST', '127.0.0.1'),
            env('DB_PORT', '3306'),
            env('DB_NAME', 'control_asistencia')
        );

        try {
            self::$conexion = new PDO(
                $dsn,
                env('DB_USER', 'root'),
                env('DB_PASSWORD'),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $error) {
            throw new RuntimeException(
                'No se pudo conectar a MySQL. Verifica web/.env y que MySQL esté iniciado en XAMPP.',
                0,
                $error
            );
        }

        return self::$conexion;
    }
}
