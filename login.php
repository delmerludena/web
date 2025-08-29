<?php
session_start();
require_once 'config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

error_log('Recibiendo solicitud de login');
error_log('POST data: ' . print_r($_POST, true));
if (!$conn) {
    error_log('Error en la conexión a la base de datos');
    echo json_encode(['status' => 'error', 'message' => 'Problema con la base de datos']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $correo = $_POST['email'] ?? '';
    $password = $_POST['contraseña'] ?? '';
    $tipo = $_POST['tipo'] ?? '';

    if (empty($correo) || empty($password) || empty($tipo)) {
        error_log('Faltan datos en la solicitud');
        echo json_encode(['status' => 'error', 'message' => 'Faltan datos']);
        exit();
    }

    error_log("Correo: $correo, Tipo: $tipo");

    // SELECCIONAR LA CONTRASEÑA EN LA CONSULTA
    $sql = "SELECT id_usuario, nombre, tipo, contraseña FROM usuarios WHERE correo = ? AND tipo = ?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        error_log('Error en la consulta SQL: ' . $conn->error);
        echo json_encode(['status' => 'error', 'message' => 'Error en el servidor']);
        exit();
    }

    $stmt->bind_param("ss", $correo, $tipo);
    $stmt->execute();
    $result = $stmt->get_result();

    error_log('Filas encontradas: ' . $result->num_rows);

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        error_log('Usuario encontrado:' . print_r($user, true));
    
        $hashedPassword = $user['contraseña']; // Contraseña sin hash en BD
    
        // Comparar directamente porque no está encriptada
        $esValida = ($password === $hashedPassword);
    
        error_log('Resultado comparación: ' . ($esValida ? 'true' : 'false'));
    
        if ($esValida) {
            $_SESSION['user_id'] = $user['id_usuario'];
            $_SESSION['user_type'] = $user['tipo'];
            $_SESSION['user_name'] = $user['nombre'];
    
            $baseUrl = '/sistematransporte/';
            $redirectUrl = ($tipo == 'cliente') ? 
                $baseUrl . 'dashboardUsuario.php' : 
                $baseUrl . 'dashboardAdmin.php';
    
            echo json_encode([
                'status' => 'success',
                'message' => 'Login exitoso',
                'nombre' => $user['nombre'],
                'tipo' => $user['tipo'],
                'redirect' => $redirectUrl
            ]);
            exit();
        }
    }
    
    error_log('Login fallido para correo: ' . $correo);
    echo json_encode([
        'status' => 'error',
        'message' => 'Credenciales inválidas'
    ]);
    exit();
}
?>
