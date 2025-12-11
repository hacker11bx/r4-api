<?php
// File: admin/edit_raffle.php (Formulario para crear/editar rifas)
require_once 'auth.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Crear/Editar Rifa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
                    
                </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="btn btn-outline-light" href="logout.php">Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h3 id="form-title">Crear Nueva Rifa</h3>
        <div class="card shadow-sm">
            <div class="card-body">
                <form id="raffle-form">
                    <input type="hidden" name="raffle_id" id="raffle_id">

                    <div class="mb-3">
                        <label for="name" class="form-label">Nombre de la Rifa</label>
                        <input type="text" class="form-control" name="name" id="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Descripción</label>
                        <textarea class="form-control" name="description" id="description" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="start_number" class="form-label">Número Inicial</label>
                            <input type="number" class="form-control" name="start_number" id="start_number" value="0" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="end_number" class="form-label">Número Final</label>
                            <input type="number" class="form-control" name="end_number" id="end_number" value="9999" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="digits" class="form-label">Nº de Cifras</label>
                            <input type="number" class="form-control" name="digits" id="digits" value="4" min="1" required>
                        </div>
                    </div>


                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <label for="min_purchase" class="form-label">Mínimo de Compra</label>
                            <input type="number" class="form-control" name="min_purchase" id="min_purchase" value="1" min="1" required>
                        </div>
                    </div>
                    <!-- ========================================================== -->
                    <!-- INICIO DE LA CORRECCIÓN: 'value' del selector simplificado -->
                    <!-- ========================================================== -->
                    <div class="mb-3">
    <label for="enabled_countries" class="form-label">Países Habilitados para Teléfonos</label>
    <select name="enabled_countries[]" id="enabled_countries" class="form-select" multiple size="5">
        
        <option value="VE">Venezuela (+58)</option>
        <option value="CO">Colombia (+57)</option>
        <option value="MX">México (+52)</option>
        <option value="US">Estados Unidos (+1)</option>
        <option value="ES">España (+34)</option>
        <option value="EC">Ecuador (+593)</option>
        <option value="PE">Perú (+51)</option>
        <option value="CL">Chile (+56)</option> <!-- 🇨🇱 Chile agregado -->
    </select>
    <div class="form-text">
        Selecciona los países que aparecerán en el formulario de compra. Usa Ctrl + Clic para seleccionar varios.
    </div>
</div>

                    <!-- ========================================================== -->
                    <!-- FIN DE LA CORRECCIÓN -->
                    <!-- ========================================================== -->
                    <!-- CAMBIO: Se añade el campo para los números reservados -->
                    <!-- CAMBIO: Campo de Precio ahora incluye selección de Moneda -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="ticket_price" class="form-label">Precio del Boleto</label>
                            <input type="number" step="0.01" class="form-control" name="ticket_price" id="ticket_price" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="currency" class="form-label">Moneda</label>
                            <select name="currency" id="currency" class="form-select">
                                <option value="USD">🇺🇸 Dólar (USD)</option>
                                <option value="COP">🇨🇴 Peso Colombiano (COP)</option>
                                <option value="MXN">🇲🇽 Peso Mexicano (MXN)</option>
                                <option value="VES">🇻🇪 Bolívar (VES)</option>
                            </select>
                        </div>
                    </div>
                    <!-- CAMBIO: Nueva sección para configurar Combos -->
                    <div class="mb-3">
                        <label class="form-label">Precios Especiales por Combos (Opcional)</label>
                        <div id="combo-deals-container">
                            <!-- Los campos para los combos se generarán aquí con JavaScript -->
                        </div>
                        <button type="button" id="add-combo-btn" class="btn btn-sm btn-outline-primary mt-2">
                            <i class="fa-solid fa-plus me-1"></i> Añadir Combo
                        </button>
                    </div>

                    <div class="mb-3">
                        <label for="blocked_numbers" class="form-label">Números Reservados por el Administrador</label>
                        <textarea class="form-control" name="blocked_numbers" id="blocked_numbers" rows="4" placeholder="Escribe los números separados por comas, por ejemplo: 0001,0007,1234"></textarea>
                        <div class="form-text">Estos números aparecerán como no disponibles para el público.</div>
                    </div>
                    <div class="mb-3">
                        <label for="search_by_field" class="form-label">Buscar Boletos por</label>
                        <select name="search_by_field" id="search_by_field" class="form-select">
                            <option value="phone">Número de Teléfono</option>
                            <option value="email">Email</option>
                            <option value="both">Teléfono o Email</option>
                        </select>
                        <div class="form-text">Elige qué dato solicitarás al cliente para que pueda buscar sus boletos.</div>
                    </div>

                        <!-- NUEVO: Configuración para la subida de comprobantes adicionales -->
                        <div class="mb-3 p-3 border rounded bg-light">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="allow_extra_proofs" name="allow_extra_proofs">
                                <label class="form-check-label" for="allow_extra_proofs">Permitir que los clientes suban más comprobantes desde su ticket</label>
                            </div>
                            <div id="max-proofs-container" class="d-none">
                                <label for="max_extra_proofs" class="form-label">Cantidad máxima de comprobantes</label>
                                <input type="number" class="form-control" name="max_extra_proofs" id="max_extra_proofs" value="1" min="1">
                                <div class="form-text">Define cuántos archivos en total puede subir un cliente para esta rifa.</div>
                            </div>
                        </div>
                    <!-- NUEVO: Campo para la plantilla de mensaje de WhatsApp -->
                    <div class="mb-3">
                        <label for="whatsapp_message" class="form-label">Plantilla de Mensaje de WhatsApp (Opcional)</label>
                        <textarea class="form-control" name="whatsapp_message" id="whatsapp_message" rows="4" placeholder="Ej: ¡Hola [nombre-cliente]! Gracias por participar en la rifa [nombre-rifa]. Tus números son: [numeros-cliente]."></textarea>
                        <div class="form-text">
                            Crea un mensaje predefinido. Puedes usar estas variables:
                            <strong>[nombre-cliente]</strong>, <strong>[numeros-cliente]</strong>, <strong>[nombre-rifa]</strong>, <strong>[pagina-qr]</strong>.
                        </div>
                    </div>
                    <div class="mb-3 p-3 border rounded bg-light">
    <div class="form-check form-switch mb-2">
        <input class="form-check-input" type="checkbox" role="switch" id="multi_currency_enabled" name="multi_currency_enabled">
        <label class="form-check-label" for="multi_currency_enabled">
            <strong>Activar selector de moneda para clientes</strong>
        </label>
    </div>
    <div id="multi-currency-container" class="d-none">
        <p class="form-text">Define los precios para las monedas alternativas. El precio y moneda por defecto definidos arriba seguirán siendo la opción principal.</p>
        <div id="multi-currency-rows">
            </div>
        <button type="button" id="add-currency-btn" class="btn btn-sm btn-outline-primary mt-2">
            <i class="fa-solid fa-plus me-1"></i> Añadir Moneda
        </button>
    </div>
</div>
<div class="mb-3 p-3 border rounded bg-light">
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" id="show_all_numbers" name="show_all_numbers" checked>
        <label class="form-check-label" for="show_all_numbers">
            <strong>Mostrar todos los números (vendidos, reservados, etc.)</strong>
        </label>
        <div class="form-text">Si se desactiva, la página pública de la rifa solo mostrará los boletos disponibles.</div>
    </div>
</div>

<div class="mb-3">
    <label class="form-label">Campos Personalizados para el Formulario de Compra (Opcional)</label>
    <div id="custom-fields-builder-container">
        </div>
    <button type="button" id="add-custom-field-btn" class="btn btn-sm btn-outline-primary mt-2">
        <i class="fa-solid fa-plus me-1"></i> Añadir Campo
    </button>
</div>
                    <div class="mb-3">
                        <label for="status" class="form-label">Estado</label>
                        <select name="status" id="status" class="form-select">
                            <option value="draft">Borrador (No visible para clientes)</option>
                            <option value="active">Activa (Visible para clientes)</option>
                            <option value="paused">Pausada</option>
                            <option value="finished">Finalizada</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Guardar Rifa</button>
                    <a href="raffles.php" class="btn btn-secondary">Cancelar</a>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/admin.js"></script>
</body>

</html>