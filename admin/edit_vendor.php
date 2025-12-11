<?php
// File: admin/edit_vendor.php (NUEVO ARCHIVO)
// Formulario para crear o editar un vendedor.

require_once 'auth.php';
require_once '../config/database.php';
// Determina si estamos editando un vendedor existente o creando uno nuevo.
$vendor_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$page_title = $vendor_id ? 'Editar Vendedor' : 'Crear Nuevo Vendedor';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?= $page_title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="raffles.php">Panel de Admin</a>
             <div class="collapse navbar-collapse" id="admin-nav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="raffles.php">Mis Rifas</a></li>
                    <li class="nav-item"><a class="nav-link active" href="vendors.php">Vendedores</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Registrar Admin</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h3 id="form-title"><?= $page_title ?></h3>
        <div class="card shadow-sm">
            <div class="card-body">
                <form id="vendor-form">
                    <input type="hidden" name="vendor_id" id="vendor_id" value="<?= $vendor_id ?: '' ?>">

                    <h5><i class="fa-solid fa-user me-2"></i>Datos Personales</h5>
                    <hr>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">Nombre</label>
                            <input type="text" class="form-control" name="first_name" id="first_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Apellido</label>
                            <input type="text" class="form-control" name="last_name" id="last_name" required>
                        </div>
                    </div>
                     <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Correo Electrónico</label>
                            <input type="email" class="form-control" name="email" id="email" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" name="phone" id="phone">
                        </div>
                    </div>

                    <h5 class="mt-4"><i class="fa-solid fa-key me-2"></i>Datos de Acceso</h5>
                    <hr>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Nombre de Usuario</label>
                            <input type="text" class="form-control" name="username" id="username" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" name="password" id="password" <?= $vendor_id ? '' : 'required' ?>>
                            <div class="form-text"><?= $vendor_id ? 'Déjalo en blanco para no cambiar la contraseña.' : 'La contraseña es obligatoria para nuevos vendedores.' ?></div>
                        </div>
                    </div>

                    <h5 class="mt-4"><i class="fa-solid fa-cog me-2"></i>Configuración del Vendedor</h5>
                    <hr>
                    <div class="row">
                         <div class="col-md-6 mb-3">
                            <label for="unique_code" class="form-label">Código Único de Referido</label>
                            <input type="text" class="form-control" name="unique_code" id="unique_code">
                            <div class="form-text">Si se deja en blanco, se generará uno automáticamente.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Estado</label>
                            <select name="status" id="status" class="form-select">
                                <option value="active">Activo</option>
                                <option value="inactive">Inactivo</option>
                            </select>
                        </div>
                    </div>

                    <h5 class="mt-4"><i class="fa-solid fa-percent me-2"></i>Comisión Individual (Opcional)</h5>
                    <hr>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="commission_type" class="form-label">Tipo de Comisión</label>
                            <select name="commission_type" id="commission_type" class="form-select">
                                <option value="">Usar Configuración General (Por defecto)</option>
                                <option value="percentage">Porcentaje (%)</option>
                                <option value="fixed">Monto Fijo</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="commission_value" class="form-label">Valor de la Comisión</label>
                            <input type="number" step="0.01" class="form-control" name="commission_value" id="commission_value" placeholder="Ej: 10 para 10% o 1500 para $1500">
                        </div>
                    </div>

                    <h5 class="mt-4"><i class="fa-solid fa-plus-square me-2"></i>Campos Personalizados</h5>
                    <hr>
                    <div id="custom-fields-container">
                    </div>
                    <button type="button" id="add-custom-field-btn" class="btn btn-sm btn-outline-secondary mt-2">
                        <i class="fa-solid fa-plus me-1"></i> Añadir Campo (Ej: Cédula, Ciudad)
                    </button>
                    
                    <h5 class="mt-4"><i class="fa-solid fa-th-large me-2"></i>Asignación de Números por Rifa</h5>
                    <hr>
                    <div class="form-check form-switch mb-3">
    <input class="form-check-input" type="checkbox" role="switch" id="restrict_to_assigned_numbers" name="restrict_to_assigned_numbers">
    <label class="form-check-label" for="restrict_to_assigned_numbers">
        <strong>Restringir a este vendedor a vender únicamente los números asignados.</strong>
    </label>
    <div class="form-text">Si esta opción está desactivada, el vendedor podrá vender cualquier número disponible de cualquier rifa.</div>
</div>
                    <div class="row">
                        <div class="col-md-6">
                            <label for="assignment-raffle-selector" class="form-label">Selecciona una Rifa para Gestionar</label>
                            <select id="assignment-raffle-selector" class="form-select">
                                <option value="">-- Elige una rifa --</option>
                                <?php
                                // Pequeño script PHP para cargar todas las rifas en el selector
                                $stmt_raffles = $pdo->query("SELECT id, name FROM raffles ORDER BY name ASC");
                                while ($raffle = $stmt_raffles->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value=\"{$raffle['id']}\">" . htmlspecialchars($raffle['name']) . "</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6 align-self-end">
                            <button type="button" id="manage-numbers-btn" class="btn btn-outline-primary w-100" disabled>
                                <i class="fa-solid fa-cogs me-2"></i>Gestionar Números
                            </button>
                        </div>
                    </div>
                    <div id="assignment-summary" class="mt-2 text-muted"></div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">Guardar Vendedor</button>
                        <a href="vendors.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="assignment-modal" tabindex="-1" style="--bs-modal-width: 95vw;">
        <div class="modal-dialog modal-fullscreen-lg-down modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="assignment-modal-title">Gestionar Números</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-tabs" id="assignment-tabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="manual-tab" data-bs-toggle="tab" data-bs-target="#manual-panel" type="button">Selección Manual</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="range-tab" data-bs-toggle="tab" data-bs-target="#range-panel" type="button">Por Rango</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="random-tab" data-bs-toggle="tab" data-bs-target="#random-panel" type="button">Aleatorio</button>
                        </li>
                    </ul>
                    <div class="tab-content pt-3">
                        <div class="tab-pane fade show active" id="manual-panel">
                            <div id="assignment-grid-loader" class="text-center p-5"><div class="spinner-border"></div></div>
                            <div id="assignment-grid" class="number-grid" style="grid-template-columns: repeat(auto-fill, minmax(70px, 1fr));"></div>
                        </div>
                        <div class="tab-pane fade" id="range-panel">
                            <p>Selecciona todos los números disponibles dentro de un rango.</p>
                            <div class="input-group">
                                <input type="number" id="range-start" class="form-control" placeholder="Desde">
                                <input type="number" id="range-end" class="form-control" placeholder="Hasta">
                                <button class="btn btn-primary" id="assign-by-range-btn">Asignar Rango</button>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="random-panel">
                            <p>Selecciona una cantidad de números disponibles de forma aleatoria.</p>
                            <div class="input-group">
                                <input type="number" id="random-quantity" class="form-control" placeholder="Cantidad">
                                <button class="btn btn-primary" id="assign-random-btn">Asignar Aleatorios</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
<div>
    <span class="fw-bold">Leyenda:</span>
    <span class="badge bg-light text-dark border">Disponible</span>
    <span class="badge bg-primary">Asignado a este Vendedor</span>
    <span class="badge bg-info text-dark">Seleccionado ahora</span>
    <span class="badge bg-secondary">Asignado a Otro</span>
    <span class="badge bg-danger">Vendido</span>
</div>
                    <div>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-success" id="save-assignments-btn">Guardar Asignaciones</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
</body>
</html>