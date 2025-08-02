<?php
// gestion_impresoras/public/dashboard_personal.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

if ($_SESSION['user_rol'] !== 'personal_admin') {
    header('Location: logout.php');
    exit();
}

$nombreUsuario = $_SESSION['user_nombre'];
$idUsuarioActual = $_SESSION['user_id'];
$equipos_propios = [];

try {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT 
            e.id, e.folio, 
            IF(t.nombre_tipo = 'Otro', e.nombre_personalizado, t.nombre_tipo) AS tipo_display,
            (SELECT id FROM movimientos WHERE id_equipo = e.id AND id_receptor = ? ORDER BY fecha_movimiento DESC LIMIT 1) as id_movimiento
        FROM equipos e
        JOIN tipos_equipo t ON e.id_tipo_equipo = t.id
        WHERE e.id_ubicacion_actual = ? AND e.tipo_ubicacion = 'usuario'
        ORDER BY e.id DESC
    ");
    $stmt->execute([$idUsuarioActual, $idUsuarioActual]);
    $equipos_propios = $stmt->fetchAll();
} catch (PDOException $e) { error_log($e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Mis Equipos Asignados</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        
        <?php include '_sidebar_personal.php'; ?>

        <main class="main-content">
            <header class="main-header">
                <div class="header-content">
                    <h1>Mis Equipos Asignados</h1>
                    <p>Bienvenido, <?php echo htmlspecialchars($nombreUsuario); ?>.</p>
                    <link rel="stylesheet" href="css/style.css">
                    <link rel="stylesheet" href="css/dashboard.css">
                </div>
            </header>
            
            <div class="content-area">
                <div class="widget full-width">
                    <h3>Listado de Activos Bajo tu Responsabilidad</h3>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Tipo de Equipo</th>
                                    <th>Responsiva</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($equipos_propios)): ?>
                                    <tr><td colspan="3" style="text-align: center;">No tienes equipos asignados actualmente.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($equipos_propios as $equipo): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($equipo['folio']); ?></td>
                                        <td><?php echo htmlspecialchars($equipo['tipo_display']); ?></td>
                                        <td>
                                            <?php if ($equipo['id_movimiento']): ?>
                                                <a href="/gestion_impresoras/public/generar_responsiva.php?id=<?php echo $equipo['id_movimiento']; ?>" target="_blank" class="action-btn view">Ver/Descargar PDF</a>
                                            <?php else: ?>
                                                No disponible
                                            <?php endif; ?>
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