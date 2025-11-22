<?php
/**
 * Conexión a la base de datos para el proyecto Terminal de Transporte.
 *
 * Utiliza la extensión PDO para facilitar la interacción con MySQL y
 * permite establecer el conjunto de caracteres a UTF‑8.
 * Ajuste las variables $host, $dbname, $user y $pass según su entorno.
 */

// Parámetros de conexión
$host   = 'localhost';
$dbname = 'terminal_transporte';
$user   = 'root';
$pass   = '12345678';

try {
    // Crear una instancia de PDO
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $user, $pass);
    // Configurar el modo de errores para lanzar excepciones
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Detener la ejecución si no se puede conectar
    die('Error de conexión a la base de datos: ' . $e->getMessage());
}
?>