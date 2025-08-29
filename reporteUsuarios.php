<?php
session_start();
require_once 'config.php';
require_once 'libs/fpdf.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'cliente') {
    header('Location: index.html');
    exit();
}

?>
