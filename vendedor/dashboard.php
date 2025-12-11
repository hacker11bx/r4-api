<?php
// File: vendedor/dashboard.php (NUEVO ARCHIVO)
// Panel principal para el vendedor.

// 1. SEGURIDAD: Incluimos nuestro guardia. Si no hay sesión, nos expulsa.
require_once 'auth.php';
// 2. CONEXIÓN: Incluimos la configuración de la base de datos.
require_once '../config/database.php';

// 3. OBTENCIÓN DE DATOS: Recogemos los datos del vendedor desde la sesión.
$vendor_id = $_SESSION['vendor_id'];
$vendor_username = $_SESSION['vendor_username'];

try {
    // 4. CONSULTAS A LA BASE DE DATOS: Buscamos todas las estadísticas.
    
    // Obtenemos los datos principales del vendedor
    $stmt_vendor = $pdo->prepare("SELECT first_name, last_name, unique_code FROM vendors WHERE id = ?");
    $stmt_vendor->execute([$vendor_id]);
    $vendor = $stmt_vendor->fetch(PDO::FETCH_ASSOC);

    // Consulta para obtener las estadísticas financieras del libro contable (ledger).
    $stmt_stats = $pdo->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN type = 'commission' AND status = 'unpaid' THEN amount ELSE 0 END), 0) as pending_commissions,
            COALESCE(SUM(CASE WHEN type = 'payout' THEN amount ELSE 0 END), 0) * -1 as total_paid,
            COALESCE(SUM(amount), 0) as balance
        FROM vendor_ledger 
        WHERE vendor_id = ?
    ");
    $stmt_stats->execute([$vendor_id]);
    $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

    // Consulta para contar el total de ventas aprobadas.
    $stmt_sales = $pdo->prepare("SELECT COUNT(id) FROM sales WHERE vendor_id = ? AND status = 'approved'");
    $stmt_sales->execute([$vendor_id]);
    $approved_sales_count = $stmt_sales->fetchColumn();
    
    // Consulta para obtener las rifas activas para el generador de enlaces.
    $stmt_raffles = $pdo->query("SELECT id, name FROM raffles WHERE status = 'active' ORDER BY name ASC");
    $active_raffles = $stmt_raffles->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // En caso de un error de base de datos, mostramos un mensaje amigable.
    die("Error: No se pudieron cargar los datos del panel. Por favor, intente más tarde.");
}

// 5. PREPARACIÓN DE VARIABLES PARA MOSTRAR: Formateamos los números y construimos el enlace base.
$vendor_full_name = htmlspecialchars($vendor['first_name'] . ' ' . $vendor['last_name']);
$base_url = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . '/../raffle.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Vendedor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="stylesheet" href="../assets/css/admin.css"> </head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php">Portal de Vendedor</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#vendor-nav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="vendor-nav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link active" href="dashboard.php">Panel</a></li>
                    <li class="nav-item"><a class="nav-link" href="sales.php">Mis Ventas</a></li>
                    <li class="nav-item"><a class="nav-link" href="payouts.php">Mis Pagos</a></li>
                    <li class="nav-item"><a class="nav-link" href="new_sale.php">Crear Venta</a></li>
                    </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><span class="navbar-text me-3">Bienvenido, <?= $vendor_full_name ?></span></li>
                    <li class="nav-item"><a class="btn btn-outline-light" href="logout.php">Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h3 class="mb-4">Resumen de tu Actividad</h3>

        <div class="row">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="card text-white bg-primary h-100 shadow">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title fs-4" id="balance-stat">$<?= number_format($stats['balance'], 0, ',', '.') ?></h5>
                            <p class="card-text">Saldo Actual (Caja)</p>
                        </div>
                        <i class="fa-solid fa-wallet card-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="card text-white bg-warning h-100 shadow">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title fs-4" id="pending-commissions-stat">$<?= number_format($stats['pending_commissions'], 0, ',', '.') ?></h5>
                            <p class="card-text">Comisiones Pendientes</p>
                        </div>
                        <i class="fa-solid fa-hourglass-half card-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="card text-white bg-success h-100 shadow">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title fs-4" id="paid-stat">$<?= number_format($stats['total_paid'], 0, ',', '.') ?></h5>
                            <p class="card-text">Total Pagado</p>
                        </div>
                        <i class="fa-solid fa-hand-holding-dollar card-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="card text-white bg-info h-100 shadow">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title fs-4" id="sales-count-stat"><?= $approved_sales_count ?></h5>
                            <p class="card-text">Ventas Aprobadas</p>
                        </div>
                        <i class="fa-solid fa-check-circle card-icon"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0"><i class="fa-solid fa-link me-2"></i>Mi Enlace de Referido</h5>
            </div>
            <div class="card-body">
                <p>Tu código único de vendedor es: <span class="badge bg-primary fs-6"><?= htmlspecialchars($vendor['unique_code']) ?></span></p>
                <p>Selecciona una rifa para generar tu enlace de venta personal y compártelo con tus clientes.</p>
                
                <div class="row g-2">
                    <div class="col-sm-4">
                        <select id="raffle-selector" class="form-select">
                            <option value="">Selecciona una rifa...</option>
                            <?php foreach ($active_raffles as $raffle): ?>
                                <option value="<?= $raffle['id'] ?>"><?= htmlspecialchars($raffle['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-8">
                        <div class="input-group">
                            <input type="text" id="referral-link-input" class="form-control" value="Selecciona una rifa para ver tu enlace" readonly>
                            <button id="copy-link-btn" class="btn btn-primary" type="button" disabled>
                                <i class="fa-solid fa-copy"></i> Copiar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const raffleSelector = document.getElementById('raffle-selector');
            const linkInput = document.getElementById('referral-link-input');
            const copyBtn = document.getElementById('copy-link-btn');
            
            const baseUrl = '<?= $base_url ?>';
            const refCode = '<?= htmlspecialchars($vendor['unique_code']) ?>';

            raffleSelector.addEventListener('change', () => {
                const raffleId = raffleSelector.value;
                if (raffleId) {
                    linkInput.value = `${baseUrl}?id=${raffleId}&ref=${refCode}`;
                    copyBtn.disabled = false;
                } else {
                    linkInput.value = 'Selecciona una rifa para ver tu enlace';
                    copyBtn.disabled = true;
                }
            });

            copyBtn.addEventListener('click', () => {
                linkInput.select();
                document.execCommand('copy');
                
                // Feedback visual para el usuario
                const originalText = copyBtn.innerHTML;
                copyBtn.innerHTML = '<i class="fa-solid fa-check"></i> Copiado';
                copyBtn.classList.remove('btn-primary');
                copyBtn.classList.add('btn-success');

                setTimeout(() => {
                    copyBtn.innerHTML = originalText;
                    copyBtn.classList.remove('btn-success');
                    copyBtn.classList.add('btn-primary');
                }, 2000); // Revierte el botón a su estado original después de 2 segundos.
            });
        });
    </script>
</body>
</html>