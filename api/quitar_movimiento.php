<?php
require 'cors.php';
require 'conexion.php';
$datos = json_decode(file_get_contents('php://input'), true);
$partidaId = (int)($datos['partida_id'] ?? 0);
$slot = (int)($datos['slot'] ?? 0);
if ($partidaId <= 0 || $slot < 1 || $slot > 8) {
    http_response_code(400);
    echo json_encode(['error' => 'Faltan datos válidos']);
    exit;
}
$stmt = $pdo->prepare("DELETE FROM equipo_partida WHERE partida_id = :partida AND slot = :slot");
$stmt->execute(['partida' => $partidaId, 'slot' => $slot]);
echo json_encode(['ok' => true, 'eliminados' => $stmt->rowCount()]);
