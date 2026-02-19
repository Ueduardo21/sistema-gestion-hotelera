<?php
require_once 'config/database.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$module = $_GET['module'] ?? 'inicio';

// Validar módulo con tu nueva estructura
$allowed_modules = ['inicio', 'reserva', 'recepcion', 'punto-venta', 
                    'verificacion-salida', 'clientes', 'reportes', 
                    'usuarios', 'configuracion'];

if (!in_array($module, $allowed_modules)) {
    $module = 'inicio';
}

include 'includes/header.php';

// Cargar módulo correspondiente
$module_file = "modules/{$module}.php";
if (file_exists($module_file)) {
    include $module_file;
} else {
    echo "<div class='error-message'>Módulo no encontrado</div>";
}

include 'includes/footer.php';
?>