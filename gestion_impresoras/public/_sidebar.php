<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$baseUrl = "/gestion_impresoras/public/";
?>
<!-- ===== VERSIÓN DE ESCRITORIO (SIN CAMBIOS) ===== -->
<aside class="sidebar desktop-sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?php echo $baseUrl; ?>dashboard.php"><img src="<?php echo $baseUrl; ?>logo.png" alt="Logotipo" class="sidebar-logo"></a>
    </div>
    <nav class="sidebar-nav">
        <a href="<?php echo $baseUrl; ?>dashboard.php" class="<?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>"><span>Dashboard</span></a>
        <a href="<?php echo $baseUrl; ?>equipos.php" class="<?php echo in_array($currentPage, ['equipos.php', 'equipo_registrar.php', 'equipo_editar.php', 'equipo_ver.php', 'equipo_asignar.php']) ? 'active' : ''; ?>"><span>Inventario</span></a>
        <a href="<?php echo $baseUrl; ?>taller.php" class="<?php echo ($currentPage == 'taller.php') ? 'active' : ''; ?>"><span>Taller</span></a>
        <a href="#" class="disabled-link"><span>Usuarios</span></a>
        <a href="#" class="disabled-link"><span>Configuración</span></a>
        <a href="<?php echo $baseUrl; ?>logout.php" style="color: #ff8a8a;"><span>Cerrar Sesión</span></a>
    </nav>
</aside>

<!-- ===== NUEVO MENÚ INFERIOR PARA MÓVIL ===== -->
<nav class="mobile-bottom-nav">
    <a href="<?php echo $baseUrl; ?>dashboard.php" class="<?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>">
        <span>Dashboard</span>
    </a>
    <a href="<?php echo $baseUrl; ?>equipos.php" class="<?php echo in_array($currentPage, ['equipos.php', 'equipo_registrar.php', 'equipo_editar.php', 'equipo_ver.php', 'equipo_asignar.php']) ? 'active' : ''; ?>">
        <span>Inventario</span>
    </a>
    <a href="<?php echo $baseUrl; ?>taller.php" class="<?php echo ($currentPage == 'taller.php') ? 'active' : ''; ?>">
        <span>Taller</span>
    </a>
    <a href="<?php echo $baseUrl; ?>logout.php">
        <span>Salir</span>
    </a>
</nav>