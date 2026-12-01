<?php
require 'cors.php';
require 'conexion.php';
$partidaId = filter_input(INPUT_GET, 'partida_id', FILTER_VALIDATE_INT);
if (!$partidaId) {
    http_response_code(400);
    echo json_encode(['error' => 'Falta una partida válida']);
    exit;
}
$stmt = $pdo->prepare("SELECT p.id, p.nombre_rutina, p.nivel_id, n.nombre AS nivel, p.cantidad_movimientos, p.fecha_inicio, p.estado, p.sorteos_usados
FROM partidas p JOIN niveles n ON n.id=p.nivel_id WHERE p.id=:partida");
$stmt->execute(['partida' => $partidaId]);
$partida = $stmt->fetch();
if (!$partida) { http_response_code(404); echo json_encode(['error'=>'Partida no encontrada']); exit; }
$eq = $pdo->prepare("SELECT ep.slot,m.id AS movimiento_id,m.nombre,m.descripcion,m.dificultad,m.tecnica,m.artistica,c.nombre AS categoria,n.nombre AS nivel
FROM equipo_partida ep JOIN movimientos m ON m.id=ep.movimiento_id JOIN categorias c ON c.id=m.categoria_id JOIN niveles n ON n.id=m.nivel_id
WHERE ep.partida_id=:partida ORDER BY ep.slot");
$eq->execute(['partida'=>$partidaId]);
$partida['movimientos'] = $eq->fetchAll();
echo json_encode($partida, JSON_UNESCAPED_UNICODE);
