<?php
// gestion_impresoras/public/taller.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

if ($_SESSION['user_rol'] !== 'admin') { header('Location: logout.php'); exit(); }
$nombreUsuario = $_SESSION['user_nombre'];
$rolUsuario = $_SESSION['user_rol'];

$equipos_en_taller = [];
$message = '';
$message_type = '';

// --- LÓGICA PARA PROCESAR ACCIONES (REPARAR O DESINCORPORAR) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['equipo_id']) && isset($_POST['accion'])) {
    $equipo_id = $_POST['equipo_id'];
    $accion = $_POST['accion'];
    $nuevo_estado = '';

    if ($accion === 'reparar') {
        $nuevo_estado = 'En Almacén'; // Si se repara, vuelve a estar disponible
        $message = "El equipo ha sido marcado como 'Reparado' y ahora está disponible en Almacén.";
    } elseif ($accion === 'desincorporar') {
        $nuevo_estado = 'Desincorporado'; // Si no tiene arreglo, se da de baja
        $message = "El equipo ha sido 'Desincorporado' permanentemente del inventario activo.";
    }

    if ($nuevo_estado) {
        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE equipos SET estado = ? WHERE id = ?");
            $stmt->execute([$nuevo_estado, $equipo_id]);
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = "Error al actualizar el estado del equipo.";
            $message_type = 'danger';
            error_log($e->getMessage());
        }
    }
}

// Lógica para cargar los equipos que están en el taller
try {
    $db = getDB();
    $stmt = $db->query("SELECT id, folio, origen, estado, notas FROM equipos WHERE estado = 'En Taller' ORDER BY actualizado_en DESC");
    $equipos_en_taller = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "No se pudieron cargar los equipos del taller.";
    error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Taller / Almacén - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        <?php include '_sidebar.php'; ?>
        <main class="main-content">
            <header class="main-header">
                <h1>Taller y Gestión de Inventario</h1>
                <p>Gestiona los equipos que han sido devueltos por falla o daño.</p>
            </header>

            <div class="content-area">
                <div class="widget full-width">
                    <h3>Equipos en Taller (Pendientes de Revisión)</h3>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?>"><?php echo $message; ?></div>
                    <?php endif; ?>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Origen</th>
                                    <th>Notas</th>
                                    <th>Acciones Finales</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($equipos_en_taller)): ?>
                                    <tr><td colspan="4" style="text-align: center;">No hay equipos pendientes en el taller.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($equipos_en_taller as $equipo): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($equipo['folio']); ?></td>
                                            <td><?php echo htmlspecialchars($equipo['origen']); ?></td>
                                            <td><?php echo htmlspecialchars($equipo['notas'] ?? 'Sin notas.'); ?></td>
                                            <td>
                                                <form action="taller.php" method="POST" style="display: inline-block;">
                                                    <input type="hidden" name="equipo_id" value="<?php echo $equipo['id']; ?>">
                                                    <button type="submit" name="accion" value="reparar" class="action-btn assign" title="Marcar como reparado y devolver a Almacén">Reparado</button>
                                                </form>
                                                <form action="taller.php" method="POST" style="display: inline-block;">
                                                    <input type="hidden" name="equipo_id" value="<?php echo $equipo['id']; ?>">
                                                    <button type="submit" name="accion" value="desincorporar" class="action-btn delete" title="Dar de baja permanente (para refacciones)">Desincorporar</button>
                                                </form>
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