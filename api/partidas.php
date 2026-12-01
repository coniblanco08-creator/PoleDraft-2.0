<?php
require 'cors.php';
require 'conexion.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filas = $pdo->query("SELECT p.id, p.nombre_rutina, p.nivel_id, n.nombre AS nivel, p.cantidad_movimientos, p.fecha_inicio, p.estado
    FROM partidas p JOIN niveles n ON n.id = p.nivel_id ORDER BY p.id DESC")->fetchAll();
    echo json_encode($filas, JSON_UNESCAPED_UNICODE);
    exit;
}
$datos = json_decode(file_get_contents('php://input'), true);
$nombre = trim($datos['nombre_rutina'] ?? '');
$nivel = (int)($datos['nivel_id'] ?? 0);
if ($nombre === '' || mb_strlen($nombre) > 80 || $nivel <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Faltan datos válidos para iniciar la partida']);
    exit;
}
$stmt = $pdo->prepare("INSERT INTO partidas(nombre_rutina, nivel_id) VALUES(:nombre, :nivel)");
$stmt->execute(['nombre' => $nombre, 'nivel' => $nivel]);
echo json_encode(['ok' => true, 'partida_id' => (int)$pdo->lastInsertId()]);
