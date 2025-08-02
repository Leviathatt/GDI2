<?php
// gestion_impresoras/public/_sidebar_supervisor.php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$baseUrl = "/gestion_impresoras/public/";
?>

<!-- Menú para Escritorio -->
<aside class="sidebar desktop-sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?php echo $baseUrl; ?>dashboard_supervisor.php">
            <img src="<?php echo $baseUrl; ?>logo.png" alt="Logotipo" class="sidebar-logo">
        </a>
    </div>
    <nav class="sidebar-nav">
        <a href="<?php echo $baseUrl; ?>dashboard_supervisor.php" class="<?php echo ($currentPage == 'dashboard_supervisor.php' || $currentPage == 'equipo_asignar_ruta.php') ? 'active' : ''; ?>">
            <span>Mis Equipos</span>
        </a>
        <a href="<?php echo $baseUrl; ?>solicitud_crear.php" class="<?php echo ($currentPage == 'solicitud_crear.php') ? 'active' : ''; ?>">
            <span>Solicitar Equipo</span>
        </a>
        <a href="<?php echo $baseUrl; ?>logout.php" style="color: #ff8a8a;">
            <span>Cerrar Sesión</span>
        </a>
    </nav>
</aside>

<!-- Menú Inferior para Móvil -->
<nav class="mobile-bottom-nav">
    <a href="<?php echo $baseUrl; ?>dashboard_supervisor.php" class="<?php echo ($currentPage == 'dashboard_supervisor.php' || $currentPage == 'equipo_asignar_ruta.php') ? 'active' : ''; ?>">
        <span>Mis Equipos</span>
    </a>
    <a href="<?php echo $baseUrl; ?>solicitud_crear.php" class="<?php echo ($currentPage == 'solicitud_crear.php') ? 'active' : ''; ?>">
        <span>Solicitar</span>
    </a>
    <a href="<?php echo $baseUrl; ?>logout.php">
        <span>Salir</span>
    </a>
</nav>