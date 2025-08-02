<?php
// gestion_impresoras/app/auth_check.php

// Primero, nos aseguramos de que la sesión esté iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== INICIO DE LA CORRECCIÓN CLAVE =====
// Obtenemos el nombre del script actual que se está ejecutando
$current_page = basename($_SERVER['PHP_SELF']);

// Si la página actual NO es login.php, entonces procedemos con las verificaciones.
// Si ES login.php, simplemente no hacemos nada y dejamos que la página cargue.
if ($current_page !== 'login.php') {

    // --- Lógica de Auto-Login por Cookie (sin cambios) ---
    if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
        list($selector, $token) = explode(':', $_COOKIE['remember_me']);
        if ($selector && $token) {
            require_once __DIR__ . '/database.php';
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM auth_tokens WHERE selector = ? AND fecha_expiracion >= NOW()");
            $stmt->execute([$selector]);
            $auth_token = $stmt->fetch();
            if ($auth_token) {
                $token_hash_from_cookie = hash('sha256', $token);
                if (hash_equals($auth_token['token_hash'], $token_hash_from_cookie)) {
                    $stmt_user = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
                    $stmt_user->execute([$auth_token['id_usuario']]);
                    $user = $stmt_user->fetch();
                    if ($user) {
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_nombre'] = $user['nombre'];
                        $_SESSION['user_rol'] = $user['rol'];
                        $_SESSION['user_id_externo'] = $user['id_externo_supervisor'];
                        $_SESSION['user_id_ciudad'] = $user['id_ciudad'];
                    }
                }
            }
        }
    }

    // --- Verificación de Sesión Activa (sin cambios) ---
    // Esta verificación ahora solo se ejecuta si la página no es login.php
    if (!isset($_SESSION['user_id'])) {
        // No es necesario destruir la sesión aquí, logout.php ya lo hace.
        header('Location: /gestion_impresoras/public/login.php');
        exit();
    }
}
// ===== FIN DE LA CORRECCIÓN CLAVE =====
?>