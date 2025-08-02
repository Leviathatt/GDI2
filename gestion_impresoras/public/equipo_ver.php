<?php
// gestion_impresoras/public/equipo_ver.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

$nombreUsuario = $_SESSION['user_nombre'];
$rolUsuario = $_SESSION['user_rol'];

$equipo = null;
$movimientos = [];
$equipo_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$equipo_id) {
    header('Location: equipos.php');
    exit();
}

try {
    $db = getDB();
    
    $stmt_equipo = $db->prepare("SELECT * FROM equipos WHERE id = ?");
    $stmt_equipo->execute([$equipo_id]);
    $equipo = $stmt_equipo->fetch();

    if (!$equipo) {
        header('Location: equipos.php');
        exit();
    }

    // Consulta SQL mejorada para evitar el problema de NULL
    $sql_mov = "
        SELECT 
            m.id, 
            m.fecha_movimiento, 
            m.tipo_movimiento,
            u_entrega.nombre AS nombre_entrega,
            -- Usamos COALESCE para devolver el primer valor que no sea NULL
            COALESCE(u_recibe.nombre, CONCAT('Ruta ', cr.Ruta, ' - ', cr.NomVen)) AS nombre_recibe,
            m.firma_digital_url
        FROM 
            movimientos m
        LEFT JOIN 
            usuarios u_entrega ON m.id_usuario_entrega = u_entrega.id
        LEFT JOIN
            usuarios u_recibe ON m.id_receptor = u_recibe.id
        LEFT JOIN
            catalogo_rutas cr ON m.id_receptor = cr.Ruta
        WHERE 
            m.id_equipo = ?
        ORDER BY 
            m.fecha_movimiento DESC
    ";
    $stmt_mov = $db->prepare($sql_mov);
    $stmt_mov->execute([$equipo_id]);
    $movimientos = $stmt_mov->fetchAll();

} catch (\PDOException $e) {
    die("Error al cargar los datos del equipo: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- ... (el <head> no cambia) ... -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Ver Equipo - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        <?php include '_sidebar.php'; ?>
        <main class="main-content">
            <header class="main-header">
                 <h1>Detalles del Equipo <span class="folio-highlight"><?php echo htmlspecialchars($equipo['folio']); ?></span></h1>
                 <p>Información completa y historial del activo.</p>
            </header>
            
            <div class="content-area">
                <div class="widget full-width">
                    <h3>Información General</h3>
                    <div class="details-grid">
                        <div class="detail-item"><span class="detail-label">Folio</span><span class="detail-value"><?php echo htmlspecialchars($equipo['folio']); ?></span></div>
                        <div class="detail-item"><span class="detail-label">Estado Actual</span><span class="detail-value"><span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $equipo['estado'])); ?>"><?php echo htmlspecialchars($equipo['estado']); ?></span></span></div>
                        <div class="detail-item"><span class="detail-label">Origen</span><span class="detail-value"><?php echo htmlspecialchars($equipo['origen']); ?></span></div>
                        <div class="detail-item"><span class="detail-label">Precio de Adquisición</span><span class="detail-value">$<?php echo number_format($equipo['precio_compra'], 2); ?></span></div>
                        <div class="detail-item full-row"><span class="detail-label">Notas</span><span class="detail-value notes"><?php echo nl2br(htmlspecialchars($equipo['notas'] ?: 'Sin notas.')); ?></span></div>
                    </div>
                     <div class="form-actions" style="margin-top: 2rem; border-top: 1px solid var(--border-color); padding-top: 1.5rem;">
                        <a href="equipo_editar.php?id=<?php echo $equipo['id']; ?>" class="btn btn-primary">Editar Equipo</a>
                        <a href="equipos.php" class="btn btn-secondary">Volver al listado</a>
                    </div>
                </div>

                <div class="widget full-width">
                    <h3>Historial de Movimientos y Responsivas</h3>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo de Movimiento</th>
                                    <th>Entregó</th>
                                    <th>Recibió</th>
                                    <th>Responsiva</th>
                                </tr>
                            </thead>
                            <tbody>
    <?php if (empty($movimientos)): ?>
        <tr><td colspan="5" style="text-align: center;">Este equipo no tiene movimientos registrados.</td></tr>
    <?php else: ?>
        <?php 
        $isFirstRow = true; // Inicializamos nuestra bandera
        foreach ($movimientos as $mov): ?>
            <!-- Añadimos una clase 'vigente' a la primera fila -->
            <tr class="<?php echo $isFirstRow ? 'responsiva-vigente' : ''; ?>">
                <td><?php echo date('d/m/Y H:i', strtotime($mov['fecha_movimiento'])); ?></td>
                <td><?php echo htmlspecialchars($mov['tipo_movimiento'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($mov['nombre_entrega'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($mov['nombre_recibe'] ?? 'N/A'); ?></td>
                <td>
                    <?php if (!empty($mov['firma_digital_url'])): ?>
                        <a href="/gestion_impresoras/public/generar_responsiva.php?id=<?php echo $mov['id']; ?>" target="_blank" class="action-btn <?php echo $isFirstRow ? 'assign' : 'view'; ?>">
                            <?php echo $isFirstRow ? 'Responsiva Vigente' : 'Ver PDF'; ?>
                        </a>
                    <?php else: ?>
                        N/A
                    <?php endif; ?>
                </td>
            </tr>
        <?php 
        $isFirstRow = false; // Después de la primera vuelta, la ponemos en falso
        endforeach; ?>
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