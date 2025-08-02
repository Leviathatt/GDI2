<?php
// gestion_impresoras/public/jefe_asignar_supervisor.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

// Verificación de Rol
if ($_SESSION['user_rol'] !== 'jefe_ventas') { header('Location: logout.php'); exit(); }

$nombreUsuario = $_SESSION['user_nombre'];
$idUsuarioActual = $_SESSION['user_id'];

$error_message = '';
$success_message = '';
$equipo = null;
$supervisores_a_cargo = [];
$equipo_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$equipo_id) { header('Location: dashboard_jefeventas.php'); exit(); }

try {
    $db = getDB();

    // --- Cargar datos del equipo (debe estar en el stock de este Jefe de Ventas) ---
    $stmt_equipo = $db->prepare("SELECT * FROM equipos WHERE id = ? AND id_ubicacion_actual = ? AND tipo_ubicacion = 'usuario' AND estado = 'Asignado'");
    $stmt_equipo->execute([$equipo_id, $idUsuarioActual]);
    $equipo = $stmt_equipo->fetch();
    if (!$equipo) { header('Location: dashboard_jefeventas.php?error=equipo_no_valido'); exit(); }
    
    // --- Cargar la lista de supervisores que le reportan a ESTE Jefe de Ventas ---
    $idCiudadJefe = $_SESSION['user_id_ciudad'] ?? 0;
$stmt_sup = $db->prepare("SELECT id, nombre FROM usuarios WHERE id_reporta_a = ? AND id_ciudad = ? AND activo = TRUE ORDER BY nombre");
$stmt_sup->execute([$idUsuarioActual, $idCiudadJefe]);
    $supervisores_a_cargo = $stmt_sup->fetchAll();

    // --- LÓGICA PARA PROCESAR EL FORMULARIO ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_supervisor_recibe = $_POST['id_supervisor'] ?? null;
        $firma_data_url = $_POST['firma_digital'] ?? null;
        
        if (empty($id_supervisor_recibe) || empty($firma_data_url) || $firma_data_url === 'data:,') {
            $error_message = 'Debe seleccionar un supervisor y capturar la firma.';
        } else {
            // Guardar firma, actualizar equipo y crear movimiento (misma lógica que en las otras asignaciones)
            $img_data = str_replace('data:image/png;base64,', '', $firma_data_url);
            $img_data = base64_decode($img_data);
            $nombre_firma = 'firma_jefe_' . $equipo_id . '_' . time() . '.png';
            $ruta_firma = __DIR__ . '/firmas/' . $nombre_firma;
            file_put_contents($ruta_firma, $img_data);
            $url_firma_db = '/firmas/' . $nombre_firma;

            $db->beginTransaction();
            // El equipo sigue 'Asignado', pero ahora al supervisor
            $stmt_update = $db->prepare("UPDATE equipos SET id_ubicacion_actual = ?, tipo_ubicacion = 'usuario' WHERE id = ?");
            $stmt_update->execute([$id_supervisor_recibe, $equipo_id]);
            // Creamos el movimiento
            $sql_mov = "INSERT INTO movimientos (id_equipo, id_usuario_entrega, id_receptor, tipo_movimiento, precio_en_responsiva, firma_digital_url) VALUES (?, ?, ?, 'Asignación a Supervisor', ?, ?)";
            $stmt_mov = $db->prepare($sql_mov);
            $stmt_mov->execute([$equipo_id, $idUsuarioActual, $id_supervisor_recibe, $equipo['precio_compra'], $url_firma_db]);
            $db->commit();
            
            $success_message = "¡Equipo asignado al supervisor exitosamente! <a href='dashboard_jefeventas.php'>Volver al panel</a>.";
        }
    }

} catch (\Exception $e) {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    $error_message = "Error crítico al procesar la asignación."; error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <?php include '_meta_pwa.php'; ?>
    <title>Asignar a Supervisor</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">
    <div id="signature-modal" class="signature-modal">
        <!-- ... (El HTML del modal es el mismo) ... -->
    </div>
    <div class="dashboard-container">
        <?php include '_sidebar_jefeventas.php'; ?>
        <main class="main-content">
            <header class="main-header">
                <h1>Asignar a Supervisor <span class="folio-highlight"><?php echo htmlspecialchars($equipo['folio']); ?></span></h1>
            </header>
            <div class="content-area">
                <div class="widget full-width">
                    <h3>Responsiva Supervisor</h3>
                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php else: ?>
                        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
                        <form id="form-asignacion-jefe" action="jefe_asignar_supervisor.php?id=<?php echo $equipo_id; ?>" method="POST">
                            <div class="form-group">
                                <label for="id_supervisor">Recibe (Supervisor)</label>
                                <select id="id_supervisor" name="id_supervisor" class="form-control" required>
                                    <option value="" disabled selected>-- Selecciona un supervisor de tu equipo --</option>
                                    <?php foreach ($supervisores_a_cargo as $sup): ?>
                                        <option value="<?php echo $sup['id']; ?>"><?php echo htmlspecialchars($sup['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Firma del Supervisor que Recibe</label>
                                <div id="signature-thumbnail-wrapper" class="signature-thumbnail-wrapper">
                                    <img id="signature-thumbnail" src="" style="display: none;">
                                    <span id="signature-placeholder">Toca aquí para que firme el supervisor</span>
                                </div>
                                <input type="hidden" name="firma_digital" id="firma_digital" required>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Completar Asignación</button>
                                <a href="dashboard_jefeventas.php" class="btn btn-secondary">Cancelar</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <?php include '_scripts.php'; ?>
    <script>
        window.addEventListener('load', function() {
            if (document.getElementById('signature-modal')) { inicializarSignaturePad(); }
        });
    </script>
</body>
</html>