<?php

// Función para establecer y devolver una conexión PDO a la única base de datos
function connectDB() {
    $host = 'db';              // Nombre del servicio Docker
    $db_name = 'viajego_db';   // Nombre de la base de datos consolidada
    $user = 'user_docker';
    $pass = 'password_segura';
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$db_name;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4" // FIX: Forzar la codificación UTF-8
    ];

    try {
         $pdo = new PDO($dsn, $user, $pass, $options);
         return $pdo;
    } catch (\PDOException $e) {
         // Retornamos null y mostramos el error de manera controlada en el front-end
         echo '<div class="alert alert-danger">Error de conexión a la base de datos ' . htmlspecialchars($db_name) . ': ' . $e->getMessage() . '</div>';
         return null; 
    }
}
// Note: Las funciones específicas (connectUserDB, connectVuelosDB, connectHotelesDB) se han eliminado 
// para usar solo connectDB() después de la consolidación de la BD.
?>