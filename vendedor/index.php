<?php
// File: vendedor/index.php (NUEVO ARCHIVO)
// Página de inicio de sesión para los vendedores.
session_start();
// Si el vendedor ya inició sesión, lo redirigimos a su dashboard.
if (isset($_SESSION['vendor_logged_in']) && $_SESSION['vendor_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso de Vendedores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="login-page">
    <div class="card login-card shadow-lg">
        <div class="card-body p-5">
            <h3 class="card-title text-center mb-4">Portal de Vendedores</h3>

            <div id="error-message" class="alert alert-danger d-none"></div>

            <form id="vendor-login-form">
                <div class="mb-3">
                    <label for="username" class="form-label">Usuario</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 mt-3">Ingresar</button>
            </form>
        </div>
    </div>
    <script src="../assets/js/vendor.js"></script>
</body>
</html>