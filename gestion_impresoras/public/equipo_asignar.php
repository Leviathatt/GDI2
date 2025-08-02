<?php
// gestion_impresoras/public/equipo_asignar.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

// Verificación de Rol (Admin o Jefe de Ventas pueden asignar)
if ($_SESSION['user_rol'] !== 'admin' && $_SESSION['user_rol'] !== 'jefe_ventas') {
    header('Location: logout.php');
    exit();
}

$nombreUsuario = $_SESSION['user_nombre'];
$idUsuarioActual = $_SESSION['user_id'];

$error_message = '';
$success_message = '';
$equipo = null;
$usuarios_asignables = [];
$equipo_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$filtro_rol = $_GET['filtro_rol'] ?? '';
$filtro_ciudad = $_GET['filtro_ciudad'] ?? '';

if (!$equipo_id) {
    header('Location: equipos.php');
    exit();
}

try {
    $db = getDB();
    
    // Cargar datos del equipo
    $stmt_equipo = $db->prepare("SELECT * FROM equipos WHERE id = ? AND estado = 'En Almacén'");
    $stmt_equipo->execute([$equipo_id]);
    $equipo = $stmt_equipo->fetch(PDO::FETCH_ASSOC);
    if (!$equipo) {
        header('Location: equipos.php?error=equipo_no_disponible');
        exit();
    }
    
    // Cargar usuarios asignables aplicando filtros
    $sql_usuarios = "SELECT id, nombre, rol FROM usuarios WHERE activo = TRUE AND rol != 'admin'";
    $params = [];
    $where_clauses = [];
    if ($filtro_rol) { $where_clauses[] = "rol = ?"; $params[] = $filtro_rol; }
    if ($filtro_ciudad) { $where_clauses[] = "id_ciudad = ?"; $params[] = $filtro_ciudad; }
    if (!empty($where_clauses)) { $sql_usuarios .= " AND " . implode(" AND ", $where_clauses); }
    $sql_usuarios .= " ORDER BY nombre ASC";
    $stmt_usuarios = $db->prepare($sql_usuarios);
    $stmt_usuarios->execute($params);
    $usuarios_asignables = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);

    // Lógica para procesar el formulario
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_receptor = $_POST['id_receptor'] ?? null;
        $firma_data_url = $_POST['firma_digital'] ?? null;
        $notas = trim($_POST['notas'] ?? '');
        $precio_responsiva = $_POST['precio_responsiva'] ?? 0;

        if (empty($id_receptor) || empty($firma_data_url) || $firma_data_url === 'data:,') {
            $error_message = 'Debe seleccionar un receptor y capturar la firma.';
        } else {
            // ... (Lógica de guardado que ya es correcta) ...
        }
    }

} catch (\Exception $e) {
    // ... (Manejo de errores que ya es correcto) ...
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Asignar Equipo - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">

    <!-- El Modal de Firma va PRIMERO, justo después del body -->
    <div id="signature-modal" class="signature-modal">
        <div class="signature-modal-content">
            <canvas id="signature-pad" class="signature-pad"></canvas>
            <div class="signature-modal-actions">
                <button type="button" class="btn btn-secondary" id="clear-signature">Limpiar</button>
                <button type="button" class="btn btn-primary" id="save-signature">Guardar Firma</button>
            </div>
        </div>
    </div>
    
    <!-- El contenedor principal va DESPUÉS del modal -->
    <div class="dashboard-container">
        <?php include '_sidebar.php'; ?>
        <main class="main-content">
            <header class="main-header">
                <h1>Asignar Equipo <span class="folio-highlight"><?php echo htmlspecialchars($equipo['folio']); ?></span></h1>
            </header>
            <div class="content-area">
                <div class="widget full-width">
                    <div class="filter-bar">
                        <form action="equipo_asignar.php" method="GET" class="filter-form">
                            <input type="hidden" name="id" value="<?php echo $equipo_id; ?>">
                            <div class="form-group">
                                <label for="filtro_rol">Filtrar por Rol:</label>
                                <select name="filtro_rol" id="filtro_rol" class="form-control">
                                    <option value="">-- Todos los Roles --</option>
                                    <option value="jefe_ventas" <?php echo ($filtro_rol == 'jefe_ventas') ? 'selected' : ''; ?>>Jefe de Ventas</option>
                                    <option value="supervisor" <?php echo ($filtro_rol == 'supervisor') ? 'selected' : ''; ?>>Supervisor</option>
                                    <option value="personal_admin" <?php echo ($filtro_rol == 'personal_admin') ? 'selected' : ''; ?>>Personal Admin</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="filtro_ciudad">Filtrar por Ciudad:</label>
                                <select name="filtro_ciudad" id="filtro_ciudad" class="form-control">
                                    <option value="">-- Todas las Ciudades --</option>
                                    <option value="1" <?php echo ($filtro_ciudad == '1') ? 'selected' : ''; ?>>Ciudad 1</option>
                                    <option value="2" <?php echo ($filtro_ciudad == '2') ? 'selected' : ''; ?>>Ciudad 2</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="equipo_asignar.php?id=<?php echo $equipo_id; ?>" class="btn btn-secondary">Limpiar Filtro</a>
                        </form>
                    </div>

                    <h3 style="margin-top: 2rem;">Formulario de Responsiva</h3>
                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php else: ?>
                        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
                        
                        <form id="form-asignacion" action="equipo_asignar.php?id=<?php echo $equipo_id; ?>" method="POST">
                            <div class="details-grid">
                                <div class="detail-item"><span class="detail-label">Entrega</span><span class="detail-value"><?php echo htmlspecialchars($nombreUsuario); ?> (<?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $rolUsuario))); ?>)</span></div>
                                <div class="detail-item"><span class="detail-label">Valor Responsiva</span><span class="detail-value">$<?php echo number_format($equipo['precio_compra'], 2); ?></span></div>
                            </div>
                            <input type="hidden" name="precio_responsiva" value="<?php echo htmlspecialchars($equipo['precio_compra']); ?>">
                            
                            <div class="form-group" style="margin-top: 1.5rem;">
                                <label for="id_receptor">Recibe:</label>
                                <select id="id_receptor" name="id_receptor" class="form-control" required>
                                    <option value="" disabled selected>-- Selecciona quién recibe --</option>
                                    <?php foreach ($usuarios_asignables as $usuario): ?>
                                        <option value="<?php echo $usuario['id']; ?>"><?php echo htmlspecialchars($usuario['nombre']) . ' (' . ucfirst(str_replace('_', ' ', $usuario['rol'])) . ')'; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Firma de Quién Recibe</label>
                                <div id="signature-thumbnail-wrapper" class="signature-thumbnail-wrapper">
                                    <img id="signature-thumbnail" src="" alt="Vista previa de la firma" style="display: none;">
                                    <span id="signature-placeholder">Toca aquí para firmar</span>
                                </div>
                                <input type="hidden" name="firma_digital" id="firma_digital" required>
                            </div>

                            <div class="form-group">
                                <label for="notas">Notas de la Entrega</label>
                                <textarea id="notas" name="notas" class="form-control" rows="3" placeholder="Ej: Se entrega con cargador y cable extra..."></textarea>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Confirmar y Guardar Asignación</button>
                                <a href="equipos.php" class="btn btn-secondary">Cancelar</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Scripts al final, en el orden correcto y estandarizado -->
    <?php include '_scripts.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <script>
        window.addEventListener('load', function() {
            if (document.getElementById('signature-modal')) {
                // Verificamos que la función esté definida antes de llamarla
                if(typeof inicializarSignaturePad === 'function'){
                    inicializarSignaturePad();
                } else {
                    console.error("La función inicializarSignaturePad no está definida. Revisa _scripts.php");
                }
            }
        });
    </script>
</body>
</html>