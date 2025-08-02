<?php
// gestion_impresoras/api/get_equipo_por_ruta.php
header('Content-Type: application/json');
require_once __DIR__ . '/../app/database.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Acceso no autorizado']);
    http_response_code(401);
    exit();
}

$ruta_id = filter_input(INPUT_GET, 'ruta_id', FILTER_VALIDATE_INT);
if (!$ruta_id) {
    echo json_encode(['error' => 'ID de ruta no válido']);
    http_response_code(400);
    exit();
}

$response = [ 'success' => false, 'equipo_encontrado' => false, 'folio' => null, 'solicitud_pendiente' => false, 'fecha_solicitud_pendiente' => null, 'mensaje' => '' ];

try {
    $db = getDB();
    
    // Verificamos si hay una solicitud PENDIENTE para esta ruta
    $stmt_sol = $db->prepare("SELECT fecha_solicitud FROM solicitudes WHERE id_ruta_afectada = ? AND estado_solicitud = 'Pendiente' LIMIT 1");
    $stmt_sol->execute([$ruta_id]);
    $solicitud = $stmt_sol->fetch();

    if ($solicitud) {
        $response['solicitud_pendiente'] = true;
        $response['fecha_solicitud_pendiente'] = date('d/m/Y', strtotime($solicitud['fecha_solicitud']));
    }

    // ===== CONSULTA CORREGIDA =====
    // Buscamos cualquier equipo cuya ubicación sea esta ruta, sin importar su estado.
    $stmt_eq = $db->prepare("SELECT folio FROM equipos WHERE id_ubicacion_actual = ? AND tipo_ubicacion = 'ruta'");
    $stmt_eq->execute([$ruta_id]);
    $folio = $stmt_eq->fetchColumn();

    if ($folio) {
        $response['equipo_encontrado'] = true;
        $response['folio'] = $folio;
    }
    
    $response['success'] = true;

} catch (PDOException $e) {
    $response['mensaje'] = 'Error en la base de datos.';
    http_response_code(500);
}

echo json_encode($response);