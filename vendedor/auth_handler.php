<?php
// File: vendedor/auth_handler.php (NUEVO ARCHIVO)
// Procesa el inicio de sesión del vendedor.

// No queremos que se muestren errores de PHP en la respuesta JSON.
error_reporting(0); 
// Incluimos la configuración de la base de datos
require_once '../config/database.php';
// Establecemos la cabecera para indicar que la respuesta es JSON.
header('Content-Type: application/json');

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Usuario y contraseña son requeridos.']);
    exit;
}

try {
    // Buscamos un vendedor que esté 'activo' y que coincida con el usuario.
    $stmt = $pdo->prepare("SELECT id, username, password FROM vendors WHERE username = ? AND status = 'active'");
    $stmt->execute([$username]);
    $vendor = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificamos si se encontró el vendedor y si la contraseña es correcta.
    if ($vendor && password_verify($password, $vendor['password'])) {
        // La contraseña es correcta, iniciamos la sesión del vendedor.
        $_SESSION['vendor_logged_in'] = true;
        $_SESSION['vendor_id'] = $vendor['id'];
        $_SESSION['vendor_username'] = $vendor['username'];

        echo json_encode(['success' => true]);
    } else {
        // Datos incorrectos o vendedor inactivo.
        echo json_encode(['success' => false, 'message' => 'Usuario o contraseña incorrectos.']);
    }
} catch (PDOException $e) {
    // Error en la base de datos.
    echo json_encode(['success' => false, 'message' => 'Error en el servidor. Intente más tarde.']);
}