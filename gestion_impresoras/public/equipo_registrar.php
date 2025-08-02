<?php
// gestion_impresoras/public/equipo_registrar.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

$nombreUsuario = $_SESSION['user_nombre'];
$rolUsuario = $_SESSION['user_rol'];
$error_message = '';
$success_message = '';
$tipos_equipo = [];

try {
    $db = getDB();
    // Cargar los tipos de equipo para el menú desplegable
    $tipos_equipo = $db->query("SELECT id, nombre_tipo FROM tipos_equipo ORDER BY nombre_tipo ASC")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_tipo = $_POST['id_tipo_equipo'] ?? null;
        $nombre_personalizado = trim($_POST['nombre_personalizado'] ?? '');
        $origen = $_POST['origen'] ?? '';
        $precio_compra = $_POST['precio_compra'] ?? '';
        $notas = trim($_POST['notas'] ?? '');

        if (empty($id_tipo) || empty($origen) || $precio_compra === '') {
            $error_message = 'Los campos "Tipo de Equipo", "Origen" y "Precio" son obligatorios.';
        } elseif ($id_tipo == 4 && empty($nombre_personalizado)) { // Asumimos que el ID de 'Otro' es 4
            $error_message = 'Si seleccionas "Otro", debes especificar un nombre para el equipo.';
        } else {
            $db->beginTransaction();

            // 1. Obtener el prefijo y el contador actual para el tipo seleccionado
            $stmt_tipo = $db->prepare("SELECT prefijo_folio, contador_folio FROM tipos_equipo WHERE id = ? FOR UPDATE");
            $stmt_tipo->execute([$id_tipo]);
            $tipo_data = $stmt_tipo->fetch();

            $prefijo = $tipo_data['prefijo_folio'];
            $ultimo_folio_num = (int)$tipo_data['contador_folio'];

            // 2. Calcular nuevo folio
            $nuevo_folio_num = $ultimo_folio_num + 1;
            $nuevo_folio = $prefijo . '-' . str_pad($nuevo_folio_num, 3, '0', STR_PAD_LEFT);

            // 3. Insertar el nuevo equipo
            $sql = "INSERT INTO equipos (folio, origen, id_tipo_equipo, nombre_personalizado, precio_compra, notas, estado, tipo_ubicacion) 
                    VALUES (?, ?, ?, ?, ?, ?, 'En Almacén', 'almacen')";
            $stmt_insert = $db->prepare($sql);
            $stmt_insert->execute([$nuevo_folio, $origen, $id_tipo, $nombre_personalizado, $precio_compra, $notas]);
            
            // 4. Actualizar el contador en la tabla de tipos
            $stmt_update = $db->prepare("UPDATE tipos_equipo SET contador_folio = ? WHERE id = ?");
            $stmt_update->execute([$nuevo_folio_num, $id_tipo]);
            
            $db->commit();
            $success_message = "¡Equipo registrado con el folio <strong>{$nuevo_folio}</strong>! <a href='equipos.php'>Volver al listado</a>.";
        }
    }
} catch (\Exception $e) {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    $error_message = 'Error al registrar el equipo: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Equipo</title>
    <?php include '_meta_pwa.php'; ?>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        <?php include '_sidebar.php'; ?>
        <main class="main-content">
            <header class="main-header">
                <h1>Registrar Nuevo Equipo</h1>
            </header>
            <div class="content-area">
                <div class="widget full-width">
                    <h3>Datos del Equipo</h3>
                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php else: ?>
                        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
                        <form id="form-registro" action="equipo_registrar.php" method="POST">
                            <div class="form-group">
                                <label for="id_tipo_equipo">Tipo de Equipo</label>
                                <select id="id_tipo_equipo" name="id_tipo_equipo" class="form-control" required>
                                    <option value="" disabled selected>-- Selecciona un tipo --</option>
                                    <?php foreach ($tipos_equipo as $tipo): ?>
                                        <option value="<?php echo $tipo['id']; ?>"><?php echo htmlspecialchars($tipo['nombre_tipo']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group" id="campo-nombre-personalizado" style="display:none;">
                                <label for="nombre_personalizado">Nombre del Equipo (si es "Otro")</label>
                                <input type="text" id="nombre_personalizado" name="nombre_personalizado" class="form-control" placeholder="Ej: Cámara de Seguridad, Router WiFi">
                            </div>

                            <div class="form-group">
                                <label for="origen">Origen del Equipo</label>
                                <select id="origen" name="origen" class="form-control" required>
                                    <option value="" disabled selected>-- Selecciona un origen --</option>
                                    <option value="Nuevo de Fábrica">Nuevo de Fábrica</option>
                                    <option value="Rehabilitado en Taller">Rehabilitado en Taller</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="precio_compra">Precio de Compra/Adquisición ($)</label>
                                <input type="number" id="precio_compra" name="precio_compra" class="form-control" step="0.01" required placeholder="Ej: 1250.50">
                            </div>
                            <div class="form-group">
                                <label for="notas">Notas Adicionales</label>
                                <textarea id="notas" name="notas" class="form-control" rows="3" placeholder="Ej: Componentes específicos, fecha de compra, etc."></textarea>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Registrar Equipo</button>
                                <a href="equipos.php" class="btn btn-secondary">Cancelar</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <?php include '_scripts.php'; ?>
    <script>
        // Script para mostrar/ocultar el campo de nombre personalizado
        document.getElementById('id_tipo_equipo').addEventListener('change', function() {
            // Asumimos que el ID de 'Otro' es 4. Si cambia, hay que ajustar esto.
            const campoPersonalizado = document.getElementById('campo-nombre-personalizado');
            if (this.value == '4') {
                campoPersonalizado.style.display = 'block';
            } else {
                campoPersonalizado.style.display = 'none';
            }
        });
    </script>
    <?php include '_scripts.php'; // Incluiremos los scripts en un archivo separado ?>
</body>
</html>