<?php
// gestion_impresoras/public/equipo_editar.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

$nombreUsuario = $_SESSION['user_nombre'];
$rolUsuario = $_SESSION['user_rol'];

$error_message = '';
$success_message = '';
$equipo = null;
$equipo_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Si no hay un ID válido en la URL, redirigir
if (!$equipo_id) {
    header('Location: equipos.php');
    exit();
}

try {
    $db = getDB();
    
    // --- LÓGICA PARA PROCESAR EL FORMULARIO (CUANDO SE ENVÍA) ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Recoger datos del formulario
        $origen = $_POST['origen'];
        $estado = $_POST['estado'];
        $precio_compra = $_POST['precio_compra'];
        $notas = trim($_POST['notas']);

        // Preparar y ejecutar la actualización
        $sql = "UPDATE equipos SET origen = ?, estado = ?, precio_compra = ?, notas = ? WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$origen, $estado, $precio_compra, $notas, $equipo_id]);

        $success_message = "¡Equipo actualizado exitosamente! <a href='equipos.php'>Volver al listado</a>.";
    }

    // --- LÓGICA PARA CARGAR LOS DATOS DEL EQUIPO (SIEMPRE) ---
    $stmt = $db->prepare("SELECT id, folio, origen, estado, precio_compra, notas FROM equipos WHERE id = ?");
    $stmt->execute([$equipo_id]);
    $equipo = $stmt->fetch();

    // Si no se encuentra un equipo con ese ID, redirigir
    if (!$equipo) {
        header('Location: equipos.php');
        exit();
    }

} catch (\PDOException $e) {
    $error_message = "Error de base de datos. Por favor, intente de nuevo.";
    error_log($e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Editar Equipo - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="dashboard-body">

    <div class="dashboard-container">
        <?php include '_sidebar.php'; ?>

        <main class="main-content">
            <header class="main-header">
                <h1>Editar Equipo <span class="folio-highlight"><?php echo htmlspecialchars($equipo['folio']); ?></span></h1>
                <p>Modifica los detalles del equipo seleccionado.</p>
            </header>
            
            <div class="content-area">
                <div class="widget full-width">
                    <h3>Datos del Equipo</h3>
                    
                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php endif; ?>
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <?php endif; ?>

                    <?php if ($equipo && !$success_message): // Mostrar el formulario si hay datos del equipo y no hay mensaje de éxito ?>
                        <form action="equipo_editar.php?id=<?php echo $equipo_id; ?>" method="POST">
                            <div class="form-group">
                                <label>Folio</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($equipo['folio']); ?>" disabled>
                                <small>El folio no se puede modificar.</small>
                            </div>
                            <div class="form-group">
                                <label for="origen">Origen del Equipo</label>
                                <select id="origen" name="origen" class="form-control" required>
                                    <option value="Nuevo de Fábrica" <?php echo ($equipo['origen'] == 'Nuevo de Fábrica') ? 'selected' : ''; ?>>Nuevo de Fábrica</option>
                                    <option value="Rehabilitado en Taller" <?php echo ($equipo['origen'] == 'Rehabilitado en Taller') ? 'selected' : ''; ?>>Rehabilitado en Taller</option>
                                    <option value="Sin Registrar" <?php echo ($equipo['origen'] == 'Sin Registrar') ? 'selected' : ''; ?>>Sin Registrar (Antiguo)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="estado">Estado Actual</label>
                                <select id="estado" name="estado" class="form-control" required>
                                    <option value="En Almacén" <?php echo ($equipo['estado'] == 'En Almacén') ? 'selected' : ''; ?>>En Almacén</option>
                                    <option value="Asignado" <?php echo ($equipo['estado'] == 'Asignado') ? 'selected' : ''; ?>>Asignado</option>
                                    <option value="En Taller" <?php echo ($equipo['estado'] == 'En Taller') ? 'selected' : ''; ?>>En Taller</option>
                                    <option value="En Stock Jefe Ventas" <?php echo ($equipo['estado'] == 'En Stock Jefe Ventas') ? 'selected' : ''; ?>>En Stock Jefe Ventas</option>
                                    <option value="Desincorporado" <?php echo ($equipo['estado'] == 'Desincorporado') ? 'selected' : ''; ?>>Desincorporado</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="precio_compra">Precio de Compra/Adquisición ($)</label>
                                <input type="number" id="precio_compra" name="precio_compra" class="form-control" step="0.01" required value="<?php echo htmlspecialchars($equipo['precio_compra']); ?>">
                            </div>
                            <div class="form-group">
                                <label for="notas">Notas Adicionales</label>
                                <textarea id="notas" name="notas" class="form-control" rows="3"><?php echo htmlspecialchars($equipo['notas']); ?></textarea>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Actualizar Equipo</button>
                                <a href="equipos.php" class="btn btn-secondary">Volver al listado</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <?php include '_scripts.php'; ?>
</body>
</html>