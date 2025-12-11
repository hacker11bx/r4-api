<?php
// File: admin/reports.php (Versión Moderna y Avanzada)
require_once 'auth.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Panel de Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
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
                    
                   
                    
                    <li class="nav-item"><a class="nav-link" href="reports.php">Reportes</a></li> 
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <h3>Centro de Reportes</h3>
            <div class="col-12 col-md-4">
                <select id="raffle-filter" class="form-select">
                    <option value="all">Ver todas las rifas</option>
                    </select>
            </div>
        </div>

        <div id="reports-loader" class="text-center p-5">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status"></div>
            <p class="mt-3 text-muted">Generando reportes...</p>
        </div>

        <div id="reports-content" class="d-none">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card text-white bg-primary h-100 shadow">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title fs-2" id="kpi-revenue">$0</h5>
                                <p class="card-text">Ingresos Totales (Aprobados)</p>
                            </div>
                            <i class="fa-solid fa-dollar-sign card-icon"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card text-white bg-success h-100 shadow">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title fs-2" id="kpi-tickets">0</h5>
                                <p class="card-text">Boletos Vendidos</p>
                            </div>
                            <i class="fa-solid fa-ticket card-icon"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card text-white bg-info h-100 shadow">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title fs-2" id="kpi-sales">0</h5>
                                <p class="card-text">Ventas Completadas</p>
                            </div>
                            <i class="fa-solid fa-check-circle card-icon"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-5 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header"><h5 class="mb-0"><i class="fa-solid fa-chart-pie me-2"></i>Ingresos por Moneda</h5></div>
                        <div class="card-body">
                            <div style="height: 200px;" class="d-flex justify-content-center align-items-center">
                                <canvas id="revenue-chart"></canvas>
                            </div>
                            <hr>
                            <div id="revenue-by-currency-list"></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header"><h5 class="mb-0"><i class="fa-solid fa-trophy me-2"></i>Top Compradores (por Boletos)</h5></div>
                        <div class="card-body"><table id="top-buyers-tickets-table" class="table table-hover" style="width:100%"></table></div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12 mb-4">
                     <div class="card shadow-sm h-100">
                        <div class="card-header"><h5 class="mb-0"><i class="fa-solid fa-star me-2"></i>Top Compradores (por Valor Total)</h5></div>
                        <div class="card-body"><table id="top-buyers-value-table" class="table table-hover" style="width:100%"></table></div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/admin.js"></script>
</body>
</html>