<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Database.php';

/**
 * Escapa texto para mostrarlo de forma segura en HTML.
 */
function h(?string $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

$fecha = $_GET['fecha'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    $fecha = date('Y-m-d');
}

$registros = [];
$error = null;

try {
    $sentencia = Database::conexion()->prepare(
        'SELECT * FROM vw_reporte_asistencia WHERE fecha = :fecha ORDER BY hora_entrada'
    );
    $sentencia->execute([':fecha' => $fecha]);
    $registros = $sentencia->fetchAll();
} catch (Throwable $excepcion) {
    $error = $excepcion->getMessage();
}

$puntuales = 0;
$tardanzas = 0;
$minutosTardanza = 0;

foreach ($registros as $registro) {
    if ((int) $registro['minutos_tardanza'] > 0) {
        $tardanzas++;
        $minutosTardanza += (int) $registro['minutos_tardanza'];
    } else {
        $puntuales++;
    }
}

$titulo = env('APP_NAME', 'Control de Asistencia QR');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($titulo) ?></title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body data-fecha="<?= h($fecha) ?>">
    <header class="cabecera">
        <div>
            <p class="etiqueta">Sistema de reportes</p>
            <h1><?= h($titulo) ?></h1>
            <p class="subtitulo">Registro de ingreso de personal mediante código QR</p>
        </div>
        <div class="herramientas">
            <form class="filtro" method="get" action="index.php">
                <label for="fecha">Fecha</label>
                <input type="date" id="fecha" name="fecha" value="<?= h($fecha) ?>">
                <button type="submit">Consultar</button>
            </form>
            <div class="acciones">
                <a class="boton boton--secundario" href="api/exportar.php?fecha=<?= h($fecha) ?>">Exportar CSV</a>
                <button type="button" class="boton boton--secundario" id="btn-imprimir">Imprimir / PDF</button>
            </div>
        </div>
    </header>

    <main>
        <?php if ($error !== null): ?>
            <div class="alerta" role="alert">
                <strong>No se pudo cargar la información.</strong>
                <p><?= h($error) ?></p>
                <p class="pista">Revisa que MySQL esté iniciado en XAMPP y que el archivo <code>web/.env</code> tenga las credenciales correctas.</p>
            </div>
        <?php else: ?>
            <section class="resumen" aria-label="Resumen del día">
                <article class="tarjeta">
                    <span class="tarjeta__valor" id="total-ingresos"><?= count($registros) ?></span>
                    <span class="tarjeta__texto">Ingresos registrados</span>
                </article>
                <article class="tarjeta tarjeta--ok">
                    <span class="tarjeta__valor" id="total-puntuales"><?= $puntuales ?></span>
                    <span class="tarjeta__texto">Puntuales</span>
                </article>
                <article class="tarjeta tarjeta--alerta">
                    <span class="tarjeta__valor" id="total-tardanzas"><?= $tardanzas ?></span>
                    <span class="tarjeta__texto">Con tardanza</span>
                </article>
                <article class="tarjeta tarjeta--alerta">
                    <span class="tarjeta__valor" id="total-minutos"><?= $minutosTardanza ?></span>
                    <span class="tarjeta__texto">Minutos acumulados</span>
                </article>
            </section>

            <section class="panel">
                <div class="panel__cabecera">
                    <h2>Asistencia del <?= h(date('d/m/Y', strtotime($fecha))) ?></h2>
                    <div class="panel__estado">
                        <span class="estado" id="estado-actualizacion">Actualizado ahora</span>
                        <a class="enlace" href="api/registros.php?fecha=<?= h($fecha) ?>" target="_blank" rel="noopener">Ver JSON</a>
                    </div>
                </div>

                <div class="tabla-contenedor">
                    <table>
                        <thead>
                            <tr>
                                <th>Trabajador</th>
                                <th>DNI</th>
                                <th>Área</th>
                                <th>Entrada</th>
                                <th>Hora oficial</th>
                                <th>Tardanza</th>
                                <th>Puerta</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-asistencia">
                            <?php if ($registros === []): ?>
                                <tr>
                                    <td colspan="7" class="vacio">No hay ingresos registrados para esta fecha.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($registros as $registro): ?>
                                    <?php $tardanza = (int) $registro['minutos_tardanza']; ?>
                                    <tr>
                                        <td class="trabajador"><?= h($registro['trabajador']) ?></td>
                                        <td><?= h($registro['dni']) ?></td>
                                        <td><?= h($registro['area'] ?? 'Sin área') ?></td>
                                        <td class="hora"><?= h(substr((string) $registro['hora_entrada'], 0, 5)) ?></td>
                                        <td class="hora"><?= h(substr((string) $registro['hora_oficial'], 0, 5)) ?></td>
                                        <td>
                                            <span class="insignia <?= $tardanza > 0 ? 'insignia--alerta' : 'insignia--ok' ?>">
                                                <?= $tardanza > 0 ? $tardanza . ' min' : 'A tiempo' ?>
                                            </span>
                                        </td>
                                        <td><?= h($registro['puerta']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <footer class="pie">
        <p>Proyecto académico SENATI — Caso Propuesto 03</p>
    </footer>

    <script src="assets/js/app.js"></script>
</body>
</html>
