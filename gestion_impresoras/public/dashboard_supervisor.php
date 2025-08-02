<?php
// gestion_impresoras/public/dashboard_supervisor.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

// Verificación de Rol: Solo supervisores y jefes de venta pueden estar aquí
if ($_SESSION['user_rol'] !== 'supervisor' && $_SESSION['user_rol'] !== 'jefe_ventas') {
    // Si un admin u otro rol intenta acceder, lo expulsamos
    header('Location: logout.php');
    exit();
}

$nombreUsuario = $_SESSION['user_nombre'];
$rolUsuario = $_SESSION['user_rol'];
$idUsuarioActual = $_SESSION['user_id'];

// Lógica para obtener los equipos asignados a ESTE supervisor
$equipos_asignados = [];
try {
    $db = getDB();
    // Buscamos equipos cuyo 'id_ubicacion_actual' coincida con el ID de nuestro usuario logueado
    $stmt = $db->prepare("SELECT id, folio, origen, estado FROM equipos WHERE id_ubicacion_actual = ? AND tipo_ubicacion = 'usuario' AND estado = 'Asignado' ORDER BY id DESC");
    $stmt->execute([$idUsuarioActual]);
    $equipos_asignados = $stmt->fetchAll();
} catch (\PDOException $e) {
    error_log($e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Panel de Supervisor - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        
        <?php include '_sidebar_supervisor.php'; // Usaremos un menú específico para el supervisor ?>

        <main class="main-content">
            <header class="main-header">
                <div class="header-content">
                    <h1>Panel de Supervisor</h1>
                    <p>Bienvenido, <?php echo htmlspecialchars($nombreUsuario); ?>.</p>
                </div>
                 <!-- Aquí podrían ir botones de acción rápida para el supervisor -->
            </header>

            <div class="content-area">
                <div class="widget full-width">
                    <h3>Equipos Bajo tu Custodia</h3>
                    <p>Estos son los equipos que has recibido y están listos para ser asignados a una ruta.</p>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Origen</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($equipos_asignados)): ?>
                                    <tr><td colspan="3" style="text-align: center;">No tienes equipos asignados actualmente.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($equipos_asignados as $equipo): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($equipo['folio']); ?></td>
                                            <td><?php echo htmlspecialchars($equipo['origen']); ?></td>
                                            <td>
                                                <!-- Próximamente: El botón para asignar a Vendedor/Ruta -->
                                                <a href="/gestion_impresoras/public/equipo_asignar_ruta.php?id=<?php echo $equipo['id']; ?>" class="action-btn assign">Asignar a Ruta</a>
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