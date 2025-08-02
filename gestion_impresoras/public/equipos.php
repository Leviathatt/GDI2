<?php
// gestion_impresoras/public/equipos.php
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';

$nombreUsuario = $_SESSION['user_nombre'];
$rolUsuario = $_SESSION['user_rol'];
$equipos = [];
$supervisores_filtro = [];
$filtro_supervisor_id = filter_input(INPUT_GET, 'supervisor_id', FILTER_VALIDATE_INT);

try {
    $db = getDB();
    $supervisores_filtro = $db->query("SELECT id, nombre FROM usuarios WHERE rol IN ('supervisor', 'jefe_ventas') ORDER BY nombre ASC")->fetchAll();
    
    // CONSULTA FINAL Y CORRECTA que une todas las tablas
    $sql = "
        SELECT 
            e.id, e.folio, e.origen, e.estado, e.notas,
            -- Si el tipo es 'Otro', muestra el nombre personalizado. Si no, el nombre del tipo.
            IF(t.nombre_tipo = 'Otro', e.nombre_personalizado, t.nombre_tipo) AS tipo_display,
            CASE
                WHEN e.tipo_ubicacion = 'usuario' THEN u.nombre
                WHEN e.tipo_ubicacion = 'ruta' THEN CONCAT('Ruta ', cr.Ruta, ' - ', cr.NomVen)
                WHEN e.estado = 'En Almacén' THEN 'Almacén Principal'
                WHEN e.estado = 'En Taller' THEN 'Taller'
                ELSE 'Ubicación Desconocida'
            END AS ubicacion_actual
        FROM equipos e
        JOIN tipos_equipo t ON e.id_tipo_equipo = t.id
        LEFT JOIN usuarios u ON e.id_ubicacion_actual = u.id AND e.tipo_ubicacion = 'usuario'
        LEFT JOIN catalogo_rutas cr ON e.id_ubicacion_actual = cr.Ruta AND e.tipo_ubicacion = 'ruta'
    ";
    
    $params = [];
    if ($filtro_supervisor_id) {
        $sql .= " WHERE (e.id_ubicacion_actual = ? AND e.tipo_ubicacion = 'usuario') OR (e.tipo_ubicacion = 'ruta' AND e.id_ubicacion_actual IN (SELECT Ruta FROM catalogo_rutas WHERE Supervisor = (SELECT id_externo_supervisor FROM usuarios WHERE id = ?)))";
        $params[] = $filtro_supervisor_id;
        $params[] = $filtro_supervisor_id;
    }
    $sql .= " ORDER BY e.id DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $equipos = $stmt->fetchAll();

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
    <title>Equipos - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="dashboard-body">
    <div class="dashboard-container">
        <?php include '_sidebar.php'; ?>
        <main class="main-content">
            <header class="main-header">
                <div class="header-content">
                    <h1>Inventario de Equipos</h1>
                    <p>Visualiza y gestiona todos los activos de la empresa.</p>
                </div>
                <a href="/gestion_impresoras/public/equipo_registrar.php" class="btn btn-primary" style="width: auto;">+ Registrar Nuevo Equipo</a>
            </header>

            <div class="content-area">
                <div class="widget full-width">
                    <div class="filter-bar">
                        <form action="equipos.php" method="GET" class="filter-form">
                            <div class="form-group">
                                <label for="supervisor_id">Filtrar por Supervisor:</label>
                                <select name="supervisor_id" id="supervisor_id" class="form-control">
                                    <option value="">-- Todos los Supervisores --</option>
                                    <?php foreach ($supervisores_filtro as $supervisor): ?>
                                        <option value="<?php echo $supervisor['id']; ?>" <?php echo ($filtro_supervisor_id == $supervisor['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($supervisor['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="equipos.php" class="btn btn-secondary">Limpiar Filtro</a>
                        </form>
                    </div>
                    
                    <h3>Listado de Equipos <?php if($filtro_supervisor_id) echo "(Filtrado)"; ?></h3>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Tipo</th> <!-- COLUMNA AÑADIDA -->
                                    <th>Origen</th>
                                    <th>Estado Actual</th>
                                    <th>Ubicación Actual</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($equipos)): ?>
                                    <tr><td colspan="6" style="text-align: center;">No se encontraron equipos con los filtros seleccionados.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($equipos as $equipo): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($equipo['folio']); ?></td>
                                            <td><?php echo htmlspecialchars($equipo['tipo_display']); ?></td> <!-- DATO AÑADIDO -->
                                            <td><?php echo htmlspecialchars($equipo['origen']); ?></td>
                                            <td><span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $equipo['estado'])); ?>"><?php echo htmlspecialchars($equipo['estado']); ?></span></td>
                                            <td><?php echo htmlspecialchars($equipo['ubicacion_actual']); ?></td>
                                            <td>
                                                <?php if ($equipo['estado'] === 'En Almacén'): ?>
                                                    <a href="/gestion_impresoras/public/equipo_asignar.php?id=<?php echo $equipo['id']; ?>" class="action-btn assign">Asignar</a>
                                                <?php endif; ?>
                                                <a href="/gestion_impresoras/public/equipo_ver.php?id=<?php echo $equipo['id']; ?>" class="action-btn view">Ver</a>
                                                <a href="/gestion_impresoras/public/equipo_editar.php?id=<?php echo $equipo['id']; ?>" class="action-btn edit">Editar</a>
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