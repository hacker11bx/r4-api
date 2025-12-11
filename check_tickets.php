<?php
// File: check_tickets.php (Con el diseño de resultados corregido)
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Busca tus Boletos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- ================================================================= -->
    <!-- INICIO DE LA CORRECCIÓN DE DISEÑO -->
    <!-- ================================================================= -->
    <style>
        /* * Esta regla anula la altura mínima del contenedor de números 
         * solamente en esta página, permitiendo que se adapte al contenido.
         * Se usa un selector específico (#results-container .number-grid) para
         * asegurar que no afecte a otras páginas.
         */
        #results-container .number-grid {
            min-height: unset;
        }
    </style>
    <!-- ================================================================= -->
    <!-- FIN DE LA CORRECCIÓN DE DISEÑO -->
    <!-- ================================================================= -->

</head>
<body>
    <div class="main-container container my-4">
        <header class="text-center py-4">
            <h1 class="main-title">Busca tus Boletos</h1>
            <p class="lead text-muted">Ingresa el dato con el que realizaste la compra para ver tus números.</p>
        </header>

        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form id="check-tickets-form">
                            <div class="mb-3">
                                <label for="search_term" class="form-label">Número de Teléfono o Email</label>
                                <input type="text" class="form-control" id="search_term" name="search_term" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Buscar mis Boletos</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contenedor donde se mostrarán los resultados de la búsqueda -->
        <main id="results-container" class="mt-5">
            <!-- El contenido se generará con JavaScript -->
        </main>
    </div>

    <script src="assets/js/check_tickets.js"></script>
</body>
</html>
