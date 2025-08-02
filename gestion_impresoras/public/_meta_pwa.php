<?php
// gestion_impresoras/public/_meta_pwa.php

// La ruta base de la aplicación ahora es explícita
$baseUrlApp = "/gestion_impresoras/public/"; 
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#1a253c">
<!-- Rutas que ahora apuntan DENTRO de la carpeta de la aplicación -->
<link rel="manifest" href="<?php echo $baseUrlApp; ?>manifest.json">
<link rel="apple-touch-icon" href="<?php echo $baseUrlApp; ?>apple-touch-icon.png">