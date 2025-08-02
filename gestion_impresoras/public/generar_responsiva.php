<?php
// gestion_impresoras/public/generar_responsiva.php
ob_start(); 
require_once __DIR__ . '/../app/auth_check.php';
require_once __DIR__ . '/../app/database.php';
require_once __DIR__ . '/../lib/fpdf.php';

// Función para reemplazar utf8_decode y manejar correctamente los caracteres especiales en el PDF
function to_iso($string) {
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $string ?? '');
}

$movimiento_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$movimiento_id) {
    die("ID de movimiento no válido.");
}

try {
    $db = getDB();
    // Consulta principal para obtener los datos del movimiento actual
    $sql = "
        SELECT 
            m.id, m.id_equipo, m.fecha_movimiento, m.tipo_movimiento, m.precio_en_responsiva,
            e.folio AS equipo_folio, e.origen AS equipo_origen,
            u_entrega.nombre AS nombre_entrega,
            COALESCE(u_recibe.nombre, CONCAT('Ruta ', cr.Ruta, ' - ', cr.NomVen)) AS nombre_recibe,
            m.firma_digital_url
        FROM movimientos m
        JOIN equipos e ON m.id_equipo = e.id
        LEFT JOIN usuarios u_entrega ON m.id_usuario_entrega = u_entrega.id
        LEFT JOIN usuarios u_recibe ON m.id_receptor = u_recibe.id
        LEFT JOIN catalogo_rutas cr ON m.id_receptor = cr.Ruta
        WHERE m.id = ?
    ";
    $stmt = $db->prepare($sql);
    $stmt->execute([$movimiento_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        die("No se encontraron datos para esta responsiva.");
    }

    // Lógica para buscar la firma anterior del supervisor si es una asignación a vendedor
    $firma_supervisor_url = null;
    if ($data['tipo_movimiento'] === 'Asignación a Vendedor') {
        $sql_firma_anterior = "SELECT firma_digital_url FROM movimientos WHERE id_equipo = ? AND tipo_movimiento = 'Asignación a Supervisor' ORDER BY fecha_movimiento DESC LIMIT 1";
        $stmt_firma = $db->prepare($sql_firma_anterior);
        $stmt_firma->execute([$data['id_equipo']]);
        $firma_supervisor_url = $stmt_firma->fetchColumn();
    }

    // --- INICIA LA CREACIÓN DEL PDF ---
    $pdf = new FPDF('P', 'mm', 'Letter');
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);

    // 1. Logo y Título
    if (file_exists('logo.png')) {
        $pdf->Image('logo.png', 10, 8, 33);
    }
    $pdf->Cell(0, 10, to_iso('RESPONSIVA DE ENTREGA DE EQUIPO'), 0, 1, 'C');
    $pdf->Ln(15);

    // 2. Datos del Movimiento
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(40, 7, to_iso('Folio Responsiva:'), 0, 0);
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 7, 'MOV-' . str_pad($movimiento_id, 5, '0', STR_PAD_LEFT), 0, 1);
    
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(40, 7, to_iso('Fecha y Hora:'), 0, 0);
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 7, date('d/m/Y H:i:s', strtotime($data['fecha_movimiento'])), 0, 1);
    $pdf->Ln(7);

    // 3. Detalles del Equipo
    $pdf->SetFillColor(230, 230, 230);
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, to_iso('Datos del Equipo'), 1, 1, 'C', true);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(60, 7, to_iso('Folio del Equipo:'), 1, 0);
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 7, to_iso($data['equipo_folio']), 1, 1);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(60, 7, to_iso('Origen:'), 1, 0);
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 7, to_iso($data['equipo_origen']), 1, 1);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(60, 7, to_iso('Valor de Reposición:'), 1, 0);
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 7, '$' . number_format($data['precio_en_responsiva'], 2), 1, 1);
    $pdf->Ln(7);

    // 4. Involucrados
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(95, 7, 'ENTREGA', 1, 0, 'C');
    $pdf->Cell(0, 7, 'RECIBE', 1, 1, 'C');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(95, 10, to_iso($data['nombre_entrega']), 1, 0, 'C');
    $pdf->Cell(0, 10, to_iso($data['nombre_recibe']), 1, 1, 'C');
    $pdf->Ln(7);

    // 5. Texto de Responsiva y Aceptación
    $pdf->SetFont('Arial', '', 10);
    $texto_recepcion = "Por medio de la presente, yo " . $data['nombre_recibe'] . ", manifiesto haber recibido a mi entera satisfaccion el siguiente equipo propiedad de la empresa:";
    $pdf->MultiCell(0, 5, to_iso($texto_recepcion));
    $pdf->Ln(2);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(0, 5, to_iso("Una (1) Impresora Térmica, Folio: " . $data['equipo_folio']), 0, 1, 'C');
    $pdf->Ln(5);
    $pdf->SetFont('Arial', '', 10);
    $texto_terminos = "Me comprometo a utilizar el equipo exclusivamente para los fines laborales estipulados, manteniéndolo en buen estado y reportando cualquier falla de manera inmediata. Entiendo y acepto que soy responsable del equipo. En caso de daño por negligencia evidente, extravío o robo, autorizo a la empresa a realizar el cobro correspondiente al valor de reposición de $" . number_format($data['precio_en_responsiva'], 2) . " MXN, estipulado en este documento.";
    $pdf->MultiCell(0, 5, to_iso($texto_terminos));
    
    $pdf->Ln(25); 

    // 6. SECCIÓN DE FIRMAS REDISEÑADA
    $y_pos_lineas = $pdf->GetY();
    $y_pos_imagenes = $y_pos_lineas - 25;
    $y_pos_texto = $y_pos_lineas + 2;

    // Columna Izquierda: Firma de Quien Recibe
    $pdf->Line(20, $y_pos_lineas, 105, $y_pos_lineas);
    $ruta_firma_principal = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $data['firma_digital_url']);
    if (file_exists($ruta_firma_principal)) {
        $pdf->Image($ruta_firma_principal, 37.5, $y_pos_imagenes, 50, 25);
    }
    $pdf->SetXY(20, $y_pos_texto);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(85, 5, to_iso($data['nombre_recibe']), 0, 0, 'C');
    $pdf->SetXY(20, $y_pos_texto + 5);
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->Cell(85, 5, to_iso('Firma de Aceptación'), 0, 0, 'C');

    // Columna Derecha: Firma del Supervisor (si aplica)
    if ($firma_supervisor_url) {
        $pdf->SetY($y_pos_inicial ?? $pdf->GetY()); // Usamos una Y inicial si existe, o la actual
        $pdf->Line(115, $y_pos_lineas, 200, $y_pos_lineas);
        $ruta_firma_supervisor = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $firma_supervisor_url);
        if (file_exists($ruta_firma_supervisor)) {
            $pdf->Image($ruta_firma_supervisor, 132.5, $y_pos_imagenes, 50, 25);
        }
        $pdf->SetXY(115, $y_pos_texto);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(85, 5, to_iso($data['nombre_entrega']), 0, 0, 'C'); // El que entrega es el supervisor en este caso
        $pdf->SetXY(115, $y_pos_texto + 5);
        $pdf->SetFont('Arial', 'I', 9);
        $pdf->Cell(85, 5, to_iso('Entrega y Vo.Bo. Supervisor'), 0, 0, 'C');
    }
    
    // 7. Salida del PDF
    $pdf->Output('I', 'Responsiva_MOV-' . $movimiento_id . '.pdf');
    ob_end_flush();

} catch (PDOException $e) {
    die("Error al generar la responsiva: " . $e->getMessage());
}
?>