<?php
// gestion_impresoras/public/logout.php

// Incluimos la configuración para tener la ruta base si la necesitáramos
require_once __DIR__ . '/../config/config.php';

session_start();

// Desarma todas las variables de sesión.
$_SESSION = array();

// Borramos la cookie de "remember_me" si existe
if (isset($_COOKIE['remember_me'])) {
    unset($_COOKIE['remember_me']);
    // Le decimos al navegador que la borre poniéndole una fecha de expiración en el pasado
    setcookie('remember_me', '', time() - 3600, '/'); 
}

// Finalmente, se destruye la sesión.
session_destroy();

// Redirige a la página de inicio de sesión usando una ruta ABSOLUTA
header('Location: /gestion_impresoras/public/login.php');
exit();
?>