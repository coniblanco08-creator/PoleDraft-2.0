<?php
require 'cors.php';
require 'conexion.php';
$datos = json_decode(file_get_contents('php://input'), true);
$partidaId = (int)($datos['partida_id'] ?? 0);
$movimientoId = (int)($datos['movimiento_id'] ?? 0);
$slot = (int)($datos['slot'] ?? 0);
if ($partidaId <= 0 || $movimientoId <= 0 || $slot < 1 || $slot > 8) {
    http_response_code(400);
    echo json_encode(['error' => 'Faltan datos válidos para guardar el movimiento']);
    exit;
}
try {
    $check = $pdo->prepare("SELECT p.nivel_id, p.estado FROM partidas p WHERE p.id = :partida");
    $check->execute(['partida' => $partidaId]);
    $partida = $check->fetch();
    if (!$partida) { throw new RuntimeException('La partida no existe'); }
    if ($partida['estado'] !== 'en_curso') { throw new RuntimeException('La partida ya está finalizada'); }
    $validar = $pdo->prepare("SELECT id FROM movimientos WHERE id = :movimiento AND nivel_id = :nivel");
    $validar->execute(['movimiento' => $movimientoId, 'nivel' => $partida['nivel_id']]);
    if (!$validar->fetch()) { throw new RuntimeException('El movimiento no pertenece al nivel de la partida'); }
    $stmt = $pdo->prepare("INSERT INTO equipo_partida(partida_id, movimiento_id, slot) VALUES(:partida, :movimiento, :slot)");
    $stmt->execute(['partida' => $partidaId, 'movimiento' => $movimientoId, 'slot' => $slot]);
    echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
} catch (RuntimeException $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
} catch (PDOException $e) {
    http_response_code(409);
    echo json_encode(['error' => 'Ese movimiento ya fue elegido o ese lugar de la rutina ya está ocupado']);
}
