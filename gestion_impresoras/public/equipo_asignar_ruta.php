<?php
// gestion_impresoras/public/equipo_asignar_ruta.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

// Verificación de Rol
if ($_SESSION['user_rol'] !== 'supervisor' && $_SESSION['user_rol'] !== 'jefe_ventas') {
    header('Location: logout.php');
    exit();
}

$nombreUsuario = $_SESSION['user_nombre'];
$rolUsuario = $_SESSION['user_rol'];
$idUsuarioActual = $_SESSION['user_id'];
$idExternoSupervisor = $_SESSION['user_id_externo'] ?? null;

$error_message = '';
$success_message = '';
$equipo = null;
$rutas_supervisor = [];
$equipo_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$equipo_id) {
    header('Location: dashboard_supervisor.php');
    exit();
}

try {
    $db = getDB();

    $stmt_equipo = $db->prepare("SELECT * FROM equipos WHERE id = ? AND id_ubicacion_actual = ? AND tipo_ubicacion = 'usuario' AND estado = 'Asignado'");
    $stmt_equipo->execute([$equipo_id, $idUsuarioActual]);
    $equipo = $stmt_equipo->fetch();
    if (!$equipo) {
        header('Location: dashboard_supervisor.php?error=equipo_no_valido');
        exit();
    }

    if ($idExternoSupervisor) {
        $stmt_rutas = $db->prepare("SELECT Ruta, NomVen FROM catalogo_rutas WHERE Supervisor = ? ORDER BY Ruta ASC");
        $stmt_rutas->execute([$idExternoSupervisor]);
        $rutas_supervisor = $stmt_rutas->fetchAll();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_ruta_recibe = $_POST['id_ruta'] ?? null;
        $firma_data_url = $_POST['firma_digital'] ?? null;
        $notas = trim($_POST['notas'] ?? '');
        $precio_responsiva = $_POST['precio_responsiva'] ?? 0;

        if (empty($id_ruta_recibe) || empty($firma_data_url) || $firma_data_url === 'data:,') {
            $error_message = 'Debe seleccionar una ruta y capturar la firma del vendedor.';
        } else {
            $stmt_check = $db->prepare("SELECT folio FROM equipos WHERE id_ubicacion_actual = ? AND tipo_ubicacion = 'ruta'");
            $stmt_check->execute([$id_ruta_recibe]);
            $equipo_existente_folio = $stmt_check->fetchColumn();

            if ($equipo_existente_folio) {
                $error_message = "Error: La Ruta {$id_ruta_recibe} ya tiene un equipo asignado (Folio: {$equipo_existente_folio}). No se puede asignar un segundo equipo.";
            } else {
                $img_data = str_replace('data:image/png;base64,', '', $firma_data_url);
                $img_data = base64_decode($img_data);
                $nombre_firma = 'firma_vendedor_' . $equipo_id . '_' . time() . '.png';
                $ruta_firma = __DIR__ . '/firmas/' . $nombre_firma;
                file_put_contents($ruta_firma, $img_data);
                $url_firma_db = '/firmas/' . $nombre_firma;

                $db->beginTransaction();
                $stmt_update = $db->prepare("UPDATE equipos SET estado = 'En Ruta', id_ubicacion_actual = ?, tipo_ubicacion = 'ruta' WHERE id = ?");
                $stmt_update->execute([$id_ruta_recibe, $equipo_id]);
                $sql_mov = "INSERT INTO movimientos (id_equipo, id_usuario_entrega, id_receptor, tipo_movimiento, precio_en_responsiva, firma_digital_url, notas) VALUES (?, ?, ?, 'Asignación a Vendedor', ?, ?, ?)";
                $stmt_mov = $db->prepare($sql_mov);
                $stmt_mov->execute([$equipo_id, $idUsuarioActual, $id_ruta_recibe, $precio_responsiva, $url_firma_db, $notas]);
                $db->commit();
                $success_message = "¡Equipo asignado a la ruta exitosamente! <a href='dashboard_supervisor.php'>Volver al panel</a>.";
            }
        }
    }
} catch (\Exception $e) {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    $error_message = "Error crítico al procesar la asignación.";
    error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Asignar a Ruta - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body"> <!-- <-- CORRECCIÓN #1: CLASE AÑADIDA -->

    <!-- El Modal para la firma -->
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
        <?php include '_sidebar_supervisor.php'; ?>
        <main class="main-content">
            <header class="main-header">
                <h1>Asignar a Ruta <span class="folio-highlight"><?php echo htmlspecialchars($equipo['folio']); ?></span></h1>
            </header>
            <div class="content-area">
                <div class="widget full-width">
                    <h3>Responsiva Vendedor</h3>
                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php elseif ($error_message): ?>
                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <?php else: ?>
                        <form id="form-asignacion" action="equipo_asignar_ruta.php?id=<?php echo $equipo_id; ?>" method="POST">
                            <div class="details-grid">
                                <div class="detail-item"><span class="detail-label">Entrega (Supervisor)</span><span class="detail-value"><?php echo htmlspecialchars($nombreUsuario); ?></span></div>
                                <div class="detail-item"><span class="detail-label">Valor Responsiva</span><span class="detail-value">$<?php echo number_format($equipo['precio_compra'], 2); ?></span></div>
                            </div>
                            <input type="hidden" name="precio_responsiva" value="<?php echo htmlspecialchars($equipo['precio_compra']); ?>">
                            <div class="form-group" style="margin-top: 1.5rem;">
                                <label for="id_ruta">Recibe (Vendedor / Ruta)</label>
                                <select id="id_ruta" name="id_ruta" class="form-control" required>
                                    <option value="" disabled selected>-- Selecciona una ruta --</option>
                                    <?php foreach ($rutas_supervisor as $ruta): ?>
                                        <option value="<?php echo $ruta['Ruta']; ?>"><?php echo 'Ruta ' . htmlspecialchars($ruta['Ruta']) . ' - ' . htmlspecialchars($ruta['NomVen']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Firma del Vendedor</label>
                                <div id="signature-thumbnail-wrapper" class="signature-thumbnail-wrapper">
                                    <img id="signature-thumbnail" src="" alt="Vista previa de la firma" style="display: none;">
                                    <span id="signature-placeholder">Toca aquí para que firme el vendedor</span>
                                </div>
                                <input type="hidden" name="firma_digital" id="firma_digital" required>
                            </div>
                            <div class="form-group">
                                <label for="notas">Notas de la Entrega</label>
                                <textarea id="notas" name="notas" class="form-control" rows="3" placeholder="Ej: Se entrega con funda protectora..."></textarea>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Completar Asignación</button>
                                <a href="dashboard_supervisor.php" class="btn btn-secondary">Cancelar</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- ===== CORRECCIÓN #2: BLOQUE DE SCRIPTS ESTÁNDAR AL FINAL ===== -->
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