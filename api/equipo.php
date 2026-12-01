<?php
require 'cors.php';
require 'conexion.php';
$partidaId = filter_input(INPUT_GET, 'partida_id', FILTER_VALIDATE_INT);
if (!$partidaId) {
    http_response_code(400);
    echo json_encode(['error' => 'Falta una partida válida']);
    exit;
}
$sql = "SELECT ep.slot, m.id AS movimiento_id, m.nombre, m.descripcion, m.dificultad, m.tecnica, m.artistica,
        c.nombre AS categoria, n.nombre AS nivel
        FROM equipo_partida ep
        JOIN movimientos m ON m.id = ep.movimiento_id
        JOIN categorias c ON c.id = m.categoria_id
        JOIN niveles n ON n.id = m.nivel_id
        WHERE ep.partida_id = :partida ORDER BY ep.slot";
$stmt = $pdo->prepare($sql);
$stmt->execute(['partida' => $partidaId]);
echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
