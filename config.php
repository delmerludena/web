<?php
$host = 'localhost';
$dbname = 'sistematransporte';
$username = 'root'; // Cambia según tu configuración
$password = ''; // Cambia según tu configuración

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");