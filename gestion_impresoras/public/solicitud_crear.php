<?php
// gestion_impresoras/public/solicitud_crear.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';
require_once __DIR__ . '/../app/mailer.php';

// Verificación de Rol
if ($_SESSION['user_rol'] !== 'supervisor' && $_SESSION['user_rol'] !== 'jefe_ventas') {
    header('Location: logout.php');
    exit();
}

$nombreUsuario = $_SESSION['user_nombre'];
$idUsuarioActual = $_SESSION['user_id'];
$idExternoSupervisor = $_SESSION['user_id_externo'] ?? null;

$error_message = '';
$success_message = '';
$rutas_supervisor = [];

try {
    $db = getDB();
    
    // Cargar las rutas del supervisor para el menú desplegable inicial
    if ($idExternoSupervisor) {
        $stmt_rutas = $db->prepare("SELECT Ruta, NomVen FROM catalogo_rutas WHERE Supervisor = ? ORDER BY Ruta ASC");
        $stmt_rutas->execute([$idExternoSupervisor]);
        $rutas_supervisor = $stmt_rutas->fetchAll();
    }

    // --- LÓGICA PARA PROCESAR EL FORMULARIO (CUANDO SE ENVÍA) ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_ruta = $_POST['id_ruta'] ?? null;
        $motivo = $_POST['motivo'] ?? null;
        $folio_anterior = trim($_POST['folio_equipo_reportado'] ?? '');
        $observaciones = trim($_POST['observaciones'] ?? '');

        // Validación
        if (empty($id_ruta) || empty($motivo) || empty($observaciones)) {
            $error_message = 'Los campos "Ruta", "Motivo" y "Observaciones" son obligatorios.';
        } elseif ($motivo !== 'Asignación Inicial' && empty($folio_anterior)) {
            $error_message = 'Debe especificar el folio del equipo que falló o se extravió.';
        } else {
            $db->beginTransaction();

            // Si se reporta falla o extravío, actualizamos el estado del equipo anterior y lo desasignamos
            if ($motivo !== 'Asignación Inicial' && !empty($folio_anterior)) {
                $nuevo_estado = ($motivo === 'Extravío de Equipo') ? 'Desincorporado' : 'En Taller';
                $stmt_upd = $db->prepare("UPDATE equipos SET estado = ?, id_ubicacion_actual = NULL, tipo_ubicacion = NULL WHERE folio = ?");
                $stmt_upd->execute([$nuevo_estado, $folio_anterior]);
            }

            // Insertar la nueva solicitud
            $sql_ins = "INSERT INTO solicitudes (id_supervisor_solicitante, id_ruta_afectada, folio_equipo_anterior, motivo, observaciones) VALUES (?, ?, ?, ?, ?)";
            $stmt_ins = $db->prepare($sql_ins);
            $stmt_ins->execute([$idUsuarioActual, $id_ruta, $folio_anterior, $motivo, $observaciones]);

            $db->commit();
            
            // Envío de correo de notificación
            $asunto = "Nueva Solicitud de Equipo para Ruta " . $id_ruta;
            $cuerpo = "
                <h1>Nueva Solicitud Pendiente</h1>
                <p>El supervisor <strong>{$nombreUsuario}</strong> ha creado una nueva solicitud:</p>
                <ul>
                    <li><strong>Ruta Afectada:</strong> {$id_ruta}</li>
                    <li><strong>Motivo:</strong> {$motivo}</li>
                    <li><strong>Equipo Anterior:</strong> " . (htmlspecialchars($folio_anterior) ?: 'N/A') . "</li>
                    <li><strong>Observaciones:</strong><br>" . nl2br(htmlspecialchars($observaciones)) . "</li>
                </ul>
                <p>Por favor, inicia sesión en el panel de administrador para atenderla.</p>
            ";
            enviar_correo(PRIMARY_NOTIFICATION_EMAIL, 'Administrador del Sistema', $asunto, $cuerpo, CC_NOTIFICATION_EMAILS);
            
            $success_message = "¡Solicitud enviada exitosamente! El administrador ha sido notificado.";
        }
    }
} catch (\Exception $e) {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    $error_message = "Error crítico al crear la solicitud.";
    error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Solicitar Equipo - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style> .spinner { display: inline-block; border: 4px solid rgba(0,0,0,.1); width: 20px; height: 20px; border-radius: 50%; border-left-color: var(--primary-color); animation: spin 1s ease infinite; } @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } } </style>
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        <?php include '_sidebar_supervisor.php'; ?>
        <main class="main-content">
            <header class="main-header">
                <h1>Crear Nueva Solicitud de Equipo</h1>
                <p>Reporta una incidencia o solicita un equipo para un nuevo vendedor.</p>
            </header>
            <div class="content-area">
                <div class="widget full-width">
                    <h3>Detalles de la Solicitud</h3>
                     <?php if ($success_message): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                        <div class="form-actions" style="margin-top: 1.5rem;">
                             <a href="dashboard_supervisor.php" class="btn btn-primary">Volver al Panel</a>
                        </div>
                    <?php else: ?>
                        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
                        
                        <div id="warning-container"></div>

                        <form id="form-solicitud" action="solicitud_crear.php" method="POST">
                            <div class="form-group">
                                <label for="id_ruta">1. Selecciona la Ruta Afectada</label>
                                <select id="id_ruta" name="id_ruta" class="form-control" required>
                                    <option value="" disabled selected>-- Selecciona una ruta --</option>
                                    <?php foreach ($rutas_supervisor as $ruta): ?>
                                        <option value="<?php echo $ruta['Ruta']; ?>"><?php echo 'Ruta ' . htmlspecialchars($ruta['Ruta']) . ' - ' . htmlspecialchars($ruta['NomVen']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>2. Equipo Asignado a esta Ruta</label>
                                <div id="equipo-info-container" style="display: none;">
                                    <input type="text" id="folio_equipo_reportado" name="folio_equipo_reportado" class="form-control" readonly>
                                </div>
                                <div id="equipo-info-loader" class="spinner" style="display: none;"></div>
                            </div>

                            <div class="form-group">
                                <label for="motivo">3. Motivo de la Solicitud</label>
                                <select id="motivo" name="motivo" class="form-control" required disabled>
                                    <option value="" disabled selected>-- Primero selecciona una ruta --</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="observaciones">4. Observaciones (Describe la falla o incidente)</label>
                                <textarea id="observaciones" name="observaciones" class="form-control" rows="4" required></textarea>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Enviar Solicitud</button>
                                <a href="dashboard_supervisor.php" class="btn btn-secondary">Cancelar</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '_scripts.php'; ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const rutaSelect = document.getElementById('id_ruta');
            const equipoInfoContainer = document.getElementById('equipo-info-container');
            const equipoInfoInput = document.getElementById('folio_equipo_reportado');
            const loader = document.getElementById('equipo-info-loader');
            const motivoSelect = document.getElementById('motivo');
            const formSolicitud = document.getElementById('form-solicitud');
            const warningContainer = document.getElementById('warning-container');

            rutaSelect.addEventListener('change', function() {
                const rutaId = this.value;
                if (!rutaId) return;

                loader.style.display = 'block';
                warningContainer.style.display = 'none';
                warningContainer.innerHTML = '';
                formSolicitud.style.display = 'block';
                motivoSelect.innerHTML = '<option value="" disabled selected>-- Cargando... --</option>';
                motivoSelect.disabled = true;

                fetch(`/gestion_impresoras/api/get_equipo_por_ruta.php?ruta_id=${rutaId}`)
                    .then(response => {
                        if (!response.ok) { throw new Error('Error en la red'); }
                        return response.json();
                    })
                    .then(data => {
                        loader.style.display = 'none';

                        if (data.solicitud_pendiente) {
                            formSolicitud.style.display = 'none';
                            warningContainer.style.display = 'block';
                            warningContainer.innerHTML = `
                                <div class="info-block warning">
                                    <div class="info-block-icon">⚠️</div>
                                    <h4>Solicitud en Proceso</h4>
                                    <p>Esta ruta ya tiene una solicitud pendiente de atención desde el <strong>${data.fecha_solicitud_pendiente}</strong>.</p>
                                    <p>No se pueden crear nuevas solicitudes hasta que la actual sea resuelta.</p>
                                    <div class="form-actions" style="margin-top: 1.5rem;">
                                        <a href="dashboard_supervisor.php" class="btn btn-secondary">Volver al Panel</a>
                                    </div>
                                </div>
                            `;
                            return;
                        }
                        
                        equipoInfoContainer.style.display = 'block';
                        motivoSelect.disabled = false;

                        if (data.equipo_encontrado) {
                            equipoInfoInput.value = data.folio;
                            motivoSelect.innerHTML = `
                                <option value="" disabled selected>-- Selecciona un motivo --</option>
                                <option value="Falla de Equipo">Falla de Equipo</option>
                                <option value="Daño Físico">Daño Físico</option>
                                <option value="Extravío de Equipo">Extravío de Equipo</option>
                            `;
                        } else {
                            equipoInfoInput.value = '';
                            equipoInfoContainer.style.display = 'none';
                            motivoSelect.innerHTML = `
                                <option value="Asignación Inicial" selected>Asignación Inicial</option>
                            `;
                        }
                    })
                    .catch(error => {
                        loader.style.display = 'none';
                        warningContainer.style.display = 'block';
                        warningContainer.innerHTML = `<div class="alert alert-danger">Error al verificar el estado de la ruta. Inténtalo de nuevo.</div>`;
                        console.error('Error en fetch:', error);
                    });
            });
        });
    </script>
</body>
</html>