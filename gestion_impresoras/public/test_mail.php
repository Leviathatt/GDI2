<?php
// test_mail.php

// Incluimos la configuración y la función de envío
require_once __DIR__ . '/../app/mailer.php';

echo "<h1>Prueba de Envío de Correo</h1>";

// ===== CONFIGURA ESTOS DATOS =====
$email_destinatario = 'jgarcia@lecheyaqui.mx'; // <-- TU CORREO PERSONAL PARA RECIBIR LA PRUEBA
$nombre_destinatario = 'Jesus';
// ===================================

$asunto_prueba = "Prueba de Correo desde Gestión de Impresoras - " . date('H:i:s');
$cuerpo_prueba = "
    <h2>¡Hola!</h2>
    <p>Si recibes este correo, significa que la configuración SMTP en Hostinger y la librería PHPMailer están funcionando correctamente.</p>
    <p>Fecha y Hora del envío: " . date('d/m/Y H:i:s') . "</p>
";

echo "<p>Intentando enviar un correo a: <strong>{$email_destinatario}</strong>...</p>";

// Llamamos a nuestra función para enviar el correo
$enviado = enviar_correo($email_destinatario, $nombre_destinatario, $asunto_prueba, $cuerpo_prueba);

if ($enviado) {
    echo "<h2 style='color: green;'>¡ÉXITO!</h2>";
    echo "<p>La función enviar_correo() devolvió 'true'. Revisa tu bandeja de entrada (y la carpeta de spam).</p>";
} else {
    echo "<h2 style='color: red;'>FALLO.</h2>";
    echo "<p>La función enviar_correo() devolvió 'false'. Esto significa que ocurrió un error durante el envío.</p>";
    echo "<p>Revisa el log de errores de tu servidor para ver el mensaje detallado de PHPMailer (la línea 'error_log' en mailer.php lo guarda ahí).</p>";
}
?>