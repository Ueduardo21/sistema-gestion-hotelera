<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit();
}

$id = intval($_GET['id']);

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $query = "SELECT r.*, 
                     c.id as cliente_id,
                     c.nombre as cliente_nombre,
                     c.apellido as cliente_apellido,
                     h.id as habitacion_id,
                     h.numero as habitacion_numero,
                     h.tipo as habitacion_tipo
              FROM reservas r 
              JOIN clientes c ON r.cliente_id = c.id 
              JOIN habitaciones h ON r.habitacion_id = h.id 
              WHERE r.id = :id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    $reserva = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($reserva) {
        $reserva['fecha_checkin_formatted'] = date('Y-m-d\TH:i', strtotime($reserva['fecha_checkin']));
        $reserva['fecha_checkout_formatted'] = date('Y-m-d\TH:i', strtotime($reserva['fecha_checkout']));
        
        echo json_encode([
            'success' => true,
            'data' => $reserva
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Reserva no encontrada']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>