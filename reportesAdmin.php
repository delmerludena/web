<?php
require_once 'libs/fpdf.php';
require_once 'config.php';

class TransportSystemReport extends FPDF {
    private $conn;

    public function __construct($connection) {
        parent::__construct();
        $this->conn = $connection;
    }

    // Header
    function Header() {
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 10, 'Grupo Sur Express - Reporte Administrativo', 0, 1, 'C');
        $this->Ln(10);
    }

    // Footer
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    // Resumen de Ventas
    function SalesSummary() {
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Resumen de Ventas', 0, 1, 'L');
        $this->SetFont('Arial', '', 10);

        // Total de boletos vendidos
        $total_tickets_query = "SELECT COUNT(*) as total_tickets, SUM(r.precio) as total_revenue 
                                FROM boletos b
                                JOIN rutas r ON b.id_ruta = r.id_ruta
                                WHERE b.estado = 'pagado'";
        $total_tickets_result = $this->conn->query($total_tickets_query);
        $ticket_data = $total_tickets_result->fetch_assoc();

        $this->Cell(0, 7, 'Total de Boletos Vendidos: ' . $ticket_data['total_tickets'], 0, 1);
        $this->Cell(0, 7, 'Ingresos Totales: S/ ' . number_format($ticket_data['total_revenue'], 2), 0, 1);

        // Resumen por ruta
        $this->Ln(5);
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 7, 'Ventas por Ruta', 0, 1);
        $this->SetFont('Arial', '', 10);

        $route_sales_query = "SELECT r.origen, r.destino, COUNT(b.id_boleto) as tickets_sold, SUM(r.precio) as route_revenue 
                              FROM boletos b
                              JOIN rutas r ON b.id_ruta = r.id_ruta
                              WHERE b.estado = 'pagado'
                              GROUP BY r.id_ruta
                              ORDER BY tickets_sold DESC";
        $route_sales_result = $this->conn->query($route_sales_query);

        $this->Cell(60, 7, 'Ruta', 1);
        $this->Cell(40, 7, 'Boletos Vendidos', 1);
        $this->Cell(40, 7, 'Ingresos', 1, 1);

        while ($route = $route_sales_result->fetch_assoc()) {
            $this->Cell(60, 7, $route['origen'] . ' - ' . $route['destino'], 1);
            $this->Cell(40, 7, $route['tickets_sold'], 1);
            $this->Cell(40, 7, 'S/ ' . number_format($route['route_revenue'], 2), 1, 1);
        }
    }

    // Flota de Buses
    function BusFleetSummary() {
        $this->AddPage();
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Resumen de Flota de Buses', 0, 1, 'L');
        $this->SetFont('Arial', '', 10);

        $bus_query = "SELECT modelo, COUNT(*) as total_buses, SUM(capacidad) as total_capacity 
                      FROM buses 
                      GROUP BY modelo";
        $bus_result = $this->conn->query($bus_query);

        $this->Cell(60, 7, 'Modelo', 1);
        $this->Cell(40, 7, 'Total de Buses', 1);
        $this->Cell(40, 7, 'Capacidad Total', 1, 1);

        while ($bus = $bus_result->fetch_assoc()) {
            $this->Cell(60, 7, $bus['modelo'], 1);
            $this->Cell(40, 7, $bus['total_buses'], 1);
            $this->Cell(40, 7, $bus['total_capacity'] . ' pasajeros', 1, 1);
        }

        // Conductores por Bus
        $this->Ln(10);
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 7, 'Conductores por Bus', 0, 1);
        $this->SetFont('Arial', '', 10);

        $driver_bus_query = "SELECT b.placa, b.modelo, c.nombre as conductor_nombre 
                             FROM buses b
                             LEFT JOIN conductores c ON b.id_bus = c.id_bus";
        $driver_bus_result = $this->conn->query($driver_bus_query);

        $this->Cell(50, 7, 'Placa', 1);
        $this->Cell(50, 7, 'Modelo', 1);
        $this->Cell(50, 7, 'Conductor', 1, 1);

        while ($bus_driver = $driver_bus_result->fetch_assoc()) {
            $this->Cell(50, 7, $bus_driver['placa'], 1);
            $this->Cell(50, 7, $bus_driver['modelo'], 1);
            $this->Cell(50, 7, $bus_driver['conductor_nombre'] ?: 'Sin asignar', 1, 1);
        }
    }

    // Reservas y Estado
    function ReservationsSummary() {
        $this->AddPage();
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Resumen de Reservas', 0, 1, 'L');
        $this->SetFont('Arial', '', 10);

        $reservation_status_query = "SELECT estado, COUNT(*) as total_reservas 
                                     FROM reservas 
                                     GROUP BY estado";
        $reservation_status_result = $this->conn->query($reservation_status_query);

        $this->Cell(60, 7, 'Estado de Reserva', 1);
        $this->Cell(40, 7, 'Total de Reservas', 1, 1);

        while ($status = $reservation_status_result->fetch_assoc()) {
            $this->Cell(60, 7, ucfirst($status['estado']), 1);
            $this->Cell(40, 7, $status['total_reservas'], 1, 1);
        }

        // Próximas Reservas
        $this->Ln(10);
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 7, 'Proximas Reservas', 0, 1);
        $this->SetFont('Arial', '', 10);

        $upcoming_reservations_query = "SELECT u.nombre, r.origen, r.destino, r.horario, res.fecha_reserva 
                                        FROM reservas res
                                        JOIN usuarios u ON res.id_usuario = u.id_usuario
                                        JOIN rutas r ON res.id_ruta = r.id_ruta
                                        WHERE res.estado = 'confirmada'
                                        ORDER BY res.fecha_reserva
                                        LIMIT 10";
        $upcoming_reservations_result = $this->conn->query($upcoming_reservations_query);

        $this->Cell(40, 7, 'Usuario', 1);
        $this->Cell(30, 7, 'Ruta', 1);
        $this->Cell(30, 7, 'Horario', 1);
        $this->Cell(40, 7, 'Fecha Reserva', 1, 1);

        while ($reservation = $upcoming_reservations_result->fetch_assoc()) {
            $this->Cell(40, 7, $reservation['nombre'], 1);
            $this->Cell(30, 7, $reservation['origen'] . ' - ' . $reservation['destino'], 1);
            $this->Cell(30, 7, $reservation['horario'], 1);
            $this->Cell(40, 7, $reservation['fecha_reserva'], 1, 1);
        }
    }

    // Generar informe completo
    public function GenerateFullReport() {
        // Crear el directorio si no existe
        $reportDir = 'reportes/';
        if (!file_exists($reportDir)) {
            mkdir($reportDir, 0777, true);
        }

        $this->AliasNbPages();
        $this->AddPage();
        $this->SalesSummary();
        $this->BusFleetSummary();
        $this->ReservationsSummary();
        
        $filename = $reportDir . 'reporte_admin_' . date('Ymd_His') . '.pdf';
        $this->Output('F', $filename);
        
        return $filename; // Retorna la ruta del archivo
    }
}

// Verificar si es administrador
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    die('Acceso denegado');
}

try {
    // Generar Reporte
    $report = new TransportSystemReport($conn);
    $filename = $report->GenerateFullReport();
    
    // Descargar el archivo
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
    readfile($filename);
    exit;
} catch (Exception $e) {
    die('Error generando el reporte: ' . $e->getMessage());
}
?>