<?php
// gestion_impresoras/public/dashboard.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

// Verificación de Rol
if ($_SESSION['user_rol'] !== 'admin') {
    header('Location: logout.php');
    exit();
}

$nombreUsuario = $_SESSION['user_nombre'];
$rolUsuario = $_SESSION['user_rol'];

$stats = [
    'equipos_almacen' => 0,
    'equipos_asignados' => 0,
    'solicitudes_pendientes' => 0
];
$solicitudes_pendientes = [];

try {
    $db = getDB();
    $stats['equipos_almacen'] = $db->query("SELECT COUNT(id) FROM equipos WHERE estado = 'En Almacén'")->fetchColumn();
    $stats['equipos_asignados'] = $db->query("SELECT COUNT(id) FROM equipos WHERE estado = 'En Ruta'")->fetchColumn();
    $stats['solicitudes_pendientes'] = $db->query("SELECT COUNT(id) FROM solicitudes WHERE estado_solicitud = 'Pendiente'")->fetchColumn();

    if ($stats['solicitudes_pendientes'] > 0) {
        $sql_solicitudes = "
            SELECT 
                s.id, s.fecha_solicitud, s.motivo, s.folio_equipo_anterior, s.id_ruta_afectada,
                u.nombre AS nombre_supervisor,
                cr.NomVen AS nombre_vendedor
            FROM solicitudes s
            JOIN usuarios u ON s.id_supervisor_solicitante = u.id
            JOIN catalogo_rutas cr ON s.id_ruta_afectada = cr.Ruta
            WHERE s.estado_solicitud = 'Pendiente'
            ORDER BY s.fecha_solicitud ASC
        ";
        $solicitudes_pendientes = $db->query($sql_solicitudes)->fetchAll();
    }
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
    
    <title>Dashboard - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">

    <div class="dashboard-container">
        <?php include '_sidebar.php'; ?>

        <main class="main-content">
            <header class="main-header">
                <h1>Bienvenido, <?php echo htmlspecialchars($nombreUsuario); ?>!</h1>
                <p>Resumen general del sistema.</p>
            </header>

            <div class="content-area">
                <div class="widget">
                    <h3>Equipos en Almacén</h3>
                    <p class="stat-number"><?php echo $stats['equipos_almacen']; ?></p>
                </div>
                 <div class="widget">
                    <h3>Equipos en Ruta</h3>
                    <p class="stat-number"><?php echo $stats['equipos_asignados']; ?></p>
                </div>
                 <div class="widget alert-widget">
                    <h3>Solicitudes Pendientes</h3>
                    <p class="stat-number"><?php echo $stats['solicitudes_pendientes']; ?></p>
                </div>
            </div>

            <div class="content-area" style="margin-top: 2rem;">
                <div class="widget full-width">
                    <h3>Atender Solicitudes</h3>
                    <?php if (empty($solicitudes_pendientes)): ?>
                        <p>No hay solicitudes pendientes de atender. ¡Buen trabajo!</p>
                    <?php else: ?>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Supervisor</th>
                                        <th>Ruta Afectada</th>
                                        <th>Motivo</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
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
        </main>
    </div>
    <?php include '_scripts.php'; ?>
<body class="dashboard-body">
</html>