<?php
$host = 'localhost';
$dbname = 'attendance_system';
$username = 'root';
$password = '';  

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    
    error_log("Erreur DB: " . $e->getMessage());
    die("Erreur de connexion à la base de données. Vérifiez XAMPP.");
}
?>