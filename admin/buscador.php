<?php
require_once 'auth.php'; // Verifica que el admin esté logueado
require_once '../config/database.php'; // Importa la conexión $pdo

// Ya no se crea una conexión $conn con mysqli
// La variable $pdo ya está disponible desde el archivo anterior.

$raffles = [];
$sql = "SELECT id, name FROM raffles ORDER BY created_at DESC";

try {
    // 1. Usar $pdo para la consulta
    $stmt = $pdo->query($sql);
    
    // 2. Obtener los resultados en formato PDO
    $raffles = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Manejo de error en caso de que falle la carga de rifas
    die("Error al cargar las rifas: " . $e->getMessage());
}
// 3. No se necesita $conn->close()
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscador de Boletos - Admin</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .result-card { margin-top: 20px; border: 1px solid #ddd; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .result-card .card-header { background-color: #f7f7f7; font-weight: bold; }
        .result-card .list-group-item { border: none; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="raffles.php">Panel de Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#admin-nav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="admin-nav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="raffles.php">Mis Rifas</a></li>
                    <li class="nav-item"><a class="nav-link" href="reports.php">Reportes</a></li> 
                </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><span class="navbar-text me-3">Bienvenido, <?= htmlspecialchars($_SESSION['admin_username']) ?></span></li>
                    <li class="nav-item"><a class="btn btn-outline-light" href="logout.php">Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid">
        <div class="row">
            <main role="main" class="col-md-12 ml-sm-auto col-lg-12 px-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Buscador de Boletos</h1>
                </div>

                <form id="search-form" class="form-inline">
                    <div class="form-group mb-2 mr-sm-3">
                        <label for="raffle_id" class="sr-only">Seleccionar Rifa</label>
                        <select class="form-control" id="raffle_id" name="raffle_id" required>
                            <option value="">-- Selecciona una Rifa --</option>
                            <?php foreach ($raffles as $raffle): ?>
                                <option value="<?php echo htmlspecialchars($raffle['id']); ?>">
                                    <?php echo htmlspecialchars($raffle['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group mb-2 mr-sm-3">
                        <label for="ticket_number" class="sr-only">Número de Boleto</label>
                        <input type="number" class="form-control" id="ticket_number" name="ticket_number" placeholder="Número de Boleto" required>
                    </div>
                    <button type="submit" class="btn btn-primary mb-2">Buscar</button>
                </form>

                <div id="result-container" class="mt-4"></div>
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script>
    $(document).ready(function() {
        // Cuando se envía el formulario
        $('#search-form').on('submit', function(e) {
            e.preventDefault(); // Evita que la página se recargue
            
            var raffleId = $('#raffle_id').val();
            var ticketNumber = $('#ticket_number').val();
            var resultContainer = $('#result-container');

            // Validación simple en el frontend
            if (!raffleId || ticketNumber === '') {
                resultContainer.html('<div class="alert alert-warning">Por favor, selecciona una rifa y escribe un número de boleto.</div>');
                return;
            }

            resultContainer.html('<p class="text-info">Buscando...</p>');

            // Petición AJAX a nuestro backend
            $.ajax({
                url: 'ajaxbuscador.php', // El archivo que procesa la búsqueda
                type: 'POST',
                data: { 
                    raffle_id: raffleId, 
                    ticket_number: ticketNumber 
                },
                dataType: 'json', // Esperamos una respuesta en formato JSON
                
                success: function(response) {
                    // Si el backend dice que todo salió bien
                    if (response.success) {
                        var ticket = response.data;
                        var statusClass = 'badge-secondary'; // Clase por defecto
                        if (ticket.status === 'Aprobado') {
                            statusClass = 'badge-success';
                        } else if (ticket.status === 'Pendiente') {
                            statusClass = 'badge-warning';
                        } else if (ticket.status === 'Rechazado') {
                            statusClass = 'badge-danger';
                        }
                        
                        // Construimos la tarjeta de resultados
                        var resultHtml = `
                            <div class="card result-card">
                                <div class="card-header">Boleto #${ticket.number} - Rifa: ${$('#raffle_id option:selected').text()}</div>
                                <div class="card-body">
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item"><strong>Cliente:</strong> ${ticket.customer_name} ${ticket.customer_lastname}</li>
                                        <li class="list-group-item"><strong>Teléfono:</strong> ${ticket.customer_phone}</li>
                                        <li class="list-group-item"><strong>Ubicación:</strong> ${ticket.customer_city}</li>
                                        <li class="list-group-item"><strong>Fecha de Compra:</strong> ${ticket.created_at}</li>
                                        <li class="list-group-item"><strong>Estado de Venta:</strong> <span class="badge ${statusClass}">${ticket.status}</span></li>
                                    </ul>
                                </div>
                            </div>`;
                        resultContainer.html(resultHtml);
                    } else {
                        // Si el backend devuelve success: false
                        resultContainer.html('<div class="alert alert-danger">' + response.message + '</div>');
                    }
                },
                error: function() {
                    // Esta es la alerta que estabas viendo.
                    // Se activa si ajaxbuscador.php falla con un error 500
                    // o no devuelve un JSON válido.
                    resultContainer.html('<div class="alert alert-danger">Error de conexión. Por favor, intenta de nuevo. Revisa la pestaña "Network" en las herramientas de desarrollador (F12) para más detalles.</div>');
                }
            });
        });
    });
    </script>
</body>
</html>