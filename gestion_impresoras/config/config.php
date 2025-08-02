<?php
// gestion_impresoras/config/config.php

// -- Configuración de la Base de Datos --
// Reemplaza estos valores con los de tu base de datos de Hostinger
define('DB_HOST', 'srv1442.hstgr.io');
define('DB_NAME', 'u752784733_gdi'); // Ej: u123456789_impresoras
define('DB_USER', 'u752784733_gdi');  // Ej: u123456789_user
define('DB_PASS', 'Atomsk757!');
define('DB_CHAR', 'utf8mb4');

// -- Configuración de la Aplicación --
date_default_timezone_set('America/Mexico_City');
define('APP_NAME', 'Gestión de Impresoras');

// ... (configuración de la BD) ...

// ===== INICIO: Configuración de Correo (SMTP) =====
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_USER', 'info@websolutionsgarcia.com'); // TU CORREO
define('SMTP_PASS', 'Atomsk757!');             // TU CONTRASEÑA
define('SMTP_PORT', 465); // O 587 si usas TLS
define('SMTP_SECURE', 'ssl'); // 'ssl' o 'tls'

// Correo del destinatario de las notificaciones de nuevas solicitudes
define('ADMIN_EMAIL_NOTIFICATIONS', 'jgarcia@lecheyaqui.mx'); 
define('CC_NOTIFICATION_EMAILS', 'gerardo@lecheyaqui.mx, jrodrigo@lecheyaqui.mx');
// ===== FIN: Configuración de Correo =====

// Habilitar la visualización de errores durante el desarrollo
// ¡IMPORTANTE! Cambiar a 0 (cero) cuando la aplicación esté en producción.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL & ~E_DEPRECATED);

?>