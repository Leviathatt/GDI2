<?php
// gestion_impresoras/public/login.php
session_start();

// --- Bloque de redirección para usuarios ya logueados (CORREGIDO) ---
if (isset($_SESSION['user_id'])) {
    $rol = $_SESSION['user_rol'] ?? 'invitado';

    if ($rol === 'admin' || $rol === 'personal_admin') {
        header('Location: dashboard.php');
    } elseif ($rol === 'jefe_ventas') {
        header('Location: dashboard_jefeventas.php');
    } elseif ($rol === 'supervisor') {
        header('Location: dashboard_supervisor.php');
    } else {
        // Si hay una sesión pero con un rol desconocido, lo mejor es cerrar sesión.
        header('Location: logout.php');
    }
    exit();
}

require_once __DIR__ . '/../app/database.php';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error_message = 'Por favor, introduce tu email y contraseña.';
    } else {
        try {
            $db = getDB();
            $sql = "SELECT id, nombre, email, password_hash, rol, id_externo_supervisor, id_ciudad FROM usuarios WHERE email = ? AND activo = TRUE";
            $stmt = $db->prepare($sql);
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_nombre'] = $user['nombre'];
                $_SESSION['user_rol'] = $user['rol'];
                $_SESSION['user_id_externo'] = $user['id_externo_supervisor'];
                $_SESSION['user_id_ciudad'] = $user['id_ciudad'];

                if (isset($_POST['remember_me']) && $_POST['remember_me'] == '1') {
                    $selector = bin2hex(random_bytes(16));
                    $token = bin2hex(random_bytes(32));
                    $token_hash = hash('sha256', $token);
                    $expiracion = date('Y-m-d H:i:s', time() + (86400 * 30));
                    $stmt_token = $db->prepare("INSERT INTO auth_tokens (selector, token_hash, id_usuario, fecha_expiracion) VALUES (?, ?, ?, ?)");
                    $stmt_token->execute([$selector, $token_hash, $user['id'], $expiracion]);
                    setcookie('remember_me', $selector . ':' . $token, time() + (86400 * 30), "/gestion_impresoras/public/", "", false, true);
                }

                // --- Lógica de redirección por rol (CORREGIDA Y SIMPLIFICADA) ---
                if ($user['rol'] === 'admin') {
                    header('Location: dashboard.php');
                } elseif ($user['rol'] === 'jefe_ventas') {
                    header('Location: dashboard_jefeventas.php');
                } elseif ($user['rol'] === 'supervisor') {
                    header('Location: dashboard_supervisor.php');
                } elseif ($user['rol'] === 'personal_admin') {
                    // Ahora esta es la redirección correcta para el personal admin
                    header('Location: dashboard_personal.php');
                } else {
                    header('Location: login.php?error=rol_invalido');
                }
                exit();
                // --- FIN DE LA LÓGICA CORREGIDA ---

            } else {
                $error_message = 'Credenciales incorrectas. Inténtalo de nuevo.';
            }
        } catch (\PDOException $e) {
            $error_message = 'Error del sistema. Por favor, contacta al administrador.';
            error_log($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include '_meta_pwa.php'; ?>
    <title>Iniciar Sesión - Gestión de Impresoras</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="login-page"> 
    <div class="login-container">
          <div class="login-logo-container">
            <img src="logo.png" alt="Logotipo de la Empresa" class="login-logo">
        </div>
        <h2>Gestión de Impresoras</h2>
        <p>Bienvenido. Inicia sesión para continuar.</p>
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="email">Correo Electrónico</label>
                <input type="email" id="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <div class="form-group-remember">
                <input type="checkbox" id="remember_me" name="remember_me" value="1">
                <label for="remember_me">Mantener sesión iniciada</label>
            </div>
            <button type="submit" class="btn btn-primary">Iniciar Sesión</button>
        </form>
    </div>
</body>
</html>