<?php
require 'cors.php';
require 'conexion.php';
$nivelId = filter_input(INPUT_GET, 'nivel_id', FILTER_VALIDATE_INT);
$categoriaId = filter_input(INPUT_GET, 'categoria_id', FILTER_VALIDATE_INT);
$partidaId = filter_input(INPUT_GET, 'partida_id', FILTER_VALIDATE_INT);
if (!$nivelId || !$categoriaId) {
    http_response_code(400);
    echo json_encode(['error' => 'Faltan nivel_id y categoria_id']);
    exit;
}
$sql = "SELECT m.id, m.nombre, m.descripcion, m.dificultad, m.tecnica, m.artistica,
        c.nombre AS categoria, n.nombre AS nivel
        FROM movimientos m
        JOIN categorias c ON c.id = m.categoria_id
        JOIN niveles n ON n.id = m.nivel_id
        WHERE m.nivel_id = :nivel AND m.categoria_id = :categoria";
$params = ['nivel' => $nivelId, 'categoria' => $categoriaId];
if ($partidaId) {
    $sql .= " AND NOT EXISTS (SELECT 1 FROM equipo_partida ep WHERE ep.partida_id = :partida AND ep.movimiento_id = m.id)";
    $params['partida'] = $partidaId;
}
$sql .= " ORDER BY m.dificultad DESC, m.nombre";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
