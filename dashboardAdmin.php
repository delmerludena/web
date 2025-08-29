<?php
session_start();
require_once 'config.php';

// Verificar si el usuario está logueado y es admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: index.html');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Grupo Sur Express</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="assets/transporte.png">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap JS (con Popper incluido) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #343a40;
            padding-top: 20px;
        }
        .sidebar .nav-link {
            color: white;
            margin: 5px 0;
        }
        .sidebar .nav-link:hover {
            background-color: #495057;
        }
        .main-content {
            padding: 20px;
        }
        .card {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0 sidebar">
                <div class="text-center mb-4">
                    <img src="assets/logo.png" alt="Logo" class="img-fluid" style="max-width: 150px;">
                </div>
                <div class="nav flex-column">
                    <a class="nav-link" href="#" data-section="rutas">
                        <i class="fas fa-route me-2"></i> Gestionar Rutas
                    </a>
                    <a class="nav-link" href="#" data-section="boletos">
                        <i class="fas fa-ticket-alt me-2"></i> Gestionar Boletos
                    </a>
                    <a class="nav-link" href="#" data-section="buses">
                        <i class="fas fa-bus me-2"></i> Administrar Buses
                    </a>
                    <a class="nav-link" href="#" data-section="conductores">
                        <i class="fas fa-user me-2"></i> Administrar Conductores
                    </a>
                    <a class="nav-link" href="#" data-section="usuarios">
                        <i class="fas fa-users me-2"></i> Gestionar Usuarios
                    </a>
                    <a class="nav-link" href="#" data-section="reservas">
                        <i class="fas fa-calendar-check me-2"></i> Gestionar Reservas
                    </a>
                    <a class="nav-link" href="reportesAdmin.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Reportes
                    </a>
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Cerrar Sesión
                    </a>
                </div>
            </div>

            <div class="col-md-9 col-lg-10 main-content">
                <div class="container">
                    <div class="row mb-4">
                        <div class="col">
                            <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
                            <p>Panel de Administración</p>
                        </div>
                    </div>

                    <div id="contentSection">
                      
                    </div>
                </div>
            </div>
        </div>
    </div>

<div class="modal fade" id="agregarConductorModal" tabindex="-1" aria-labelledby="modalTitle" >
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Agregar Conductor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <!-- Formulario aquí -->
            </div>
        </div>
    </div>
</div>

    
<div class="modal fade" id="rutaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Gestionar Ruta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevaRuta" method="POST">
                    <div class="mb-3">
                        <label for="origen" class="form-label">Origen</label>
                        <input type="text" class="form-control" id="origen" name="origen" required>
                    </div>
                    <div class="mb-3">
                        <label for="destino" class="form-label">Destino</label>
                        <input type="text" class="form-control" id="destino" name="destino" required>
                    </div>
                    <div class="mb-3">
                        <label for="horario" class="form-label">Horario</label>
                        <input type="time" class="form-control" id="horario" name="horario" required>
                    </div>
                    <div class="mb-3">
                        <label for="precio" class="form-label">Precio</label>
                        <input type="number" step="0.01" class="form-control" id="precio" name="precio" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- Modal para agregar nuevo bus -->
<div class="modal fade" id="busModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Agregar Nuevo Bus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevoBus" method="POST">
                    <div class="mb-3">
                        <label for="placa" class="form-label">Placa</label>
                        <input type="text" class="form-control" id="placa" name="placa" required>
                    </div>
                    <div class="mb-3">
                        <label for="modelo" class="form-label">Modelo</label>
                        <input type="text" class="form-control" id="modelo" name="modelo" required>
                    </div>
                    <div class="mb-3">
                        <label for="capacidad" class="form-label">Capacidad</label>
                        <input type="number" class="form-control" id="capacidad" name="capacidad" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- Modal para editar bus -->
<div class="modal fade" id="editBusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Bus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formEditarBus" method="POST">
                    <input type="hidden" id="id_bus" name="id">
                    <div class="mb-3">
                        <label for="placa" class="form-label">Placa</label>
                        <input type="text" class="form-control" id="placa" name="placa" required>
                    </div>
                    <div class="mb-3">
                        <label for="modelo" class="form-label">Modelo</label>
                        <input type="text" class="form-control" id="modelo" name="modelo" required>
                    </div>
                    <div class="mb-3">
                        <label for="capacidad" class="form-label">Capacidad</label>
                        <input type="number" class="form-control" id="capacidad" name="capacidad" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal para editar conductor -->
<div class="modal fade" id="editConductorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Conductor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formEditarConductor" method="POST">
                    <input type="hidden" id="id_conductor" name="id">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>
                    <div class="mb-3">
                        <label for="licencia" class="form-label">Licencia</label>
                        <input type="text" class="form-control" id="licencia" name="licencia" required>
                    </div>
                    <div class="mb-3">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="telefono" name="telefono" required>
                    </div>
                    <div class="mb-3">
                        <label for="id_bus" class="form-label">Bus Asignado</label>
                        <select class="form-control" id="id_bus" name="id_bus">
                            <option value="">Seleccionar Bus</option>
                            <?php
                            $sql_buses = "SELECT id_bus, placa, modelo FROM buses";
                            $result_buses = $conn->query($sql_buses);
                            while ($bus = $result_buses->fetch_assoc()) {
                                echo "<option value='{$bus['id_bus']}'>{$bus['placa']} - {$bus['modelo']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal para agregar nuevo conductor -->
<div class="modal fade" id="conductorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Agregar Nuevo Conductor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevoConductor" method="POST">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>
                    <div class="mb-3">
                        <label for="licencia" class="form-label">Licencia</label>
                        <input type="text" class="form-control" id="licencia" name="licencia" required>
                    </div>
                    <div class="mb-3">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="telefono" name="telefono" required>
                    </div>
                    <div class="mb-3">
                        <label for="id_bus" class="form-label">Bus Asignado</label>
                        <select class="form-control" id="id_bus" name="id_bus">
                            <option value="">Seleccionar Bus</option>
                            <?php
                            $sql_buses = "SELECT id_bus, placa, modelo FROM buses";
                            $result_buses = $conn->query($sql_buses);
                            while ($bus = $result_buses->fetch_assoc()) {
                                echo "<option value='{$bus['id_bus']}'>{$bus['placa']} - {$bus['modelo']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal para editar usuario -->
<div class="modal fade" id="editUsuarioModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formEditarUsuario" method="POST">
                    <input type="hidden" id="id_usuario" name="id">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>
                    <div class="mb-3">
                        <label for="correo" class="form-label">Correo</label>
                        <input type="email" class="form-control" id="correo" name="correo" required>
                    </div>
                    <div class="mb-3">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="telefono" name="telefono" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
d


    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
   

    <script>
function cambiarEstadoReserva(id, estado) {
    if (confirm('¿Está seguro de cambiar el estado de la reserva?')) {
        $.ajax({
            url: 'admin_sections/procesar_reserva.php',
            type: 'POST',
            data: {
                action: 'cambiarEstado',
                id: id,
                estado: estado
            },
            success: function(response) {
                try {
                    const result = JSON.parse(response);
                    if (result.status === 'success') {
                        loadSection('reservas'); // Recarga solo la sección de reservas
                    } else {
                        alert('Error al cambiar el estado de la reserva');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Error al procesar la respuesta del servidor');
                }
            },
            error: function() {
                alert('Error al comunicarse con el servidor');
            }
        });
    }
}

function eliminarReserva(id) {
    if (confirm('¿Está seguro de eliminar esta reserva?')) {
        $.ajax({
            url: 'admin_sections/procesar_reserva.php',
            type: 'POST',
            data: {
                action: 'eliminar',
                id: id
            },
            success: function(response) {
                try {
                    const result = JSON.parse(response);
                    if (result.status === 'success') {
                        loadSection('reservas'); // Recarga solo la sección de reservas
                    } else {
                        alert('Error al eliminar la reserva');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Error al procesar la respuesta del servidor');
                }
            },
            error: function() {
                alert('Error al comunicarse con el servidor');
            }
        });
    }
}
</script>


    <script>

$(document).ready(function() {
    // Manejar el envío del formulario de nuevo conductor
    $('#formNuevoConductor').on('submit', function(e) {
    e.preventDefault();
    
    $.ajax({
        url: 'admin_sections/procesar_conductor.php',
        type: 'POST',
        data: $(this).serialize() + '&action=crear',
        dataType: 'json', 
        success: function(result) {
            if (result.status === 'success') {
                alert('Conductor registrado exitosamente');
                $('#conductorModal').modal('hide');
                location.reload();
            } else {
                alert('Error al registrar el conductor: ' + result.message);
            }
        },
        error: function(xhr, status, error) {
            console.error('Full server response:', xhr.responseText);
            alert('Error al comunicarse con el servidor: ' + xhr.responseText);
        }
    });
});

    // Función para editar conductor
    window.editarConductor = function(id) {
        $.ajax({
            url: 'admin_sections/obtener_conductor.php',
            type: 'POST',
            data: { id: id },
            success: function(response) {
                try {
                    const conductor = JSON.parse(response);
                    $('#editConductorModal #id_conductor').val(conductor.id_conductor);
                    $('#editConductorModal #nombre').val(conductor.nombre);
                    $('#editConductorModal #licencia').val(conductor.licencia);
                    $('#editConductorModal #telefono').val(conductor.telefono);
                    $('#editConductorModal #id_bus').val(conductor.id_bus);
                    $('#editConductorModal').modal('show');
                } catch (error) {
                    console.error('Error al parsear la respuesta:', error);
                    alert('Error al obtener los datos del conductor');
                }
            },
            error: function() {
                alert('Error al comunicarse con el servidor');
            }
        });
    };
});

$(document).ready(function() {
    // Manejar el envío del formulario de nuevo bus
    $('#formNuevoBus').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: 'admin_sections/procesar_bus.php',
            type: 'POST',
            data: $(this).serialize() + '&action=crear',
            success: function(response) {
                try {
                    const result = JSON.parse(response);
                    if (result.status === 'success') {
                        alert('Bus registrado exitosamente');
                        $('#busModal').modal('hide');
                        location.reload();
                    } else {
                        alert('Error al registrar el bus: ' + result.message);
                    }
                } catch (error) {
                    console.error('Error en la respuesta:', response);
                    alert('Error al procesar la respuesta del servidor');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error en la petición:', error);
                alert('Error al comunicarse con el servidor');
            }
        });
    });
});

console.log(document.getElementById("agregarBusModal"));

$(document).ready(function() {
    // Manejar el envío del formulario de nueva ruta
    $('#formNuevaRuta').on('submit', function(e) {
        e.preventDefault(); // Prevenir el envío tradicional del formulario
        
        $.ajax({
            url: 'admin_sections/procesar_ruta.php',
            type: 'POST',
            data: $(this).serialize() + '&action=crear',
            success: function(response) {
                try {
                    const result = JSON.parse(response);
                    if (result.status === 'success') {
                        alert('Ruta creada exitosamente');
                        $('#rutaModal').modal('hide');
                        location.reload();
                    } else {
                        alert('Error al crear la ruta: ' + result.message);
                    }
                } catch (error) {
                    console.error('Error en la respuesta:', response);
                    alert('Error al procesar la respuesta del servidor');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error en la petición:', error);
                alert('Error al comunicarse con el servidor');
            }
        });
    });
});

        document.addEventListener('DOMContentLoaded', function() {
            // Cargar la sección de rutas por defecto
            loadSection('rutas');

            // Manejar clicks en la navegación
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    if (this.dataset.section) {
                        e.preventDefault();
                        loadSection(this.dataset.section);
                    }
                });
            });
        });

        function loadSection(section) {
            fetch(`admin_sections/${section}.php`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('contentSection').innerHTML = html;
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }
    </script>
    <script>
    function editarRuta(id) {
        $.ajax({
            url: 'admin_sections/obtener_ruta.php',
            type: 'POST',
            data: { id: id },
            success: function(response) {
                const ruta = JSON.parse(response);
            $('#editRutaModal').modal('show');
                $('#editRutaModal #id').val(ruta.id_ruta);
                $('#editRutaModal #origen').val(ruta.origen);
                $('#editRutaModal #destino').val(ruta.destino);
                $('#editRutaModal #horario').val(ruta.horario);
                $('#editRutaModal #precio').val(ruta.precio);
                $('#editRutaModal').modal('show');
            }
        });
    }   function actualizarRuta() {
        const formData = new FormData(document.getElementById('formEditarRuta'));
        
        $.ajax({
            url: 'admin_sections/obtener_ruta.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $('#editRutaModal').modal('hide');
                    location.reload();
                } else {
                    alert('Error al actualizar la ruta');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error:', error);
                alert('Ocurrió un error al actualizar la ruta');
            }
        });
    }

    function eliminarRuta(id) {
        if (confirm('¿Está seguro de eliminar esta ruta?')) {
            $.ajax({
                url: 'admin_sections/procesar_ruta.php',
                type: 'POST',
                data: {
                    action: 'eliminar',
                    id: id
                },
                success: function(response) {
                    const result = JSON.parse(response);
                    if (result.status === 'success') {
                        location.reload();
                    } else {
                        alert('Error al eliminar la ruta');
                    }
                }
            });
        }
    }

    function cambiarEstado(id, estado) {
        $.ajax({
            url: 'admin_sections/procesar_boleto.php',
            type: 'POST',
            data: {
                action: 'cambiarEstado',
                id: id,
                estado: estado
            },
            success: function(response) {
                const result = JSON.parse(response);
                if (result.status === 'success') {
                    location.reload();
                } else {
                    alert('Error al cambiar el estado del boleto');
                }
            }
        });
    }

    function eliminarBus(id) {
        if (confirm('¿Está seguro de eliminar este bus?')) {
            $.ajax({
                url: 'admin_sections/procesar_bus.php',
                type: 'POST',
                data: {
                    action: 'eliminar',
                    id: id
                },
                success: function(response) {
                    const result = JSON.parse(response);
                    if (result.status === 'success') {
                        location.reload();
                    } else {
                        alert('Error al eliminar el bus');
                    }
                }
            });
        }
    }

    function eliminarConductor(id) {
        if (confirm('¿Está seguro de eliminar este conductor?')) {
            $.ajax({
                url: 'admin_sections/procesar_conductor.php',
                type: 'POST',
                data: {
                    action: 'eliminar',
                    id: id
                },
                success: function(response) {
                    const result = JSON.parse(response);
                    if (result.status === 'success') {
                        location.reload();
                    } else {
                        alert('Error al eliminar el conductor');
                    }
                }
            });
        }
    }

    function eliminarUsuario(id) {
        if (confirm('¿Está seguro de eliminar este usuario?')) {
            $.ajax({
                url: 'admin_sections/procesar_usuario.php',
                type: 'POST',
                data: {
                    action: 'eliminar',
                    id: id
                },
                success: function(response) {
                    const result = JSON.parse(response);
                    if (result.status === 'success') {
                        location.reload();
                    } else {
                        alert('Error al eliminar el usuario');
                    }
                }
            });
        }
    }
</script>

<script>
function editarBus(id) {
    $.ajax({
        url: 'admin_sections/obtener_bus.php',
        type: 'POST',
        data: { id: id },
        success: function(response) {
            try {
                const bus = JSON.parse(response);
                $('#editBusModal #id_bus').val(bus.id_bus);
                $('#editBusModal #placa').val(bus.placa);
                $('#editBusModal #modelo').val(bus.modelo);
                $('#editBusModal #capacidad').val(bus.capacidad);
                $('#editBusModal').modal('show');
            } catch (error) {
                console.error('Error al parsear la respuesta:', error);
                alert('Error al obtener los datos del bus');
            }
        },
        error: function() {
            alert('Error al comunicarse con el servidor');
        }
    });
}

function editarUsuario(id) {
    $.ajax({
        url: 'admin_sections/obtener_usuario.php',
        type: 'POST',
        data: { id: id },
        success: function(response) {
            try {
                const usuario = JSON.parse(response);
                $('#editUsuarioModal #id_usuario').val(usuario.id_usuario);
                $('#editUsuarioModal #nombre').val(usuario.nombre);
                $('#editUsuarioModal #correo').val(usuario.correo);
                $('#editUsuarioModal #telefono').val(usuario.telefono);
                $('#editUsuarioModal').modal('show');
            } catch (error) {
                console.error('Error al parsear la respuesta:', error);
                alert('Error al obtener los datos del usuario');
            }
        },
        error: function() {
            alert('Error al comunicarse con el servidor');
        }
    });
}
</script>
<script src="admin_sections/js/rutas.js"></script>
<script src="admin_sections/js/boletos.js"></script>
<script src="admin_sections/js/buses.js"></script>
<script src="admin_sections/js/conductores.js"></script>
<script src="admin_sections/js/usuarios.js"></script>
</body>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

</html>