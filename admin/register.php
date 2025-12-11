<?php
// File: admin/register.php
require_once 'auth.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Registrar Usuario</title>
    
    <!-- Rutas Corregidas -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    
    <!-- Esta ruta está bien -->
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php">Panel de Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#admin-nav"><span class="navbar-toggler-icon"></span></button>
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
                    <li class="nav-item"><a class="btn btn-outline-light" href="logout.php">Cerrar Sesión <i class="fa-solid fa-sign-out-alt ms-1"></i></a></li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header"><h5 class="mb-0">Registrar Nuevo Administrador</h5></div>
                    <div class="card-body">
                        <form id="register-form">
                            <div class="mb-3"><label for="username" class="form-label">Nombre de Usuario</label><input type="text" class="form-control" name="username" required></div>
                            <div class="mb-3"><label for="password" class="form-label">Contraseña</label><input type="password" class="form-control" name="password" required></div>
                            <button type="submit" class="btn btn-success">Registrar Admin</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
</body>
</html>