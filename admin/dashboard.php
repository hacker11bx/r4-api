<?php
// File: admin/dashboard.php (Ahora muestra datos de una rifa específica)
require_once 'auth.php';
require_once '../config/database.php';

// Obtiene el ID de la rifa desde la URL. Si no existe, redirige a la lista de rifas.
$raffle_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$raffle_id) {
    header('Location: raffles.php');
    exit;
}

// Obtiene el nombre de la rifa para mostrarlo en el título.
$stmt = $pdo->prepare("SELECT name FROM raffles WHERE id = ?");
$stmt->execute([$raffle_id]);
$raffle = $stmt->fetch(PDO::FETCH_ASSOC);
$raffle_name = $raffle ? $raffle['name'] : 'Rifa Desconocida';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= htmlspecialchars($raffle_name) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="stylesheet" href="../assets/css/admin.css">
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
                    <li class="nav-item"><a class="nav-link" href="registrobot.php">Logs de Notificaciones</a></li>
                    <li class="nav-item"><a class="nav-link" href="buscador.php">Buscador de tickets</a></li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><span class="navbar-text me-3">Bienvenido, <?= htmlspecialchars($_SESSION['admin_username']) ?></span></li>
                    <li class="nav-item"><a class="btn btn-outline-light" href="logout.php">Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Dashboard: <?= htmlspecialchars($raffle_name) ?></h3>
            <a href="raffles.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Volver a Mis Rifas</a>
        </div>
        
        <!-- Estadísticas del Dashboard -->
        <div class="row">
            <div class="col-12 mb-3">
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-primary filter-btn" data-filter="day">Hoy</button>
                    <button type="button" class="btn btn-outline-primary filter-btn" data-filter="week">Semana</button>
                    <button type="button" class="btn btn-outline-primary filter-btn" data-filter="month">Mes</button>
                </div>
            </div>
            <!-- Tarjetas de Estadísticas -->
            <div class="col-lg-3 col-md-6 mb-4"><div class="card text-white bg-success h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><h5 class="card-title fs-4" id="revenue-stat">$0</h5><p class="card-text">Ingresos</p></div><i class="fa-solid fa-dollar-sign card-icon"></i></div></div></div>
            <div class="col-lg-3 col-md-6 mb-4"><div class="card text-white bg-primary h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><h5 class="card-title fs-4" id="sales-count-stat">0</h5><p class="card-text">Ventas Aprobadas</p></div><i class="fa-solid fa-check-circle card-icon"></i></div></div></div>
            <div class="col-lg-3 col-md-6 mb-4"><div class="card text-white bg-warning h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><h5 class="card-title fs-4" id="pending-count-stat">0</h5><p class="card-text">Ventas Pendientes</p></div><i class="fa-solid fa-hourglass-half card-icon"></i></div></div></div>
            <div class="col-lg-3 col-md-6 mb-4"><div class="card text-white bg-info h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><h5 class="card-title fs-4" id="sold-stat">0 / 0</h5><p class="card-text">Vendidos / Disp.</p></div><i class="fa-solid fa-ticket card-icon"></i></div></div></div>
        </div>

        <!-- Tabla de Ventas -->
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="mb-0">Gestión de Ventas</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Cédula</th>
                                <th>Contacto</th>
                                <th>Números</th>
                                <th>Total</th>
                                <!-- CAMBIO: Nueva columna para el comprobante -->
                                <th>Comprobante</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="sales-table-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!-- ================================================================= -->
<!-- NUEVO: Modal para Ver y Editar Detalles de la Venta -->
<!-- ================================================================= -->
<div class="modal fade" id="sale-details-modal" tabindex="-1" aria-labelledby="saleDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="saleDetailsModalLabel">Detalles de la Venta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- El contenido se cargará aquí con JavaScript -->
                <div id="modal-loader" class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
                <div id="modal-content-container" class="d-none">
                    <!-- Aquí se mostrará el formulario de edición -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" id="save-sale-changes-btn">Guardar Cambios</button>
            </div>
        </div>
    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
</body>
</html>
