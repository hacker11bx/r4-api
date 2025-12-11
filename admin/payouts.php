<?php
// File: admin/payouts.php (NUEVO ARCHIVO)
// Panel para gestionar y registrar los pagos a los vendedores.

require_once 'auth.php';
require_once '../config/database.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Pagos a Vendedores</title>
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
        <h3 class="mb-4">Pagos a Vendedores</h3>
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted">Desde aquí puedes ver el saldo actual de cada vendedor y registrar los pagos que realizas para liquidar sus comisiones.</p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Vendedor</th>
                                <th>Saldo Actual (Caja)</th>
                                <th>Comisiones Pendientes</th>
                                <th>Total Pagado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="payouts-table-body">
                            </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="payout-modal" tabindex="-1" aria-labelledby="payoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="payoutModalLabel">Registrar Pago para <span id="vendor-name-modal"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="payout-form">
                        <input type="hidden" id="payout-vendor-id" name="vendor_id">
                        <div class="mb-3">
                            <label for="payout-amount" class="form-label">Monto a Pagar</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" class="form-control" id="payout-amount" name="amount" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="payout-notes" class="form-label">Notas (Opcional)</label>
                            <textarea class="form-control" id="payout-notes" name="notes" rows="3" placeholder="Ej: Pago por Nequi, liquidación de agosto."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="save-payout-btn">Confirmar Pago</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
</body>
</html>