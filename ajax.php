<?php
// File: ajax.php (Corregido con lógica de guardado unificada)
// Este archivo es el controlador central para todas las peticiones AJAX.

ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'config/database.php';
require_once 'integrations/builderbot_handler.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// --- Enrutador de Acciones ---
switch ($action) {
    // --- Acciones del Cliente ---
    case 'get_active_raffles':
        getActiveRaffles($pdo);
        break;
    case 'get_numbers':
        getNumbers($pdo);
        break;
    case 'select_number':
        selectNumber($pdo);
        break;
    case 'deselect_number':
        deselectNumber($pdo);
        break;
    case 'submit_participation':
        submitParticipation($pdo);
        break;

    // --- Acciones del Administrador ---
    case 'get_raffles_list':
        getRafflesList($pdo);
        break;
    case 'get_raffle_details':
        getRaffleDetails($pdo);
        break;
    // CAMBIO: Se unifican 'create' y 'update' en una sola acción 'save_raffle'.
    case 'save_raffle':
        saveRaffle($pdo);
        break;
    case 'generate_numbers':
        generateInitialNumbers($pdo);
        break;
    case 'get_dashboard_stats':
        getDashboardStats($pdo);
        break;
    case 'get_sales':
        getSales($pdo);
        break;
    case 'approve_sale':
        updateSaleStatus($pdo, 'approved');
        break;
    case 'reject_sale':
        updateSaleStatus($pdo, 'rejected');
        break;
    case 'register_admin':
        registerAdmin($pdo);
        break;
        // --- NUEVAS ACCIONES PARA GESTIÓN DE VENDEDORES (ADMIN) ---
    case 'get_vendors_list':
        getVendorsList($pdo);
        break;
    case 'save_vendor':
        saveVendor($pdo);
        break;
    case 'get_vendor_details':
        getVendorDetails($pdo);
        break;
        // --- INICIO DE NUEVOS CASOS PARA EL PANEL DE VENDEDOR ---
case 'get_vendor_sales':
    getVendorSales($pdo);
    break;
case 'get_vendor_sale_details':
    getVendorSaleDetails($pdo);
    break;
case 'vendor_update_sale_details':
    vendorUpdateSaleDetails($pdo);
    break;
    case 'register_payout':
    registerPayout($pdo);
    break;
    // --- INICIO DE NUEVO CASO ---
case 'get_vendor_payouts':
    getVendorPayouts($pdo);
    break;
    // --- INICIO DE NUEVOS CASOS PARA VENTA DIRECTA DEL VENDEDOR ---
case 'vendor_get_raffle_data_for_sale':
    vendorGetRaffleDataForSale($pdo);
    break;
case 'vendor_submit_sale':
    vendorSubmitSale($pdo);
    break;
// --- FIN DE NUEVOS CASOS ---
    // --- INICIO DE NUEVOS CASOS PARA ASIGNACIÓN DE NÚMEROS ---
case 'get_assignment_data':
    getAssignmentData($pdo);
    break;
case 'save_vendor_assignments':
    saveVendorAssignments($pdo);
    break;
// --- FIN DE NUEVOS CASOS ---
// --- FIN DE NUEVOS CASOS ---

        
    // CAMBIO: Se añade el nuevo caso para resetear una rifa.
    case 'reset_raffle':
        resetRaffle($pdo);
        break;
    // CAMBIO: Se añade el nuevo caso para borrar una rifa.
    case 'delete_raffle':
        deleteRaffle($pdo);
        break;
    case 'check_tickets':
        checkTickets($pdo);
        break;
    // --- NUEVAS ACCIONES PARA LA EDICIÓN DE VENTAS ---
    case 'get_sale_details':
        getSaleDetails($pdo);
        break;
    case 'update_sale_details':
        updateSaleDetails($pdo);
        break;
    case 'upload_extra_proof':
        uploadExtraProof($pdo);
        break;
        case 'get_reports_data':
    getReportsData($pdo);
    break;
    // En el switch de ajax.php, añade este nuevo case
    case 'get_all_raffles_for_select':
    getAllRafflesForSelect($pdo);
    break;
    // En ajax.php, dentro del switch ($action)
case 'get_template_config':
    getTemplateConfig($pdo);
    break;
case 'save_template_config':
    saveTemplateConfig($pdo);
    break;
    case 'get_builderbot_logs':
    getBuilderbotLogs($pdo);
    break;
case 'resend_notification':
    resendNotification($pdo);
    break;
    default:
        echo json_encode(['success' => false, 'message' => 'Acción no válida.']);
}


// --- Implementación de Funciones ---
/**
 * NUEVO: Busca los boletos de un cliente por teléfono, email o ambos,
 * respetando la configuración de cada rifa.
 * @param PDO $pdo La conexión a la base de datos.
 */
/**
 * MEJORADO: Busca los boletos de un cliente y los agrupa por cada compra individual.
 * @param PDO $pdo La conexión a la base de datos.
 */
function checkTickets($pdo)
{
    $search_term = trim($_POST['search_term'] ?? '');

    if (empty($search_term)) {
        echo json_encode(['success' => false, 'message' => 'Término de búsqueda no proporcionado.']);
        return;
    }

    try {
        // La consulta ahora selecciona el ID y la fecha de cada venta (s.id, s.created_at)
        // y agrupa los resultados por venta para separar las compras.
        $sql = "
            SELECT 
                r.name as raffle_name,
                s.id as sale_id,
                s.created_at as purchase_date,
                GROUP_CONCAT(n.number_value ORDER BY n.number_value) as numbers
            FROM sales s
            JOIN numbers n ON s.id = n.sale_id
            JOIN raffles r ON s.raffle_id = r.id
            WHERE 
                s.status = 'approved'
                AND (
                    (r.search_by_field IN ('phone', 'both') AND s.client_phone = :search_term)
                    OR
                    (r.search_by_field IN ('email', 'both') AND s.client_email = :search_term)
                )
            GROUP BY r.id, r.name, s.id, s.created_at -- Se agrupa por venta
            ORDER BY r.created_at DESC, s.created_at DESC -- Ordena por rifa y luego por fecha de compra
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['search_term' => $search_term]);
        $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Reorganizamos los datos para agrupar las ventas bajo su respectiva rifa.
        $grouped_raffles = [];
        foreach ($sales as $sale) {
            $raffleName = $sale['raffle_name'];
            // Si es la primera vez que vemos esta rifa, la creamos en el array.
            if (!isset($grouped_raffles[$raffleName])) {
                $grouped_raffles[$raffleName] = [
                    'raffle_name' => $raffleName,
                    'sales' => [] // Un array para guardar sus ventas
                ];
            }
            // Añadimos la venta actual a la rifa correspondiente.
            $grouped_raffles[$raffleName]['sales'][] = [
                'purchase_date' => $sale['purchase_date'],
                'numbers' => explode(',', $sale['numbers'])
            ];
        }

        echo json_encode(['success' => true, 'raffles' => array_values($grouped_raffles)]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al buscar los boletos: ' . $e->getMessage()]);
    }
}

/**
 * NUEVO: Borra una rifa y todos sus datos asociados (boletos y ventas).
 * Es una operación destructiva y en cascada.
 * @param PDO $pdo La conexión a la base de datos.
 */
function deleteRaffle($pdo)
{
    $raffle_id = $_POST['raffle_id'] ?? 0;
    if (!$raffle_id) {
        echo json_encode(['success' => false, 'message' => 'ID de rifa no proporcionado.']);
        return;
    }

    // Se utiliza una transacción para asegurar que todas las operaciones de borrado se completen.
    // Si alguna falla, se revierten todas para mantener la integridad de los datos.
    $pdo->beginTransaction();
    try {
        // 1. Borra todos los registros de ventas asociados a esta rifa.
        $stmt_sales = $pdo->prepare("DELETE FROM sales WHERE raffle_id = ?");
        $stmt_sales->execute([$raffle_id]);

        // 2. Borra todos los boletos asociados a esta rifa.
        $stmt_numbers = $pdo->prepare("DELETE FROM numbers WHERE raffle_id = ?");
        $stmt_numbers->execute([$raffle_id]);

        // 3. Finalmente, borra la rifa misma.
        $stmt_raffle = $pdo->prepare("DELETE FROM raffles WHERE id = ?");
        $stmt_raffle->execute([$raffle_id]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => '¡La rifa ha sido eliminada con éxito!']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al eliminar la rifa: ' . $e->getMessage()]);
    }
}

/**
 * NUEVO: Resetea una rifa, borrando todas sus ventas y liberando todos sus números.
 * @param PDO $pdo La conexión a la base de datos.
 */
function resetRaffle($pdo)
{
    $raffle_id = $_POST['raffle_id'] ?? 0;
    if (!$raffle_id) {
        echo json_encode(['success' => false, 'message' => 'ID de rifa no proporcionado.']);
        return;
    }

    $pdo->beginTransaction();
    try {
        // 1. Borra todos los registros de ventas asociados a esta rifa.
        $stmt_sales = $pdo->prepare("DELETE FROM sales WHERE raffle_id = ?");
        $stmt_sales->execute([$raffle_id]);

        // 2. Resetea el estado de todos los números de esta rifa a 'disponible'.
        $stmt_numbers = $pdo->prepare("UPDATE numbers SET status = 'available', sale_id = NULL, reserved_at = NULL WHERE raffle_id = ?");
        $stmt_numbers->execute([$raffle_id]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => '¡La rifa ha sido reseteada con éxito! Todas las ventas han sido eliminadas y los números están disponibles de nuevo.']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al resetear la rifa: ' . $e->getMessage()]);
    }
}
// --- NUEVAS FUNCIONES DE GESTIÓN DE RIFAS ---

/**
 * NUEVO: Obtiene todas las rifas con estado 'active' para mostrarlas en el catálogo principal.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getActiveRaffles($pdo)
{
    try {
        $stmt = $pdo->query("SELECT id, name, description, ticket_price FROM raffles WHERE status = 'active' ORDER BY created_at DESC");
        $raffles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'raffles' => $raffles]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener las rifas: ' . $e->getMessage()]);
    }
}

/**
 * CAMBIO: Obtiene la lista completa de rifas para el panel de administración.
 * Se ha corregido la consulta SQL para usar las nuevas columnas.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getRafflesList($pdo)
{
    try {
        // La consulta ahora une la tabla de rifas con la de números para contar los vendidos.
        // Y selecciona start_number y end_number en lugar de total_tickets.
        $stmt = $pdo->query("
            SELECT r.id, r.name, r.status, r.start_number, r.end_number, r.digits, r.created_at, 
                    COUNT(CASE WHEN n.status = 'sold' THEN 1 END) as sold_numbers
            FROM raffles r
            LEFT JOIN numbers n ON r.id = n.raffle_id
            GROUP BY r.id
            ORDER BY r.created_at DESC
        ");
        $raffles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'raffles' => $raffles]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener la lista de rifas: ' . $e->getMessage()]);
    }
}

/**
 * Guarda los datos de una rifa, ya sea creando una nueva o actualizando una existente.
 * Esta es la versión completa y actualizada de nuestro proyecto principal.
 *
 * Maneja:
 * - Creación y edición de rifas.
 * - Campos básicos (nombre, descripción, rango de números, etc.).
 * - Configuración de precios, moneda y combos de descuento.
 * - Números bloqueados por el administrador.
 * - La nueva configuración para el método de búsqueda de boletos ('search_by_field').
 * - La nueva configuración para permitir y limitar comprobantes adicionales.
 *
 * @param PDO $pdo La conexión a la base de datos.
 */
function saveRaffle($pdo)
{
    // 1. Recolección de datos del formulario (incluyendo los nuevos).
    $raffle_id = $_POST['raffle_id'] ?: null;
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $start_number = filter_var($_POST['start_number'], FILTER_VALIDATE_INT);
    $end_number = filter_var($_POST['end_number'], FILTER_VALIDATE_INT);
    $digits = filter_var($_POST['digits'], FILTER_VALIDATE_INT);
    $ticket_price = filter_var($_POST['ticket_price'], FILTER_VALIDATE_FLOAT);
    $min_purchase = filter_var($_POST['min_purchase'], FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? 'draft';
    $blocked_numbers_raw = $_POST['blocked_numbers'] ?? '';
    $blocked_numbers_clean = preg_replace('/[^0-9,]/', '', $blocked_numbers_raw);
    $currency = trim($_POST['currency'] ?? 'USD');
    $combo_deals_json = $_POST['combo_deals'] ?? '[]';
    $search_by_field = $_POST['search_by_field'] ?? 'phone';
    $whatsapp_message = trim($_POST['whatsapp_message'] ?? '');
    $enabled_countries_array = $_POST['enabled_countries'] ?? [];
    $enabled_countries = !empty($enabled_countries_array) ? json_encode($enabled_countries_array) : null;
    $allow_extra_proofs = isset($_POST['allow_extra_proofs']) ? 1 : 0;
    $max_extra_proofs = filter_var($_POST['max_extra_proofs'] ?? 1, FILTER_VALIDATE_INT);

    // <-- INICIO DE LÓGICA AÑADIDA
    // LÍNEA CORRECTA
    $multi_currency_enabled = (isset($_POST['multi_currency_enabled']) && $_POST['multi_currency_enabled'] === '1') ? 1 : 0;
    $multi_currency_prices_json = $_POST['multi_currency_prices'] ?? '[]';
    // <-- FIN DE LÓGICA AÑADIDA
    // --- INICIO DE LA CORRECCIÓN: Se recogen los nuevos campos del formulario ---
    // Si el checkbox está marcado, el valor será 'on' o '1'. Si no, no existirá o será '0'.
    // Esta lógica asegura que guardemos 1 si está marcado y 0 si no.
    $show_all_numbers = (isset($_POST['show_all_numbers']) && $_POST['show_all_numbers'] !== '0') ? 1 : 0;
    // Recogemos el JSON de los campos personalizados.
    $custom_fields_json = $_POST['custom_fields'] ?? null;
    // --- FIN DE LA CORRECCIÓN ---

    // 2. Validaciones (sin cambios).
    if (empty($name) || $ticket_price === false || $min_purchase === false) {
        echo json_encode(['success' => false, 'message' => 'Datos inválidos.']);
        return;
    }
    json_decode($combo_deals_json);
    if (json_last_error() !== JSON_ERROR_NONE) { /* ... */ }
    json_decode($multi_currency_prices_json); // <-- Validación extra
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode(['success' => false, 'message' => 'El formato de los precios multi-moneda no es válido.']);
        return;
    }

    try {
        if ($raffle_id) {
            // --- Lógica UPDATE (se añaden las nuevas columnas) ---
            $sql = "UPDATE raffles SET 
                            name = ?, description = ?, start_number = ?, end_number = ?, 
                            digits = ?, ticket_price = ?, min_purchase = ?, status = ?, 
                            blocked_numbers = ?, currency = ?, combo_deals = ?, 
                            search_by_field = ?, whatsapp_message = ?, enabled_countries = ?,
                            allow_extra_proofs = ?, max_extra_proofs = ?,
                            multi_currency_enabled = ?, multi_currency_prices = ?,
                        show_all_numbers = ?, custom_fields = ? 
                        WHERE id = ?";
            $params = [
                $name, $description, $start_number, $end_number, $digits,
                $ticket_price, $min_purchase, $status, $blocked_numbers_clean,
                $currency, $combo_deals_json, $search_by_field, $whatsapp_message,
                $enabled_countries, $allow_extra_proofs, $max_extra_proofs,
                $multi_currency_enabled, $multi_currency_prices_json, $show_all_numbers, $custom_fields_json, // <-- Nuevos valores
                $raffle_id
            ];
        } else {
            // --- Lógica INSERT (se añaden las nuevas columnas) ---
            $sql = "INSERT INTO raffles (
                            name, description, start_number, end_number, digits, ticket_price, min_purchase, status, 
                            blocked_numbers, currency, combo_deals, search_by_field, whatsapp_message, enabled_countries,
                            allow_extra_proofs, max_extra_proofs, multi_currency_enabled, multi_currency_prices,
                        show_all_numbers, custom_fields
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $params = [
                $name, $description, $start_number, $end_number, $digits, $ticket_price, $min_purchase, $status,
                $blocked_numbers_clean, $currency, $combo_deals_json, $search_by_field, $whatsapp_message,
                $enabled_countries, $allow_extra_proofs, $max_extra_proofs,
                $multi_currency_enabled, $multi_currency_prices_json,
                // --- INICIO DE LA CORRECCIÓN: Se añaden los nuevos valores a los parámetros ---
                $show_all_numbers, $custom_fields_json
                // --- FIN DE LA CORRECCIÓN --- // <-- Nuevos valores
            ];
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $new_raffle_id = $raffle_id ?: $pdo->lastInsertId();

        echo json_encode(['success' => true, 'message' => 'Rifa guardada con éxito.', 'raffle_id' => $new_raffle_id]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al guardar la rifa: ' . $e->getMessage()]);
    }
}

/**
 * CAMBIO: Obtiene los detalles de una rifa específica para rellenar el formulario de edición.
 * Ahora espera el parámetro 'raffle_id'.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getRaffleDetails($pdo)
{
    // Se corrige el nombre del parámetro esperado.
    $raffle_id = $_GET['raffle_id'] ?? 0;
    if (!$raffle_id) {
        echo json_encode(['success' => false, 'message' => 'No se proporcionó un ID de rifa.']);
        return;
    }
    try {
        $stmt = $pdo->prepare("SELECT * FROM raffles WHERE id = ?");
        $stmt->execute([$raffle_id]);
        $raffle = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($raffle) {
            echo json_encode(['success' => true, 'raffle' => $raffle]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Rifa no encontrada.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener detalles de la rifa: ' . $e->getMessage()]);
    }
}

/**
 * NUEVO: Crea una nueva rifa en la base de datos a partir de los datos del formulario de administración.
 * @param PDO $pdo La conexión a la base de datos.
 */
function createRaffle($pdo)
{
    // Recoge todos los datos del formulario
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $total_tickets = $_POST['total_tickets'] ?? 0;
    $digits = $_POST['digits'] ?? 0;
    $ticket_price = $_POST['ticket_price'] ?? 0;
    $min_purchase = $_POST['min_purchase'] ?? 1;
    $status = $_POST['status'] ?? 'inactive';
    $blocked_numbers = $_POST['blocked_numbers'] ?? '';

    if (empty($name) || $total_tickets <= 0 || $digits <= 0 || $ticket_price <= 0) {
        echo json_encode(['success' => false, 'message' => 'Nombre, total de boletos, cifras y precio son obligatorios.']);
        return;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO raffles (name, description, total_tickets, digits, ticket_price, min_purchase, status, blocked_numbers) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$name, $description, $total_tickets, $digits, $ticket_price, $min_purchase, $status, $blocked_numbers]);
        $newRaffleId = $pdo->lastInsertId();

        // Genera los números para la rifa recién creada
        generateInitialNumbers($pdo, $newRaffleId);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Rifa creada con éxito. Los números han sido generados.', 'raffle_id' => $newRaffleId]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al crear la rifa: ' . $e->getMessage()]);
    }
}

/**
 * MODIFICADO: Antes 'updateSettings', ahora 'updateRaffle'. Actualiza una rifa específica.
 * @param PDO $pdo La conexión a la base de datos.
 */
function updateRaffle($pdo)
{
    $raffle_id = $_POST['raffle_id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $ticket_price = $_POST['ticket_price'] ?? 0;
    $min_purchase = $_POST['min_purchase'] ?? 1;
    $status = $_POST['status'] ?? 'inactive';
    $blocked_numbers = $_POST['blocked_numbers'] ?? '';

    if (!$raffle_id || empty($name) || $ticket_price <= 0 || $min_purchase < 1) {
        echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios (ID, Nombre, Precio, Mínimo de compra).']);
        return;
    }

    try {
        $stmt = $pdo->prepare(
            "UPDATE raffles SET name = ?, description = ?, ticket_price = ?, min_purchase = ?, status = ?, blocked_numbers = ? 
             WHERE id = ?"
        );
        $stmt->execute([$name, $description, $ticket_price, $min_purchase, $status, $blocked_numbers, $raffle_id]);
        echo json_encode(['success' => true, 'message' => 'Configuración de la rifa guardada con éxito.']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al guardar la configuración: ' . $e->getMessage()]);
    }
}


// --- FUNCIONES MODIFICADAS PARA MULTI-RIFA ---

/**
 * MODIFICADO: Genera los números para una rifa específica. Puede ser llamado al crear la rifa.
 * @param PDO $pdo La conexión a la base de datos.
 * @param int|null $raffle_id El ID de la rifa para la que se generarán los números.
 */
function generateInitialNumbers($pdo)
{
    // Se obtiene el ID de la rifa desde la petición del frontend.
    $raffle_id = $_POST['raffle_id'] ?? 0;
    if (!$raffle_id) {
        echo json_encode(['success' => false, 'message' => 'ID de rifa no proporcionado.']);
        return;
    }

    try {
        // 1. Obtiene los datos de la rifa específica.
        $stmt = $pdo->prepare("SELECT start_number, end_number, digits FROM raffles WHERE id = ?");
        $stmt->execute([$raffle_id]);
        $raffle = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$raffle) {
            echo json_encode(['success' => false, 'message' => 'No se encontró la rifa especificada.']);
            return;
        }

        // 2. Comprueba si ya existen números para esta rifa específica.
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM numbers WHERE raffle_id = ?");
        $stmt->execute([$raffle_id]);
        $count = $stmt->fetchColumn();

        // 3. Si no hay números, los crea usando el rango start_number y end_number.
        if ($count == 0) {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO numbers (raffle_id, number_value) VALUES (?, ?)");
            for ($i = $raffle['start_number']; $i <= $raffle['end_number']; $i++) {
                $number = str_pad($i, $raffle['digits'], '0', STR_PAD_LEFT);
                $stmt->execute([$raffle_id, $number]);
            }
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Números generados.']);
        } else {
            echo json_encode(['success' => true, 'message' => 'Los números ya existen.']);
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Error al generar números: ' . $e->getMessage()]);
    }
}

/**
 * Obtiene los números y la configuración COMPLETA de una rifa específica.
 * ACTUALIZADO: Ahora también obtiene la lista de países habilitados.
 *
 * @param PDO $pdo La conexión a la base de datos.
 */

// Reemplaza la función getNumbers completa en ajax.php
// Nota: Este código asume que está dentro de una función o archivo de inclusión
// y que las variables $pdo y RESERVATION_TIME están definidas.

function getNumbers($pdo)
{
     $raffle_id = $_POST['raffle_id'] ?? $_GET['raffle_id'] ?? 0;
    
    if (!$raffle_id) {
        echo json_encode(['success' => false, 'message' => 'ID de rifa no válido.']);
        return;
    }

    // Limpia reservaciones expiradas.
    $pdo->exec("UPDATE numbers SET status = 'available', reserved_at = NULL, sale_id = NULL WHERE status = 'reserved' AND reserved_at IS NOT NULL AND reserved_at < NOW() - INTERVAL " . RESERVATION_TIME . " MINUTE");

    // Selecciona la información de la rifa, incluyendo las nuevas columnas.
    $stmt_raffle = $pdo->prepare("SELECT
                                      ticket_price, digits, min_purchase, combo_deals,
                                      search_by_field, enabled_countries, currency,
                                      multi_currency_enabled, multi_currency_prices,
                                      show_all_numbers, custom_fields, blocked_numbers
                                  FROM raffles WHERE id = ?");
    $stmt_raffle->execute([$raffle_id]);
    $raffle_info = $stmt_raffle->fetch(PDO::FETCH_ASSOC);

    // Decodifica los datos JSON.
    $raffle_info['combo_deals'] = json_decode($raffle_info['combo_deals'] ?? '[]', true);
    if (isset($raffle_info['multi_currency_prices'])) {
        $raffle_info['multi_currency_prices'] = json_decode($raffle_info['multi_currency_prices'] ?? '[]', true);
    }
    if (isset($raffle_info['custom_fields'])) {
        $raffle_info['custom_fields'] = json_decode($raffle_info['custom_fields'] ?? '[]', true);
    }
    
    // Obtiene una lista de números bloqueados para el sorteo, si existen.
    $blocked_numbers_list = [];
    if (!empty($raffle_info['blocked_numbers'])) {
        $blocked_numbers_list = array_map('trim', explode(',', $raffle_info['blocked_numbers']));
    }

    // Consulta todos los números asociados a la rifa.
    $stmt = $pdo->prepare("SELECT number_value, status, sale_id FROM numbers WHERE raffle_id = ? ORDER BY number_value ASC");
    $stmt->execute([$raffle_id]);
    $numbers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtiene los números asignados a CUALQUIER vendedor para esta rifa.
    $stmt_assigned = $pdo->prepare("SELECT n.number_value FROM vendor_assignments va JOIN numbers n ON va.number_id = n.id WHERE va.raffle_id = ?");
    $stmt_assigned->execute([$raffle_id]);
    $assigned_numbers = $stmt_assigned->fetchAll(PDO::FETCH_COLUMN, 0);

    // Procesa cada número para ajustar su estado en función de reglas específicas.
    $session_id = session_id();
    foreach ($numbers as &$number) {
        // Marca como 'sold' los números que se encuentran en la lista de bloqueados.
        if (in_array($number['number_value'], $blocked_numbers_list)) {
            $number['status'] = 'sold';
        // SOLUCIÓN: Si el número está en la lista de asignados a un vendedor, lo marcamos como 'reserved'.
        } elseif (in_array($number['number_value'], $assigned_numbers)) {
            $number['status'] = 'reserved';
        // Marca como 'selected' los números que están reservados por el usuario actual.
        } elseif ($number['status'] === 'reserved' && $number['sale_id'] == $session_id) {
            $number['status'] = 'selected';
        }
    }
    unset($number); // Rompe la referencia para evitar efectos secundarios.

    // SOLUCIÓN: Si la opción show_all_numbers está desactivada, filtramos el array final.
    if (isset($raffle_info['show_all_numbers']) && $raffle_info['show_all_numbers'] == 0) {
        $numbers = array_filter($numbers, function($num) {
            return $num['status'] === 'available' || $num['status'] === 'selected';
        });
    }

    // Retorna los datos de los números y la información de la rifa en formato JSON.
    echo json_encode(['success' => true, 'numbers' => array_values($numbers), 'raffle' => $raffle_info]);
}




/**
 * MODIFICADO: Reserva un número para una rifa específica.
 * @param PDO $pdo La conexión a la base de datos.
 */
function selectNumber($pdo)
{
    $number_value = $_POST['number'] ?? '';
    $raffle_id = $_POST['raffle_id'] ?? 0;
    
    // <-- INICIO DE LA MODIFICACIÓN
    // Si la sesión del vendedor existe, usamos un ID único para él. Si no, usamos el ID de sesión público.
    if (isset($_SESSION['vendor_id'])) {
        $session_id = 'vendor_' . $_SESSION['vendor_id']; 
    } else {
        $session_id = session_id();
    }
    // <-- FIN DE LA MODIFICACIÓN

    $is_random = false;

    if (!$raffle_id || empty($number_value)) {
        echo json_encode(['success' => false, 'message' => 'Faltan datos (número o ID de rifa).']);
        return;
    }

    if ($number_value === 'random') {
        $is_random = true;
        $stmt = $pdo->prepare("SELECT number_value FROM numbers WHERE status = 'available' AND raffle_id = ? ORDER BY RAND() LIMIT 1");
        $stmt->execute([$raffle_id]);
        $random_number = $stmt->fetchColumn();
        if ($random_number) {
            $number_value = $random_number;
        } else {
            echo json_encode(['success' => false, 'message' => 'No hay números disponibles para seleccionar al azar.']);
            return;
        }
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT status FROM numbers WHERE number_value = ? AND raffle_id = ? FOR UPDATE");
        $stmt->execute([$number_value, $raffle_id]);
        $number = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($number && $number['status'] === 'available') {
            $stmt_update = $pdo->prepare("UPDATE numbers SET status = 'reserved', reserved_at = NOW(), sale_id = ? WHERE number_value = ? AND raffle_id = ?");
            $stmt_update->execute([$session_id, $number_value, $raffle_id]);
            $pdo->commit();
            echo json_encode(['success' => true, 'number' => $number_value, 'is_random' => $is_random]);
        } else {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'El número ya no está disponible.']);
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
    }
}

/**
 * MODIFICADO: Libera un número reservado en una rifa específica.
 * @param PDO $pdo La conexión a la base de datos.
 */
function deselectNumber($pdo)
{
    $number_value = $_POST['number'] ?? '';
    $raffle_id = $_POST['raffle_id'] ?? 0;
    
    // <-- INICIO DE LA MODIFICACIÓN
    // Misma lógica: usamos el ID del vendedor si existe, si no, el ID de sesión público.
    if (isset($_SESSION['vendor_id'])) {
        $session_id = 'vendor_' . $_SESSION['vendor_id'];
    } else {
        $session_id = session_id();
    }
    // <-- FIN DE LA MODIFICACIÓN

    if (!$raffle_id || empty($number_value)) {
        echo json_encode(['success' => false, 'message' => 'Faltan datos (número o ID de rifa).']);
        return;
    }

    // La consulta ahora libera el número solo si coincide con el ID de sesión o el ID del vendedor.
    $stmt = $pdo->prepare("UPDATE numbers SET status = 'available', reserved_at = NULL, sale_id = NULL WHERE number_value = ? AND raffle_id = ? AND status = 'reserved' AND sale_id = ?");
    $stmt->execute([$number_value, $raffle_id, $session_id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        // No se pudo liberar, probablemente porque ya no estaba reservado por esta sesión.
        echo json_encode(['success' => false, 'message' => 'No se pudo liberar el número.']);
    }
}

// title: ajax.php (Función submitParticipation)
/**
 * Procesa el envío de una participación, guarda los datos, el comprobante,
 * el número de teléfono completo, la moneda utilizada, y genera un token único 
 * para el ticket virtual del cliente.
 *
 * @param PDO $pdo La conexión a la base de datos.
 */
function submitParticipation($pdo)
{
    // --- 1. Recolección de datos del formulario ---
    $raffle_id = $_POST['raffle_id'] ?? 0;
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $numbers = $_POST['numbers'] ?? [];
    $terms = $_POST['terms'] ?? '';
    $session_id = session_id();
    $country_code = trim($_POST['country_code'] ?? '');
    $ref_code = trim($_POST['ref_code'] ?? '');
    $currency_used = trim($_POST['currency_used'] ?? '');
    $custom_fields_data = $_POST['custom_fields'] ?? [];
    $custom_fields_json = !empty($custom_fields_data) ? json_encode($custom_fields_data) : null;

    // --- 2. Validación de datos de entrada ---
    if (!$raffle_id || empty($name) || empty($phone) || empty($email) || empty($numbers) || !is_array($numbers) || $terms !== 'on') {
        echo json_encode(['success' => false, 'message' => 'Todos los campos, incluida la aceptación de términos, son obligatorios.']);
        return;
    }

    // --- 3. Inicio de la transacción para asegurar la integridad de los datos ---
    $pdo->beginTransaction();
    try {
        // --- Obtener detalles de la rifa para validaciones del lado del servidor ---
        // <-- CORRECCIÓN: Traemos 'multi_currency_prices' que contiene la estructura completa.
        $stmt_raffle = $pdo->prepare("SELECT id, ticket_price, min_purchase, combo_deals, currency, multi_currency_prices, multi_currency_enabled FROM raffles WHERE id = ?");
        $stmt_raffle->execute([$raffle_id]);
        $raffle = $stmt_raffle->fetch(PDO::FETCH_ASSOC);

        if (!$raffle) {
            throw new Exception("La rifa seleccionada no es válida.");
        }
        if (count($numbers) < $raffle['min_purchase']) {
            throw new Exception('No se cumple con el mínimo de compra de ' . $raffle['min_purchase'] . ' boletos.');
        }

        // --- INICIO DE LÓGICA DE CÁLCULO CORREGIDA ---
        $price_per_ticket = $raffle['ticket_price'];
        $final_currency = $raffle['currency']; // Moneda por defecto
        $total_amount_default_currency = 0; // Esta será la cantidad normalizada a la moneda principal

        if (intval($raffle['multi_currency_enabled']) === 1 && !empty($currency_used) && $currency_used !== $raffle['currency']) {
            $pricesData = json_decode($raffle['multi_currency_prices'], true);
            
            // <-- CORRECCIÓN CRÍTICA: Verificamos que exista el precio DENTRO del objeto de la moneda.
            if (isset($pricesData[$currency_used]) && isset($pricesData[$currency_used]['price'])) {
                // <-- CORRECCIÓN CRÍTICA: Extraemos SOLO el valor del precio.
                $price_per_ticket = $pricesData[$currency_used]['price'];
                $final_currency = $currency_used;
            }
        }
        
        $amount_in_currency = calculateTotalPrice(count($numbers), $price_per_ticket, json_decode($raffle['combo_deals'], true) ?: []);
        
        // Para consistencia en reportes, guardamos el mismo valor en ambas columnas.
        // Una mejora futura podría ser añadir tasas de cambio reales.
        $total_amount_default_currency = $amount_in_currency;
        // --- FIN DE LÓGICA DE CÁLCULO CORREGIDA ---

       // --- Procesar subida del comprobante de pago (sin cambios) ---
        $payment_proof_path = null;
        if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] == 0) {
            $target_dir = "uploads/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);
            $file_extension = strtolower(pathinfo($_FILES["payment_proof"]["name"], PATHINFO_EXTENSION));
            $new_filename = "comprobante_" . $raffle['id'] . "_" . time() . "." . $file_extension;
            $target_file = $target_dir . $new_filename;
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
            $check = @getimagesize($_FILES["payment_proof"]["tmp_name"]);
            if (($check !== false || $file_extension === 'pdf') && in_array($file_extension, $allowed_types)) {
                if (move_uploaded_file($_FILES["payment_proof"]["tmp_name"], $target_file)) {
                    $payment_proof_path = $target_file;
                }
            } else {
                throw new Exception("El archivo subido no es un formato válido (jpg, jpeg, png, gif, pdf).");
            }
        }
        
        // --- Ensamblar el número de teléfono completo (sin cambios) ---
        $client_phone_full = $country_code ? $country_code . $phone : null;

        // --- LÓGICA DE VENDEDORES (sin cambios) ---
        $vendor_id = null;
        if (!empty($ref_code)) {
            $stmt_vendor = $pdo->prepare("SELECT id FROM vendors WHERE unique_code = ? AND status = 'active'");
            $stmt_vendor->execute([$ref_code]);
            $vendor = $stmt_vendor->fetch(PDO::FETCH_ASSOC);
            if ($vendor) {
                $vendor_id = $vendor['id'];
            }
        }

        // --- 4. Guardar la venta en la base de datos con los valores correctos ---
        $ticket_token = bin2hex(random_bytes(20));
        // <-- CORRECCIÓN: Asegúrate de que el nombre de la columna sea `custom_fields`
        $sql_insert_sale = "INSERT INTO sales 
            (raffle_id, vendor_id, client_name, client_phone, client_phone_full, client_email, total_amount, currency_used, amount_in_currency, custom_data, payment_proof_path, ticket_token, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        
        $stmt_sale = $pdo->prepare($sql_insert_sale);
        $stmt_sale->execute([
            $raffle_id, 
            $vendor_id, 
            $name, 
            $phone, 
            $client_phone_full,
            $email,
            $total_amount_default_currency,
            $final_currency,
            $amount_in_currency,
            $custom_fields_json, // <-- Nombre de variable corregido
            $payment_proof_path, 
            $ticket_token
        ]);
        $sale_id = $pdo->lastInsertId();

        // --- 5. Asociar los números comprados con el ID de la venta (sin cambios) ---
        $placeholders = rtrim(str_repeat('?,', count($numbers)), ',');
        $stmt_update = $pdo->prepare(
            "UPDATE numbers SET sale_id = ?, reserved_at = NULL WHERE number_value IN ($placeholders) 
             AND raffle_id = ? AND status = 'reserved' AND sale_id = ?"
        );
        $params = array_merge([$sale_id], $numbers, [$raffle_id, $session_id]);
        $stmt_update->execute($params);

        if ($stmt_update->rowCount() != count($numbers)) {
            throw new Exception("Alguno de los números seleccionados expiró o ya no estaba disponible.");
        }

        // --- 6. Confirmar la transacción (sin cambios) ---
        $pdo->commit();

        // --- 7. Enviar respuesta de éxito (sin cambios) ---
        echo json_encode([
            'success'      => true,
            'message'      => '¡Participación registrada con éxito!',
            'sale_id'      => $sale_id,
            'ticket_token' => $ticket_token
        ]);
    } catch (Exception $e) {
        // Si algo falla, revertir todos los cambios
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al registrar: ' . $e->getMessage()]);
    }
}
/**
 * NUEVO: Función de ayuda para calcular el precio total aplicando las reglas de combos.
 * @param int $quantity Cantidad de boletos.
 * @param float $price Precio individual.
 * @param array $deals Reglas de combos.
 * @return float Precio total calculado.
 */
function calculateTotalPrice($quantity, $price, $deals)
{
    if (empty($deals)) {
        return $quantity * $price;
    }
    // Ordena los combos de mayor cantidad a menor para aplicar la mejor oferta primero.
    usort($deals, function ($a, $b) {
        return $b['quantity'] <=> $a['quantity'];
    });

    $totalPrice = 0;
    $remainingQty = $quantity;

    foreach ($deals as $deal) {
        $dealQty = intval($deal['quantity']);
        $dealPrice = floatval($deal['price']);
        if ($remainingQty >= $dealQty) {
            $numDeals = floor($remainingQty / $dealQty);
            $totalPrice += $numDeals * $dealPrice;
            $remainingQty %= $dealQty;
        }
    }
    // Añade el costo de los boletos restantes que no entraron en ningún combo.
    $totalPrice += $remainingQty * $price;
    return $totalPrice;
}
// --- FUNCIONES DE ADMINISTRADOR (SIN CAMBIOS O MÍNIMOS) ---

/**
 * MODIFICADO: Obtiene estadísticas filtradas por rifa específica.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getDashboardStats($pdo)
{
    $raffle_id = $_GET['raffle_id'] ?? 0;
    if (!$raffle_id) {
        echo json_encode(['success' => false, 'message' => 'Debe seleccionar una rifa para ver las estadísticas.']);
        return;
    }

    $filter = $_GET['filter'] ?? 'day';
    $date_condition = '';
    switch ($filter) {
        case 'week':
            $date_condition = "AND s.created_at >= CURDATE() - INTERVAL 7 DAY";
            break;
        case 'month':
            $date_condition = "AND s.created_at >= CURDATE() - INTERVAL 1 MONTH";
            break;
        case 'day':
        default:
            $date_condition = "AND DATE(s.created_at) = CURDATE()";
            break;
    }

    $stmt_sales = $pdo->prepare("SELECT COUNT(s.id) as total_sales, SUM(s.total_amount) as total_revenue FROM sales s WHERE s.raffle_id = ? AND s.status = 'approved' " . $date_condition);
    $stmt_sales->execute([$raffle_id]);
    $sales_data = $stmt_sales->fetch(PDO::FETCH_ASSOC);

    $stmt_pending = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE raffle_id = ? AND status = 'pending'");
    $stmt_pending->execute([$raffle_id]);
    $pending_count = $stmt_pending->fetchColumn();

    $stmt_total_sold = $pdo->prepare("SELECT COUNT(*) FROM numbers WHERE raffle_id = ? AND status = 'sold'");
    $stmt_total_sold->execute([$raffle_id]);
    $total_sold_count = $stmt_total_sold->fetchColumn();

    $stmt_total_available = $pdo->prepare("SELECT COUNT(*) FROM numbers WHERE raffle_id = ? AND status = 'available'");
    $stmt_total_available->execute([$raffle_id]);
    $total_available_count = $stmt_total_available->fetchColumn();

    echo json_encode([
        'success' => true,
        'sales_count' => $sales_data['total_sales'] ?? 0,
        'revenue' => number_format($sales_data['total_revenue'] ?? 0, 0, ',', '.'),
        'pending_count' => $pending_count,
        'total_sold' => $total_sold_count,
        'total_available' => $total_available_count
    ]);
}

/**
 * MODIFICADO: Obtiene la lista de ventas para una rifa específica, incluyendo la Cédula del cliente.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getSales($pdo)
{
    $raffle_id = $_GET['raffle_id'] ?? 0;
    if (!$raffle_id) {
        echo json_encode(['success' => false, 'message' => 'Debe seleccionar una rifa para ver las ventas.']);
        return;
    }

    // <-- PASO 1: Se añade 's.custom_data' a la consulta SQL
    $stmt = $pdo->prepare("
        SELECT s.id, s.client_name, s.client_phone, s.client_email, s.total_amount, 
               s.currency_used, s.amount_in_currency, s.status, s.created_at, 
               s.payment_proof_path, s.custom_data, 
               GROUP_CONCAT(n.number_value ORDER BY n.number_value) as numbers
        FROM sales s
        LEFT JOIN numbers n ON s.id = n.sale_id
        WHERE s.raffle_id = ?
        GROUP BY s.id
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$raffle_id]);
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // <-- PASO 2: Se procesa el JSON para extraer la Cédula
    foreach ($sales as $key => $sale) {
        $cedula = 'N/A'; // Valor por defecto si no se encuentra
        
        // Revisamos que la columna no esté vacía
        if (!empty($sale['custom_data'])) {
            // Decodificamos el JSON a un array de PHP
            $customData = json_decode($sale['custom_data'], true);
            
            // Verificamos si la clave 'Cedula' existe en el array
            if (isset($customData['Cedula'])) {
                $cedula = $customData['Cedula'];
            }
        }
        // Creamos un nuevo campo 'client_cedula' en los datos de la venta
        $sales[$key]['client_cedula'] = $cedula;
    }

    echo json_encode(['success' => true, 'sales' => $sales]);
}

// --- NUEVA VERSIÓN DE LA FUNCIÓN (DESPUÉS) ---

/**
 * Actualiza el estado de una venta y, si se aprueba y tiene un vendedor,
 * calcula y registra la comisión correspondiente.
 * @param PDO $pdo La conexión a la base de datos.
 * @param string $new_status El nuevo estado ('approved' o 'rejected').
 */
function updateSaleStatus($pdo, $new_status)
{
    $sale_id = $_POST['sale_id'] ?? 0;
    if ($sale_id == 0) {
        echo json_encode(['success' => false, 'message' => 'ID de venta no válido.']);
        return;
    }

    $pdo->beginTransaction();
    try {
        // 1. Actualizar el estado de la venta
        $stmt_sale = $pdo->prepare("UPDATE sales SET status = ? WHERE id = ?");
        $stmt_sale->execute([$new_status, $sale_id]);

        if ($new_status === 'approved') {
            // 2. Marcar los números como 'vendidos'
            $stmt_numbers = $pdo->prepare("UPDATE numbers SET status = 'sold' WHERE sale_id = ?");
            $stmt_numbers->execute([$sale_id]);
            $message = 'Venta aprobada.';

            // --- INICIO DE LA NUEVA LÓGICA DE COMISIONES ---

            // 3. Verificar si la venta tiene un vendedor asociado
            $stmt_check_vendor = $pdo->prepare("
                SELECT s.vendor_id, s.total_amount, v.commission_type, v.commission_value 
                FROM sales s
                JOIN vendors v ON s.vendor_id = v.id
                WHERE s.id = ? AND s.vendor_id IS NOT NULL
            ");
            $stmt_check_vendor->execute([$sale_id]);
            $sale_vendor_data = $stmt_check_vendor->fetch(PDO::FETCH_ASSOC);

            if ($sale_vendor_data) {
                // Si la venta tiene un vendedor, calculamos su comisión
                $commission_amount = 0;
                $vendor_id = $sale_vendor_data['vendor_id'];
                $total_amount = $sale_vendor_data['total_amount'];
                $commission_type = $sale_vendor_data['commission_type'];
                $commission_value = $sale_vendor_data['commission_value'];

                // TODO: En el futuro, aquí se añadiría la lógica para buscar comisiones generales si las individuales son NULL.
                
                if ($commission_type == 'percentage' && $commission_value > 0) {
                    // Cálculo por porcentaje
                    $commission_amount = ($total_amount * $commission_value) / 100;
                } elseif ($commission_type == 'fixed' && $commission_value > 0) {
                    // Monto fijo
                    $commission_amount = $commission_value;
                }

                if ($commission_amount > 0) {
                    // 4. Insertar el registro de la comisión en el libro contable
                    $stmt_ledger = $pdo->prepare(
                        "INSERT INTO vendor_ledger (vendor_id, sale_id, type, amount, status) VALUES (?, ?, 'commission', ?, 'unpaid')"
                    );
                    $stmt_ledger->execute([$vendor_id, $sale_id, $commission_amount]);
                    $message .= ' Comisión generada para el vendedor.';

                    // --- INICIO DE CÓDIGO AÑADIDO ---
                    log_event($pdo, 'INFO', 'COMMISSION_CREATED', "Comisión de {$commission_amount} generada para la venta #{$sale_id}.", ['sale_id' => $sale_id, 'vendor_id' => $vendor_id]);
                    // --- FIN DE CÓDIGO AÑADIDO ---
                }
            }
            // --- FIN DE LA NUEVA LÓGICA DE COMISIONES ---
             enviar_notificacion_builderbot($sale_id, $pdo);

        } else { // 'rejected'
            // Si la venta se rechaza, los números se liberan
            $stmt_numbers = $pdo->prepare("UPDATE numbers SET status = 'available', sale_id = NULL, reserved_at = NULL WHERE sale_id = ?");
            $stmt_numbers->execute([$sale_id]);
            $message = 'Venta rechazada y números liberados.';

            // IMPORTANTE: Anular cualquier comisión previamente generada por si se aprueba y luego se rechaza.
            $stmt_void_commission = $pdo->prepare(
                "UPDATE vendor_ledger SET status = 'voided' WHERE sale_id = ? AND type = 'commission'"
            );
            $stmt_void_commission->execute([$sale_id]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => $message]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al actualizar la venta: ' . $e->getMessage()]);
    }
}
/**
 * SIN CAMBIOS: La gestión de administradores es global, no por rifa.
 * @param PDO $pdo La conexión a la base de datos.
 */
function registerAdmin($pdo)
{
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Usuario y contraseña son requeridos.']);
        return;
    }

    try {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
        $stmt->execute([$username, $hashed_password]);
        echo json_encode(['success' => true, 'message' => 'Administrador registrado con éxito.']);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) { // Código de error para entrada duplicada
            echo json_encode(['success' => false, 'message' => 'El nombre de usuario ya existe.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
        }
    }
}

/**
 * Obtiene todos los detalles de una venta específica para mostrarlos en el modal de edición.
 * Esta versión actualizada también obtiene el nombre de la rifa, la plantilla de mensaje
 * de WhatsApp asociada Y la lista completa de comprobantes de pago con su tipo de archivo.
 *
 * @param PDO $pdo La conexión a la base de datos.
 */
function getSaleDetails($pdo)
{
    // 1. Obtiene el ID de la venta desde la petición GET.
    $sale_id = $_GET['sale_id'] ?? 0;
    if (!$sale_id) {
        echo json_encode(['success' => false, 'message' => 'ID de venta no proporcionado.']);
        return;
    }

    try {
        // 2. Realiza una consulta que une las tablas 'sales' y 'raffles'.
        $stmt_sale = $pdo->prepare("
            SELECT s.*, r.name as raffle_name, r.whatsapp_message 
            FROM sales s
            JOIN raffles r ON s.raffle_id = r.id
            WHERE s.id = ?
        ");
        $stmt_sale->execute([$sale_id]);
        $sale = $stmt_sale->fetch(PDO::FETCH_ASSOC);

        // Si no se encuentra la venta, se devuelve un error.
        if (!$sale) {
            echo json_encode(['success' => false, 'message' => 'Venta no encontrada.']);
            return;
        }

        // --- Construir la URL completa del ticket ---
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'];
        $path = dirname($_SERVER['PHP_SELF']);
        $ticket_url = rtrim("$protocol$host$path", '/') . "/ticket.php?token=" . $sale['ticket_token'];
        $sale['ticket_url'] = $ticket_url;

        // 3. Obtiene por separado la lista de números asociados a esa venta.
        $stmt_numbers = $pdo->prepare("SELECT number_value FROM numbers WHERE sale_id = ? ORDER BY number_value ASC");
        $stmt_numbers->execute([$sale_id]);
        $numbers = $stmt_numbers->fetchAll(PDO::FETCH_COLUMN);

        // 4. Añade los números al array de la venta como un string.
        $sale['numbers_string'] = implode(', ', $numbers);

        // --- CAMBIO: Obtener TODOS los comprobantes y determinar su tipo ---
        // Se define una lista de extensiones de imagen para la validación.
        $image_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        $all_proofs = [];

        // Lógica para el comprobante inicial.
        if (!empty($sale['payment_proof_path'])) {
            $ext = strtolower(pathinfo($sale['payment_proof_path'], PATHINFO_EXTENSION));
            $all_proofs[] = [
                'file_path' => $sale['payment_proof_path'],
                'label' => 'Comprobante Inicial',
                // Se determina el tipo de archivo y se añade al array.
                'type' => in_array($ext, $image_extensions) ? 'image' : 'pdf'
            ];
        }

        // Lógica para los comprobantes adicionales.
        $stmt_extra_proofs = $pdo->prepare("SELECT file_path FROM payment_proofs WHERE sale_id = ?");
        $stmt_extra_proofs->execute([$sale_id]);
        while ($row = $stmt_extra_proofs->fetch(PDO::FETCH_ASSOC)) {
            $ext = strtolower(pathinfo($row['file_path'], PATHINFO_EXTENSION));
            $all_proofs[] = [
                'file_path' => $row['file_path'],
                'label' => 'Comprobante Adicional',
                // Se determina el tipo de archivo y se añade al array.
                'type' => in_array($ext, $image_extensions) ? 'image' : 'pdf'
            ];
        }
        $sale['all_proofs'] = $all_proofs; // Se añade la lista completa al array de la venta.

        // 5. Devuelve todos los datos en formato JSON.
        echo json_encode(['success' => true, 'sale' => $sale]);
    } catch (Exception $e) {
        // Manejo de errores de la base de datos.
        echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
    }
}
/**
 * Maneja la subida de comprobantes adicionales desde la página del ticket del cliente.
 * Incluye validaciones de seguridad.
 * @param PDO $pdo La conexión a la base de datos.
 */
function uploadExtraProof($pdo) {
    $token = $_POST['token'] ?? '';
    if (empty($token) || !isset($_FILES['proof_file'])) {
        echo json_encode(['success' => false, 'message' => 'Faltan datos para la subida.']);
        return;
    }

    try {
        // 1. Obtener la venta y la configuración de la rifa usando el token.
        $stmt = $pdo->prepare("
            SELECT s.id as sale_id, r.allow_extra_proofs, r.max_extra_proofs, r.id as raffle_id
            FROM sales s
            JOIN raffles r ON s.raffle_id = r.id
            WHERE s.ticket_token = ?
        ");
        $stmt->execute([$token]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            throw new Exception("Ticket no válido.");
        }

        // 2. Validaciones de seguridad
        if ($data['allow_extra_proofs'] != 1) {
            throw new Exception("Esta rifa no permite subir comprobantes adicionales.");
        }

        // Contar cuántos comprobantes ya existen para esta venta
        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM payment_proofs WHERE sale_id = ?");
        $stmt_count->execute([$data['sale_id']]);
        $current_proofs = $stmt_count->fetchColumn();

        if ($current_proofs >= $data['max_extra_proofs']) {
            throw new Exception("Ya has alcanzado el límite de " . $data['max_extra_proofs'] . " comprobantes.");
        }

        // 3. Procesar el archivo (lógica similar a la de submitParticipation)
        $file = $_FILES['proof_file'];
        if ($file['error'] != 0) {
            throw new Exception("Error al subir el archivo.");
        }

        $target_dir = "uploads/";
        $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        $new_filename = "comprobante_extra_" . $data['raffle_id'] . "_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
        if (!in_array($file_extension, $allowed_types)) {
            throw new Exception("Tipo de archivo no permitido.");
        }
        // Seguridad: Limitar tamaño del archivo a 5MB
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception("El archivo es demasiado grande (máximo 5MB).");
        }

        if (move_uploaded_file($file["tmp_name"], $target_file)) {
            // 4. Guardar la ruta en la nueva tabla 'payment_proofs'
            $stmt_insert = $pdo->prepare("INSERT INTO payment_proofs (sale_id, file_path) VALUES (?, ?)");
            $stmt_insert->execute([$data['sale_id'], $target_file]);
            echo json_encode(['success' => true, 'message' => '¡Comprobante subido! Ha sido añadido a tu lista. Lo revisaremos pronto.']);
        } else {
            throw new Exception("No se pudo guardar el archivo.");
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
/**
 * Actualiza los detalles de una venta, incluyendo datos del cliente y números asignados.
 * Incluye validaciones de seguridad para evitar la asignación de números ya ocupados.
 * @param PDO $pdo La conexión a la base de datos.
 */
function updateSaleDetails($pdo)
{
    // Recoger datos del POST
    $sale_id = $_POST['sale_id'] ?? 0;
    $name = trim($_POST['client_name'] ?? '');
    $phone = trim($_POST['client_phone'] ?? '');
    $email = trim($_POST['client_email'] ?? '');
    $new_numbers_str = $_POST['numbers'] ?? '';

    if (!$sale_id || empty($name) || empty($phone) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios.']);
        return;
    }

    // Limpiar y convertir el string de nuevos números en un array
    $new_numbers = array_filter(array_map('trim', explode(',', $new_numbers_str)));

    $pdo->beginTransaction();
    try {
        // Obtener el raffle_id de la venta
        $stmt_raffle = $pdo->prepare("SELECT raffle_id FROM sales WHERE id = ?");
        $stmt_raffle->execute([$sale_id]);
        $raffle_id = $stmt_raffle->fetchColumn();

        // --- VALIDACIÓN DE SEGURIDAD CRÍTICA ---
        // Verificar si alguno de los nuevos números ya está ocupado por OTRA venta.
        if (!empty($new_numbers)) {
            $placeholders = rtrim(str_repeat('?,', count($new_numbers)), ',');
            $sql_check = "SELECT number_value FROM numbers WHERE raffle_id = ? AND number_value IN ($placeholders) AND status != 'available' AND (sale_id IS NULL OR sale_id != ?)";
            $stmt_check = $pdo->prepare($sql_check);
            $params_check = array_merge([$raffle_id], $new_numbers, [$sale_id]);
            $stmt_check->execute($params_check);
            $occupied_numbers = $stmt_check->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($occupied_numbers)) {
                throw new Exception("Los siguientes números ya están ocupados: " . implode(', ', $occupied_numbers));
            }
        }

        // 1. Liberar TODOS los números antiguos asociados a esta venta.
        $stmt_release = $pdo->prepare("UPDATE numbers SET sale_id = NULL, status = 'available' WHERE sale_id = ?");
        $stmt_release->execute([$sale_id]);

        // 2. Asignar los NUEVOS números a esta venta.
        if (!empty($new_numbers)) {
            $placeholders_assign = rtrim(str_repeat('?,', count($new_numbers)), ',');
            $stmt_assign = $pdo->prepare("UPDATE numbers SET sale_id = ?, status = 'sold' WHERE raffle_id = ? AND number_value IN ($placeholders_assign)");
            $params_assign = array_merge([$sale_id, $raffle_id], $new_numbers);
            $stmt_assign->execute($params_assign);
        }

        // 3. Actualizar los datos del cliente en la tabla 'sales'.
        $stmt_update_sale = $pdo->prepare("UPDATE sales SET client_name = ?, client_phone = ?, client_email = ? WHERE id = ?");
        $stmt_update_sale->execute([$name, $phone, $email, $sale_id]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => '¡Venta actualizada con éxito!']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $e->getMessage()]);
    }

}
// ... TODO tu código existente de ajax.php ...

/**
 * Obtiene la lista completa de vendedores con sus estadísticas clave para el panel de admin.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getVendorsList($pdo) {
    try {
        // Esta consulta compleja calcula las comisiones pendientes y el saldo total (caja) de cada vendedor.
        $stmt = $pdo->query("
            SELECT 
                v.id,
                v.first_name,
                v.last_name,
                v.email,
                v.phone,
                v.unique_code,
                v.status,
                COALESCE(SUM(CASE WHEN l.type = 'commission' AND l.status = 'unpaid' THEN l.amount ELSE 0 END), 0) as pending_commissions,
                COALESCE(SUM(l.amount), 0) as balance
            FROM vendors v
            LEFT JOIN vendor_ledger l ON v.id = l.vendor_id
            GROUP BY v.id
            ORDER BY v.created_at DESC
        ");
        $vendors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'vendors' => $vendors]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener vendedores: ' . $e->getMessage()]);
    }
}

/**
 * Guarda un vendedor (crea uno nuevo o actualiza uno existente).
 * Maneja campos personalizados y la actualización segura de la contraseña.
 * @param PDO $pdo La conexión a la base de datos.
 */
function saveVendor($pdo) {
    // Recolección de datos del formulario
    $vendor_id = $_POST['vendor_id'] ?: null;
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $unique_code = trim($_POST['unique_code'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $commission_type = $_POST['commission_type'] ?: null;
    $commission_value = $_POST['commission_value'] ?: null;
    // --- LÍNEA A AÑADIR ---
    //$restrict_numbers = isset($_POST['restrict_to_assigned_numbers']) ? 1 : 0;
    // CORRECCIÓN: Se valida el valor exacto de 'on' o '1' para determinar si el checkbox está activo.
    $restrict_numbers = (isset($_POST['restrict_to_assigned_numbers']) && ($_POST['restrict_to_assigned_numbers'] === 'on' || $_POST['restrict_to_assigned_numbers'] === '1')) ? 1 : 0;
    //$restrict_numbers = ($_POST['restrict_to_assigned_numbers'] ?? '0') === '1' ? 1 : 0;

    // Manejo de campos personalizados
    $custom_fields_keys = $_POST['custom_fields_keys'] ?? [];
    $custom_fields_values = $_POST['custom_fields_values'] ?? [];
    $custom_fields = [];
    foreach ($custom_fields_keys as $index => $key) {
        if (!empty($key) && isset($custom_fields_values[$index])) {
            $custom_fields[trim($key)] = trim($custom_fields_values[$index]);
        }
    }
    $custom_fields_json = !empty($custom_fields) ? json_encode($custom_fields) : null;

    // Generar código único si está vacío
    if (empty($unique_code)) {
        $unique_code = strtoupper(substr($first_name, 0, 2)) . strtoupper(substr($last_name, 0, 2)) . random_int(100, 999);
    }

    try {
        if ($vendor_id) {
            // Lógica de ACTUALIZACIÓN
            $sql = "UPDATE vendors SET username = ?, first_name = ?, last_name = ?, email = ?, phone = ?, status = ?, unique_code = ?, custom_fields = ?, commission_type = ?, commission_value = ?, restrict_to_assigned_numbers = ? WHERE id = ?";
            $params = [$username, $first_name, $last_name, $email, $phone, $status, $unique_code, $custom_fields_json, $commission_type, $commission_value, $restrict_numbers, $vendor_id];

            // Actualizar contraseña SOLO si se proporcionó una nueva
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt_pass = $pdo->prepare("UPDATE vendors SET password = ? WHERE id = ?");
                $stmt_pass->execute([$hashed_password, $vendor_id]);
            }

        } else {
            // Lógica de CREACIÓN
            if (empty($password)) throw new Exception("La contraseña es obligatoria para nuevos vendedores.");
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO vendors (username, password, first_name, last_name, email, phone, status, unique_code, custom_fields, commission_type, commission_value, restrict_to_assigned_numbers) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $params = [$username, $hashed_password, $first_name, $last_name, $email, $phone, $status, $unique_code, $custom_fields_json, $commission_type, $commission_value, $restrict_numbers];
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // --- INICIO DE CÓDIGO AÑADIDO ---
        $new_vendor_id = $vendor_id ?: $pdo->lastInsertId();
        $log_message = $vendor_id ? "El vendedor #{$vendor_id} fue actualizado." : "Se creó el nuevo vendedor #{$new_vendor_id} ({$username}).";
        log_event($pdo, 'INFO', 'VENDOR_SAVED', $log_message, ['vendor_id' => $new_vendor_id]);
        // --- FIN DE CÓDIGO AÑADIDO ---
        
        echo json_encode(['success' => true, 'message' => 'Vendedor guardado con éxito.']);

    } catch (Exception $e) {
        // Captura errores comunes como usuario o email duplicado
        if ($e instanceof PDOException && $e->errorInfo[1] == 1062) {
             echo json_encode(['success' => false, 'message' => 'Error: El nombre de usuario, email o código único ya existe.']);
        } else {
             echo json_encode(['success' => false, 'message' => 'Error al guardar: ' . $e->getMessage()]);
        }
    }
}
/**
 * Obtiene los detalles de un único vendedor para rellenar el formulario de edición.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getVendorDetails($pdo) {
    $vendor_id = $_GET['id'] ?? 0;
    if (!$vendor_id) {
        echo json_encode(['success' => false, 'message' => 'ID de vendedor no proporcionado.']);
        return;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM vendors WHERE id = ?");
        $stmt->execute([$vendor_id]);
        $vendor = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($vendor) {
            // Decodifica el JSON de los campos personalizados para enviarlo al frontend
            $vendor['custom_fields'] = json_decode($vendor['custom_fields'] ?? '{}', true);
            echo json_encode(['success' => true, 'vendor' => $vendor]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Vendedor no encontrado.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener detalles: ' . $e->getMessage()]);
    }
}
/**
 * Obtiene la lista de ventas formateada para el DataTable del vendedor.
 * Solo devuelve las ventas del vendedor que ha iniciado sesión.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getVendorSales($pdo) {
    // SEGURIDAD: Nos aseguramos de tener una sesión de vendedor activa.
    if (!isset($_SESSION['vendor_id'])) {
        echo json_encode(["data" => []]); // Devuelve datos vacíos si no hay sesión
        return;
    }
    $vendor_id = $_SESSION['vendor_id'];

    $stmt = $pdo->prepare("
        SELECT 
            s.id, s.client_name, s.client_phone, s.client_email, s.total_amount, 
            s.status, s.created_at,
            GROUP_CONCAT(n.number_value ORDER BY n.number_value SEPARATOR ', ') as numbers
        FROM sales s
        LEFT JOIN numbers n ON s.id = n.sale_id
        WHERE s.vendor_id = ?
        GROUP BY s.id
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$vendor_id]);
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Devolvemos el array dentro de una clave "data", como lo espera DataTables.
    echo json_encode(['data' => $sales]);
}

/**
 * Obtiene los detalles de UNA venta específica para el modal del vendedor.
 * Incluye una comprobación de seguridad crucial para asegurar que el vendedor
 * solo pueda ver las ventas que le pertenecen.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getVendorSaleDetails($pdo) {
    if (!isset($_SESSION['vendor_id'])) {
        echo json_encode(['success' => false, 'message' => 'Acceso no autorizado.']);
        return;
    }
    $vendor_id = $_SESSION['vendor_id'];
    $sale_id = $_GET['sale_id'] ?? 0;

    // SEGURIDAD CRÍTICA: Verificamos que la venta solicitada pertenezca al vendedor logueado.
    $stmt = $pdo->prepare("SELECT * FROM sales WHERE id = ? AND vendor_id = ?");
    $stmt->execute([$sale_id, $vendor_id]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sale) {
        echo json_encode(['success' => false, 'message' => 'Venta no encontrada o no tienes permiso para verla.']);
        return;
    }

    // Si la seguridad pasa, llamamos a la función que ya teníamos (getSaleDetails)
    // para no repetir código. Esto es una buena práctica.
    getSaleDetails($pdo);
}

/**
 * Permite a un vendedor actualizar los detalles de una de sus propias ventas.
 * Incluye una comprobación de seguridad para evitar que edite ventas ajenas.
 * @param PDO $pdo La conexión a la base de datos.
 */
function vendorUpdateSaleDetails($pdo) {
    if (!isset($_SESSION['vendor_id'])) {
        echo json_encode(['success' => false, 'message' => 'Acceso no autorizado.']);
        return;
    }
    $vendor_id = $_SESSION['vendor_id'];
    $sale_id = $_POST['sale_id'] ?? 0;

    // SEGURIDAD CRÍTICA: Verificamos que la venta que se intenta editar pertenezca al vendedor.
    $stmt = $pdo->prepare("SELECT id FROM sales WHERE id = ? AND vendor_id = ?");
    $stmt->execute([$sale_id, $vendor_id]);

    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'No tienes permiso para editar esta venta.']);
        return;
    }

    // Si la seguridad pasa, llamamos a la función de actualización que ya teníamos.
    updateSaleDetails($pdo);
}



/**
 * Registra un pago (payout) para un vendedor en su libro contable.
 * Esta acción es crítica y se registra en el log del sistema.
 * @param PDO $pdo La conexión a la base de datos.
 */
function registerPayout(PDO $pdo) {
    // 1. Recolección y validación de datos del formulario.
    $vendor_id = filter_var($_POST['vendor_id'] ?? 0, FILTER_VALIDATE_INT);
    $amount = filter_var($_POST['amount'] ?? 0, FILTER_VALIDATE_FLOAT);
    $notes = trim($_POST['notes'] ?? '');

    // El monto del pago debe ser positivo. Lo convertiremos a negativo para el registro.
    if (!$vendor_id || $amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'El ID del vendedor y un monto válido son requeridos.']);
        return;
    }

    $pdo->beginTransaction();
    try {
        // 2. Insertamos el registro en el libro contable.
        // El monto se guarda como un número negativo para representar un débito/salida de dinero de la "caja" del vendedor.
        $sql = "INSERT INTO vendor_ledger (vendor_id, type, amount, status, notes) VALUES (?, 'payout', ?, 'paid', ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$vendor_id, -$amount, $notes]);

        // 3. REGISTRO EN EL LOG: Dejamos constancia de esta importante acción.
        $admin_username = $_SESSION['admin_username'] ?? 'Sistema';
        $log_message = "El admin '{$admin_username}' registró un pago de {$amount} al vendedor #{$vendor_id}.";
        log_event($pdo, 'INFO', 'VENDOR_PAYOUT', $log_message, ['vendor_id' => $vendor_id, 'amount' => $amount, 'admin' => $admin_username]);

        // 4. Confirmamos la transacción.
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Pago registrado con éxito. El saldo del vendedor ha sido actualizado.']);

    } catch (Exception $e) {
        // Si algo falla, revertimos todo.
        $pdo->rollBack();
        log_event($pdo, 'ERROR', 'PAYOUT_FAILED', 'Fallo al registrar un pago.', ['error' => $e->getMessage(), 'vendor_id' => $vendor_id]);
        echo json_encode(['success' => false, 'message' => 'Error al registrar el pago: ' . $e->getMessage()]);
    }
}
/**
 * Obtiene el historial de pagos para el DataTable del vendedor.
 * Por seguridad, solo devuelve los registros del vendedor logueado.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getVendorPayouts(PDO $pdo) {
    if (!isset($_SESSION['vendor_id'])) {
        echo json_encode(["data" => []]);
        return;
    }
    $vendor_id = $_SESSION['vendor_id'];

    $stmt = $pdo->prepare("
        SELECT created_at, amount, notes 
        FROM vendor_ledger 
        WHERE vendor_id = ? AND type = 'payout'
        ORDER BY created_at DESC
    ");
    $stmt->execute([$vendor_id]);
    $payouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['data' => $payouts]);
}
/**
 * Obtiene todos los números de una rifa y su estado de asignación.
 * Esta función alimenta la herramienta visual del admin para asignar números a un vendedor.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getAssignmentData(PDO $pdo) {
    $raffle_id = filter_input(INPUT_GET, 'raffle_id', FILTER_VALIDATE_INT);
    $vendor_id = filter_input(INPUT_GET, 'vendor_id', FILTER_VALIDATE_INT);

    if (!$raffle_id || !$vendor_id) {
        echo json_encode(['success' => false, 'message' => 'Faltan datos de la rifa o del vendedor.']);
        return;
    }

    try {
        // Obtenemos los números bloqueados por el admin para excluirlos.
        $stmt_raffle = $pdo->prepare("SELECT blocked_numbers FROM raffles WHERE id = ?");
        $stmt_raffle->execute([$raffle_id]);
        $blocked_numbers_str = $stmt_raffle->fetchColumn();
        $blocked_numbers = !empty($blocked_numbers_str) ? array_map('trim', explode(',', $blocked_numbers_str)) : [];

        // ==========================================================
        // CORRECCIÓN CLAVE: La consulta ahora pre-filtra los números.
        // Solo trae los que están disponibles o los que ya pertenecen a este vendedor.
        // ==========================================================
        $sql = "
            SELECT 
                n.id as number_id,
                n.number_value,
                CASE
                    WHEN va.vendor_id = :vendor_id THEN 'assigned_to_current'
                    ELSE 'available'
                END as status
            FROM numbers n
            LEFT JOIN vendor_assignments va ON n.id = va.number_id
            WHERE 
                n.raffle_id = :raffle_id
                AND n.status = 'available' -- Solo disponibles globalmente
                AND (va.vendor_id IS NULL OR va.vendor_id = :vendor_id) -- Que no estén asignados a OTRO vendedor
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['raffle_id' => $raffle_id, 'vendor_id' => $vendor_id]);
        $numbers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Filtramos finalmente los números bloqueados por el admin.
        $filtered_numbers = array_filter($numbers, function($number) use ($blocked_numbers) {
            return !in_array($number['number_value'], $blocked_numbers);
        });

        echo json_encode(['success' => true, 'numbers' => array_values($filtered_numbers)]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al cargar los datos de asignación: ' . $e->getMessage()]);
    }
}

/**
 * Guarda las asignaciones de números para un vendedor en una rifa específica.
 * Es una operación transaccional: borra las asignaciones antiguas e inserta las nuevas.
 * @param PDO $pdo La conexión a la base de datos.
 */
function saveVendorAssignments(PDO $pdo) {
    $vendor_id = filter_input(INPUT_POST, 'vendor_id', FILTER_VALIDATE_INT);
    $raffle_id = filter_input(INPUT_POST, 'raffle_id', FILTER_VALIDATE_INT);
    // Recibimos los números como un array. Si no se envía, es un array vacío.
    $number_ids = $_POST['number_ids'] ?? []; 

    if (!$vendor_id || !$raffle_id) {
        echo json_encode(['success' => false, 'message' => 'Faltan datos de la rifa o del vendedor.']);
        return;
    }

    $pdo->beginTransaction();
    try {
        // 1. Borramos TODAS las asignaciones previas para este vendedor y esta rifa.
        // Esto simplifica la lógica, ya que no tenemos que comparar qué se añadió o quitó.
        // Simplemente establecemos el nuevo "estado final" de las asignaciones.
        $stmt_delete = $pdo->prepare("DELETE FROM vendor_assignments WHERE vendor_id = ? AND raffle_id = ?");
        $stmt_delete->execute([$vendor_id, $raffle_id]);

        // 2. Si se enviaron números para asignar, los insertamos.
        if (!empty($number_ids)) {
            $sql_insert = "INSERT INTO vendor_assignments (vendor_id, raffle_id, number_id) VALUES (?, ?, ?)";
            $stmt_insert = $pdo->prepare($sql_insert);

            foreach ($number_ids as $number_id) {
                // Aquí podríamos añadir una validación extra para asegurar que el número no esté vendido,
                // pero la interfaz de usuario ya debería prevenir esto.
                $stmt_insert->execute([$vendor_id, $raffle_id, $number_id]);
            }
        }

        // 3. Confirmamos todos los cambios en la base de datos.
        $pdo->commit();

        // 4. Registramos el evento en nuestra "caja negra".
        $admin_username = $_SESSION['admin_username'] ?? 'Sistema';
        $count = count($number_ids);
        log_event($pdo, 'INFO', 'VENDOR_ASSIGNMENTS_UPDATED', 
            "El admin '{$admin_username}' actualizó las asignaciones del vendedor #{$vendor_id} para la rifa #{$raffle_id}. Total asignados: {$count}.",
            ['vendor_id' => $vendor_id, 'raffle_id' => $raffle_id, 'assigned_count' => $count]
        );

        echo json_encode(['success' => true, 'message' => 'Asignaciones guardadas correctamente.']);

    } catch (Exception $e) {
        // Si algo falla, revertimos todos los cambios.
        $pdo->rollBack();
        log_event($pdo, 'ERROR', 'ASSIGNMENTS_SAVE_FAILED', 'Fallo al guardar las asignaciones.', ['error' => $e->getMessage()]);
        echo json_encode(['success' => false, 'message' => 'Error al guardar las asignaciones: ' . $e->getMessage()]);
    }
}
// ... todo tu código existente ...

// Reemplaza la función completa en ajax.php
/**
 * Obtiene los números disponibles para un vendedor para una rifa específica.
 * CORREGIDO: Ahora selecciona el 'status' de cada número para que el frontend pueda renderizarlo.
 * @param PDO $pdo La conexión a la base de datos.
 */
function vendorGetRaffleDataForSale(PDO $pdo) {
    if (!isset($_SESSION['vendor_id'])) {
        echo json_encode(['success' => false, 'message' => 'Acceso no autorizado.']);
        return;
    }
    $vendor_id = $_SESSION['vendor_id'];
    $raffle_id = filter_input(INPUT_POST, 'raffle_id', FILTER_VALIDATE_INT);

    if (!$raffle_id) {
        echo json_encode(['success' => false, 'message' => 'ID de rifa no válido.']);
        return;
    }

    try {
        // Obtenemos la configuración de la rifa y del vendedor
        $stmt_config = $pdo->prepare("
            SELECT v.restrict_to_assigned_numbers, r.min_purchase, r.ticket_price, r.digits
            FROM vendors v, raffles r
            WHERE v.id = ? AND r.id = ?
        ");
        $stmt_config->execute([$vendor_id, $raffle_id]);
        $config = $stmt_config->fetch(PDO::FETCH_ASSOC);

        if (!$config) {
            throw new Exception("No se pudo obtener la configuración.");
        }

        // ==========================================================
        // CORRECCIÓN CLAVE: La consulta ahora selecciona el 'status' y filtra correctamente.
        // ==========================================================
        $sql = "";
        $params = [];

        if ($config['restrict_to_assigned_numbers']) {
            // MODO RESTRINGIDO: Solo trae los números asignados a este vendedor que estén disponibles.
            $sql = "
                SELECT n.id, n.number_value, n.status
                FROM numbers n
                JOIN vendor_assignments va ON n.id = va.number_id
                WHERE n.raffle_id = ? AND va.vendor_id = ? AND n.status = 'available'
                ORDER BY CAST(n.number_value AS UNSIGNED) ASC
            ";
            $params = [$raffle_id, $vendor_id];
        } else {
            // MODO ABIERTO: Trae todos los números disponibles de la rifa.
            $sql = "SELECT id, number_value, status FROM numbers WHERE raffle_id = ? AND status = 'available' ORDER BY CAST(number_value AS UNSIGNED) ASC";
            $params = [$raffle_id];
        }
        
        $stmt_numbers = $pdo->prepare($sql);
        $stmt_numbers->execute($params);
        $numbers = $stmt_numbers->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'numbers' => $numbers, 'config' => $config]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al cargar los números: ' . $e->getMessage()]);
    }
}

/**
 * Procesa una venta registrada por un vendedor.
 * CORREGIDO: La venta se crea como 'pending', los números como 'reserved' y NO se genera comisión aún.
 * @param PDO $pdo La conexión a la base de datos.
 */
function vendorSubmitSale(PDO $pdo) {
    if (!isset($_SESSION['vendor_id'])) {
        echo json_encode(['success' => false, 'message' => 'Acceso no autorizado.']);
        return;
    }
    $vendor_id = $_SESSION['vendor_id'];

    // 1. Recolección de datos
    $raffle_id = filter_input(INPUT_POST, 'raffle_id', FILTER_VALIDATE_INT);
    $client_name = trim($_POST['client_name'] ?? '');
    $client_phone = trim($_POST['client_phone'] ?? '');
    $client_email = trim($_POST['client_email'] ?? '');
    $number_ids = $_POST['number_ids'] ?? [];

    // 2. Validación básica
    if (!$raffle_id || empty($client_name) || empty($client_phone) || empty($number_ids)) {
        echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios.']);
        return;
    }

    $pdo->beginTransaction();
    try {
        // 3. Obtener configuración y verificar el mínimo de compra
        $stmt_raffle = $pdo->prepare("SELECT min_purchase, ticket_price, combo_deals FROM raffles WHERE id = ?");
        $stmt_raffle->execute([$raffle_id]);
        $raffle = $stmt_raffle->fetch(PDO::FETCH_ASSOC);
        if (count($number_ids) < $raffle['min_purchase']) {
            throw new Exception("Debe seleccionar al menos {$raffle['min_purchase']} números.");
        }

        // 4. SEGURIDAD CRÍTICA: Verificar que el vendedor tiene permiso para vender estos números.
        $placeholders = rtrim(str_repeat('?,', count($number_ids)), ',');
        $stmt_vendor = $pdo->prepare("SELECT restrict_to_assigned_numbers FROM vendors WHERE id = ?");
        $stmt_vendor->execute([$vendor_id]);
        $vendor_is_restricted = $stmt_vendor->fetchColumn();

        if ($vendor_is_restricted) {
            // MODO RESTRINGIDO: Verificar que TODOS los números pertenezcan al vendedor y estén disponibles
            $sql_check = "SELECT COUNT(va.id) FROM vendor_assignments va JOIN numbers n ON va.number_id = n.id WHERE va.vendor_id = ? AND va.raffle_id = ? AND n.id IN ($placeholders) AND n.status = 'available'";
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute(array_merge([$vendor_id, $raffle_id], $number_ids));
            if ($stmt_check->fetchColumn() != count($number_ids)) {
                throw new Exception("Error de seguridad: Uno o más números no están disponibles o no te pertenecen.");
            }
        } else {
            // MODO ABIERTO: Verificar que TODOS los números estén disponibles
            $sql_check = "SELECT COUNT(id) FROM numbers WHERE id IN ($placeholders) AND raffle_id = ? AND status = 'available'";
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute(array_merge($number_ids, [$raffle_id]));
             if ($stmt_check->fetchColumn() != count($number_ids)) {
                throw new Exception("Error: Uno o más números seleccionados ya no están disponibles.");
            }
        }

        // 5. Crear la venta con estado 'pending'
        $total_amount = calculateTotalPrice(count($number_ids), $raffle['ticket_price'], json_decode($raffle['combo_deals'], true) ?: []);
        $ticket_token = bin2hex(random_bytes(20));
        
        // CORRECCIÓN: El estado ahora es 'pending' por defecto.
        $sql_insert_sale = "INSERT INTO sales (raffle_id, vendor_id, client_name, client_phone, client_email, total_amount, ticket_token, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
        $stmt_sale = $pdo->prepare($sql_insert_sale);
        $stmt_sale->execute([$raffle_id, $vendor_id, $client_name, $client_phone, $client_email, $total_amount, $ticket_token]);
        $sale_id = $pdo->lastInsertId();

        // 6. Asignar los números a la venta y marcarlos como 'reserved'
        // CORRECCIÓN: Los números ahora se reservan, no se venden directamente.
        $stmt_update_numbers = $pdo->prepare("UPDATE numbers SET status = 'reserved', sale_id = ? WHERE id IN ($placeholders)");
        $stmt_update_numbers->execute(array_merge([$sale_id], $number_ids));

        // 7. CORRECCIÓN: Se ELIMINA la generación de comisión. Esto ahora lo hace updateSaleStatus() al APROBAR.

        // 8. Registrar en el log
        log_event($pdo, 'INFO', 'VENDOR_SALE_CREATED', "Vendedor #{$vendor_id} registró la venta #{$sale_id} como PENDIENTE.", ['vendor_id' => $vendor_id, 'sale_id' => $sale_id]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => '¡Venta registrada como PENDIENTE! El administrador debe aprobarla.', 'ticket_token' => $ticket_token]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
// Reemplaza la función getReportsData completa en ajax.php con esta versión corregida

// Reemplaza la función getReportsData completa en ajax.php con esta versión final

/**
 * Obtiene datos consolidados para el nuevo panel de reportes.
 * CORREGIDO: Construye TODAS las consultas SQL de forma dinámica y segura para evitar errores de sintaxis.
 * @param PDO $pdo La conexión a la base de datos.
 */
function getReportsData($pdo) {
    $raffle_id = $_POST['raffle_id'] ?? 'all';
    $params = [];
    $where_clause_sales = "";
    $where_clause_numbers = "";

    // Prepara los filtros si se selecciona una rifa específica
    if ($raffle_id !== 'all' && is_numeric($raffle_id)) {
        $where_clause_sales = "WHERE s.raffle_id = ?";
        $where_clause_numbers = "WHERE raffle_id = ?";
        $params[] = intval($raffle_id);
    }

    try {
        // 1. Ingresos totales agrupados por moneda
        $sql_revenue = "
            SELECT currency_used, SUM(amount_in_currency) as total
            FROM sales s
            " . ($where_clause_sales ? $where_clause_sales . " AND" : "WHERE") . " s.status = 'approved' AND s.currency_used IS NOT NULL
            GROUP BY currency_used ORDER BY total DESC
        ";
        $stmt_revenue = $pdo->prepare($sql_revenue);
        $stmt_revenue->execute($params);
        $revenue_by_currency = $stmt_revenue->fetchAll(PDO::FETCH_ASSOC);

        // 2. Top 10 compradores por cantidad de boletos
        $sql_tickets = "
            SELECT s.client_name, COUNT(n.id) as ticket_count
            FROM sales s JOIN numbers n ON s.id = n.sale_id
            " . ($where_clause_sales ? $where_clause_sales . " AND" : "WHERE") . " s.status = 'approved'
            GROUP BY s.client_name
            ORDER BY ticket_count DESC LIMIT 10
        ";
        $stmt_tickets = $pdo->prepare($sql_tickets);
        $stmt_tickets->execute($params);
        $top_by_tickets = $stmt_tickets->fetchAll(PDO::FETCH_ASSOC);

        // 3. Top 10 compradores por valor total
        $sql_value = "
            SELECT s.client_name, SUM(s.total_amount) as total_spent, r.currency as default_currency
            FROM sales s JOIN raffles r ON s.raffle_id = r.id
            " . ($where_clause_sales ? $where_clause_sales . " AND" : "WHERE") . " s.status = 'approved'
            GROUP BY s.client_name, r.currency ORDER BY total_spent DESC LIMIT 10
        ";
        $stmt_value = $pdo->prepare($sql_value);
        $stmt_value->execute($params);
        $top_by_value = $stmt_value->fetchAll(PDO::FETCH_ASSOC);
        
        // 4. Estadísticas Generales (KPIs)
        $kpi_where_sales = ($where_clause_sales ? $where_clause_sales . " AND" : "WHERE") . " status = 'approved'";
        $kpi_where_numbers = ($where_clause_numbers ? $where_clause_numbers . " AND" : "WHERE") . " status = 'sold'";

        $total_revenue_stmt = $pdo->prepare("SELECT SUM(total_amount) FROM sales s {$kpi_where_sales}");
        $total_revenue_stmt->execute($params);
        $total_revenue = $total_revenue_stmt->fetchColumn();

        $total_tickets_sold_stmt = $pdo->prepare("SELECT COUNT(id) FROM numbers {$kpi_where_numbers}");
        $total_tickets_sold_stmt->execute($params);
        $total_tickets_sold = $total_tickets_sold_stmt->fetchColumn();

        $total_sales_stmt = $pdo->prepare("SELECT COUNT(id) FROM sales s {$kpi_where_sales}");
        $total_sales_stmt->execute($params);
        $total_sales = $total_sales_stmt->fetchColumn();

        echo json_encode([
            'success' => true,
            'kpis' => [
                'total_revenue' => $total_revenue ?: 0,
                'total_tickets_sold' => $total_tickets_sold ?: 0,
                'total_sales' => $total_sales ?: 0,
            ],
            'revenue_by_currency' => $revenue_by_currency,
            'top_by_tickets' => $top_by_tickets,
            'top_by_value' => $top_by_value
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al generar los reportes: ' . $e->getMessage()]);
    }
}
// Pega esta nueva función al final de ajax.php
function getAllRafflesForSelect($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, name FROM raffles ORDER BY name ASC");
        $raffles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'raffles' => $raffles]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener rifas.']);
    }
}
// Pega estas dos funciones completas al final de ajax.php
// En ajax.php, reemplaza 'getTemplateConfig' y 'saveTemplateConfig'

function getTemplateConfig($pdo) {
    $raffle_id = $_GET['raffle_id'] ?? 0;
    if (!$raffle_id) { die(json_encode(['success' => false])); }
    
    $stmt = $pdo->prepare("SELECT * FROM image_templates WHERE raffle_id = ?");
    $stmt->execute([$raffle_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt_raffle = $pdo->prepare("SELECT custom_fields FROM raffles WHERE id = ?");
    $stmt_raffle->execute([$raffle_id]);
    $raffle_data = $stmt_raffle->fetch(PDO::FETCH_ASSOC);
    
    // Unimos los datos en una sola respuesta.
    $response_data = $data ?: []; // Si no hay plantilla, empezamos con un array vacío.
    $response_data['raffle_custom_fields'] = $raffle_data['custom_fields'];

    echo json_encode(['success' => true, 'data' => $response_data]);
}

function saveTemplateConfig($pdo) {
    $raffle_id = $_POST['raffle_id'] ?? 0;
    if (!$raffle_id) { die(json_encode(['success' => false, 'message' => 'ID de rifa no válido.'])); }

    $image_path = null;
    if (isset($_FILES['template_image']) && $_FILES['template_image']['error'] == 0) {
        $target_dir = "templates/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }
        $image_path = $target_dir . "raffle_" . $raffle_id . "_" . time() . "_" . basename($_FILES["template_image"]["name"]);
        move_uploaded_file($_FILES["template_image"]["tmp_name"], $image_path);
    }

    $font_path = null;
    if (isset($_FILES['font_file']) && $_FILES['font_file']['error'] == 0) {
        $target_dir = "fonts/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }
        $font_path = $target_dir . "raffle_" . $raffle_id . "_" . time() . "_" . basename($_FILES["font_file"]["name"]);
        move_uploaded_file($_FILES["font_file"]["tmp_name"], $font_path);
    }

    $field_positions = $_POST['field_positions'] ?? '[]';
    $numbers_per_line = filter_var($_POST['numbers_per_line'] ?? 5, FILTER_VALIDATE_INT);
    // Recibimos y guardamos el ancho de la previsualización.
    $preview_width = filter_var($_POST['preview_width'] ?? 0, FILTER_VALIDATE_INT);

    $stmt_check = $pdo->prepare("SELECT * FROM image_templates WHERE raffle_id = ?");
    $stmt_check->execute([$raffle_id]);
    $existing = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $final_image_path = $image_path ?: $existing['template_image_path'];
        $final_font_path = $font_path ?: $existing['font_path'];
        $stmt = $pdo->prepare("UPDATE image_templates SET template_image_path = ?, font_path = ?, field_positions = ?, numbers_per_line = ?, preview_width = ? WHERE raffle_id = ?");
        $stmt->execute([$final_image_path, $final_font_path, $field_positions, $numbers_per_line, $preview_width, $raffle_id]);
    } else {
        if (!$image_path) { die(json_encode(['success' => false, 'message' => 'Debes subir una imagen de plantilla.'])); }
        $stmt = $pdo->prepare("INSERT INTO image_templates (raffle_id, template_image_path, font_path, field_positions, numbers_per_line, preview_width) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$raffle_id, $image_path, $font_path, $field_positions, $numbers_per_line, $preview_width]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Plantilla guardada con éxito.']);
}
// PEGA ESTO AL FINAL DE ajax.php

/**
 * Obtiene los registros de builderbot_logs para el DataTable.
 * Permite filtrar por estado ('success' o 'error').
 * @param PDO $pdo La conexión a la base de datos.
 */
function getBuilderbotLogs($pdo) {
    $status_filter = $_POST['status_filter'] ?? 'all';

    $sql = "SELECT id, sale_id, client_name, client_phone, status, api_response, created_at FROM builderbot_logs";
    $params = [];

    if ($status_filter === 'success' || $status_filter === 'error') {
        $sql .= " WHERE status = ?";
        $params[] = $status_filter;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Devolvemos en el formato que DataTables espera ('data')
    echo json_encode(['data' => $logs]);
}

/**
 * Reenvía una notificación de BuilderBot para una venta específica.
 * @param PDO $pdo La conexión a la base de datos.
 */
function resendNotification($pdo) {
    $sale_id = $_POST['sale_id'] ?? 0;
    if (!$sale_id) {
        echo json_encode(['success' => false, 'message' => 'ID de venta no válido.']);
        return;
    }

    // Simplemente reutilizamos la función que ya hace todo el trabajo.
    // La función se encargará de enviar y crear un nuevo log con el resultado.
    $result = enviar_notificacion_builderbot($sale_id, $pdo);

    if ($result) {
        echo json_encode(['success' => true, 'message' => '¡Notificación reenviada con éxito!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'El reenvío falló. Revisa el nuevo registro en el log para más detalles.']);
    }
}