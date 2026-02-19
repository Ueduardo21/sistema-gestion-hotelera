<?php
$db = new Database();
$conn = $db->getConnection();

// Obtener vista actual (día, semana, mes, agenda)
$vista = isset($_GET['vista']) ? $_GET['vista'] : 'mes';

// Obtener fecha actual
$mes_actual = isset($_GET['mes']) ? intval($_GET['mes']) : intval(date('m'));
$año_actual = isset($_GET['año']) ? intval($_GET['año']) : intval(date('Y'));
$dia_actual = isset($_GET['dia']) ? intval($_GET['dia']) : intval(date('d'));

// Validar rangos
if ($mes_actual < 1 || $mes_actual > 12) $mes_actual = date('m');
if ($año_actual < 2000 || $año_actual > 2100) $año_actual = date('Y');
if ($dia_actual < 1 || $dia_actual > 31) $dia_actual = date('d');

// Crear objeto de fecha para el calendario
$fecha_actual = new DateTime("$año_actual-$mes_actual-01");
$mes_nombre = $fecha_actual->format('F');
$año = $fecha_actual->format('Y');

// Obtener días del mes
$primer_dia = $fecha_actual->format('N'); // 1 (Lunes) a 7 (Domingo)
$dias_en_mes = $fecha_actual->format('t');

// Mes anterior y siguiente
$mes_anterior = $mes_actual - 1;
$año_anterior = $año_actual;
if ($mes_anterior < 1) {
    $mes_anterior = 12;
    $año_anterior--;
}

$mes_siguiente = $mes_actual + 1;
$año_siguiente = $año_actual;
if ($mes_siguiente > 12) {
    $mes_siguiente = 1;
    $año_siguiente++;
}

// Día anterior y siguiente para vista día
$fecha_dia = new DateTime("$año_actual-$mes_actual-$dia_actual");
$fecha_dia_anterior = clone $fecha_dia;
$fecha_dia_anterior->modify('-1 day');
$fecha_dia_siguiente = clone $fecha_dia;
$fecha_dia_siguiente->modify('+1 day');

// Semana actual para vista semana
$semana_inicio = clone $fecha_dia;
$semana_inicio->modify('monday this week');
$semana_fin = clone $semana_inicio;
$semana_fin->modify('sunday this week');

// Función para obtener el color según el estado de la reserva
function getEstadoColor($estado) {
    switch($estado) {
        case 'pendiente':
            return '#3498db'; // Azul - Nuevas reservas
        case 'confirmada':
            return '#27ae60'; // Verde - Reservaciones confirmadas
        case 'checkin':
            return '#f39c12'; // Naranja - Reservas ocupadas
        case 'checkout':
            return '#e74c3c'; // Rojo - Culminadas con éxito
        case 'cancelada':
        case 'no_show':
            return '#2c3e50'; // Negro - Reservas perdidas
        default:
            return '#95a5a6'; // Gris
    }
}

// Función para obtener el icono según el estado
function getEstadoIcon($estado) {
    switch($estado) {
        case 'pendiente':
            return 'fa-clock';
        case 'confirmada':
            return 'fa-check-circle';
        case 'checkin':
            return 'fa-sign-in-alt';
        case 'checkout':
            return 'fa-check-double';
        case 'cancelada':
            return 'fa-times-circle';
        case 'no_show':
            return 'fa-user-slash';
        default:
            return 'fa-circle';
    }
}

// Función para obtener el texto del estado
function getEstadoTexto($estado) {
    switch($estado) {
        case 'pendiente':
            return 'Nueva';
        case 'confirmada':
            return 'Confirmada';
        case 'checkin':
            return 'Ocupada';
        case 'checkout':
            return 'Culminada';
        case 'cancelada':
            return 'Cancelada';
        case 'no_show':
            return 'No ingresó';
        default:
            return $estado;
    }
}

// Consultar reservas según la vista
try {
    if ($vista == 'dia') {
        $query = "SELECT r.*, 
                         c.nombre as cliente_nombre, 
                         c.apellido as cliente_apellido,
                         h.numero as habitacion_numero,
                         h.tipo as habitacion_tipo,
                         DATE_FORMAT(r.fecha_checkin, '%H:%i') as hora_checkin,
                         DATE_FORMAT(r.fecha_checkout, '%H:%i') as hora_checkout
                  FROM reservas r 
                  JOIN clientes c ON r.cliente_id = c.id 
                  JOIN habitaciones h ON r.habitacion_id = h.id 
                  WHERE DATE(r.fecha_checkin) = :fecha
                  ORDER BY r.fecha_checkin ASC";
        $stmt = $conn->prepare($query);
        $fecha_param = "$año_actual-$mes_actual-" . str_pad($dia_actual, 2, '0', STR_PAD_LEFT);
        $stmt->bindParam(':fecha', $fecha_param);
    } elseif ($vista == 'semana') {
        $query = "SELECT r.*, 
                         c.nombre as cliente_nombre, 
                         c.apellido as cliente_apellido,
                         h.numero as habitacion_numero,
                         h.tipo as habitacion_tipo,
                         DATE_FORMAT(r.fecha_checkin, '%H:%i') as hora_checkin
                  FROM reservas r 
                  JOIN clientes c ON r.cliente_id = c.id 
                  JOIN habitaciones h ON r.habitacion_id = h.id 
                  WHERE DATE(r.fecha_checkin) BETWEEN :inicio AND :fin
                  ORDER BY r.fecha_checkin ASC";
        $stmt = $conn->prepare($query);
        $inicio = $semana_inicio->format('Y-m-d');
        $fin = $semana_fin->format('Y-m-d');
        $stmt->bindParam(':inicio', $inicio);
        $stmt->bindParam(':fin', $fin);
    } else {
        $query = "SELECT r.*, 
                         c.nombre as cliente_nombre, 
                         c.apellido as cliente_apellido,
                         h.numero as habitacion_numero,
                         h.tipo as habitacion_tipo,
                         DATE_FORMAT(r.fecha_checkin, '%H:%i') as hora_checkin
                  FROM reservas r 
                  JOIN clientes c ON r.cliente_id = c.id 
                  JOIN habitaciones h ON r.habitacion_id = h.id 
                  WHERE MONTH(r.fecha_checkin) = :mes 
                  AND YEAR(r.fecha_checkin) = :anio
                  ORDER BY r.fecha_checkin ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':mes', $mes_actual, PDO::PARAM_INT);
        $stmt->bindParam(':anio', $año_actual, PDO::PARAM_INT);
    }
    
    $stmt->execute();
    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $reservas = [];
    echo "<div class='alert alert-danger'>Error al cargar reservas</div>";
}

// Organizar reservas por día
$reservas_por_dia = [];
foreach ($reservas as $reserva) {
    $dia = date('j', strtotime($reserva['fecha_checkin']));
    $reservas_por_dia[$dia][] = $reserva;
}

// Obtener clientes para formularios
try {
    $query_clientes = "SELECT id, nombre, apellido FROM clientes ORDER BY nombre ASC";
    $stmt_clientes = $conn->query($query_clientes);
    $clientes = $stmt_clientes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $clientes = [];
}

// Obtener todas las habitaciones
try {
    $query_habitaciones = "SELECT id, numero, tipo FROM habitaciones ORDER BY numero ASC";
    $stmt_habitaciones = $conn->query($query_habitaciones);
    $habitaciones = $stmt_habitaciones->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $habitaciones = [];
}

// Nombres en español
$dias_semana = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
$dias_completo = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
$meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 
          'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
?>

<!-- CSS específico de reservas -->
<link rel="stylesheet" href="assets/css/reserva.css">

<div class="reserva-container">
    <!-- Filtros de vista -->
    <div class="view-filters">
        <a href="?module=reserva&vista=mes&mes=<?php echo $mes_actual; ?>&año=<?php echo $año_actual; ?>" 
           class="filter-btn <?php echo $vista == 'mes' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-alt"></i> Mes
        </a>
        <a href="?module=reserva&vista=semana&dia=<?php echo $dia_actual; ?>&mes=<?php echo $mes_actual; ?>&año=<?php echo $año_actual; ?>" 
           class="filter-btn <?php echo $vista == 'semana' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-week"></i> Semana
        </a>
        <a href="?module=reserva&vista=dia&dia=<?php echo $dia_actual; ?>&mes=<?php echo $mes_actual; ?>&año=<?php echo $año_actual; ?>" 
           class="filter-btn <?php echo $vista == 'dia' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-day"></i> Día
        </a>
        <a href="?module=reserva&vista=agenda&mes=<?php echo $mes_actual; ?>&año=<?php echo $año_actual; ?>" 
           class="filter-btn <?php echo $vista == 'agenda' ? 'active' : ''; ?>">
            <i class="fas fa-list"></i> Agenda
        </a>
    </div>

    <!-- Leyenda de colores por estado -->
    <div class="estado-legend">
        <div class="legend-item">
            <span class="color-dot" style="background: #3498db;"></span>
            <span>Nuevas</span>
        </div>
        <div class="legend-item">
            <span class="color-dot" style="background: #27ae60;"></span>
            <span>Confirmadas</span>
        </div>
        <div class="legend-item">
            <span class="color-dot" style="background: #f39c12;"></span>
            <span>Ocupadas</span>
        </div>
        <div class="legend-item">
            <span class="color-dot" style="background: #e74c3c;"></span>
            <span>Culminadas</span>
        </div>
        <div class="legend-item">
            <span class="color-dot" style="background: #2c3e50;"></span>
            <span>Canceladas/Perdidas</span>
        </div>
    </div>

    <?php if ($vista == 'mes'): ?>
        <!-- VISTA MES - CALENDARIO -->
        <div class="calendario-mes">
            <div class="mes-navegacion">
                <a href="?module=reserva&vista=mes&mes=<?php echo $mes_anterior; ?>&año=<?php echo $año_anterior; ?>" class="nav-btn">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <h2><?php echo $meses[$mes_actual-1] . ' ' . $año_actual; ?></h2>
                <a href="?module=reserva&vista=mes&mes=<?php echo $mes_siguiente; ?>&año=<?php echo $año_siguiente; ?>" class="nav-btn">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>

            <div class="calendario-dias-semana">
                <?php foreach ($dias_semana as $dia): ?>
                    <div class="dia-semana"><?php echo $dia; ?></div>
                <?php endforeach; ?>
            </div>

            <div class="calendario-grid">
                <?php
                for ($i = 1; $i < $primer_dia; $i++) {
                    echo '<div class="calendario-dia empty"></div>';
                }

                for ($dia = 1; $dia <= $dias_en_mes; $dia++) {
                    $fecha = "$año_actual-$mes_actual-" . str_pad($dia, 2, '0', STR_PAD_LEFT);
                    $es_hoy = ($fecha == date('Y-m-d'));
                    $tiene_reservas = isset($reservas_por_dia[$dia]);
                    ?>
                    <div class="calendario-dia <?php echo $es_hoy ? 'hoy' : ''; ?>">
                        <div class="dia-numero"><?php echo $dia; ?></div>
                        
                        <?php if (isset($reservas_por_dia[$dia])): ?>
                            <div class="dia-reservas">
                                <?php foreach (array_slice($reservas_por_dia[$dia], 0, 3) as $reserva): 
                                    $color = getEstadoColor($reserva['estado']);
                                ?>
                                    <div class="reserva-mini" 
                                         style="border-left-color: <?php echo $color; ?>"
                                         onclick="verDetalleReserva(<?php echo $reserva['id']; ?>)"
                                         title="<?php echo $reserva['hora_checkin']; ?> - <?php echo htmlspecialchars($reserva['cliente_nombre'] . ' ' . $reserva['cliente_apellido']); ?>">
                                        <span class="hora"><?php echo $reserva['hora_checkin']; ?></span>
                                        <span class="cliente"><?php echo htmlspecialchars(substr($reserva['cliente_nombre'], 0, 1) . '. ' . $reserva['cliente_apellido']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                                
                                <?php if (count($reservas_por_dia[$dia]) > 3): ?>
                                    <div class="mas-reservas">
                                        +<?php echo count($reservas_por_dia[$dia]) - 3; ?> más
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php
                }
                ?>
            </div>
        </div>

        <!-- Lista de reservas estilo imagen -->
        <div class="lista-reservas">
            <?php 
            $dias_mostrar = [27, 28, 29, 30, 31];
            foreach ($dias_mostrar as $dia_mostrar):
                if ($dia_mostrar <= $dias_en_mes && isset($reservas_por_dia[$dia_mostrar])):
            ?>
                <div class="dia-lista">
                    <div class="dia-titulo">
                        <span class="dia-nombre"><?php echo $dias_semana[($primer_dia + $dia_mostrar - 2) % 7]; ?></span>
                        <span class="dia-numero-lista"><?php echo $dia_mostrar; ?></span>
                    </div>
                    <div class="dia-reservas-lista">
                        <?php foreach ($reservas_por_dia[$dia_mostrar] as $reserva): 
                            $color = getEstadoColor($reserva['estado']);
                        ?>
                            <div class="reserva-lista-item" 
                                 style="border-left: 4px solid <?php echo $color; ?>"
                                 onclick="verDetalleReserva(<?php echo $reserva['id']; ?>)">
                                <span class="hora"><?php echo $reserva['hora_checkin']; ?></span>
                                <span class="info">
                                    (<?php echo $reserva['habitacion_numero']; ?> - <?php echo strtoupper($reserva['habitacion_tipo']); ?>)
                                    <?php echo htmlspecialchars($reserva['cliente_nombre'] . ' ' . $reserva['cliente_apellido']); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php 
                endif;
            endforeach; 
            ?>
        </div>

    <?php elseif ($vista == 'semana'): ?>
        <!-- VISTA SEMANA -->
        <div class="vista-semana">
            <div class="semana-navegacion">
                <a href="?module=reserva&vista=semana&dia=<?php echo $semana_inicio->modify('-7 days')->format('d'); ?>&mes=<?php echo $semana_inicio->format('m'); ?>&año=<?php echo $semana_inicio->format('Y'); ?>" class="nav-btn">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <h2>Semana del <?php echo $semana_inicio->format('d') . ' al ' . $semana_fin->format('d') . ' de ' . $meses[$semana_inicio->format('m')-1]; ?></h2>
                <a href="?module=reserva&vista=semana&dia=<?php echo $semana_fin->modify('+1 day')->format('d'); ?>&mes=<?php echo $semana_fin->format('m'); ?>&año=<?php echo $semana_fin->format('Y'); ?>" class="nav-btn">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>

            <div class="semana-grid">
                <?php
                $semana_inicio = clone $fecha_dia;
                $semana_inicio->modify('monday this week');
                for ($i = 0; $i < 7; $i++): 
                    $dia = clone $semana_inicio;
                    $dia->modify("+$i days");
                    $fecha_dia_str = $dia->format('Y-m-d');
                    $reservas_dia = array_filter($reservas, function($r) use ($fecha_dia_str) {
                        return date('Y-m-d', strtotime($r['fecha_checkin'])) == $fecha_dia_str;
                    });
                ?>
                    <div class="semana-dia <?php echo $fecha_dia_str == date('Y-m-d') ? 'hoy' : ''; ?>">
                        <div class="dia-header">
                            <span class="dia-nombre"><?php echo $dias_semana[$i]; ?></span>
                            <span class="dia-numero"><?php echo $dia->format('d'); ?></span>
                        </div>
                        <div class="dia-reservas-semana">
                            <?php foreach ($reservas_dia as $reserva): 
                                $color = getEstadoColor($reserva['estado']);
                            ?>
                                <div class="reserva-semana-item" 
                                     style="border-left: 3px solid <?php echo $color; ?>; background: <?php echo $color; ?>10;"
                                     onclick="verDetalleReserva(<?php echo $reserva['id']; ?>)">
                                    <span class="hora"><?php echo date('H:i', strtotime($reserva['fecha_checkin'])); ?></span>
                                    <span class="habitacion"><?php echo $reserva['habitacion_numero']; ?></span>
                                    <span class="cliente"><?php echo htmlspecialchars(substr($reserva['cliente_nombre'], 0, 1) . '. ' . $reserva['cliente_apellido']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

    <?php elseif ($vista == 'dia'): ?>
        <!-- VISTA DÍA -->
        <div class="vista-dia">
            <div class="dia-navegacion">
                <a href="?module=reserva&vista=dia&dia=<?php echo $fecha_dia_anterior->format('d'); ?>&mes=<?php echo $fecha_dia_anterior->format('m'); ?>&año=<?php echo $fecha_dia_anterior->format('Y'); ?>" class="nav-btn">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <h2><?php echo $dias_completo[$fecha_dia->format('N')-1] . ' ' . $fecha_dia->format('d') . ' de ' . $meses[$fecha_dia->format('m')-1]; ?></h2>
                <a href="?module=reserva&vista=dia&dia=<?php echo $fecha_dia_siguiente->format('d'); ?>&mes=<?php echo $fecha_dia_siguiente->format('m'); ?>&año=<?php echo $fecha_dia_siguiente->format('Y'); ?>" class="nav-btn">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>

            <div class="reservas-dia">
                <?php 
                $fecha_param = "$año_actual-$mes_actual-" . str_pad($dia_actual, 2, '0', STR_PAD_LEFT);
                $reservas_dia = array_filter($reservas, function($r) use ($fecha_param) {
                    return date('Y-m-d', strtotime($r['fecha_checkin'])) == $fecha_param;
                });
                
                if (empty($reservas_dia)): 
                ?>
                    <div class="no-reservas">
                        <i class="fas fa-calendar-times"></i>
                        <p>No hay reservas para este día</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($reservas_dia as $reserva): 
                        $color = getEstadoColor($reserva['estado']);
                    ?>
                        <div class="reserva-dia-item" style="border-left: 5px solid <?php echo $color; ?>">
                            <div class="reserva-hora">
                                <i class="fas fa-clock"></i> <?php echo $reserva['hora_checkin']; ?>
                            </div>
                            <div class="reserva-info">
                                <div class="reserva-cliente">
                                    <strong><?php echo htmlspecialchars($reserva['cliente_nombre'] . ' ' . $reserva['cliente_apellido']); ?></strong>
                                </div>
                                <div class="reserva-habitacion">
                                    <i class="fas fa-bed"></i> Hab. <?php echo $reserva['habitacion_numero']; ?> - <?php echo ucfirst($reserva['habitacion_tipo']); ?>
                                </div>
                                <div class="reserva-estado" style="color: <?php echo $color; ?>">
                                    <i class="fas <?php echo getEstadoIcon($reserva['estado']); ?>"></i>
                                    <?php echo getEstadoTexto($reserva['estado']); ?>
                                </div>
                            </div>
                            <div class="reserva-acciones">
                                <button class="btn-icon" onclick="verDetalleReserva(<?php echo $reserva['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    <?php else: ?>
        <!-- VISTA AGENDA -->
        <div class="vista-agenda">
            <div class="agenda-filtros">
                <input type="text" id="buscarAgenda" placeholder="Buscar reservas..." class="buscar-input">
                <select id="filtroEstado" class="filtro-select">
                    <option value="">Todos los estados</option>
                    <option value="pendiente">Nuevas</option>
                    <option value="confirmada">Confirmadas</option>
                    <option value="checkin">Ocupadas</option>
                    <option value="checkout">Culminadas</option>
                    <option value="cancelada">Canceladas</option>
                    <option value="no_show">No ingresó</option>
                </select>
            </div>

            <div class="agenda-lista" id="agendaLista">
                <?php 
                usort($reservas, function($a, $b) {
                    return strtotime($a['fecha_checkin']) - strtotime($b['fecha_checkin']);
                });
                
                foreach ($reservas as $reserva): 
                    $color = getEstadoColor($reserva['estado']);
                    $fecha = new DateTime($reserva['fecha_checkin']);
                ?>
                    <div class="agenda-item" data-estado="<?php echo $reserva['estado']; ?>">
                        <div class="agenda-fecha">
                            <span class="agenda-dia"><?php echo $fecha->format('d'); ?></span>
                            <span class="agenda-mes"><?php echo substr($meses[$fecha->format('m')-1], 0, 3); ?></span>
                        </div>
                        <div class="agenda-info">
                            <div class="agenda-hora">
                                <i class="fas fa-clock"></i> <?php echo $fecha->format('H:i'); ?>
                            </div>
                            <div class="agenda-cliente">
                                <?php echo htmlspecialchars($reserva['cliente_nombre'] . ' ' . $reserva['cliente_apellido']); ?>
                            </div>
                            <div class="agenda-detalles">
                                <span class="agenda-habitacion">
                                    <i class="fas fa-bed"></i> Hab. <?php echo $reserva['habitacion_numero']; ?>
                                </span>
                                <span class="agenda-tipo">
                                    <?php echo ucfirst($reserva['habitacion_tipo']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="agenda-estado" style="background: <?php echo $color; ?>">
                            <i class="fas <?php echo getEstadoIcon($reserva['estado']); ?>"></i>
                            <?php echo getEstadoTexto($reserva['estado']); ?>
                        </div>
                        <div class="agenda-acciones">
                            <button class="btn-icon" onclick="verDetalleReserva(<?php echo $reserva['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL DE DETALLE DE RESERVA -->
<div class="modal" id="detalleReservaModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-info-circle"></i> Detalle de Reservación</h3>
            <button class="modal-close" onclick="cerrarModalDetalle()">&times;</button>
        </div>
        <div class="modal-body" id="detalleReservaBody">
            <!-- Contenido cargado vía JS -->
        </div>
        <div class="modal-footer">
            <button class="btn btn-danger" onclick="eliminarReserva()">
                <i class="fas fa-trash"></i> Eliminar
            </button>
            <button class="btn btn-primary" onclick="editarReserva()">
                <i class="fas fa-edit"></i> Modificar
            </button>
            <button class="btn btn-outline" onclick="cerrarModalDetalle()">
                <i class="fas fa-times"></i> Cerrar
            </button>
        </div>
    </div>
</div>

<!-- MODAL DE EDICIÓN DE RESERVA -->
<div class="modal" id="editarReservaModal">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Editar Reservación</h3>
            <button class="modal-close" onclick="cerrarModalEdicion()">&times;</button>
        </div>
        <form id="formEditarReserva" onsubmit="event.preventDefault(); guardarEdicion();">
            <input type="hidden" id="edit_id" name="reserva_id">
            
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Cliente</label>
                        <select id="edit_cliente" class="form-control" required>
                            <option value="">Seleccionar cliente</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?php echo $cliente['id']; ?>">
                                    <?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellido']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-6">
                        <label>Habitación</label>
                        <select id="edit_habitacion" class="form-control" required>
                            <option value="">Seleccionar habitación</option>
                            <?php foreach ($habitaciones as $hab): ?>
                                <option value="<?php echo $hab['id']; ?>">
                                    N° <?php echo $hab['numero']; ?> - <?php echo ucfirst($hab['tipo']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Check-in</label>
                        <input type="datetime-local" id="edit_checkin" class="form-control" required>
                    </div>
                    <div class="form-group col-6">
                        <label>Check-out</label>
                        <input type="datetime-local" id="edit_checkout" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-4">
                        <label>Adultos</label>
                        <input type="number" id="edit_adultos" class="form-control" value="1" min="1">
                    </div>
                    <div class="form-group col-4">
                        <label>Niños</label>
                        <input type="number" id="edit_ninos" class="form-control" value="0" min="0">
                    </div>
                    <div class="form-group col-4">
                        <label>Tipo Tarifa</label>
                        <select id="edit_tipo_tarifa" class="form-control">
                            <option value="noche">Por noche</option>
                            <option value="hora">Por hora</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Precio Unitario (S/)</label>
                        <input type="number" id="edit_precio" class="form-control" step="0.01" required>
                    </div>
                    <div class="form-group col-6">
                        <label>Descuento (%)</label>
                        <input type="number" id="edit_descuento" class="form-control" value="0" min="0" max="100">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Cobro extra (S/)</label>
                        <input type="number" id="edit_extra" class="form-control" value="0" step="0.01">
                    </div>
                    <div class="form-group col-6">
                        <label>Adelanto (S/)</label>
                        <input type="number" id="edit_adelanto" class="form-control" value="0" step="0.01">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-12">
                        <label>Observaciones</label>
                        <textarea id="edit_observaciones" class="form-control" rows="2">Sin observaciones</textarea>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Estatus</label>
                        <select id="edit_estado" class="form-control">
                            <option value="pendiente">Nueva</option>
                            <option value="confirmada">Confirmada</option>
                            <option value="checkin">Ocupada</option>
                            <option value="checkout">Culminada</option>
                            <option value="cancelada">Cancelada</option>
                            <option value="no_show">No ingresó</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModalEdicion()">Cerrar</button>
                <button type="submit" class="btn btn-primary">Modificar</button>
            </div>
        </form>
    </div>
</div>

<!-- JS específico de reservas -->
<script src="assets/js/reserva.js"></script>