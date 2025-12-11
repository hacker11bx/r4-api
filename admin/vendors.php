<?php
// File: admin/vendors.php (NUEVO ARCHIVO)
// Muestra una tabla con todos los vendedores registrados en el sistema.

require_once 'auth.php'; // Asegura que solo el admin pueda acceder.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Gestión de Vendedores</title>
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
                     <li class="nav-item"><a class="nav-link active" href="raffles.php">Mis Rifas</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Registrar Admin</a></li>
                    <li class="nav-item"><a class="nav-link" href="vendors.php">Vendedores</a></li>
                    <li class="nav-item"><a class="nav-link" href="payouts.php">Pagos</a></li>
                    <li class="nav-item"><a class="nav-link" href="reports.php">Reportes</a></li> 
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
            <h3>Gestión de Vendedores</h3>
            <a href="edit_vendor.php" class="btn btn-primary">
                <i class="fa-solid fa-plus me-2"></i>Crear Nuevo Vendedor
            </a>
        </div>
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Contacto</th>
                                <th>Código Único</th>
                                <th>Estado</th>
                                <th>Comisiones (Pendientes)</th>
                                <th>Saldo (Caja)</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="vendors-table-body">
                            </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
</body>
</html>