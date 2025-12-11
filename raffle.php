<?php
// ==================================================================
//           LÓGICA PHP DEL BACKEND (INTACTA)
// ==================================================================
require_once 'config/database.php';

// Se obtiene el ID de la rifa de forma segura.
$raffle_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$raffle_id) {
    $raffle_id = 1; // ID por defecto si no se especifica uno válido.
}

// Se prepara y ejecuta la consulta para obtener los datos de la rifa.
$stmt = $pdo->prepare("SELECT * FROM raffles WHERE id = ? AND status = 'active'");
$stmt->execute([$raffle_id]);
$raffle = $stmt->fetch(PDO::FETCH_ASSOC);

// Si la rifa no existe o no está activa, se detiene la ejecución.
if (!$raffle) {
    die("Lo sentimos, esta rifa no se encuentra disponible en este momento.");
}

// Se asignan las variables para usar en el HTML.
$raffle_name = $raffle['name'];
$raffle_description = $raffle['description'];
$min_purchase_text = $raffle['min_purchase'] > 1 ? 'Mínimo de compra: ' . $raffle['min_purchase'] . ' boletos.' : '';

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($raffle_name) ?> - Gana con Sergio Rifas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">

<style>
    :root {
        /* ========= PALETA DE COLORES DE LA MARCA ========= */
        --primary-color: #c2860a;   /* Tono oscuro del degradado */
        --primary-dark: #efb810;    /* Un dorado aún más oscuro para efectos */
        --primary-light: #e5d395;   /* Tono claro del degradado */
        /* =============================================== */

        --secondary-color: #f59e0b;
        --secondary-dark: #d97706;
        --accent-color: #10b981;
        --dark-bg: #c2860a;
        --dark-surface: #1e293b;
        --light-bg: #f8fafc;
        --light-surface: #ffffff;
        --text-dark: #0f172a;
        --text-muted: #64748b;
        --text-light: #000000ff;
        --border-color: #e2e8f0;
        --border-radius-sm: 8px;
        --border-radius-md: 12px;
        --border-radius-lg: 16px;
        --border-radius-xl: 24px;
        --box-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
        --box-shadow-md: 0 4px 6px rgba(0, 0, 0, 0.07);
        --box-shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
        --box-shadow-xl: 0 20px 40px rgba(0, 0, 0, 0.15);
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        color: var(--text-dark);
        line-height: 1.6;
        overflow-x: hidden;
    }

    .text-primary {
        color: var(--primary-color) !important;
    }
    .bg-primary {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%) !important;
    }

    /* ==================== HEADER ==================== */
    .page-header {
        background: linear-gradient(135deg, #e5d395 0%, #c2860a 100%);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        transition: var(--transition);
    }

    .page-header.scrolled {
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
    }

    .navbar {
        padding: 0.5rem 0;
    }

    /* --- INICIO: MODIFICACIÓN DEL HEADER PARA TEXTO --- */
    .navbar-brand {
        display: flex;
        align-items: center;
        gap: 1rem;
        font-weight: 700;
        font-size: 1.5rem;
        transition: var(--transition);
    }
     .navbar-brand:hover {
        transform: scale(1.05);
    }
    /* === INICIO: CÓDIGO CSS CORREGIDO PARA TEXTO CENTRADO === */

/* Estilos para el contenedor del texto centrado */
.header-text-centered {
    flex-grow: 1; /* Permite que este elemento "crezca" y ocupe el espacio sobrante */
    text-align: center; /* Centra el texto dentro del contenedor */
    color: var(--text-light);
    text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
    /* Importante: lo ocultamos en la vista móvil inicial para evitar desorden */
     
}

.header-text-centered .title {
    font-weight: 600;
    font-size: 1.1rem;
    margin: 0;
    line-height: 1.2;
}

.header-text-centered .subtitle {
    font-size: 0.8rem;
    margin: 0;
    opacity: 0.9;
    line-height: 1.2;
}

/* Hacemos visible el texto centrado solo en pantallas de escritorio (mayores a 992px) */
@media (min-width: 992px) {
    .header-text-centered {
        display: block; /* Lo hacemos visible */
    }
}
/* === FIN: CÓDIGO CSS CORREGIDO === */
    .header-text {
        color: var(--text-light);
        text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
    }
    .header-text .title {
        font-weight: 600;
        font-size: 1.1rem;
        margin: 0;
        line-height: 1.2;
    }
    .header-text .subtitle {
        font-size: 0.8rem;
        margin: 0;
        opacity: 0.9;
        line-height: 1.2;
    }
    /* Ocultar texto en pantallas pequeñas para no saturar */
    @media (max-width: 992px) {
        .header-text {
            display: none;
        }
    }
    /* --- FIN: MODIFICACIÓN DEL HEADER PARA TEXTO --- */

    .nav-link {
        color: rgba(255, 255, 255, 0.85);
        font-weight: 500;
        padding: 0.5rem 1rem !important;
        border-radius: var(--border-radius-sm);
        transition: var(--transition);
        position: relative;
    }

    .nav-link::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%) scaleX(0);
        width: 80%;
        height: 2px;
        background: var(--secondary-color);
        transition: var(--transition);
    }

    .nav-link:hover {
        color: var(--text-light);
        background: rgba(255, 255, 255, 0.1);
    }

    .nav-link:hover::before {
        transform: translateX(-50%) scaleX(1);
    }

    /* ==================== HERO SECTION ==================== */
    .hero-section {
        background: var(--light-surface);
        padding: 4rem 0;
        position: relative;
        overflow: hidden;
    }
    
    .hero-image {
        width: 100%;
        height: auto;
        border-radius: var(--border-radius-xl);
        box-shadow: var(--box-shadow-xl);
        object-fit: cover;
        transition: var(--transition);
        position: relative;
        z-index: 1;
    }
     .hero-image:hover {
        transform: scale(1.02);
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2);
    }

    /* --- INICIO: NUEVA SECCIÓN TAGLINE --- */
    .tagline-section {
        padding: 3rem 0;
        text-align: center;
        background: var(--light-surface);
    }
    .tagline-section h2 {
        font-weight: 700;
        color: var(--text-dark);
        margin-bottom: 0.5rem;
    }
    .tagline-section p {
        font-size: 1.25rem;
        color: var(--text-muted);
        font-style: italic;
    }
    /* --- FIN: NUEVA SECCIÓN TAGLINE --- */

    /* --- INICIO: MODIFICACIÓN TARJETA DE INFO --- */
    .info-card {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        border: none;
        color: var(--text-light);
        border-radius: var(--border-radius-lg);
        padding: 1.75rem;
        box-shadow: var(--box-shadow-lg);
        transition: var(--transition);
    }
    .info-card:hover {
        box-shadow: var(--box-shadow-xl);
        transform: translateY(-5px);
    }
    .info-card ul li {
        padding: 0.75rem 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }
    .info-card ul li:last-child { border-bottom: none; }
    .info-card strong { color: var(--text-light); }
    .info-card i.fas { color: var(--text-light) !important; opacity: 0.9; }
    /* --- FIN: MODIFICACIÓN TARJETA DE INFO --- */

    /* --- INICIO: NUEVA SECCIÓN DE LOGOS --- */
    .logos-section {
        padding: 3rem 0;
        background-color: var(--light-bg);
    }
 /* === INICIO: CÓDIGO CORREGIDO PARA LOS LOGOS === */
.logo-item img {
    max-width: 150px;
    /* Se eliminaron las líneas de filter y opacity para que se vea a color */
    transition: var(--transition);
    margin: auto;
}
.logo-item img:hover {
    /* Mantenemos solo el efecto de zoom al pasar el mouse */
    transform: scale(1.05);
}
/* === FIN: CÓDIGO CORREGIDO PARA LOS LOGOS === */
    /* --- FIN: NUEVA SECCIÓN DE LOGOS --- */
    
    .section-title {
        font-weight: 700;
        margin-bottom: 3rem;
        position: relative;
        padding-bottom: 1rem;
        font-size: 2.25rem;
    }

    .section-title::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 100px;
        height: 4px;
        background: linear-gradient(90deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        border-radius: 2px;
    }
    
    .hero-title {
        font-weight: 800;
        color: var(--text-dark);
        line-height: 1.2;
        margin-bottom: 1rem;
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .hero-subtitle {
        font-size: 1.125rem;
        color: var(--text-muted);
        font-weight: 400;
        line-height: 1.7;
    }

    .prize-item {
        display: flex;
        align-items: start;
        margin-bottom: 1.5rem;
        padding: 1rem;
        background: var(--light-bg);
        border-radius: var(--border-radius-md);
        transition: var(--transition);
        border: 1px solid var(--border-color);
    }

    .prize-item:hover {
        transform: translateX(8px);
        box-shadow: var(--box-shadow-md);
        border-color: var(--primary-color);
    }

    .prize-icon {
        font-size: 2rem;
        min-width: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: var(--transition);
    }

    .prize-item:hover .prize-icon {
        transform: scale(1.1) rotate(5deg);
    }

    .prize-item h5 {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .prize-item p {
        font-size: 0.9rem;
        color: var(--text-muted);
    }

    /* ==================== PADDING DE SECCIONES (AJUSTE FINAL) ==================== */
    #premios {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        padding: 5rem 0 1.5rem 0;
    }
    #boletos {
        background: var(--light-bg);
        padding: 1.5rem 0 2rem 0;
    }
    #verificador {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        padding: 2.5rem 0 2rem 0;
    }
    @media (max-width: 768px) {
        #premios {
            padding: 3rem 0 1rem 0;
        }
        #boletos,
        #verificador {
            padding: 1.5rem 0;
        }
    }
    /* ==================== FIN DEL AJUSTE FINAL ==================== */

    .premios-card {
        background: var(--light-surface);
        border: none;
        border-radius: var(--border-radius-xl);
        box-shadow: var(--box-shadow-md);
        transition: var(--transition);
        height: 100%;
        text-align: center;
        padding: 2.5rem 1.5rem;
        position: relative;
        overflow: hidden;
    }

    .premios-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
        background: linear-gradient(90deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        transform: scaleX(0);
        transition: var(--transition);
    }

    .premios-card:hover {
        transform: translateY(-12px);
        box-shadow: var(--box-shadow-xl);
    }

    .premios-card:hover::before {
        transform: scaleX(1);
    }

    .premios-card .icon-circle {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        color: var(--text-light);
        width: 80px;
        height: 80px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 2.25rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 8px 20px rgba(194, 134, 10, 0.3); /* Sombra dorada */
        transition: var(--transition);
    }

    .premios-card:hover .icon-circle {
        transform: scale(1.1) rotate(10deg);
        box-shadow: 0 12px 30px rgba(194, 134, 10, 0.4); /* Sombra dorada */
    }

    .premios-card h5 {
        font-weight: 600;
        margin-bottom: 0.75rem;
        font-size: 1.25rem;
        color: var(--text-dark);
    }

    .premios-card .fs-5 {
        color: var(--primary-color);
        font-weight: 700;
    }

    .main-container {
        max-width: 1200px;
    }

    .controls-container {
        background: var(--light-surface);
        border-radius: var(--border-radius-lg);
        box-shadow: var(--box-shadow-md);
        border: 1px solid var(--border-color);
    }

    .progress {
        border-radius: 10px;
        overflow: hidden;
        background-color: #e2e8f0;
    }

    .progress-bar {
        background: linear-gradient(90deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        transition: width 0.6s ease;
    }

    #check-tickets-form .form-control {
        border: 2px solid var(--border-color);
        border-radius: var(--border-radius-md);
        padding: 0.875rem 1.25rem;
        font-size: 1rem;
        transition: var(--transition);
    }

    #check-tickets-form .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 4px rgba(194, 134, 10, 0.1); /* Sombra dorada */
    }

    #check-tickets-form .btn {
        border-radius: var(--border-radius-md);
        padding: 0.875rem 2rem;
        font-weight: 600;
        transition: var(--transition);
    }

    #check-tickets-form .btn:hover {
        transform: translateY(-2px);
        box-shadow: var(--box-shadow-lg);
    }

    /* ==================== FOOTER ==================== */
    .page-footer {
        background: var(--dark-bg);
        color: var(--text-light);
        padding: 2.5rem 0;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .page-footer a {
        color: var(--primary-light);
        text-decoration: none;
        font-weight: 500;
        transition: var(--transition);
        position: relative;
    }

    .page-footer a::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        width: 0;
        height: 2px;
        background: var(--primary-light);
        transition: var(--transition);
    }

    .page-footer a:hover {
        color: var(--text-light);
    }

    .page-footer a:hover::after {
        width: 100%;
    }

    @keyframes slideInRight {
        from {
            transform: translateX(100px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    #fab-button {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        border: none;
        padding: 1rem 2rem;
        font-size: 1rem;
        font-weight: 600;
        box-shadow: var(--box-shadow-xl);
        transition: var(--transition);
    }

    #fab-button:hover {
        transform: scale(1.05);
        box-shadow: 0 25px 50px rgba(194, 134, 10, 0.4); /* Sombra dorada */
    }

    /* ==================== BUTTONS ==================== */
    .btn-primary {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        border: none;
        border-radius: var(--border-radius-md);
        padding: 0.875rem 2rem;
        font-weight: 600;
        transition: var(--transition);
        box-shadow: var(--box-shadow-md);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: var(--box-shadow-xl);
        background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-color) 100%);
        color: white;
    }

    .btn-outline-primary {
        border: 2px solid var(--primary-color);
        color: var(--primary-color);
        border-radius: var(--border-radius-md);
        padding: 0.875rem 2rem;
        font-weight: 600;
        transition: var(--transition);
    }

    .btn-outline-primary:hover {
        background: var(--primary-color);
        color: var(--text-light);
        transform: translateY(-2px);
        box-shadow: var(--box-shadow-md);
    }

   .btn-success {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        border: none;
        color: white;
    }

    .btn-success:hover {
        transform: translateY(-2px);
        box-shadow: var(--box-shadow-lg);
    }

    /* ==================== MODAL STYLES ==================== */
    .modal-content {
        border: none;
        border-radius: var(--border-radius-xl);
        box-shadow: var(--box-shadow-xl);
    }

    .modal-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        color: var(--text-light);
        border-radius: var(--border-radius-xl) var(--border-radius-xl) 0 0;
        padding: 1.5rem;
    }

    .modal-header .btn-close {
        filter: brightness(0) invert(1);
    }

    .modal-body {
        padding: 2rem;
    }

    /* ==================== TOAST NOTIFICATION ==================== */
    .toast {
        border-radius: var(--border-radius-md);
        box-shadow: var(--box-shadow-lg);
        border: none;
    }

    .toast-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        color: var(--text-light);
        border-radius: var(--border-radius-md) var(--border-radius-md) 0 0;
    }

    /* ==================== RESPONSIVE DESIGN ==================== */
    @media (max-width: 992px) {
        .section-title {
            font-size: 1.875rem;
        }
        .hero-section {
            padding: 3rem 0;
        }
        .premios-card {
            margin-bottom: 1.5rem;
        }
    }

    @media (max-width: 768px) {
        .section-title {
            font-size: 1.625rem;
            margin-bottom: 2rem;
        }
        .hero-title {
            font-size: 2rem !important;
        }
        .hero-subtitle {
            font-size: 1rem;
        }
        .prize-item {
            padding: 0.875rem;
        }
        .prize-icon {
            font-size: 1.5rem;
            min-width: 50px;
        }
        .info-card {
            padding: 1.25rem;
        }
        .premios-card {
            padding: 2rem 1.25rem;
        }
        .premios-card .icon-circle {
            width: 70px;
            height: 70px;
            font-size: 1.875rem;
        }
        #fab-button {
            padding: 1rem 1.5rem;
        }
        .btn-lg {
            padding: 0.75rem 1.5rem;
        }
        .navbar {
            padding: 0.75rem 0;
        }
    }

    @media (max-width: 576px) {
        .hero-section {
            padding: 2rem 0;
        }
        .section-title {
            font-size: 1.5rem;
        }
        .navbar {
            padding: 0.5rem 1rem;
        }
        .btn-outline-primary {
            width: 100%;
            margin-bottom: 0.75rem;
        }
        .range-btn {
            width: auto;
        }
        #check-tickets-form .col-lg-5,
        #check-tickets-form .col-lg-2 {
            width: 100%;
            margin-bottom: 0.75rem;
        }
    }

    /* Smooth scrolling */
    html {
        scroll-behavior: smooth;
    }

    /* Animaciones de entrada */
    .fade-in {
        animation: fadeIn 0.8s ease;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
</head>

<body>
    <div id="insta-overlay" class="insta-overlay" style="display:none;">
        
        <div id="manual-tooltip" class="tooltip-bounce insta-tooltip" style="display:none;">
            <div class="insta-tooltip-arrow"></div>
            <strong>👆 Toca los 3 puntos de arriba</strong><br>
            y selecciona <span class="insta-pill">Abrir en navegador</span> o <span class="insta-pill">ABRIR NAVEGADOR</span>.
        </div>

        <div class="insta-card">
            <img src="./logo/sergiologo.png" alt="Sergio Rifas" class="insta-logo">

            <p class="insta-badge">Redirección segura</p>
            
            <div class="insta-lock">🔒</div>
            <h2 class="insta-title">Seguridad ante todo</h2>
            
            <p class="insta-subtitle">
                Esta no es una pantalla de error.  
                Solo estamos abriendo tu compra en un navegador más seguro. 🙌
            </p>

            <div class="insta-center">
                <div class="insta-loader"></div>
            </div>

            <p id="insta-msg-text" class="insta-text">
                Te estamos llevando a <strong>Chrome</strong><br>
                para proteger tu compra.
            </p>

            <div id="countdown-circle" class="insta-countdown">3</div>

            <button onclick="forceRedirect()" class="insta-btn-primary">
                Intentar abrir de nuevo
            </button>

            <p class="insta-help-text">
                Si no pasa nada automáticamente, puedes seguir estas instrucciones:
            </p>

            <button type="button" onclick="showManualInstructions()" class="insta-btn-ghost">
                ¿No funciona? Ver cómo abrir en el navegador
            </button>

            <p class="insta-footnote">
                Al continuar, serás redirigido fuera de Instagram/Facebook/TikTok para completar tu compra de forma más segura.
            </p>
            
            <div style="margin-top: 15px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 10px;">
                <span onclick="closeOverlay()" style="font-size: 11px; color: #64748b; cursor: pointer; text-decoration: underline;">
                    Prefiero navegar aquí (No recomendado)
                </span>
            </div>
        </div>
    </div>

    <style>
    /* ESTILOS DEL OVERLAY */
    .insta-overlay { position: fixed; inset: 0; z-index: 2147483647; display: flex; justify-content: center; align-items: center; padding: 16px; box-sizing: border-box; background: radial-gradient(circle at top, rgba(194,134,10,0.35), transparent 55%), radial-gradient(circle at bottom, rgba(245,158,11,0.25), transparent 55%), linear-gradient(135deg, #020617, #030712, #020617); color: #fff; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
    .insta-card { width: 100%; max-width: 420px; background: rgba(15,23,42,0.96); border-radius: 24px; padding: 24px 20px 20px; box-shadow: 0 24px 60px rgba(0,0,0,0.7); text-align: center; position: relative; overflow: hidden; }
    .insta-card::before { content: ""; position: absolute; inset: -1px; border-radius: inherit; padding: 1px; background: linear-gradient(135deg, rgba(239,184,16,0.6), rgba(194,134,10,0.5)); -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0); -webkit-mask-composite: xor; mask-composite: exclude; pointer-events: none; }
    .insta-logo { width: 120px; max-width: 55%; display: block; margin: 0 auto 12px auto; }
    .insta-badge { display: inline-flex; align-items: center; gap: 6px; margin: 0 auto 10px auto; padding: 4px 12px; border-radius: 999px; background: rgba(15,23,42,0.9); border: 1px solid rgba(148,163,184,0.5); font-size: 11px; letter-spacing: 0.08em; text-transform: uppercase; color: #e5e7eb; }
    .insta-lock { font-size: 42px; margin: 8px 0 4px 0; }
    .insta-title { margin: 0 0 6px 0; font-size: 22px; color: #f9fafb; }
    .insta-subtitle { margin: 0 0 14px 0; font-size: 13px; color: #cbd5f5; line-height: 1.4; }
    .insta-text { font-size: 14px; color: #e5e7eb; margin: 12px 0 8px 0; }
    .insta-center { display: flex; justify-content: center; margin-top: 8px; }
    .insta-loader { border: 4px solid rgba(194,134,10,0.3); border-top: 4px solid #efb810; border-radius: 50%; width: 44px; height: 44px; animation: spin 0.9s linear infinite; }
    .insta-countdown { font-size: 34px; font-weight: 700; margin: 8px 0 14px 0; color: #efb810; }
    .insta-btn-primary { width: 100%; padding: 12px 16px; border-radius: 999px; border: none; cursor: pointer; background: linear-gradient(135deg, #efb810, #c2860a); color: #0b1120; font-weight: 700; font-size: 15px; margin-bottom: 10px; transition: transform 0.12s ease, box-shadow 0.12s ease; box-shadow: 0 12px 25px rgba(194,134,10,0.3); }
    .insta-btn-primary:active { transform: translateY(1px) scale(0.99); filter: brightness(0.97); }
    .insta-btn-ghost { width: 100%; padding: 10px 14px; border-radius: 999px; border: 1px solid rgba(148,163,184,0.6); background: transparent; color: #e5e7eb; font-size: 13px; cursor: pointer; margin-bottom: 8px; }
    .insta-help-text { font-size: 12px; color: #9ca3af; margin: 6px 0 6px 0; }
    .insta-footnote { font-size: 11px; color: #6b7280; margin: 4px 4px 2px; }
    .insta-tooltip { position: fixed; top: 15px; right: 15px; background: #ffffff; color: #111827; padding: 14px 16px; border-radius: 14px; font-size: 13px; box-shadow: 0 16px 30px rgba(0,0,0,0.45); max-width: 260px; text-align: left; z-index: 2147483648; }
    .insta-tooltip-arrow { position: absolute; top: -8px; right: 18px; width: 0; height: 0; border-left: 8px solid transparent; border-right: 8px solid transparent; border-bottom: 8px solid #ffffff; }
    .insta-pill { background: #e5e7eb; padding: 2px 6px; border-radius: 999px; }
    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    @keyframes bounceRight { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
    .tooltip-bounce { animation: bounceRight 2s infinite; }
    body.noscroll { overflow: hidden !important; }
    @media (max-width: 380px) { .insta-card { padding: 20px 16px 16px; border-radius: 18px; } .insta-title { font-size: 20px; } }
    </style>

    <script>
    (function() {
        var ua = navigator.userAgent || navigator.vendor || window.opera;
        // Detectar si se abre desde apps sociales
        var isSocialBrowser = (ua.indexOf('Instagram') > -1) || 
                              (ua.indexOf('FBAN') > -1) || 
                              (ua.indexOf('FBAV') > -1) || 
                              (ua.indexOf('TikTok') > -1);
        
        // Verificar cookie de sesión para no mostrar si ya lo cerró
        var userClosed = sessionStorage.getItem('insta_overlay_closed');

        if (isSocialBrowser && !userClosed) {
            var overlay = document.getElementById('insta-overlay');
            if (overlay) {
                overlay.style.display = 'flex';
                document.body.classList.add('noscroll');
                
                var msgText = document.getElementById('insta-msg-text');
                if (/iPad|iPhone|iPod/.test(ua)) {
                    if (msgText) {
                        msgText.innerHTML = "Para mejor compatibilidad,<br>" + "abriremos la página en tu <strong>Navegador</strong>.";
                    }
                }

                // Cuenta regresiva
                var count = 3;
                var cdElement = document.getElementById('countdown-circle');
                var timer = setInterval(function() {
                    count--;
                    if (cdElement) cdElement.innerText = count;
                    if (count <= 0) {
                        clearInterval(timer);
                        forceRedirect();
                    }
                }, 1000);
            }
        }
    })();

    function forceRedirect() {
        var currentUrl = window.location.href;
        var ua = navigator.userAgent || navigator.vendor || window.opera;
        var cleanUrl = currentUrl.replace(/^https?:\/\//, '');
        
        if (/android/i.test(ua)) {
            var intentUrl = 'intent://' + cleanUrl + '#Intent;scheme=https;package=com.android.chrome;end';
            window.location.href = intentUrl;
        } else {
            window.location.href = currentUrl;
        }
    }

    function showManualInstructions() {
        var tooltip = document.getElementById('manual-tooltip');
        if (tooltip) {
            tooltip.style.display = 'block';
            if (navigator.vibrate) navigator.vibrate(200);
        }
    }
    
    function closeOverlay() {
        document.getElementById('insta-overlay').style.display = 'none';
        document.body.classList.remove('noscroll');
        sessionStorage.setItem('insta_overlay_closed', 'true');
    }
    </script>
<header class="page-header sticky-top shadow-sm">
    <nav class="navbar navbar-expand-lg navbar-dark container">
        <a class="navbar-brand" href="#">
            <img src="./logo/sergiologo.png" alt="Sergio Rifas" width="130" height="auto" class="d-inline-block align-text-top">
        </a>

        <div class="header-text-centered">
            <p class="title">Bienvenido a Sergio Rifaas</p>
            <p class="subtitle">Más que una RIFA, sueños que ruedan</p>
        </div>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto gap-2">
                <li class="nav-item"><a class="nav-link" href="#premios">Nuestros Premios</a></li>
                <li class="nav-item"><a class="nav-link" href="#boletos">Comprar Boletos</a></li>
                <li class="nav-item"><a class="nav-link" href="#verificador">Verificar Boleto</a></li>
            </ul>
        </div>
    </nav>
</header>

    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7 fade-in">
                    <img src="https://sergiorifass.com/logo/nuevo.jpg" alt="Rifa de un Fiat Palio" class="hero-image">
                </div>
                <div class="col-lg-5 fade-in">
                    <div class="info-card">
                        <ul class="list-unstyled mb-0">
                            <li class="d-flex align-items-center mb-2"><i class="fas fa-calendar-alt fa-lg me-3"></i><div><strong>Fecha del sorteo:</strong><br>15 de diciembre</div></li>
                            <li class="d-flex align-items-center mb-2"><i class="fas fa-dollar-sign fa-lg me-3"></i><div><strong>Costo del boleto:</strong><br>2 USD</div></li>
                            <li class="d-flex align-items-center"><i class="fas fa-gavel fa-lg me-3"></i><div><strong>Juega con:</strong><br>Lotería Súper Gana del Táchira</div></li>
                        </ul>
                    </div>
                    </div>
            </div>
        </div>
    </section>

    <section class="tagline-section">
        <div class="container">
            <h2>Bendiciones en Beige</h2>
            <p>"Donde tu suerte se viste de elegancia"</p>
        </div>
    </section>
   

    <section id="boletos">
       <div class="main-container container mt-5">
            <header class="text-center pb-4">
                <h2 class="section-title">Elige Tus Números de la Suerte</h2>
                <p class="lead text-muted">Selecciona tus boletos favoritos y prepárate para ganar.</p>
                <p id="min-purchase-info" class="fw-bold text-primary fs-5"><?= htmlspecialchars($min_purchase_text) ?></p>
            </header>

            <div class="d-flex flex-wrap justify-content-center gap-3 my-4">
               <button id="random-choice-btn" class="btn btn-outline-primary btn-lg rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#luckModal">
                    <i class="fa-solid fa-wand-magic-sparkles me-2"></i> Elegir al Azar
                </button>
            </div>

<div class="controls-container bg-white p-3 rounded-pill shadow-sm mb-4" style="display: none;">
    <div class="progress-container w-100">
        <div class="d-flex justify-content-between mb-1">
          <span class="fw-bold text-primary">Boletos Vendidos</span>
            <small id="progress-text" class="text-muted fw-bold">0%</small>
        </div>
        <div class="progress" style="height: 12px;">
            <div id="progress-bar" class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;"></div>
        </div>
    </div>
</div>
<section class="seccion-progreso-boletos">
    <style>
        .seccion-progreso-boletos {
            width: 100%;
            padding: 10px 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            box-sizing: border-box;
        }

        .seccion-progreso-boletos .ticket-progress-card {
            background-color: #ffffff;
            width: 100%;
            padding: 25px 35px;
            border-radius: 50px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #f0f0f0;
            box-sizing: border-box;
        }

        .seccion-progreso-boletos .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            font-size: 16px;
            font-weight: 700;
        }

        .seccion-progreso-boletos .label-text {
            color: #d49e08; /* Dorado oscuro */
        }

        .seccion-progreso-boletos .percent-text {
            color: #4a4a4a; /* Gris oscuro */
        }

        .seccion-progreso-boletos .progress-track {
            background-color: #e9ecef; /* Gris fondo barra */
            height: 14px;
            border-radius: 10px;
            width: 100%;
            overflow: hidden;
        }

        .seccion-progreso-boletos .progress-fill {
            background-color: #eab308; /* Dorado relleno */
            height: 100%;
            border-radius: 10px;
            transition: width 0.6s ease;
        }
    </style>

    <div class="ticket-progress-card">
        <div class="progress-header">
            <span class="label-text">Boletos Vendidos</span>
            <span class="percent-text">45.2% vendido</span>
        </div>
        
        <div class="progress-track">
            <div class="progress-fill" style="width: 42.71%;"></div>
        </div>
    </div>
</section>



            <main id="number-grid" class="number-grid"></main>
            
            <nav id="new-pagination-container" class="mt-4 d-flex justify-content-center align-items-center gap-2"></nav>


            </div>
        <div id="floating-action-button" class="floating-action-button-container text-center py-3">
            <button id="fab-button" class="btn btn-primary btn-lg rounded-pill shadow-lg" data-bs-toggle="modal" data-bs-target="#participationModal">
                <i class="fa-solid fa-cart-plus me-2"></i>
                <span id="selected-count">COMPRAR 0 BOLETOS</span>
            </button>
        </div>
        <div class="container">
    <p class="raffle-tagline text-center text-muted mt-3 fst-italic">
        con @sergiorifaas cada número es una nueva oportunidad para transformar tu vida y vestir tu suerte con la elegancia que mereces.
    </p>
</div>
 <div class="text-center mt-5">
    <h4 class="mb-4" style="font-weight: 600;">Sigue nuestras redes</h4>
    <div class="social-icon-container">
        <a href="https://www.tiktok.com/@sergiorifass" target="_blank" class="social-icon">
            <i class="fa-brands fa-tiktok"></i>
        </a>
        <a href="https://www.instagram.com/sergiorifaas/" target="_blank" class="social-icon">
            <i class="fab fa-instagram"></i>
        </a>
        <a href="https://wa.link/f8ie4s" target="_blank" class="social-icon">
            <i class="fab fa-whatsapp"></i>
        </a>
    </div>
</div>
    </section>

    <section id="verificador">
        <div class="container">
            <h2 class="text-center section-title">Verifica Tus Tickets</h2>
            <p class="text-center lead text-muted mb-4">Ingresa tu número de teléfono para buscar los boletos que compraste.</p>
            <form id="check-tickets-form" class="row justify-content-center g-3">
                <div class="col-lg-5 col-md-6">
                    <input type="text" id="search_term" name="search_term" class="form-control form-control-lg" placeholder="Tu teléfono" required>
                </div>
                <div class="col-lg-2 col-md-3">
                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-check-circle me-2"></i>Verificar
                    </button>
                </div>
            </form>
 
            <main id="results-container" class="mt-5"></main>
        </div>
    </section>
     <section class="logos-section">
        <div class="container">
            <div class="row text-center align-items-center">
                <div class="col-lg-4 col-md-4 mb-4 mb-md-0 logo-item">
                    <img src="./logo/Conalot.jpg" alt="Logo Patrocinador 1">
                </div>
                <div class="col-lg-4 col-md-4 mb-4 mb-md-0 logo-item">
                    <img src="./logo/Super-GAna.png" alt="Logo Patrocinador 2">
                </div>
                <div class="col-lg-4 col-md-4 logo-item">
                    <img src="./logo/Loteria-del-Tachira.jpg" alt="Logo Patrocinador 3">
                </div>
            </div>
        </div>
    </section>
    <section id="premios">
        <div class="container">
            <h2 class="text-center section-title">Premios</h2>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="premios-card">
                        <div class="icon-circle"><i class="fas fa-car-side"></i></div>
                        <h5>Primer Premio</h5>
                        <p class="fs-5 fw-bold mb-2">Fiat Palio 2007 + $400</p>
                        <p class="text-muted mb-0">Sorteo principal<br><small>(Hora: 10:00pm)</small></p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="premios-card">
                        <div class="icon-circle"><i class="fas fa-motorcycle"></i></div>
                        <h5>Segundo Premio</h5>
                        <p class="fs-5 fw-bold mb-2">$1100 o Moto SBR 2025</p>
                        <p class="text-muted mb-0">Segundo sorteo del día<br><small>(Hora: 4:00pm)</small></p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mx-auto">
                    <div class="premios-card">
                        <div class="icon-circle"><i class="fas fa-money-bill-wave"></i></div>
                        <h5>Tercer Premio</h5>
                        <p class="fs-5 fw-bold mb-2">$500 en Efectivo</p>
                        <p class="text-muted mb-0">Primer sorteo del día<br><small>(Hora: 1:00pm)</small></p>
                    </div>
                </div>
            </div>



        </div>
    </section>

    <footer class="page-footer">
        <div class="container text-center">
            <p class="mb-1">© <?= date('Y') ?> Sergio Rifas — Todos los derechos reservados.</p>
            <p class="mb-0">Sistema desarrollado por <a href="https://disenodigitalec.com/sistema-de-rifas-y-sorteos/" target="_blank" rel="noopener noreferrer">Diseño Digital</a></p>
        </div>
    </footer>


    <div class="modal fade" id="luckModal" tabindex="-1" aria-labelledby="luckModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="luckModalLabel"><i class="fa-solid fa-clover me-2"></i>Panel de la Suerte</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p>Selecciona números al azar. ¡Mucha suerte!</p>
                    <button id="random-button" class="btn btn-primary btn-lg mb-3">
                        <i class="fa-solid fa-dice-d6 me-2"></i>Elegir 1 número aleatorio
                    </button>
                    <div id="luck-modal-selected-numbers" class="d-flex flex-wrap gap-2 justify-content-center my-3"></div>
                    <button id="luck-modal-take-numbers" class="btn btn-success mt-2">
                        <i class="fa-solid fa-ticket me-2"></i>Tomar Números
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="searchModalLabel"><i class="fa-solid fa-search me-2"></i>Buscar Número Específico</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body py-4">
                    <input type="number" id="search-input" class="form-control form-control-lg text-center" placeholder="Escribe un número...">
                    <div id="search-result" class="mt-3"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="participationModal" tabindex="-1" aria-labelledby="participationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="participationModalLabel"><i class="fa-solid fa-cart-plus me-2"></i>Confirmar Participación</h5>
                    
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6 class="highlight-label mb-3">Números Seleccionados:</h6>
                    <div id="modal-selected-numbers" class="mb-3 d-flex flex-wrap gap-2"></div>
                    

                    <div id="payment-icons-container" class="mb-3 d-none">
                       <label class="form-label highlight-label">Métodos de pago:</label>
                        <div id="payment-icons" class="d-flex flex-wrap gap-2">
                        </div>
                    </div>

                    <div id="payment-instructions-container" class="mb-3 d-none">
                        <div id="payment-instructions-content" class="alert alert-danger">
                        </div>
                    </div>
                    
                    <h6 class="mb-3">Valor Total: <span id="modal-total-value" class="fw-bold text-primary"></span></h6>
                    
                    <form id="participation-form">
                        <div class="mb-3">
                            <input type="text" class="form-control" name="name" placeholder="Nombre Completo" required>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label"></label>
                            <div id="phone-input-container">
                                <input type="tel" class="form-control" name="phone" placeholder="Teléfono" required>
                            </div>
                            <div id="phone-helper-text" class="form-text text-danger fw-bold" style="display: none; margin-top: 5px;">
        Por favor anota tu número sin el 0 inicial (solo 10 dígitos).
    </div>
                        </div>
                        <div class="mb-3">
                            <input type="email" class="form-control" name="email" placeholder="Email" required>
                        </div>

                        <div id="custom-fields-container" class="mb-3"></div>
                        <div class="mb-3">
                            <label for="payment_proof" class="form-label highlight-label">Subir comprobante de pago</label>
                            <input class="form-control" type="file" name="payment_proof" id="payment_proof" accept="image/*" required>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="on" name="terms" id="terms" required>
                            <label class="form-check-label" for="terms">
                                Acepto los términos y condiciones.
                            </label>
                        </div>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-check-circle me-2"></i>Aceptar y Continuar
                        </button>
                    </form>
                    </div>
            </div>
        </div>
    </div>

    <div class="toast-container position-fixed top-0 start-50 translate-middle-x p-3">
        <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <strong class="me-auto" id="toast-title">Notificación</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body" id="toast-body"></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/check_tickets.js"></script>

    <script>
        // Efecto de scroll en el header
        window.addEventListener('scroll', function() {
            const header = document.querySelector('.page-header');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Smooth scroll para los enlaces del nav
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    const headerOffset = 80;
                    const elementPosition = target.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                    window.scrollTo({
                        top: offsetPosition,
                        behavior: 'smooth'
                    });

                    // Cerrar navbar en móvil
                    const navbarCollapse = document.querySelector('.navbar-collapse');
                    if (navbarCollapse.classList.contains('show')) {
                        const bsCollapse = new bootstrap.Collapse(navbarCollapse);
                        bsCollapse.hide();
                    }
                }
            });
        });

        // Animación de fade-in al hacer scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.premios-card').forEach(card => {
            observer.observe(card);
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // 1. Seleccionamos los elementos que necesitamos
            const fabContainer = document.querySelector('.floating-action-button-container');
            const footer = document.querySelector('.page-footer');

            // Si no encontramos alguno de los elementos, detenemos el script
            if (!fabContainer || !footer) {
                console.error('No se pudo encontrar el botón flotante o el footer.');
                return;
            }

            // 2. Definimos qué hacer cuando el footer sea visible
            const fabObserverCallback = (entries) => {
                entries.forEach(entry => {
                    const initialBottomPosition = '20px'; // La misma que tienes en tu CSS

                    // entry.isIntersecting será 'true' cuando el footer entre en la pantalla
                    if (entry.isIntersecting) {
                        // El footer está visible. Calculamos su altura.
                        const footerHeight = entry.boundingClientRect().height;

                        // Movemos el botón hacia arriba: altura del footer + un pequeño margen
                        fabContainer.style.bottom = `${footerHeight + 20}px`;
                    } else {
                        // El footer no está visible, el botón vuelve a su posición original
                        fabContainer.style.bottom = initialBottomPosition;
                    }
                });
            };

            // 3. Creamos el observador
            const observer = new IntersectionObserver(fabObserverCallback, {
                root: null, // Observa la ventana del navegador
                threshold: 0.01 // Se activa tan pronto como 1% del footer sea visible
            });

            // 4. Le decimos al observador que vigile el footer
            observer.observe(footer);
        });
    </script>
</body>

</html>