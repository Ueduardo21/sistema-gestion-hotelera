<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

// Validar datos recibidos
$required = ['reserva_id', 'cliente_id', 'habitacion_id', 'fecha_checkin', 'fecha_checkout'];
foreach ($required as $field) {
    if (!isset($_POST[$field])) {
        echo json_encode(['success' => false, 'message' => "Falta campo: $field"]);
        exit();
    }
}

$reserva_id = intval($_POST['reserva_id']);
$cliente_id = intval($_POST['cliente_id']);
$habitacion_id = intval($_POST['habitacion_id']);
$fecha_checkin = $_POST['fecha_checkin'];
$fecha_checkout = $_POST['fecha_checkout'];
$adultos = intval($_POST['adultos'] ?? 1);
$ninos = intval($_POST['ninos'] ?? 0);
$tipo_tarifa = $_POST['tipo_tarifa'] ?? 'noche';
$precio_unitario = floatval($_POST['precio_unitario'] ?? 0);
$descuento = floatval($_POST['descuento'] ?? 0);
$extra = floatval($_POST['extra'] ?? 0);
$adelanto = floatval($_POST['adelanto'] ?? 0);
$observaciones = $_POST['observaciones'] ?? '';
$estado = $_POST['estado'] ?? 'pendiente';

// Calcular total
$dias = ceil((strtotime($fecha_checkout) - strtotime($fecha_checkin)) / (60 * 60 * 24));
$subtotal = $precio_unitario * $dias;
$total = $subtotal - ($subtotal * $descuento / 100) + $extra;

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $query = "UPDATE reservas SET 
              cliente_id = :cliente_id,
              habitacion_id = :habitacion_id,
              fecha_checkin = :fecha_checkin,
              fecha_checkout = :fecha_checkout,
              adultos = :adultos,
              ninos = :ninos,
              tipo_tarifa = :tipo_tarifa,
              precio_unitario = :precio_unitario,
              descuento = :descuento,
              precio_total = :total,
              notas = :notas,
              estado = :estado
              WHERE id = :id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':cliente_id', $cliente_id);
    $stmt->bindParam(':habitacion_id', $habitacion_id);
    $stmt->bindParam(':fecha_checkin', $fecha_checkin);
    $stmt->bindParam(':fecha_checkout', $fecha_checkout);
    $stmt->bindParam(':adultos', $adultos);
    $stmt->bindParam(':ninos', $ninos);
    $stmt->bindParam(':tipo_tarifa', $tipo_tarifa);
    $stmt->bindParam(':precio_unitario', $precio_unitario);
    $stmt->bindParam(':descuento', $descuento);
    $stmt->bindParam(':total', $total);
    $stmt->bindParam(':notas', $observaciones);
    $stmt->bindParam(':estado', $estado);
    $stmt->bindParam(':id', $reserva_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Reserva actualizada correctamente'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error al actualizar'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>