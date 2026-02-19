<?php
$db = new Database();
$conn = $db->getConnection();

// Obtener estadísticas
$stats = [];

// Total habitaciones
$query = "SELECT COUNT(*) as total FROM habitaciones";
$stmt = $conn->query($query);
$stats['habitaciones'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Habitaciones libres (disponibles)
$query = "SELECT COUNT(*) as libres FROM habitaciones WHERE estado = 'disponible'";
$stmt = $conn->query($query);
$stats['libres'] = $stmt->fetch(PDO::FETCH_ASSOC)['libres'];

// Habitaciones ocupadas
$hoy = date('Y-m-d');
$query = "SELECT COUNT(DISTINCT habitacion_id) as ocupadas 
          FROM reservas 
          WHERE :hoy BETWEEN fecha_checkin AND fecha_checkout 
          AND estado IN ('confirmada', 'checkin')";
$stmt = $conn->prepare($query);
$stmt->bindParam(':hoy', $hoy);
$stmt->execute();
$stats['ocupadas'] = $stmt->fetch(PDO::FETCH_ASSOC)['ocupadas'];

// Habitaciones reservadas hoy
$query = "SELECT COUNT(*) as reservadas_hoy 
          FROM reservas 
          WHERE fecha_checkin = :hoy 
          AND estado IN ('pendiente', 'confirmada')";
$stmt = $conn->prepare($query);
$stmt->bindParam(':hoy', $hoy);
$stmt->execute();
$stats['reservadas_hoy'] = $stmt->fetch(PDO::FETCH_ASSOC)['reservadas_hoy'];

// Datos para la gráfica de ingresos por mes (2022)
$ingresos_meses = [];
$meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 
          'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

for ($i = 1; $i <= 12; $i++) {
    $mes = str_pad($i, 2, '0', STR_PAD_LEFT);
    $query = "SELECT COALESCE(SUM(precio_total), 0) as total 
              FROM reservas 
              WHERE YEAR(fecha_checkin) = 2022 
              AND MONTH(fecha_checkin) = :mes 
              AND estado IN ('checkout', 'confirmada')";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':mes', $mes);
    $stmt->execute();
    $ingresos_meses[$i] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

// Obtener habitaciones ocupadas actualmente
$query = "SELECT r.id, 
                 CONCAT(c.nombre, ' ', c.apellido) as cliente,
                 h.numero as habitacion,
                 CONCAT('24hr/', UPPER(
                    CASE h.tipo 
                        WHEN 'individual' THEN 'SENCILLA'
                        WHEN 'doble' THEN 'DOBLE'
                        WHEN 'suite' THEN 'SUITE'
                        WHEN 'familiar' THEN 'FAMILIAR'
                    END
                 )) as tarifa_tipo,
                 DATE_FORMAT(r.fecha_checkin, '%Y-%m-%d %H:%i:%s') as fecha_ingreso
          FROM reservas r 
          JOIN clientes c ON r.cliente_id = c.id 
          JOIN habitaciones h ON r.habitacion_id = h.id 
          WHERE :hoy BETWEEN r.fecha_checkin AND r.fecha_checkout 
          AND r.estado IN ('confirmada', 'checkin')
          ORDER BY r.fecha_checkin DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':hoy', $hoy);
$stmt->execute();
$habitaciones_ocupadas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcular el máximo de ingresos para la escala de la gráfica
$max_ingreso = !empty($ingresos_meses) ? max($ingresos_meses) : 7000;
$escala = [0, 1000, 2000, 3000, 4000, 5000, 6000, 7000];
if ($max_ingreso > 7000) {
    $escala = range(0, ceil($max_ingreso / 1000) * 1000, 1000);
}
?>

<!-- Incluir CSS específico de inicio -->
<link rel="stylesheet" href="assets/css/inicio.css">

<div class="module-container">
    <h1 class="page-title">
        <i class="fas fa-home"></i>
        Hostal Fioris
    </h1>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-bed"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Total de habitaciones</div>
                <div class="stat-value"><?php echo $stats['habitaciones']; ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #e8f5e9; color: #27ae60;">
                <i class="fas fa-door-open"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Habitaciones Libres</div>
                <div class="stat-value"><?php echo $stats['libres']; ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #ffebee; color: #e74c3c;">
                <i class="fas fa-door-closed"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Habitaciones Ocupadas</div>
                <div class="stat-value"><?php echo $stats['ocupadas']; ?></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #fff3e0; color: #f39c12;">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Reservadas Hoy</div>
                <div class="stat-value"><?php echo $stats['reservadas_hoy']; ?></div>
            </div>
        </div>
    </div>

    <!-- Sección de Estadísticas -->
    <div class="stats-section">
        <div class="section-header">
            <h2>
                <i class="fas fa-chart-bar"></i>
                Estadísticas
            </h2>
            <div class="header-actions">
                <span class="year-badge">2022</span>
                <button class="btn-refresh" onclick="refreshDashboard()" title="Actualizar datos">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </div>
        
        <div class="chart-container">
            <div class="chart-title">Ingresos</div>
            
            <div class="chart-content">
                <!-- Eje Y -->
                <div class="y-axis">
                    <?php foreach (array_reverse($escala) as $valor): ?>
                        <span><?php echo number_format($valor); ?></span>
                    <?php endforeach; ?>
                </div>
                
                <!-- Barras -->
                <div class="bars-container">
                    <?php for ($i = 1; $i <= 12; $i++): 
                        $ingreso = $ingresos_meses[$i];
                        $altura = $max_ingreso > 0 ? ($ingreso / $max_ingreso) * 280 : 0;
                    ?>
                        <div class="bar-wrapper">
                            <div class="bar" style="height: <?php echo $altura; ?>px;" 
                                 data-value="$<?php echo number_format($ingreso); ?>"
                                 data-month="<?php echo $meses[$i-1]; ?>"></div>
                            <span class="bar-label"><?php echo substr($meses[$i-1], 0, 3); ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Lista de Habitaciones Ocupadas -->
    <div class="occupied-section">
        <div class="section-header">
            <h2>
                <i class="fas fa-door-open"></i>
                LISTA DE HABITACIONES OCUPADAS
            </h2>
            <div class="header-actions">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" 
                           id="searchInput" 
                           placeholder="Buscar por cliente, habitación..." 
                           class="search-input">
                </div>
                <button class="btn-export" onclick="exportTableToCSV()">
                    <i class="fas fa-download"></i>
                    Exportar
                </button>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="data-table" id="occupiedTable">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Cliente</th>
                        <th>Habitación</th>
                        <th>Tarifa/Tipo</th>
                        <th>Fecha Ingreso</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($habitaciones_ocupadas)): ?>
                        <tr>
                            <td colspan="5" class="empty-table">
                                <i class="fas fa-info-circle"></i>
                                <p>No hay habitaciones ocupadas en este momento.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($habitaciones_ocupadas as $index => $ocupada): ?>
                        <tr>
                            <td class="row-number"><?php echo $index + 1; ?></td>
                            <td>
                                <div class="cliente-info">
                                    <i class="fas fa-user-circle"></i>
                                    <?php echo htmlspecialchars($ocupada['cliente']); ?>
                                </div>
                            </td>
                            <td><strong><?php echo htmlspecialchars($ocupada['habitacion']); ?></strong></td>
                            <td>
                                <span class="tipo-badge">
                                    <?php echo htmlspecialchars($ocupada['tarifa_tipo']); ?>
                                </span>
                            </td>
                            <td>
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo date('Y-m-d H:i:s', strtotime($ocupada['fecha_ingreso'])); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Incluir JavaScript específico de inicio -->
<script src="assets/js/inicio.js"></script>