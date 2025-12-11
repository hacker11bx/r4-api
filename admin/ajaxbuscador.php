<?php
// File: ajaxbuscador.php

// 1. INCLUIR DEPENDENCIAS
require_once 'auth.php'; // Verifica sesión de admin
require_once '../config/database.php'; // Importa la conexión $pdo

// 2. RESPUESTA TIPO JSON
// Es fundamental para que jQuery interprete la respuesta correctamente.
header('Content-Type: application/json');

// 3. VALIDACIÓN DE MÉTODO
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

// 4. VALIDACIÓN DE PARÁMETROS
if (!isset($_POST['raffle_id']) || !isset($_POST['ticket_number'])) {
    echo json_encode(['success' => false, 'message' => 'Faltan parámetros.']);
    exit;
}

// 5. LIMPIEZA DE DATOS
$raffle_id = trim($_POST['raffle_id']);
$ticket_number = trim($_POST['ticket_number']);

if (empty($raffle_id) || $ticket_number === '') {
    echo json_encode(['success' => false, 'message' => 'Por favor, completa todos los campos.']);
    exit;
}

// Se elimina la conexión $conn de mysqli. Usaremos $pdo.

// 6. LÓGICA DE BÚSQUEDA CON PDO
// Esta es la consulta que une los números (numbers) con las ventas (sales)
$sql = "SELECT 
            n.number_value,
            s.status,
            s.client_name,
            s.client_phone,
            s.custom_data,
            s.created_at
        FROM numbers AS n
        JOIN sales AS s ON n.sale_id = s.id
        WHERE n.raffle_id = ? AND n.number_value = ?";

try {
    // 7. PREPARAR Y EJECUTAR LA CONSULTA (Seguro contra Inyección SQL)
    $stmt = $pdo->prepare($sql);
    
    // Pasamos los parámetros de forma segura.
    // El "i" y "s" de bind_param no son necesarios en execute.
    $stmt->execute([$raffle_id, $ticket_number]);

    // 8. VERIFICAR SI SE ENCONTRÓ ALGO
    if ($stmt->rowCount() > 0) {
        // 'fetch' es para 1 resultado, 'fetchAll' para múltiples
        $row = $stmt->fetch(PDO::FETCH_ASSOC); 

        // --- Procesamiento de datos (igual que antes) ---
        $status_map = [
            'approved' => 'Aprobado',
            'pending'  => 'Pendiente',
            'rejected' => 'Rechazado'
        ];
        $display_status = $status_map[$row['status']] ?? ucfirst($row['status']);

        $name_parts = explode(' ', $row['client_name'], 2);

        $custom_data = json_decode($row['custom_data'], true);
        $location = $custom_data['Dirección'] ?? 'No especificada';

        $ticket_data = [
            'number' => $row['number_value'],
            'status' => $display_status,
            'customer_name' => $name_parts[0],
            'customer_lastname' => $name_parts[1] ?? '',
            'customer_phone' => $row['client_phone'],
            'customer_city' => $location,
            'created_at' => date("d/m/Y H:i", strtotime($row['created_at']))
        ];

        // 9. ENVIAR RESPUESTA EXITOSA
        echo json_encode(['success' => true, 'data' => $ticket_data]);

    } else {
        // No fue un error, simplemente no se encontró
        echo json_encode(['success' => false, 'message' => 'No se encontró ningún boleto con ese número para la rifa seleccionada.']);
    }

} catch (PDOException $e) {
    // 10. MANEJO DE ERRORES (LA CLAVE)
    // Si algo falla en la base de datos (try), lo capturamos (catch).
    
    // Opcional: Registrar el error en nuestra "caja negra"
    // log_event($pdo, 'ERROR', 'AJAX_SEARCH', $e->getMessage(), ['raffle_id' => $raffle_id, 'ticket' => $ticket_number]);
    
    // Enviamos un JSON de error, en lugar de romper el script.
    // Esto evita el "Error de conexión" genérico en el frontend.
    echo json_encode(['success' => false, 'message' => 'Error en la consulta: ' . $e->getMessage()]);
}

// 11. No se necesita $stmt->close() ni $conn->close()
?>