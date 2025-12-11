<?php

function registrar_log_builderbot($db_conn, $log_data) {
    $sql = "INSERT INTO builderbot_logs (sale_id, client_name, client_phone, status, api_response) VALUES (?, ?, ?, ?, ?)";
    try {
        $stmt = $db_conn->prepare($sql);
        $stmt->execute([
            $log_data['sale_id'],
            $log_data['client_name'],
            $log_data['client_phone'],
            $log_data['status'],
            $log_data['api_response']
        ]);
    } catch (Exception $e) {
        error_log("Error al guardar en builderbot_logs: " . $e->getMessage());
    }
}

function enviar_notificacion_builderbot($venta_id, $db_conn) {
    // --- (El código para verificar si ya se envió sigue igual) ---
    $check_sql = "SELECT notificacion_enviada FROM sales WHERE id = ?";
    $check_stmt = $db_conn->prepare($check_sql);
    $check_stmt->execute([$venta_id]);
    $sale_data = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if ($sale_data && $sale_data['notificacion_enviada'] == 1) {
        error_log("BuilderBot: Notificación para venta ID {$venta_id} ya fue enviada. Se omitió el duplicado.");
        return true;
    }
    
    // --- (El código para obtener datos de la venta sigue igual) ---
    $sql = "SELECT s.client_name, s.client_phone_full, r.name as raffle_name FROM sales s JOIN raffles r ON s.raffle_id = r.id WHERE s.id = ?";
    $stmt = $db_conn->prepare($sql);
    $stmt->execute([$venta_id]);
    $venta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$venta || empty($venta['client_phone_full'])) {
        error_log("BuilderBot: No se encontró la venta o el teléfono para el ID: " . $venta_id);
        // Guardamos el log de error
        registrar_log_builderbot($db_conn, [
            'sale_id' => $venta_id, 'client_name' => ($venta['client_name'] ?? 'Desconocido'), 'client_phone' => 'N/A',
            'status' => 'error', 'api_response' => 'Cliente sin número de teléfono completo registrado.'
        ]);
        return false;
    }
    
    // ... (El código para obtener los boletos y preparar el mensaje sigue igual) ...
    $sql_numeros = "SELECT number_value FROM numbers WHERE sale_id = ?";
    $stmt_numeros = $db_conn->prepare($sql_numeros);
    $stmt_numeros->execute([$venta_id]);
    $boletos_raw = $stmt_numeros->fetchAll(PDO::FETCH_COLUMN);
    $boletos = implode(', ', $boletos_raw);

    $contenido_mensaje = "¡Hola {$venta['client_name']}! 👋 Gracias por tu compra.\n\n"
                       . "📝 Detalle de tu registro para la rifa *{$venta['raffle_name']}*:\n\n"
                       . "Tus números son: *{$boletos}*\n\n"
                       . "¡Mucha suerte! 🙌";

    $api_url = 'https://app.builderbot.cloud/api/v2/8e3cf3fa-26bc-4057-bacd-bb05b7a6971a/messages';
    $api_key = 'bb-ed2a7996-bd8a-4f5b-9757-990ff3a3ad80';
     $media_url = 'https://sergiorifass.com/logo/nuevo.jpg';
    $telefono_limpio = preg_replace('/[^0-9]/', '', $venta['client_phone_full']);

    $data = [
        'messages' => ['content' => $contenido_mensaje, 'mediaUrl' => $media_url],
        'number' => $telefono_limpio,
        'checkIfExists' => false
    ];

    // --- (La llamada cURL sigue igual) ---
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'x-api-builderbot: ' . $api_key]);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // ----> INICIO DE LA LÓGICA DE LOGGING <----
    $log_data = [
        'sale_id' => $venta_id,
        'client_name' => $venta['client_name'],
        'client_phone' => $telefono_limpio,
        'api_response' => "HTTP Code: {$http_code} | Respuesta: {$response}"
    ];

    if ($http_code >= 200 && $http_code < 300) {
        $update_sql = "UPDATE sales SET notificacion_enviada = 1 WHERE id = ?";
        $update_stmt = $db_conn->prepare($update_sql);
        $update_stmt->execute([$venta_id]);
        
        $log_data['status'] = 'success';
        registrar_log_builderbot($db_conn, $log_data); // Guardamos el log de éxito
        
        error_log("BuilderBot: Mensaje enviado exitosamente para la venta ID: " . $venta_id);
        return true;
    } else {
        $log_data['status'] = 'error';
        registrar_log_builderbot($db_conn, $log_data); // Guardamos el log de error
        
        error_log("BuilderBot: Error al enviar mensaje para venta ID {$venta_id}. Código: {$http_code}. Respuesta: {$response}");
        return false;
    }
    // ----> FIN DE LA LÓGICA DE LOGGING <----
}
?>