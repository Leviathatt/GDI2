<?php
// gestion_impresoras/app/database.php

// Incluimos nuestro archivo de configuración una sola vez
require_once __DIR__ . '/../config/config.php';

function getDB() {
    // Opciones de conexión para PDO
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones en errores
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve resultados como array asociativo
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Usa preparaciones nativas de la BD
    ];
    
    // String de conexión (DSN)
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHAR;

    try {
        // Intentamos crear una nueva instancia de PDO (la conexión)
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (\PDOException $e) {
        // Si la conexión falla, detenemos la app y mostramos un error genérico
        // El error real se registra en el log del servidor, no se muestra al usuario.
        throw new \PDOException($e->getMessage(), (int)$e->getCode());
    }
}
?>