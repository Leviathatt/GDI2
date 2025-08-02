<?php
// gestion_impresoras/app/mailer.php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Envía un correo electrónico.
 *
 * @param string $destinatario_email El correo del destinatario principal.
 * @param string $destinatario_nombre El nombre del destinatario principal.
 * @param string $asunto El asunto del correo.
 * @param string $cuerpo_html El contenido HTML del correo.
 * @param string|null $correos_cc Una cadena de correos separados por comas para enviar en copia (CC).
 * @return bool True si el correo se envió, false si hubo un error.
 */
function enviar_correo($destinatario_email, $destinatario_nombre, $asunto, $cuerpo_html, $correos_cc = null) {
    $mail = new PHPMailer(true);

    try {
        // Configuración del servidor
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        // Remitente y Destinatario Principal
        $mail->setFrom(SMTP_USER, 'Sistema de Gestión de Impresoras');
        $mail->addAddress($destinatario_email, $destinatario_nombre);

        // ===== INICIO: LÓGICA PARA AÑADIR DESTINATARIOS EN COPIA (CC) =====
        if (!empty($correos_cc)) {
            // Convertimos la cadena de correos en un array
            $emails_en_copia = explode(',', $correos_cc);
            foreach ($emails_en_copia as $email) {
                // Limpiamos espacios en blanco y añadimos cada correo como CC
                $email_limpio = trim($email);
                if (filter_var($email_limpio, FILTER_VALIDATE_EMAIL)) {
                    $mail->addCC($email_limpio);
                }
            }
        }
        // ===== FIN DE LA LÓGICA PARA CC =====

        // Contenido
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $cuerpo_html;
        $mail->AltBody = strip_tags($cuerpo_html);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("El mensaje no pudo ser enviado. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>