<?php
// gestion_impresoras/public/_sidebar_jefeventas.php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$baseUrl = "/gestion_impresoras/public/";
?>

<!-- Menú para Escritorio -->
<aside class="sidebar desktop-sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?php echo $baseUrl; ?>dashboard_jefeventas.php">
            <img src="<?php echo $baseUrl; ?>logo.png" alt="Logotipo" class="sidebar-logo">
        </a>
    </div>
    <nav class="sidebar-nav">
        <a href="<?php echo $baseUrl; ?>dashboard_jefeventas.php" class="<?php echo ($currentPage == 'dashboard_jefeventas.php' || $currentPage == 'solicitud_atender.php') ? 'active' : ''; ?>">
            <span>Panel Principal</span>
        </a>
        <a href="<?php echo $baseUrl; ?>jefe_stock.php" class="<?php echo ($currentPage == 'jefe_stock.php' || $currentPage == 'jefe_asignar_supervisor.php') ? 'active' : ''; ?>">
            <span>Mi Stock</span>
        </a>
        <a href="<?php echo $baseUrl; ?>logout.php" style="color: #ff8a8a;">
            <span>Cerrar Sesión</span>
        </a>
    </nav>
</aside>

<!-- Menú Inferior para Móvil -->
<nav class="mobile-bottom-nav">
    <a href="<?php echo $baseUrl; ?>dashboard_jefeventas.php" class="<?php echo ($currentPage == 'dashboard_jefeventas.php' || $currentPage == 'solicitud_atender.php') ? 'active' : ''; ?>">
        <span>Panel</span>
    </a>
    <a href="<?php echo $baseUrl; ?>jefe_stock.php" class="<?php echo ($currentPage == 'jefe_stock.php' || $currentPage == 'jefe_asignar_supervisor.php') ? 'active' : ''; ?>">
        <span>Mi Stock</span>
    </a>
    <a href="<?php echo $baseUrl; ?>logout.php">
        <span>Salir</span>
    </a>
</nav>