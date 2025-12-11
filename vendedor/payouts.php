<?php
// File: vendedor/payouts.php (NUEVO ARCHIVO)
// Muestra el historial de pagos (liquidaciones) recibidos por el vendedor.

require_once 'auth.php'; // Seguridad: solo para vendedores logueados
require_once '../config/database.php';

// Obtenemos el nombre de usuario para el saludo en el menú.
$vendor_username = $_SESSION['vendor_username'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Pagos - Panel de Vendedor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php">Portal de Vendedor</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#vendor-nav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="vendor-nav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Panel</a></li>
                    <li class="nav-item"><a class="nav-link" href="sales.php">Mis Ventas</a></li>
                    <li class="nav-item"><a class="nav-link active" href="payouts.php">Mis Pagos</a></li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><span class="navbar-text me-3">Bienvenido, <?= htmlspecialchars($vendor_username) ?></span></li>
                    <li class="nav-item"><a class="btn btn-outline-light" href="logout.php">Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h3 class="mb-4">Historial de Mis Pagos</h3>
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted">Aquí encontrarás un registro de todas las liquidaciones de comisiones que has recibido.</p>
                <div class="table-responsive">
                    <table id="payouts-table" class="table table-hover align-middle" style="width:100%">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha del Pago</th>
                                <th>Monto Pagado</th>
                                <th>Notas del Administrador</th>
                            </tr>
                        </thead>
                        <tbody>
                            </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="../assets/js/vendor.js"></script>
</body>
</html>