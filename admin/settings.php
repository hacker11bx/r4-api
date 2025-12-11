<?php
// File: admin/settings.php
require_once 'auth.php';
require_once '../config/database.php';

// Obtiene la configuración actual de la rifa activa para pre-rellenar el formulario.
$stmt = $pdo->query("SELECT * FROM raffles WHERE is_active = 1 LIMIT 1");
$raffle = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Configuración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php">Panel de Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#admin-nav"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="admin-nav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Ventas</a></li>
                    <li class="nav-item"><a class="nav-link active" href="settings.php">Configuración</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Registrar Admin</a></li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><span class="navbar-text me-3">Bienvenido, <?= htmlspecialchars($_SESSION['admin_username']) ?></span></li>
                    <li class="nav-item"><a class="btn btn-outline-light" href="logout.php">Cerrar Sesión <i class="fa-solid fa-sign-out-alt ms-1"></i></a></li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-4">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="mb-0">Configuración de la Rifa Activa</h5></div>
            <div class="card-body">
                <form id="settings-form">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nombre de la Rifa</label>
                        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($raffle['name'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Descripción</label>
                        <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($raffle['description'] ?? '') ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="ticket_price" class="form-label">Precio del Boleto</label>
                            <input type="number" step="0.01" class="form-control" name="ticket_price" value="<?= htmlspecialchars($raffle['ticket_price'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="min_purchase" class="form-label">Mínimo de Boletos por Compra</label>
                            <input type="number" class="form-control" name="min_purchase" value="<?= htmlspecialchars($raffle['min_purchase'] ?? '1') ?>" min="1" required>
                        </div>
                    </div>
                    <!-- CAMBIO: Se añade el campo para los números bloqueados -->
                    <div class="mb-3">
                        <label for="blocked_numbers" class="form-label">Números Reservados por el Administrador</label>
                        <textarea class="form-control" name="blocked_numbers" id="blocked_numbers" rows="4" placeholder="Escribe los números separados por comas, por ejemplo: 0001,0007,1234"><?= htmlspecialchars($raffle['blocked_numbers'] ?? '') ?></textarea>
                        <div class="form-text">Estos números aparecerán como no disponibles para el público.</div>
                    </div>
                    <div class="alert alert-warning"><strong>Atención:</strong> Cambiar cifras o total de boletos son acciones complejas que se añadirán en futuras versiones.</div>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
</body>
</html>
