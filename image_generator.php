<?php
require_once 'config/database.php';

$token = $_GET['token'] ?? '';
if (empty($token)) { die("Token no válido."); }

try {
    // 1. Obtener datos de la venta y de la plantilla
    $stmt_sale = $pdo->prepare("SELECT s.*, r.id as raffle_id, GROUP_CONCAT(n.number_value ORDER BY CAST(n.number_value AS UNSIGNED)) as numbers_str FROM sales s JOIN numbers n ON s.id = n.sale_id JOIN raffles r ON s.raffle_id = r.id WHERE s.ticket_token = ? GROUP BY s.id");
    $stmt_sale->execute([$token]);
    $sale = $stmt_sale->fetch(PDO::FETCH_ASSOC);
    if (!$sale) { die("Ticket no encontrado."); }

    $stmt_template = $pdo->prepare("SELECT * FROM image_templates WHERE raffle_id = ?");
    $stmt_template->execute([$sale['raffle_id']]);
    $template = $stmt_template->fetch(PDO::FETCH_ASSOC);
    if (!$template || !file_exists($template['template_image_path'])) { die("Plantilla visual no encontrada o corrupta."); }

    // 2. Crear la imagen base y obtener sus dimensiones originales
    $image_content = file_get_contents($template['template_image_path']);
    $image = imagecreatefromstring($image_content);
    $original_width = imagesx($image);
    
    // 3. CALCULAR EL FACTOR DE ESCALA (la clave de la precisión)
    $preview_width = $template['preview_width'];
    // Se asegura de que el factor de escala sea válido para evitar errores.
    $scale_factor = ($preview_width > 0 && $preview_width < $original_width) ? ($original_width / $preview_width) : 1;

    // 4. Procesar y unificar datos a imprimir
    $sale_custom_data = json_decode($sale['custom_data'] ?? '{}', true);
    $data_to_print = [
        'client_name' => $sale['client_name'],
        'numbers' => $sale['numbers_str']
    ];
    if (is_array($sale_custom_data)) {
        $data_to_print = array_merge($data_to_print, $sale_custom_data);
    }
    
    // 5. Escribir cada campo sobre la imagen
    $positions = json_decode($template['field_positions'], true);
    foreach ($positions as $pos) {
        if (isset($data_to_print[$pos['field']])) {
            $text = $data_to_print[$pos['field']];
            
            // APLICAMOS EL FACTOR DE ESCALA a las coordenadas y tamaño de fuente
            $x = $pos['x'] * $scale_factor;
            $y = $pos['y'] * $scale_factor;
            $options = $pos['options'];
            $font_size = ($options['fontSize'] ?? 20) * $scale_factor;
            $rotation = $options['rotation'] ?? 0;
            
            $color = hexToRgb($options['color']);
            $font_color = imagecolorallocate($image, $color['r'], $color['g'], $color['b']);
            
            // Lógica para dividir los NÚMEROS en varias líneas
            if ($pos['field'] === 'numbers') {
                $numbers_array = explode(',', $text);
                $numbers_per_line = $template['numbers_per_line'] > 0 ? $template['numbers_per_line'] : count($numbers_array);
                $lines = array_chunk($numbers_array, $numbers_per_line);
                
                $bbox_line_height = imagettfbbox($font_size, 0, $template['font_path'], "Ag");
                $line_height = abs($bbox_line_height[7] - $bbox_line_height[1]) * 1.5;

                foreach ($lines as $index => $line) {
                    $line_text = implode(', ', $line);
                    $current_y = $y + ($index * $line_height);
                    
                    // SOLUCIÓN DE COORDENADA Y (la que funciona)
                    $final_y = $current_y + $font_size;
                    imagettftext($image, $font_size, $rotation, $x, $final_y, $font_color, $template['font_path'], $line_text);
                }
            } else { // Para todos los demás campos
                // SOLUCIÓN DE COORDENADA Y
                $final_y = $y + $font_size;
                imagettftext($image, $font_size, $rotation, $x, $final_y, $font_color, $template['font_path'], $text);
            }
        }
    }

    // 6. Enviar la imagen final
    header('Content-Type: image/jpeg');
    header('Content-Disposition: attachment; filename="ticket-'. $token .'.jpg"');
    imagejpeg($image, NULL, 95);
    imagedestroy($image);

} catch (Exception $e) {
    header("Content-Type: text/plain");
    die("Error al generar la imagen: " . $e->getMessage());
}

function hexToRgb($hex) {
   $hex = str_replace("#", "", $hex);
   if(strlen($hex) == 3) { $r = hexdec(substr($hex,0,1).substr($hex,0,1)); $g = hexdec(substr($hex,1,1).substr($hex,1,1)); $b = hexdec(substr($hex,2,1).substr($hex,2,1));
   } else { $r = hexdec(substr($hex,0,2)); $g = hexdec(substr($hex,2,2)); $b = hexdec(substr($hex,4,2)); }
   return ['r' => $r, 'g' => $g, 'b' => $b];
}
exit;