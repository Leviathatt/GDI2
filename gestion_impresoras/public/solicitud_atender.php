<?php
// gestion_impresoras/public/solicitud_atender.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

// Verificación de Rol: Solo Admins y Jefes de Venta pueden estar aquí
if ($_SESSION['user_rol'] !== 'admin' && $_SESSION['user_rol'] !== 'jefe_ventas') {
    header('Location: logout.php');
    exit();
}

$nombreUsuario = $_SESSION['user_nombre'];
$rolUsuario = $_SESSION['user_rol'];
$idUsuarioActual = $_SESSION['user_id'];

$error_message = '';
$success_message = '';
$solicitud = null;
$equipos_disponibles = [];
$solicitud_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Redirigir si no hay un ID de solicitud válido
$dashboard_origen = ($rolUsuario === 'admin') ? 'dashboard.php' : 'dashboard_jefeventas.php';
if (!$solicitud_id) {
    header("Location: $dashboard_origen");
    exit();
}

try {
    $db = getDB();

    // --- LÓGICA PARA PROCESAR EL FORMULARIO DE ATENCIÓN ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_equipo_nuevo = $_POST['id_equipo_nuevo'] ?? null;
        $id_supervisor_recibe = $_POST['id_supervisor_recibe'] ?? null;
        $firma_data_url = $_POST['firma_digital'] ?? null;
        
        if (empty($id_equipo_nuevo) || empty($id_supervisor_recibe) || empty($firma_data_url) || $firma_data_url === 'data:,') {
            $error_message = 'Debe seleccionar un equipo de reemplazo y capturar la firma del supervisor.';
        } else {
            $stmt_precio = $db->prepare("SELECT precio_compra FROM equipos WHERE id = ?");
            $stmt_precio->execute([$id_equipo_nuevo]);
            $precio_responsiva = $stmt_precio->fetchColumn();

            $img_data = str_replace('data:image/png;base64,', '', $firma_data_url);
            $img_data = base64_decode($img_data);
            $nombre_firma = 'firma_atencion_' . $solicitud_id . '_' . time() . '.png';
            $ruta_firma = __DIR__ . '/firmas/' . $nombre_firma;
            file_put_contents($ruta_firma, $img_data);
            $url_firma_db = '/firmas/' . $nombre_firma;
            
            $db->beginTransaction();
            // 1. Marcar la solicitud como Atendida
            $stmt_sol = $db->prepare("UPDATE solicitudes SET estado_solicitud = 'Aprobada', id_usuario_atiende = ?, fecha_atencion = NOW() WHERE id = ?");
            $stmt_sol->execute([$idUsuarioActual, $solicitud_id]);
            // 2. Asignar el nuevo equipo al supervisor
            $stmt_eq = $db->prepare("UPDATE equipos SET estado = 'Asignado', id_ubicacion_actual = ?, tipo_ubicacion = 'usuario' WHERE id = ?");
            $stmt_eq->execute([$id_supervisor_recibe, $id_equipo_nuevo]);
            // 3. Crear el nuevo movimiento
            $sql_mov = "INSERT INTO movimientos (id_equipo, id_usuario_entrega, id_receptor, tipo_movimiento, precio_en_responsiva, firma_digital_url, notas) VALUES (?, ?, ?, 'Asignación a Supervisor', ?, ?, ?)";
            $stmt_mov = $db->prepare($sql_mov);
            $stmt_mov->execute([$id_equipo_nuevo, $idUsuarioActual, $id_supervisor_recibe, $precio_responsiva, $url_firma_db, "Atención a solicitud #{$solicitud_id}"]);
            $db->commit();
            $success_message = "¡Solicitud atendida y equipo asignado exitosamente! <a href='{$dashboard_origen}'>Volver al panel</a>.";
        }
    }

    // --- LÓGICA PARA CARGAR DATOS DE LA PÁGINA ---
    // Cargar detalles de la solicitud
    $sql_solicitud = "SELECT s.*, u.nombre AS nombre_supervisor, cr.NomVen as nombre_vendedor FROM solicitudes s JOIN usuarios u ON s.id_supervisor_solicitante = u.id JOIN catalogo_rutas cr ON s.id_ruta_afectada = cr.Ruta WHERE s.id = ? AND s.estado_solicitud = 'Pendiente'";
    $stmt_solicitud = $db->prepare($sql_solicitud);
    $stmt_solicitud->execute([$solicitud_id]);
    $solicitud = $stmt_solicitud->fetch();
    if (!$solicitud) { header("Location: $dashboard_origen?error=solicitud_no_valida"); exit(); }
    
    // --- LÓGICA CONDICIONAL PARA CARGAR EQUIPOS DISPONIBLES ---
    if ($rolUsuario === 'admin') {
        $equipos_disponibles = $db->query("SELECT id, folio, origen FROM equipos WHERE estado = 'En Almacén' ORDER BY folio ASC")->fetchAll();
    } elseif ($rolUsuario === 'jefe_ventas') {
        $stmt_stock = $db->prepare("SELECT id, folio, origen FROM equipos WHERE estado = 'Asignado' AND tipo_ubicacion = 'usuario' AND id_ubicacion_actual = ?");
        $stmt_stock->execute([$idUsuarioActual]);
        $equipos_disponibles = $stmt_stock->fetchAll();
    }

} catch (\Exception $e) {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    $error_message = "Error crítico al procesar la solicitud.";
    error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Atender Solicitud - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">
    <div id="signature-modal" class="signature-modal">
        <div class="signature-modal-content">
            <canvas id="signature-pad" class="signature-pad"></canvas>
            <div class="signature-modal-actions">
                <button type="button" class="btn btn-secondary" id="clear-signature">Limpiar</button>
                <button type="button" class="btn btn-primary" id="save-signature">Guardar Firma</button>
            </div>
        </div>
    </div>

    <div class="dashboard-container">
        <?php 
            // Incluir el sidebar correspondiente al rol del usuario
            if ($rolUsuario === 'admin') {
                include '_sidebar.php';
            } else {
                include '_sidebar_jefeventas.php';
            }
        ?>
        <main class="main-content">
            <header class="main-header">
                <h1>Atender Solicitud #<?php echo htmlspecialchars($solicitud['id']); ?></h1>
            </header>
            <div class="content-area">
                <div class="widget full-width">
                    <h3>Detalles de la Solicitud</h3>
                    <div class="details-grid">
                        <div class="detail-item"><span class="detail-label">Fecha</span><span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_solicitud'])); ?></span></div>
                        <div class="detail-item"><span class="detail-label">Supervisor</span><span class="detail-value"><?php echo htmlspecialchars($solicitud['nombre_supervisor']); ?></span></div>
                        <div class="detail-item"><span class="detail-label">Ruta Afectada</span><span class="detail-value"><?php echo 'Ruta ' . htmlspecialchars($solicitud['id_ruta_afectada']) . ' - ' . htmlspecialchars($solicitud['nombre_vendedor']); ?></span></div>
                        <div class="detail-item"><span class="detail-label">Motivo</span><span class="detail-value"><?php echo htmlspecialchars($solicitud['motivo']); ?></span></div>
                        <?php if($solicitud['folio_equipo_anterior']): ?>
                        <div class="detail-item"><span class="detail-label">Equipo Anterior</span><span class="detail-value"><?php echo htmlspecialchars($solicitud['folio_equipo_anterior']); ?></span></div>
                        <?php endif; ?>
                        <div class="detail-item full-row"><span class="detail-label">Observaciones del Supervisor</span><span class="detail-value notes"><?php echo nl2br(htmlspecialchars($solicitud['observaciones'])); ?></span></div>
                    </div>
                </div>

                <div class="widget full-width">
                    <h3>Resolver Solicitud</h3>
                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php else: ?>
                        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
                        
                        <form id="form-atencion" action="solicitud_atender.php?id=<?php echo $solicitud_id; ?>" method="POST">
                            <input type="hidden" name="id_supervisor_recibe" value="<?php echo $solicitud['id_supervisor_solicitante']; ?>">
                            
                            <div class="form-group">
                                <label for="id_equipo_nuevo">1. Seleccionar Equipo de Reemplazo (de <?php echo $rolUsuario === 'admin' ? 'Almacén' : 'tu Stock'; ?>)</label>
                                <select id="id_equipo_nuevo" name="id_equipo_nuevo" class="form-control" required>
                                    <option value="" disabled selected>-- Elige un equipo disponible --</option>
                                    <?php foreach ($equipos_disponibles as $eq): ?>
                                        <option value="<?php echo $eq['id']; ?>"><?php echo htmlspecialchars($eq['folio']) . ' (' . htmlspecialchars($eq['origen']) . ')'; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>2. Firma del Supervisor que Recibe</label>
                                <div id="signature-thumbnail-wrapper" class="signature-thumbnail-wrapper">
                                    <img id="signature-thumbnail" src="" alt="Vista previa de la firma" style="display: none;">
                                    <span id="signature-placeholder">Toca aquí para que firme el supervisor</span>
                                </div>
                                <input type="hidden" name="firma_digital" id="firma_digital" required>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Confirmar y Asignar Reemplazo</button>
                                <a href="<?php echo $dashboard_origen; ?>" class="btn btn-secondary">Cancelar</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
  
    <!-- Incluimos los scripts al final -->
    <?php include '_scripts.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <script>
        window.addEventListener('load', function() {
            if (document.getElementById('signature-modal')) {
                inicializarSignaturePad();
            }
        });
    </script>
</body>
</html>