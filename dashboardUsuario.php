<?php
// dashboardUsuario.php
session_start();
require_once 'config.php';

// Verificar si el usuario está logueado y es cliente
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'cliente') {
    header('Location: index.html');
    exit();
}

if (isset($_SESSION['mensaje'])) {
    echo '<div class="alert alert-success">' . $_SESSION['mensaje'] . '</div>';
    unset($_SESSION['mensaje']);
}
if (isset($_SESSION['error'])) {
    echo '<div class="alert alert-danger">' . $_SESSION['error'] . '</div>';
    unset($_SESSION['error']);
}

// Obtener información del usuario
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Función para obtener rutas disponibles con detalles de bus
function getRutasDisponibles($conn) {
    $sql = "SELECT r.*, 
            (SELECT capacidad FROM buses WHERE id_bus IN (SELECT id_bus FROM conductores WHERE id_bus IS NOT NULL) LIMIT 1) as total_asientos,
            (SELECT COUNT(*) FROM boletos b WHERE b.id_ruta = r.id_ruta AND b.estado = 'pagado') as boletos_vendidos
            FROM rutas r";
    $result = $conn->query($sql);
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Función para obtener reservas existentes
function getReservasExistentes($conn, $id_ruta) {
    $sql = "SELECT * FROM reservas WHERE id_ruta = ? AND (estado = 'confirmada' OR estado = 'pendiente')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_ruta);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Función para obtener historial de boletos
function getHistorialBoletos($conn, $user_id) {
    $sql = "SELECT b.*, r.origen, r.destino, r.horario, r.precio 
            FROM boletos b 
            JOIN rutas r ON b.id_ruta = r.id_ruta 
            WHERE b.id_usuario = ? 
            ORDER BY b.fecha_compra DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Procesar reserva final
if (isset($_POST['confirmar_pago'])) {
    $id_ruta = $_POST['id_ruta'];
    $asientos = $_POST['asientos'];
    $fecha_reserva = date('Y-m-d');
    
    // Insertar reserva
    $sql_reserva = "INSERT INTO reservas (id_usuario, id_ruta, fecha_reserva, estado, asientos) VALUES (?, ?, ?, 'pendiente', ?)";
    $stmt_reserva = $conn->prepare($sql_reserva);
    $stmt_reserva->bind_param("iisi", $user_id, $id_ruta, $fecha_reserva, $asientos);
    
    if ($stmt_reserva->execute()) {
        $success = "Reserva realizada exitosamente";
    } else {
        $error = "Error al realizar la reserva";
    }
}




// Obtener datos para mostrar
$rutas_disponibles = getRutasDisponibles($conn);
$historial_boletos = getHistorialBoletos($conn, $user_id);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Usuario - Grupo Sur Express</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .bus-layout {
            display: grid;
            grid-template-columns: repeat(4, 50px);
            gap: 10px;
            background-color: #1b6f66;
            padding: 20px;
            border-radius: 10px;
        }

        .seat {
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .seat:hover {
            transform: scale(1.1);
        }

        .seat.available {
            background-color: green;
            color: white;
            border: 2px solid white;
        }

        .seat.pending {
            background-color: yellow;
            color: black;
            border: 2px solid black;
        }

        .seat.reserved {
            background-color: red;
            color: white;
            cursor: not-allowed;
            opacity: 0.7;
        }

        .stairs, .screen {
            background-color: #264653;
            color: white;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
        }

        .empty {
            background: none;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Grupo Sur Express</a>
            <div class="navbar-nav ms-auto">
                <span class="nav-item nav-link">Bienvenido, <?php echo htmlspecialchars($user_name); ?></span>
                <a class="nav-link" href="logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2 class="mb-4">Panel de Usuario</h2>
        <div class="container mt-4 text-center">
</div>

        
        <!-- Rutas Disponibles -->
        <div class="card mb-4">
            <div class="card-header">
                <h3>Rutas Disponibles</h3>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Origen</th>
                            <th>Destino</th>
                            <th>Horario</th>
                            <th>Precio</th>
                            <th>Asientos Disponibles</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rutas_disponibles as $ruta): 
                            $asientos_disponibles = $ruta['total_asientos'] - $ruta['boletos_vendidos'];
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ruta['origen']); ?></td>
                            <td><?php echo htmlspecialchars($ruta['destino']); ?></td>
                            <td><?php echo htmlspecialchars($ruta['horario']); ?></td>
                            <td>S/. <?php echo htmlspecialchars($ruta['precio']); ?></td>
                            <td><?php echo $asientos_disponibles; ?></td>
                            <td>
                                <button type="button" class="btn btn-primary btn-sm" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#asientosModal"
                                    data-ruta-id="<?php echo $ruta['id_ruta']; ?>"
                                    data-origen="<?php echo htmlspecialchars($ruta['origen']); ?>"
                                    data-destino="<?php echo htmlspecialchars($ruta['destino']); ?>"
                                    data-horario="<?php echo htmlspecialchars($ruta['horario']); ?>"
                                    data-precio="<?php echo htmlspecialchars($ruta['precio']); ?>"
                                    data-total-asientos="<?php echo $ruta['total_asientos']; ?>"
                                    data-asientos-disponibles="<?php echo $asientos_disponibles; ?>">
                                    Reservar
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Historial de Boletos -->
        <div class="card">
            <div class="card-header">
                <h3>Historial de Boletos</h3>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Fecha Compra</th>
                            <th>Ruta</th>
                            <th>Horario</th>
                            <th>Precio</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historial_boletos as $boleto): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($boleto['fecha_compra']); ?></td>
                            <td><?php echo htmlspecialchars($boleto['origen'] . ' - ' . $boleto['destino']); ?></td>
                            <td><?php echo htmlspecialchars($boleto['horario']); ?></td>
                            <td>S/. <?php echo htmlspecialchars($boleto['precio']); ?></td>
                            <td><?php echo htmlspecialchars($boleto['estado']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de Selección de Asientos -->
    <div class="modal fade" id="asientosModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Seleccionar Asientos</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="bus-container mb-3">
                        <h2>Distribución de Asientos</h2>
                        <div id="bus-seats" class="bus-layout">
                            <!-- Asientos se generarán dinámicamente aquí -->
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Ruta</label>
                                <input type="text" class="form-control" id="ruta_detalle" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Asientos Seleccionados</label>
                                <input type="text" class="form-control" id="asientos_seleccionados" readonly>
                            </div>
                        </div>
                        <div class="row">
  <div class="col-md-6">
    <div class="mb-3">
      <label class="form-label">Precio por asiento</label>
      <input type="text" class="form-control" id="precio_unit" readonly>
    </div>
  </div>
  <div class="col-md-6">
    <div class="mb-3">
      <label class="form-label">Total a pagar</label>
      <input type="text" class="form-control" id="total_pagar" readonly>
    </div>
  </div>
</div>

                    </div>
                    <button id="continuar_pago" class="btn btn-primary w-100" disabled>Continuar a Pago</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Pago -->
    <div class="modal fade" id="pagoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pago Efectivo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img src="assets/qrl.png" class="img-fluid mb-3" alt="Código QR de Pago">
                    <form method="POST" action="generarPDF.php">
                        <input type="hidden" name="total" id="pago_total">
<input type="hidden" name="precio_unit" id="pago_precio_unit">
<input type="hidden" name="numeros_asientos" id="pago_numeros_asientos">

                        <input type="hidden" name="id_ruta" id="pago_ruta_id">
                        <input type="hidden" name="asientos" id="pago_asientos">
                        <button type="submit" name="confirmar_pago" class="btn btn-success btn-lg">Pagar </button>
                        <a id="generar_boleta" href="#" class="btn btn-primary btn-lg" target="_blank">Generar Boleta</a>
                    </form>
                </div>
            </div>
        </div>
    </div>

    

    

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
document.getElementById('generar_boleta').addEventListener('click', function(e) {
    e.preventDefault();
    
    const rutaId = document.getElementById('pago_ruta_id').value;
    const asientos = document.getElementById('pago_asientos').value;
    const selectedSeatsStr = document.getElementById('asientos_seleccionados').value;
    
    if (!rutaId || !asientos || !selectedSeatsStr) {
        alert('Faltan datos necesarios para generar la boleta');
        return;
    }
    
    // Crear un form temporal para hacer POST
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'reporteUsuarios.php';
    form.target = '_blank';

    // Agregar campos ocultos
    const fields = {
        'ruta_id': rutaId,
        'asientos': asientos,
        'numeros_asientos': selectedSeatsStr
    };

    for (const key in fields) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = fields[key];
        form.appendChild(input);
    }

    // Agregar form al documento, enviarlo y removerlo
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
});
</script>
   <script>
document.addEventListener('DOMContentLoaded', function() {
    const asientosModal = document.getElementById('asientosModal');
    const pagoModal = document.getElementById('pagoModal');
    const busSeatsContainer = document.getElementById('bus-seats');
    const asientosSeleccionados = document.getElementById('asientos_seleccionados');
    const continuarPagoBtn = document.getElementById('continuar_pago');
    const rutaDetalleInput = document.getElementById('ruta_detalle');

    // === NUEVO: refs opcionales para mostrar/mandar precios ===
    const precioUnitInput  = document.getElementById('precio_unit');          // visible (opcional)
    const totalPagarInput  = document.getElementById('total_pagar');          // visible (opcional)
    const genBoletaBtn     = document.getElementById('generar_boleta');       // botón boleta (opcional)

    let selectedSeats = [];
    let totalAsientos = 80;
    let rutaId = 0;

    // === NUEVO: precio unitario y helpers ===
    let precioUnitario = 0;
    const soles = n => 'S/. ' + Number(n).toFixed(2);

    // === NUEVO: recalcula total sin cambiar el diseño de asientos ===
    function actualizarTotalUI() {
        const total = selectedSeats.length * precioUnitario;
        asientosSeleccionados.value = selectedSeats.join(', ');
        continuarPagoBtn.disabled = selectedSeats.length === 0;

        // Si existen campos visibles, actualízalos; si no, deja el botón como está
        if (totalPagarInput) totalPagarInput.value = soles(total);
    }

    // Modal de asientos setup
    asientosModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        rutaId  = button.getAttribute('data-ruta-id');
        const origen  = button.getAttribute('data-origen');
        const destino = button.getAttribute('data-destino');
        const horario = button.getAttribute('data-horario');
        const precio  = button.getAttribute('data-precio');

        // === NUEVO: precio por asiento ===
        precioUnitario = parseFloat(precio) || 0;
        if (precioUnitInput) precioUnitInput.value = soles(precioUnitario);

        const MIN_ASIENTOS = 80; // <-- mínimo deseado
        const attrSeats = parseInt(button.getAttribute('data-total-asientos'), 10);
        totalAsientos = Number.isFinite(attrSeats) ? Math.max(attrSeats, MIN_ASIENTOS) : MIN_ASIENTOS;

        // Limpiar asientos anteriores
        busSeatsContainer.innerHTML = '';
        selectedSeats = [];
        asientosSeleccionados.value = '';
        continuarPagoBtn.disabled = true;
        if (totalPagarInput) totalPagarInput.value = soles(0);

        // Generar asientos dinámicamente
        for (let i = 1; i <= totalAsientos; i++) {
            const seat = document.createElement('div');
            seat.classList.add('seat', 'available');
            seat.textContent = i;
            seat.setAttribute('data-seat-number', i);
            
            seat.addEventListener('click', function() {
                if (seat.classList.contains('available')) {
                    if (selectedSeats.includes(i)) {
                        // Deseleccionar
                        selectedSeats = selectedSeats.filter(s => s !== i);
                        seat.classList.remove('pending');
                    } else {
                        // Seleccionar
                        selectedSeats.push(i);
                        seat.classList.add('pending');
                    }
                    // === NUEVO: recalcular total ===
                    actualizarTotalUI();
                }
            });

            // Mantiene tu diseño original
            if (i % 4 === 0) {
                const emptyOrSpecial = document.createElement('div');
                emptyOrSpecial.classList.add(i === 4 ? 'stairs' : 'screen');
                emptyOrSpecial.innerHTML = i === 4 ? '🛗' : '📺';
                busSeatsContainer.appendChild(emptyOrSpecial);
            }

            busSeatsContainer.appendChild(seat);
        }

        // Establecer detalles de ruta (muestra el precio unitario formateado)
        rutaDetalleInput.value = `${origen} - ${destino} (${horario}) - ${soles(precioUnitario)}`;
    });

    // Continuar a pago
    continuarPagoBtn.addEventListener('click', function() {
        const pagoRutaIdInput   = document.getElementById('pago_ruta_id');
        const pagoAsientosInput = document.getElementById('pago_asientos');

        // Establecer ruta y asientos para el pago
        pagoRutaIdInput.value   = rutaId;
        pagoAsientosInput.value = selectedSeats.length;

        // === NUEVO: si existen inputs ocultos en el modal de pago, rellénalos ===
        const pagoPrecioUnit  = document.getElementById('pago_precio_unit');
        const pagoTotal       = document.getElementById('pago_total');
        const pagoNumeros     = document.getElementById('pago_numeros_asientos');

        if (pagoPrecioUnit)  pagoPrecioUnit.value  = precioUnitario.toFixed(2);
        if (pagoTotal)       pagoTotal.value       = (selectedSeats.length * precioUnitario).toFixed(2);
        if (pagoNumeros)     pagoNumeros.value     = selectedSeats.join(',');

        // Cerrar modal de asientos y abrir modal de pago
        var asientosModalInstance = bootstrap.Modal.getInstance(asientosModal);
        asientosModalInstance.hide();

        var pagoModalInstance = new bootstrap.Modal(pagoModal);
        pagoModalInstance.show();
    });

    // === NUEVO: generar boleta con total y precio unitario (si el botón existe) ===
    if (genBoletaBtn) {
        genBoletaBtn.addEventListener('click', function(e) {
            e.preventDefault();

            const rutaId            = document.getElementById('pago_ruta_id').value;
            const asientos          = document.getElementById('pago_asientos').value;
            const selectedSeatsStr  = (document.getElementById('pago_numeros_asientos')?.value) || selectedSeats.join(',');
            const total             = (document.getElementById('pago_total')?.value) || (selectedSeats.length * precioUnitario).toFixed(2);
            const precioUnit        = (document.getElementById('pago_precio_unit')?.value) || precioUnitario.toFixed(2);

            if (!rutaId || !asientos || !selectedSeatsStr) {
                alert('Faltan datos necesarios para generar la boleta');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'reporteUsuarios.php';
            form.target = '_blank';

            const fields = {
                ruta_id: rutaId,
                asientos: asientos,
                numeros_asientos: selectedSeatsStr,
                total: total,
                precio_unit: precioUnit
            };

            Object.entries(fields).forEach(([name, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        });
    }
});
</script>



</body>
</html>