<?php
/**
 * File: ticket.php
 * Muestra un ticket virtual único para una compra específica, permitiendo la subida de comprobantes adicionales.
 */

// ==================================================================
// 1. CARGA DE DEPENDENCIAS Y CONFIGURACIÓN
// ==================================================================
// Carga el autoloader de Composer para manejar las bibliotecas de terceros (como la del código QR).
require 'vendor/autoload.php';
// Carga la configuración de la base de datos (conexión PDO).
require_once 'config/database.php';

// Importa las clases necesarias de la biblioteca Endroid QR Code v4.
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;
use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin;
use Endroid\QrCode\Writer\PngWriter;

// ==================================================================
// 2. OBTENCIÓN Y VALIDACIÓN DEL TOKEN
// ==================================================================
// Obtiene el token único del ticket desde la URL de forma segura. Si no existe, se asigna una cadena vacía.
$token = $_GET['token'] ?? '';
// Si el token está vacío, se detiene la ejecución y se muestra un error.
if (empty($token)) {
    die("Error: El enlace del ticket no es válido o está incompleto.");
}

// ==================================================================
// 3. CONSULTA A LA BASE DE DATOS
// ==================================================================
try {
    // Prepara la consulta SQL para obtener los datos de la venta y la rifa asociada.
    // Se seleccionan campos específicos para evitar traer datos innecesarios.
    $sql = "SELECT 
                s.id as sale_id, s.client_name, s.status, s.payment_proof_path as initial_proof,
                r.name as raffle_name, r.allow_extra_proofs, r.max_extra_proofs
            FROM sales s
            JOIN raffles r ON s.raffle_id = r.id
            WHERE s.ticket_token = ?";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$token]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);

    // Si no se encuentra ninguna venta con ese token, se muestra un mensaje de error.
    if (!$sale) {
        die("Lo sentimos, el ticket que buscas no existe o ha sido eliminado.");
    }

    // Prepara una segunda consulta para obtener todos los números de boletos asociados a esta venta.
    // GROUP_CONCAT los une en una sola cadena separados por comas.
    $stmt_numbers = $pdo->prepare("SELECT GROUP_CONCAT(number_value ORDER BY number_value ASC) FROM numbers WHERE sale_id = ?");
    $stmt_numbers->execute([$sale['sale_id']]);
    $numbers_str = $stmt_numbers->fetchColumn();
    // Convierte la cadena de números en un array. Si no hay números, crea un array vacío.
    $ticket_numbers = $numbers_str ? explode(',', $numbers_str) : [];
    
    // --- Lógica para obtener todos los comprobantes (inicial y adicionales) ---
    $all_proofs = [];
    $image_extensions = ['jpg', 'jpeg', 'png', 'gif']; // Extensiones de archivo consideradas como imágenes.

    // Procesa el comprobante inicial si existe.
    if (!empty($sale['initial_proof'])) {
        $ext = strtolower(pathinfo($sale['initial_proof'], PATHINFO_EXTENSION));
        $all_proofs[] = [
            'file_path' => $sale['initial_proof'], 
            'label' => 'Comprobante Inicial',
            // Determina si el archivo es una imagen o un PDF para mostrarlo correctamente.
            'type' => in_array($ext, $image_extensions) ? 'image' : 'pdf'
        ];
    }
    
    // Consulta y procesa los comprobantes adicionales.
    $stmt_extra_proofs = $pdo->prepare("SELECT file_path, uploaded_at FROM payment_proofs WHERE sale_id = ? ORDER BY uploaded_at DESC");
    $stmt_extra_proofs->execute([$sale['sale_id']]);
    $extra_proofs = $stmt_extra_proofs->fetchAll(PDO::FETCH_ASSOC);

    foreach ($extra_proofs as $proof) {
        $ext = strtolower(pathinfo($proof['file_path'], PATHINFO_EXTENSION));
        $all_proofs[] = [
            'file_path' => $proof['file_path'], 
            'label' => 'Comprobante Adicional (' . date('d/m/Y H:i', strtotime($proof['uploaded_at'])) . ')',
            'type' => in_array($ext, $image_extensions) ? 'image' : 'pdf'
        ];
    }

    // Cuenta el total de comprobantes para saber si se ha alcanzado el límite.
    $total_proofs_count = count($all_proofs);

} catch (Exception $e) {
    // Si ocurre cualquier error durante la consulta, se muestra un mensaje genérico.
    die("Error al consultar la información del ticket. Por favor, intenta más tarde.");
}

// ==================================================================
// 4. GENERACIÓN DEL CÓDIGO QR
// ==================================================================
// Construye la URL completa de la página actual para codificarla en el QR.
$page_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

// Utiliza el "Builder" de la biblioteca para crear y configurar el código QR.
$result = Builder::create()
    ->writer(new PngWriter()) // Formato de salida: PNG.
    ->data($page_url) // Los datos a codificar.
    ->encoding(new Encoding('UTF-8')) // Codificación de caracteres.
    ->errorCorrectionLevel(new ErrorCorrectionLevelHigh()) // Alta corrección de errores (más robusto).
    ->size(300) // Tamaño en píxeles.
    ->margin(10) // Margen alrededor del QR.
    ->roundBlockSizeMode(new RoundBlockSizeModeMargin()) // Bloques redondeados.
    ->build();

// Obtiene el QR como una URI de datos para incrustarlo directamente en el HTML.
$qr_code_data_uri = $result->getDataUri();

// ==================================================================
// 5. LÓGICA DE ESTADO DE LA COMPRA
// ==================================================================
// Define el texto y la clase CSS del badge de estado según el valor en la base de datos.
$status_text = '';
$status_class = '';
switch ($sale['status']) {
    case 'approved':
        $status_text = 'Aprobado';
        $status_class = 'status-approved'; // Clase personalizada para el branding.
        break;
    case 'rejected':
        $status_text = 'Rechazado';
        $status_class = 'status-rejected'; // Clase personalizada.
        break;
    default: // 'pending'
        $status_text = 'Pendiente';
        $status_class = 'status-pending'; // Clase personalizada.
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
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css"> 
    
    <style>
        /* Define las variables de color de la marca para usarlas en este ticket */
        :root {
            --primary-color: #c2860a;
            --primary-dark: #a16f08;
            --primary-light: #e5d395;
            --text-light: #ffffff;
            --text-dark: #0f172a;
            --border-radius-md: 12px;
            --transition: all 0.3s ease;
        }

        /* Estilos generales del cuerpo */
        body { 
            background-color: #f0f2f5; 
            font-family: 'Poppins', sans-serif;
        }

        /* Tarjeta principal del ticket */
        .ticket-card { 
            max-width: 600px; 
            margin: 2rem auto; 
            border: none; 
            border-radius: var(--border-radius-md); 
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        /* Encabezado del ticket con el degradado dorado de la marca */
        .ticket-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: var(--text-light);
            border-top-left-radius: var(--border-radius-md);
            border-top-right-radius: var(--border-radius-md);
            padding: 1rem;
            /* Flexbox para centrar y apilar el contenido del header */
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* --- INICIO: NUEVOS ESTILOS PARA BOTONES DE REDES --- */
        .social-links-container {
            display: flex;
            gap: 1.5rem; /* Espacio entre los iconos */
            margin-top: 0.75rem; /* Espacio debajo del logo */
            margin-bottom: 0.5rem; /* Espacio encima del título "Ticket Virtual" */
        }
        .social-icon-ticket {
            color: var(--text-light);
            font-size: 1.5rem; /* Tamaño del icono */
            transition: var(--transition);
        }
        .social-icon-ticket:hover {
            transform: scale(1.15); /* Efecto al pasar el mouse */
            opacity: 0.8;
        }
        /* --- FIN: NUEVOS ESTILOS PARA BOTONES DE REDES --- */

        /* Contenedor del código QR */
        .qr-code-container { 
            text-align: center; 
            padding: 20px; 
        }
        .qr-code-container img {
            border: 5px solid #fff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 8px;
        }
        
        /* Estilo para cada número del boleto, usando los colores de la marca */
        .ticket-number {
            background-color: var(--primary-color);
            color: var(--text-light);
            border: 1px solid var(--primary-dark);
            cursor: default;
        }
        
        /* Anula la altura mínima del grid de números, ya que aquí no se necesita */
        .ticket-card .number-grid {
            min-height: unset;
        }
        
        /* Estilos para las miniaturas de los comprobantes */
        .proof-thumbnail {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 0.25rem;
            border: 1px solid #dee2e6;
        }

        /* Estilos personalizados para los badges de estado */
        .status-approved { background-color: var(--primary-color); color: var(--text-light); }
        .status-rejected { background-color: #dc3545; color: var(--text-light); }
        .status-pending { background-color: #ffc107; color: var(--text-dark); }

        /* Estilo para los botones principales, aplicando el degradado de la marca */
        .btn-brand {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border: none;
            color: white;
            transition: var(--transition);
        }
        .btn-brand:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            color: white;
        }

        /* Botón secundario con el color de la marca */
        .btn-outline-brand {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-outline-brand:hover {
            background-color: var(--primary-color);
            color: white;
        }

    </style>
    </head>
<body>
    <div class="container my-5">
        <div class="card shadow-lg ticket-card">
            
            <div class="card-header ticket-header">
                <a href="index.php"><img src="./logo/sergiologo.png" alt="Sergio Rifas" style="height: 60px;"></a>

                <div class="social-links-container">
                    <a href="https://www.tiktok.com/@sergiorifass" target="_blank" class="social-icon">
            <i class="fa-brands fa-tiktok"></i>
        </a>
        <a href="https://www.instagram.com/sergiorifaas/" target="_blank" class="social-icon">
            <i class="fab fa-instagram"></i>
        </a>
        <a href="#" target="_blank" class="social-icon">
            <i class="fab fa-whatsapp"></i>
        </a>
                </div>
                <h4 class="my-0">Ticket Virtual</h4>
            </div>
            
            <div class="card-body p-4 p-md-5">
                <h3 class="card-title text-center" style="font-weight: 700;">¡Gracias, <?= htmlspecialchars($sale['client_name']) ?>!</h3>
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

                <div id="proofs-section">
                    <h5 class="text-center">Comprobantes de Pago</h5>
                    <ul id="proofs-list" class="list-group list-group-flush mb-3">
                        <?php foreach ($all_proofs as $proof): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <?php if ($proof['type'] == 'image'): ?>
                                        <a href="<?= htmlspecialchars($proof['file_path']) ?>" target="_blank" class="me-3">
                                            <img src="<?= htmlspecialchars($proof['file_path']) ?>" class="proof-thumbnail" alt="Miniatura">
                                        </a>
                                    <?php else: ?>
                                        <div class="me-3 text-danger"><i class="fa-solid fa-file-pdf fa-2x"></i></div>
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars($proof['label']) ?></span>
                                </div>
                                <a href="<?= htmlspecialchars($proof['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-brand">Ver</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if ($sale['allow_extra_proofs'] == 1 && $total_proofs_count < $sale['max_extra_proofs']): ?>
                        <form id="upload-proof-form">
                            <div class="mb-3">
                                <label for="proof_file" class="form-label fw-bold">Subir nuevo comprobante</label>
                                <input class="form-control" type="file" id="proof_file" name="proof_file" required accept="image/*,.pdf">
                                <div class="form-text">Archivos permitidos: JPG, PNG, PDF. Máximo 5MB.</div>
                            </div>
                            <button type="submit" class="btn btn-brand w-100">
                                <i class="fa-solid fa-upload me-2"></i>Subir Archivo
                            </button>
                        </form>
                        <div id="upload-status" class="mt-3"></div>
                    <?php endif; ?>
                </div>
                <hr class="my-4">
                
                <div class="qr-code-container">
                    <h5 class="mb-3">Escanea para volver a ver tu ticket</h5>
                    <img src="<?= $qr_code_data_uri ?>" alt="Código QR de tu ticket">
                </div>
            </div>
            
            <div class="card-footer text-center text-muted">
                
                <p class="mb-1">© <?= date('Y') ?> Sergio Rifas — Todos los derechos reservados.</p>
                <p class="mb-0">Sistema desarrollado por <a href="https://disenodigitalec.com/sistema-de-rifas-y-sorteos/" target="_blank" rel="noopener noreferrer">Diseño Digital</a></p>
            </div>
        </div>
        
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Selecciona el formulario de subida.
        const uploadForm = document.getElementById('upload-proof-form');
        // Selecciona el contenedor donde se mostrarán los mensajes de estado.
        const uploadStatus = document.getElementById('upload-status');
        // Obtiene el token del ticket desde PHP para enviarlo en la petición.
        const token = '<?= htmlspecialchars($token) ?>';

        // Si el formulario existe en la página, se le añade un listener.
        if (uploadForm) {
            uploadForm.addEventListener('submit', async (e) => {
                // Previene el envío tradicional del formulario.
                e.preventDefault();
                
                const fileInput = document.getElementById('proof_file');
                // Valida que el usuario haya seleccionado un archivo.
                if (fileInput.files.length === 0) {
                    uploadStatus.innerHTML = `<div class="alert alert-warning">Por favor, selecciona un archivo.</div>`;
                    return;
                }

                // Crea un objeto FormData para empaquetar los datos del formulario (incluido el archivo).
                const formData = new FormData();
                formData.append('action', 'upload_extra_proof'); // Acción para el manejador AJAX.
                formData.append('token', token); // Token del ticket.
                formData.append('proof_file', fileInput.files[0]); // El archivo a subir.

                // Muestra un indicador de carga para mejorar la experiencia del usuario.
                uploadStatus.innerHTML = `<div class="progress"><div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 100%"></div></div>`;

                try {
                    // Realiza la petición asíncrona (AJAX) a 'ajax.php' usando el método POST.
                    const response = await fetch('ajax.php', {
                        method: 'POST',
                        body: formData
                    });
                    // Convierte la respuesta del servidor (que se espera sea JSON) a un objeto JavaScript.
                    const result = await response.json();

                    // Si la subida fue exitosa (según la respuesta del servidor).
                    if (result.success) {
                        uploadStatus.innerHTML = `<div class="alert alert-success">${result.message}</div>`;
                        // Recarga la página después de un breve momento para mostrar el nuevo comprobante en la lista.
                        setTimeout(() => window.location.reload(), 2500);
                    } else {
                        // Si hubo un error controlado en el backend, muestra el mensaje de error.
                        uploadStatus.innerHTML = `<div class="alert alert-danger">${result.message}</div>`;
                    }
                } catch (error) {
                    // Si falla la conexión o hay un error en la comunicación.
                    uploadStatus.innerHTML = `<div class="alert alert-danger">Error de conexión. No se pudo subir el archivo.</div>`;
                }
            });
        }
    });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>