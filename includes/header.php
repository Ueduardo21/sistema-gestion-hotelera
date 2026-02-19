<?php
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Obtener el módulo actual para resaltar en el menú
$current_module = $_GET['module'] ?? 'inicio';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Hostal Fioris - Sistema de Gestión</title>
    
    <!-- CSS General -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- CSS Responsive -->
    <link rel="stylesheet" href="assets/css/responsive.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/iconos/favicon.png">
    
    <!-- JavaScript General -->
    <script src="assets/js/main.js" defer></script>
</head>
<body>
    <div class="app-container">
        <header class="app-header">
            <button class="menu-toggle" onclick="toggleSidebar()" aria-label="Menú">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="logo-container">
                <img src="assets/images/logos/logo.png" alt="Hostal Fioris" class="logo">
                <h1>
                    <i class="fas fa-hotel"></i>
                    Hostal Fioris
                </h1>
            </div>
            
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span class="user-name"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Usuario'); ?></span>
                <span class="user-role"><?php echo htmlspecialchars($_SESSION['rol'] ?? ''); ?></span>
                <div class="user-dropdown">
                    <a href="index.php?module=configuracion"><i class="fas fa-cog"></i> Configuración</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                </div>
            </div>
        </header>

        <!-- Sidebar para escritorio -->
        <nav class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="assets/images/logos/logo.png" alt="Hostal Fioris" class="sidebar-logo">
                <span>Hostal Fioris</span>
            </div>
            
            <ul class="sidebar-menu">
                <li class="<?php echo $current_module == 'inicio' ? 'active' : ''; ?>">
                    <a href="index.php?module=inicio">
                        <i class="fas fa-home"></i>
                        <span>Inicio</span>
                    </a>
                </li>
                
                <li class="<?php echo $current_module == 'reserva' ? 'active' : ''; ?>">
                    <a href="index.php?module=reserva">
                        <i class="fas fa-calendar-check"></i>
                        <span>Reservas</span>
                    </a>
                </li>
                
                <li class="<?php echo $current_module == 'recepcion' ? 'active' : ''; ?>">
                    <a href="index.php?module=recepcion">
                        <i class="fas fa-concierge-bell"></i>
                        <span>Recepción</span>
                    </a>
                </li>
                
                <li class="<?php echo $current_module == 'habitaciones' ? 'active' : ''; ?>">
                    <a href="index.php?module=habitaciones">
                        <i class="fas fa-bed"></i>
                        <span>Habitaciones</span>
                    </a>
                </li>
                
                <li class="<?php echo $current_module == 'punto-venta' ? 'active' : ''; ?>">
                    <a href="index.php?module=punto-venta">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Punto de Venta</span>
                    </a>
                </li>
                
                <li class="<?php echo $current_module == 'verificacion-salida' ? 'active' : ''; ?>">
                    <a href="index.php?module=verificacion-salida">
                        <i class="fas fa-door-open"></i>
                        <span>Verificación Salida</span>
                    </a>
                </li>
                
                <li class="<?php echo $current_module == 'clientes' ? 'active' : ''; ?>">
                    <a href="index.php?module=clientes">
                        <i class="fas fa-users"></i>
                        <span>Clientes</span>
                    </a>
                </li>
                
                <li class="<?php echo $current_module == 'reportes' ? 'active' : ''; ?>">
                    <a href="index.php?module=reportes">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reportes</span>
                    </a>
                </li>
                
                <li class="<?php echo $current_module == 'usuarios' ? 'active' : ''; ?>">
                    <a href="index.php?module=usuarios">
                        <i class="fas fa-user-cog"></i>
                        <span>Usuarios</span>
                    </a>
                </li>
                
                <li class="<?php echo $current_module == 'configuracion' ? 'active' : ''; ?>">
                    <a href="index.php?module=configuracion">
                        <i class="fas fa-cog"></i>
                        <span>Configuración</span>
                    </a>
                </li>
                
                <li class="logout">
                    <a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Salir</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-footer">
                <div class="version">
                    <i class="fas fa-code-branch"></i> v1.0.0
                </div>
            </div>
        </nav>

        <!-- Bottom navigation para móvil -->
        <nav class="bottom-nav">
            <ul>
                <li>
                    <a href="index.php?module=inicio" class="<?php echo $current_module == 'inicio' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span>Inicio</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?module=reserva" class="<?php echo $current_module == 'reserva' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-check"></i>
                        <span>Reservas</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?module=recepcion" class="<?php echo $current_module == 'recepcion' ? 'active' : ''; ?>">
                        <i class="fas fa-concierge-bell"></i>
                        <span>Recepción</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?module=habitaciones" class="<?php echo $current_module == 'habitaciones' ? 'active' : ''; ?>">
                        <i class="fas fa-bed"></i>
                        <span>Hab.</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?module=clientes" class="<?php echo $current_module == 'clientes' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Clientes</span>
                    </a>
                </li>
                <li class="more-menu">
                    <a href="#" onclick="toggleMoreMenu()">
                        <i class="fas fa-ellipsis-h"></i>
                        <span>Más</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Menú "Más" para móvil (oculto por defecto) -->
        <div class="more-menu-dropdown" id="moreMenu">
            <ul>
                <li>
                    <a href="index.php?module=punto-venta" class="<?php echo $current_module == 'punto-venta' ? 'active' : ''; ?>">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Punto de Venta</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?module=verificacion-salida" class="<?php echo $current_module == 'verificacion-salida' ? 'active' : ''; ?>">
                        <i class="fas fa-door-open"></i>
                        <span>Verificación Salida</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?module=reportes" class="<?php echo $current_module == 'reportes' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reportes</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?module=usuarios" class="<?php echo $current_module == 'usuarios' ? 'active' : ''; ?>">
                        <i class="fas fa-user-cog"></i>
                        <span>Usuarios</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?module=configuracion" class="<?php echo $current_module == 'configuracion' ? 'active' : ''; ?>">
                        <i class="fas fa-cog"></i>
                        <span>Configuración</span>
                    </a>
                </li>
                <li class="divider"></li>
                <li>
                    <a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Cerrar Sesión</span>
                    </a>
                </li>
            </ul>
        </div>

        <main class="main-content">
            <!-- Breadcrumb de navegación -->
            <div class="breadcrumb">
                <i class="fas fa-home"></i>
                <span>Hostal Fioris</span>
                <i class="fas fa-chevron-right"></i>
                <span class="current-module">
                    <?php 
                    $module_names = [
                        'inicio' => 'Inicio',
                        'reserva' => 'Reservas',
                        'recepcion' => 'Recepción',
                        'habitaciones' => 'Habitaciones',
                        'punto-venta' => 'Punto de Venta',
                        'verificacion-salida' => 'Verificación de Salida',
                        'clientes' => 'Clientes',
                        'reportes' => 'Reportes',
                        'usuarios' => 'Usuarios',
                        'configuracion' => 'Configuración'
                    ];
                    echo $module_names[$current_module] ?? 'Inicio';
                    ?>
                </span>
            </div>