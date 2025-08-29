<?php
session_start();
require_once 'config.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// Recibir datos JSON
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Datos no válidos']);
    exit;
}

// Validar datos requeridos
$requiredFields = ['nombre', 'email', 'telefono', 'password', 'tipo'];
foreach ($requiredFields as $field) {
    if (!isset($data[$field]) || empty($data[$field])) {
        echo json_encode(['status' => 'error', 'message' => 'Faltan campos requeridos']);
        exit;
    }
}

// Validar el código de verificación para administradores
if ($data['tipo'] === 'admin') {
    if (!isset($data['codigoVerificacion']) || $data['codigoVerificacion'] !== '123456') { // Cambia este código
        echo json_encode(['status' => 'error', 'message' => 'Código de verificación inválido']);
        exit;
    }
}

try {
    // Verificar si el correo ya existe
    $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE correo = ?");
    $stmt->bind_param("s", $data['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'El correo ya está registrado']);
        exit;
    }

    // Insertar nuevo usuario
    $stmt = $conn->prepare("INSERT INTO usuarios (nombre, correo, telefono, tipo, contraseña) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", 
        $data['nombre'],
        $data['email'],
        $data['telefono'],
        $data['tipo'],
        $data['password'] // Considera usar password_hash() en producción
    );

    if ($stmt->execute()) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Usuario registrado correctamente'
        ]);
    } else {
        throw new Exception("Error al insertar usuario");
    }

} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Error al registrar usuario: ' . $e->getMessage()
    ]);
}