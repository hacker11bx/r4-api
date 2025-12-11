<?php
// File: vendedor/new_sale.php (VERSIÓN COMPLETA Y MEJORADA)
// Formulario para que el vendedor registre una venta directa.

require_once 'auth.php';
require_once '../config/database.php';

$vendor_username = $_SESSION['vendor_username'];

try {
    // Obtenemos las rifas activas para el selector inicial
    $stmt_raffles = $pdo->query("SELECT id, name FROM raffles WHERE status = 'active' ORDER BY name ASC");
    $active_raffles = $stmt_raffles->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error al cargar las rifas disponibles.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Nueva Venta - Panel de Vendedor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/style.css"> 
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
                    <li class="nav-item"><a class="nav-link" href="payouts.php">Mis Pagos</a></li>
                    <li class="nav-item"><a class="nav-link active" href="new_sale.php">Registrar Venta</a></li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><span class="navbar-text me-3">Bienvenido, <?= htmlspecialchars($vendor_username) ?></span></li>
                    <li class="nav-item"><a class="btn btn-outline-light" href="logout.php">Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h3 class="mb-4">Registrar Nueva Venta</h3>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <label for="raffle-selector" class="form-label fw-bold">Paso 1: Selecciona la Rifa</label>
                <select id="raffle-selector" class="form-select">
                    <option value="">-- Elige una rifa para empezar --</option>
                    <?php foreach ($active_raffles as $raffle): ?>
                        <option value="<?= $raffle['id'] ?>"><?= htmlspecialchars($raffle['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div id="sale-registration-area" class="d-none">
            
            <div class="controls-container bg-light p-3 rounded-pill shadow-sm mb-4">
                <div class="control-buttons">
                    <button class="btn btn-outline-secondary btn-circle" data-bs-toggle="modal" data-bs-target="#luckModal" title="Número al azar"><i class="fa-solid fa-wand-magic-sparkles"></i></button>
                    <button class="btn btn-outline-secondary btn-circle" data-bs-toggle="modal" data-bs-target="#searchModal" title="Buscar número"><i class="fa-solid fa-search"></i></button>
                </div>
            </div>

            <nav class="mb-4">
                <div id="range-pagination-container" class="range-pagination-container">
                    <button id="scroll-left-btn" class="scroll-btn left" style="display: none;"><i class="fa-solid fa-chevron-left"></i></button>
                    <div id="range-pagination" class="range-pagination"></div>
                    <button id="scroll-right-btn" class="scroll-btn right" style="display: none;"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </nav>
            
            
            <div id="numbers-loader" class="text-center p-4" style="display: none;">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-2">Cargando tu inventario de números...</p>
            </div>
            <main id="numbers-grid" class="number-grid" style="min-height: 200px;"></main>
            <nav class="mt-4"><ul id="pagination" class="pagination justify-content-center flex-wrap"></ul></nav>

            <!-- INICIO DEL CÓDIGO AÑADIDO -->
            <div id="selected-numbers-panel" class="card shadow-sm mt-4 d-none">
                <div class="card-body">
                    <h6 class="card-title">Números Seleccionados (<span id="selected-count-total">0</span>)</h6>
                    <div id="selected-numbers-display" class="d-flex flex-wrap gap-2">
                    </div>
                </div>
            </div>
            <!-- FIN DEL CÓDIGO AÑADIDO -->
            
            <div class="card shadow-sm mt-4">
                <div class="card-body">
                    <h5 class="card-title">Paso 3: Ingresa los Datos del Cliente</h5>
                    <form id="new-sale-form">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="client_name" class="form-label">Nombre Completo</label>
                                <input type="text" id="client_name" name="client_name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="client_phone" class="form-label">Teléfono</label>
                                <input type="tel" id="client_phone" name="client_phone" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="client_email" class="form-label">Correo Electrónico (Opcional)</label>
                            <input type="email" id="client_email" name="client_email" class="form-control">
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <strong>Números seleccionados:</strong> <span id="selected-count" class="badge bg-primary fs-6">0</span><br>
                                <small id="min-purchase-info" class="text-muted"></small>
                            </div>
                            <button type="submit" id="submit-sale-btn" class="btn btn-success btn-lg">
                                <i class="fa-solid fa-check me-2"></i>Finalizar y Registrar Venta
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="luckModal" tabindex="-1" aria-labelledby="luckModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="luckModalLabel"><i class="fa-solid fa-clover me-2 text-success"></i>Panel de la Suerte</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p>Selecciona números al azar de tu inventario disponible.</p>
                    <div class="input-group mb-3">
                        <input type="number" id="random-quantity" class="form-control" value="1" min="1">
                        <button id="random-button" class="btn btn-primary"><i class="fa-solid fa-dice-d6 me-2"></i>Elegir</button>
                    </div>
                    <div id="luck-modal-selected-numbers" class="d-flex flex-wrap gap-2 justify-content-center my-3"></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="searchModalLabel"><i class="fa-solid fa-search me-2 text-primary"></i>Buscar Número en tu Inventario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body py-4">
                    <input type="number" id="search-input" class="form-control form-control-lg text-center" placeholder="Escribe un número...">
                    <div id="search-result" class="mt-3"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/vendor.js"></script>
</body>
</html>