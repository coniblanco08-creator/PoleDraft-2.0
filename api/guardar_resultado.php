<?php
require 'cors.php';
require 'conexion.php';
$datos = json_decode(file_get_contents('php://input'), true);
$partidaId = (int)($datos['partida_id'] ?? 0);
if ($partidaId <= 0) { http_response_code(400); echo json_encode(['error'=>'Falta una partida válida']); exit; }
$campos = ['puntuacion_final','tecnica','artistica','dificultad','variedad'];
foreach ($campos as $campo) {
    if (!isset($datos[$campo]) || !is_numeric($datos[$campo])) { http_response_code(400); echo json_encode(['error'=>'Falta un valor numérico para '.$campo]); exit; }
}
$valores = [];
foreach ($campos as $campo) { $valores[$campo] = max(0, min(100, (float)$datos[$campo])); }
$comentario = trim($datos['comentario'] ?? '');
if ($comentario === '') $comentario = 'Rutina evaluada automáticamente por Pole Draft.';
try {
    $pdo->beginTransaction();
    $check = $pdo->prepare("SELECT COUNT(*) AS cantidad FROM equipo_partida WHERE partida_id=:partida");
    $check->execute(['partida'=>$partidaId]);
    if ((int)$check->fetch()['cantidad'] < 8) throw new RuntimeException('La rutina todavía no tiene 8 movimientos');
    $stmt = $pdo->prepare("INSERT INTO resultados(partida_id,puntuacion_final,tecnica,artistica,dificultad,variedad,comentario)
    VALUES(:partida,:final,:tecnica,:artistica,:dificultad,:variedad,:comentario)");
    $stmt->execute(['partida'=>$partidaId,'final'=>$valores['puntuacion_final'],'tecnica'=>$valores['tecnica'],'artistica'=>$valores['artistica'],'dificultad'=>$valores['dificultad'],'variedad'=>$valores['variedad'],'comentario'=>$comentario]);
    $pdo->prepare("UPDATE partidas SET estado='finalizada' WHERE id=:partida")->execute(['partida'=>$partidaId]);
    $pdo->commit();
    echo json_encode(['ok'=>true,'resultado_id'=>(int)$pdo->lastInsertId()]);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400); echo json_encode(['error'=>$e->getMessage()]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(409); echo json_encode(['error'=>'La partida ya tiene un resultado guardado o no pudo guardarse']);
}
