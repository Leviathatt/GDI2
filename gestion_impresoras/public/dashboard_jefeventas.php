<?php
// gestion_impresoras/public/dashboard_jefeventas.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

// Verificación de Rol
if ($_SESSION['user_rol'] !== 'jefe_ventas') {
    header('Location: logout.php');
    exit();
}

$nombreUsuario = $_SESSION['user_nombre'];
$idUsuarioActual = $_SESSION['user_id'];
// Necesitamos el ID de la ciudad del Jefe de Ventas desde la sesión
// (Lo añadiremos al script de login ahora)
$idCiudadJefe = $_SESSION['user_id_ciudad'] ?? null; 

$solicitudes_pendientes = [];
$stock_emergencia = [];

try {
    $db = getDB();
    
    // Si el Jefe no tiene una ciudad asignada, no mostramos nada.
    if ($idCiudadJefe) {
        // 1. Obtener las solicitudes PENDIENTES de los supervisores DE SU CIUDAD
        $sql_solicitudes = "
            SELECT s.*, u.nombre AS nombre_supervisor, cr.NomVen AS nombre_vendedor
            FROM solicitudes s
            JOIN usuarios u ON s.id_supervisor_solicitante = u.id
            JOIN catalogo_rutas cr ON s.id_ruta_afectada = cr.Ruta
            WHERE s.estado_solicitud = 'Pendiente' 
              AND cr.Ciudad = ? -- ¡FILTRO POR CIUDAD!
            ORDER BY s.fecha_solicitud ASC
        ";
        $stmt_sol = $db->prepare($sql_solicitudes);
        $stmt_sol->execute([$idCiudadJefe]);
        $solicitudes_pendientes = $stmt_sol->fetchAll();
    }

    // 2. Obtener el inventario de su "Stock de Emergencia" (esto no cambia)
    $stmt_stock = $db->prepare("SELECT id, folio, origen FROM equipos WHERE estado = 'Asignado' AND tipo_ubicacion = 'usuario' AND id_ubicacion_actual = ?");
    $stmt_stock->execute([$idUsuarioActual]);
    $stock_emergencia = $stmt_stock->fetchAll();

} catch (PDOException $e) {
    error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Panel de Jefe de Ventas</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        <?php include '_sidebar_jefeventas.php'; ?>
        <main class="main-content">
            <header class="main-header">
                <h1>Panel de Jefe de Ventas</h1>
                <p>Bienvenido, <?php echo htmlspecialchars($nombreUsuario); ?>.</p>
            </header>

            <div class="content-area">
                <div class="widget">
                    <h3>Stock de Emergencia</h3>
                    <p class="stat-number"><?php echo count($stock_emergencia); ?></p>
                    <small>Equipos disponibles para asignar</small>
                </div>
                <div class="widget alert-widget">
                    <h3>Solicitudes de tu Equipo</h3>
                    <p class="stat-number"><?php echo count($solicitudes_pendientes); ?></p>
                    <small>Solicitudes pendientes de atender</small>
                </div>
            </div>

            <!-- Tabla de Solicitudes Pendientes -->
            <div class="content-area" style="margin-top: 2rem;">
                <div class="widget full-width">
                    <h3>Atender Solicitudes de tu Equipo</h3>
                    <?php if (empty($solicitudes_pendientes)): ?>
                        <p>No hay solicitudes pendientes de tus supervisores.</p>
                    <?php else: ?>
                        <div class="table-container">
                            <table>
                                <thead><tr><th>Fecha</th><th>Supervisor</th><th>Ruta Afectada</th><th>Motivo</th><th>Acciones</th></tr></thead>
                                <tbody>
                                    <?php foreach ($solicitudes_pendientes as $solicitud): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_solicitud'])); ?></td>
                                        <td><?php echo htmlspecialchars($solicitud['nombre_supervisor']); ?></td>
                                        <td><?php echo 'Ruta ' . htmlspecialchars($solicitud['id_ruta_afectada']) . ' - ' . htmlspecialchars($solicitud['nombre_vendedor']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($solicitud['motivo']); ?>
                                            <?php if($solicitud['folio_equipo_anterior']): ?>
                                                <br><small>Equipo Ant: <?php echo htmlspecialchars($solicitud['folio_equipo_anterior']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="/gestion_impresoras/public/solicitud_atender.php?id=<?php echo $solicitud['id']; ?>" class="action-btn assign">Atender</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tabla de Stock de Emergencia -->
            <div class="content-area" style="margin-top: 2rem;">
                <div class="widget full-width">
                    <h3>Inventario en tu Stock de Emergencia</h3>
                    <div class="table-container">
                        <table>
                            <thead><tr><th>Folio</th><th>Origen</th><th>Acciones</th></tr></thead>
                            <tbody>
                                <?php if (empty($stock_emergencia)): ?>
                                    <tr><td colspan="3" style="text-align: center;">No tienes equipos en tu stock de emergencia.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($stock_emergencia as $equipo): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($equipo['folio']); ?></td>
                                        <td><?php echo htmlspecialchars($equipo['origen']); ?></td>
                                        <td>
                                            <!-- Este botón lleva a la nueva página para asignar a un supervisor -->
                                            <a href="/gestion_impresoras/public/jefe_asignar_supervisor.php?id=<?php echo $equipo['id']; ?>" class="action-btn assign">Asignar a Supervisor</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div>
    <?php include '_scripts.php'; ?>
</body>
</html>