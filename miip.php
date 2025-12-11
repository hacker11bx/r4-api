<?php
// mi_ip.php
// Este script te dice cuál es la IP de tu servidor
$ip_servidor = $_SERVER['SERVER_ADDR'];
echo "<h1>La IP de este servidor es: " . $ip_servidor . "</h1>";
echo "<p>Esta es la IP que debes enviar al banco para la lista blanca (Whitelist).</p>";
?>