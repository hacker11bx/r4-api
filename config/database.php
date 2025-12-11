
<?php
// File: config/database.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- Configuración de la Base de Datos ---
$db_host = 'localhost'; // Host de la base de datos (ej. 'localhost' o una IP)
$db_name = 'sergiorifass_sistemanuevo';   // Nombre de la base de datos
$db_user = 'sergiorifass_sistemanuevo';      // Usuario de la base de datos
$db_pass = 'X1Nlo9,WXA-({ziL';          // Contraseña del usuario

// --- Configuración del Sitio ---
// Tiempo en minutos que un número permanece reservado antes de liberarse
define('RESERVATION_TIME', 5); 

// --- Establecer Conexión con la Base de Datos ---
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    // Configurar el modo de error de PDO a excepción para capturar errores
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Si la conexión falla, detener el script y mostrar un error
    die("ERROR: No se pudo conectar a la base de datos. " . $e->getMessage());
}

// Iniciar la sesión en todas las páginas que incluyan este archivo.
// Es crucial para el sistema de reservaciones temporales.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// File: config/database.php (Añadir al final)

/**
 * Registra un evento en el log del sistema ("Caja Negra").
 * @param PDO $pdo La conexión a la base de datos.
 * @param string $level Nivel del evento (INFO, WARNING, ERROR, SECURITY).
 * @param string $event_type Un código único para el tipo de evento.
 * @param string $message Una descripción clara de lo que ocurrió.
 * @param array $context_data (Opcional) Un array con datos relevantes (IDs, etc.).
 */
function log_event(PDO $pdo, string $level, string $event_type, string $message, array $context_data = []) {
    try {
        $sql = "INSERT INTO system_logs (level, event_type, message, context_data) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        
        // Convierte el array de contexto a JSON, o lo deja nulo si está vacío.
        $context_json = !empty($context_data) ? json_encode($context_data) : null;
        
        $stmt->execute([$level, $event_type, $message, $context_json]);
    } catch (PDOException $e) {
        // Si el log falla, no detenemos la aplicación, pero podríamos registrarlo en un archivo de texto.
        error_log("FALLO AL REGISTRAR EN SYSTEM_LOGS: " . $e->getMessage());
    }
}
?>
