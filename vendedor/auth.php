<?php
// File: vendedor/auth.php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verifica si la sesión del VENDEDOR existe y es correcta.
if (!isset($_SESSION['vendor_logged_in']) || $_SESSION['vendor_logged_in'] !== true) {
    // Si no, lo redirige al login del vendedor.
    header('Location: index.php');
    exit;
}
?>