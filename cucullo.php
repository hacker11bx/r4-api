<?php
/**
 * File: ticket.php (Versión Definitiva para endroid/qr-code v4.8)
 * Muestra un ticket virtual único para una compra específica.
 */

// 1. Cargar dependencias de Composer.
require 'vendor/autoload.php';
require_once 'config/database.php';

// Cargar las clases necesarias usando la sintaxis del Builder de la v4.
// Nuevo Bloque (CORRECTO Y DEFINITIVO)
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh; // <-- Esta es la clase correcta

use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin; // <-- Ruta corregida
   // <-- Ruta corregida
use Endroid\QrCode\Writer\PngWriter;

// 2. Obtener y validar el token de la URL.
$token = $_GET['token'] ?? '';
if (empty($token)) {
    die("Error: El enlace del ticket no es válido o está incompleto.");
}

// 3. Consultar la base de datos para obtener los detalles de la venta.
try {
    $sql = "SELECT
                s.client_name, s.status, r.name as raffle_name,
                GROUP_CONCAT(n.number_value ORDER BY n.number_value ASC) as numbers
            FROM sales s
            JOIN raffles r ON s.raffle_id = r.id
            LEFT JOIN numbers n ON s.id = n.sale_id
            WHERE s.ticket_token = :token
            GROUP BY s.id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['token' => $token]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sale) {
        die("Lo sentimos, el ticket que buscas no existe o ha sido eliminado.");
    }

    $ticket_numbers = $sale['numbers'] ? explode(',', $sale['numbers']) : [];

} catch (Exception $e) {
    die("Error al consultar la información del ticket. Por favor, intenta más tarde.");
}

// 4. Generar el Código QR con la sintaxis del Builder de la v4.
$page_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

$result = Builder::create()
    ->writer(new PngWriter())
    ->data($page_url)
    ->encoding(new Encoding('UTF-8'))
   // Línea dentro del Builder corregida
    ->errorCorrectionLevel(new ErrorCorrectionLevelHigh()) // Se crea una nueva instancia de la clase
    ->size(300)
    ->margin(10)
    ->roundBlockSizeMode(new RoundBlockSizeModeMargin())
    ->build();

$qr_code_data_uri = $result->getDataUri();

// 5. Determinar el texto y el color para el estado de la compra.
$status_text = '';
$status_class = '';
switch ($sale['status']) {
    case 'approved':
        $status_text = 'Aprobado';
        $status_class = 'bg-success';
        break;
    case 'rejected':
        $status_text = 'Rechazado';
        $status_class = 'bg-danger';
        break;
    default: // 'pending'
        $status_text = 'Pendiente de Aprobación';
        $status_class = 'bg-warning text-dark';
        break;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Virtual - <?= htmlspecialchars($sale['raffle_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background-color: #f0f2f5; }
        .ticket-card { max-width: 600px; margin: 2rem auto; border: none; border-radius: 0.75rem; }
        .ticket-header { background-color: #0d6efd; color: white; border-top-left-radius: 0.75rem; border-top-right-radius: 0.75rem;}
        .qr-code-container { text-align: center; padding: 20px; }
        .ticket-number {
            background-color: #ffc107;
            color: #000;
            border: 1px solid #ff9800;
            cursor: default;
        }
        
    </style>
</head>
<body>
    <div class="container my-5">
        <div class="card shadow-lg ticket-card">
            <div class="card-header text-center ticket-header">
                <h4 class="my-2">Ticket Virtual</h4>
            </div>
            <div class="card-body p-4 p-md-5">
                <h3 class="card-title text-center">¡Gracias, <?= htmlspecialchars($sale['client_name']) ?>!</h3>
                <p class="text-center text-muted">Este es el resumen de tu participación en la rifa "<?= htmlspecialchars($sale['raffle_name']) ?>".</p>
                <hr>
                <div class="text-center my-4">
                    <h5>Estado de tu compra</h5>
                    <span class="badge rounded-pill fs-6 px-3 py-2 <?= $status_class ?>"><?= $status_text ?></span>
                </div>
                <h5 class="text-center">Tus Números</h5>
                <div class="number-grid p-3 bg-light rounded">
                    <?php if (empty($ticket_numbers)): ?>
                        <p class="text-muted text-center m-0">No hay números asociados a esta compra.</p>
                    <?php else: ?>
                        <?php foreach ($ticket_numbers as $number): ?>
                            <div class="number-box ticket-number"><?= htmlspecialchars($number) ?></div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <hr class="my-4">
                <div class="qr-code-container">
                    <h5 class="mb-3">Escanea para volver a ver tu ticket</h5>
                    <img src="<?= $qr_code_data_uri ?>" alt="Código QR de tu ticket">
                </div>
            </div>
            <div class="card-footer text-center text-muted">
                <small>Puedes guardar esta página o escanear el QR para consultarla cuando quieras.</small>
            </div>
        </div>
    </div>
</body>
</html>