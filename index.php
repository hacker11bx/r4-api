<?php
// File: index.php (Ahora es el Catálogo de Rifas)
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rifas Disponibles</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="main-container container my-4">
        <header class="text-center py-4">
            <h1 class="main-title">Nuestras Rifas</h1>
            <p class="lead text-muted">Elige una de nuestras rifas activas y participa para ganar.</p>
        </header>

        <!-- Contenedor donde se mostrarán las rifas activas -->
        <main id="raffle-catalog" class="row gy-4">
            <!-- El contenido se generará con JavaScript -->
        </main>
    </div>

    <script src="assets/js/catalog.js"></script>
</body>
</html>
