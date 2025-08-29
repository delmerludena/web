<?php
session_start();
require_once 'config.php';
require_once 'libs/fpdf.php';

class ReporteReserva extends FPDF {
    private $conn;
    private $user_id;
    private $ruta_id;
    private $asientos;
    private $id_boleto; // corresponde al id_reserva recién insertado

    public function __construct($connection, $userId, $rutaId, $asientosCount, $boletoId) {
        parent::__construct();
        $this->conn = $connection;
        $this->user_id = $userId;
        $this->ruta_id = $rutaId;
        $this->asientos = $asientosCount;
        $this->id_boleto = $boletoId;
    }

    function Header() {
        $this->Image('assets/sur.png', 10, 6, 30);
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(0, 102, 204);
        $this->Cell(0, 10, 'BOLETA DE VENTA ELECTRONICA', 0, 1, 'C');
        $this->Ln(10);

        // ID del boleto en un cuadro
        $this->SetFont('Arial', 'B', 14);
        $this->SetFillColor(200, 200, 200);
        $this->Cell(0, 10, 'ID Boleto: ' . $this->id_boleto, 1, 1, 'C', true);
        $this->Ln(10);
    }

    function generarComprobante() {
        $this->AddPage();
        $this->SetFont('Arial', '', 12);
        $this->SetTextColor(0, 0, 0);
    
        // Título de la boleta
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, 'SUR EXPRESS S.A.C.', 0, 1, 'C');
        $this->SetFont('Arial', '', 12);
        $this->Cell(0, 10, 'Central Telefonica: (+51) 953 988 894', 0, 1, 'C');
        $this->Cell(0, 10, 'RUC: 20598501178', 0, 1, 'C');
        $this->Ln(5);  // Reducir el salto de línea
    
        // Obtener datos del usuario
        $sql_usuario = "SELECT nombre, correo FROM usuarios WHERE id_usuario = ?";
        $stmt_usuario = $this->conn->prepare($sql_usuario);
        $stmt_usuario->bind_param("i", $this->user_id);
        $stmt_usuario->execute();
        $usuario = $stmt_usuario->get_result()->fetch_assoc();
    
        // Obtener datos de la ruta
        $sql_ruta = "SELECT origen, destino, horario, precio FROM rutas WHERE id_ruta = ?";
        $stmt_ruta = $this->conn->prepare($sql_ruta);
        $stmt_ruta->bind_param("i", $this->ruta_id);
        $stmt_ruta->execute();
        $ruta = $stmt_ruta->get_result()->fetch_assoc();
    
        // Obtener estado y cantidad de asientos de la reserva (usando el id recién creado)
        $sql_reserva = "SELECT estado, asientos FROM reservas WHERE id_reserva = ? LIMIT 1";
        $stmt_reserva = $this->conn->prepare($sql_reserva);
        $stmt_reserva->bind_param("i", $this->id_boleto);
        $stmt_reserva->execute();
        $reserva = $stmt_reserva->get_result()->fetch_assoc();
    
        // Datos del usuario
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(40, 10, 'Datos del Usuario:', 0, 1);
        $this->SetFont('Arial', '', 12);
        $this->Cell(0, 10, 'Nombre: ' . $usuario['nombre'], 0, 1);
        $this->Cell(0, 10, 'Correo: ' . $usuario['correo'], 0, 1);
        $this->Ln(5);  // Reducir el salto de línea
    
        // Detalles de la reserva
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(40, 10, 'Detalles de la Reserva:', 0, 1);
        $this->SetFont('Arial', '', 12);
        $this->Cell(0, 10, 'Origen: ' . $ruta['origen'], 0, 1);
        $this->Cell(0, 10, 'Destino: ' . $ruta['destino'], 0, 1);
        $this->Cell(0, 10, 'Horario: ' . $ruta['horario'], 0, 1);
        $this->Cell(0, 10, 'Estado: ' . $reserva['estado'], 0, 1);
        $this->Cell(0, 10, 'Asientos reservados: ' . $reserva['asientos'], 0, 1);
        $this->Ln(5);  // Reducir el salto de línea
    
        // Información de precios
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(40, 10, 'Detalles de Pago:', 0, 1);
        $this->SetFont('Arial', '', 12);
        $this->Cell(0, 10, 'Cantidad de Asientos: ' . $this->asientos, 0, 1);
        $this->Cell(0, 10, 'Precio por asiento: S/. ' . number_format($ruta['precio'], 2), 0, 1);
        $this->Cell(0, 10, 'Total a Pagar: S/. ' . number_format($ruta['precio'] * $this->asientos, 2), 0, 1);
        $this->Ln(5);  // Reducir el salto de línea
    
        // Fecha de reserva
        $this->SetFont('Arial', '', 12);
        date_default_timezone_set('America/Lima');
        $fecha_reserva = 'Fecha de Reserva: ' . date('Y-m-d H:i:s');
        $ancho_texto = $this->GetStringWidth($fecha_reserva);
        $pos_x = ($this->GetPageWidth() - $ancho_texto) / 2;
        $this->SetX($pos_x);
        $this->Cell(0, 10, $fecha_reserva, 0, 1);
        $this->Ln(5);  // Reducir el salto de línea
    
        // Línea divisoria
        $this->SetLineWidth(0.5);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(5);  // Reducir el salto de línea
    
        // Mensaje de despedida
        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 10, 'Gracias por reservar con nosotros. Te deseamos un excelente viaje', 0, 1, 'C');
    }
    
}

// Procesar generación de PDF
if (isset($_POST['confirmar_pago'])) {
    $user_id = $_SESSION['user_id'];
    $id_ruta = $_POST['id_ruta'];
    $asientos = $_POST['asientos'];
    $fecha_reserva = date('Y-m-d');

    // Insertar reserva
    $sql_reserva = "INSERT INTO reservas (id_usuario, id_ruta, fecha_reserva, estado, asientos) VALUES (?, ?, ?, 'pendiente', ?)";
    $stmt_reserva = $conn->prepare($sql_reserva);
    $stmt_reserva->bind_param("iisi", $user_id, $id_ruta, $fecha_reserva, $asientos);
    
    if ($stmt_reserva->execute()) {
        // Obtener el ID del boleto generado (id_reserva autoincrement)
        $id_boleto = $conn->insert_id;

        $pdf = new ReporteReserva($conn, $user_id, $id_ruta, $asientos, $id_boleto);
        $pdf->generarComprobante();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="Reserva_Viaje.pdf"');
        $pdf->Output('D', 'Reserva_Viaje.pdf');
        exit();
    } else {
        $_SESSION['error'] = "Error al realizar la reserva";
        header('Location: dashboardUsuario.php');
        exit();
    }
}
?>
