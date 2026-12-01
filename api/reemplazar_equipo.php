<?php
require 'cors.php';
require 'conexion.php';
$datos = json_decode(file_get_contents('php://input'), true);
$partidaId = (int)($datos['partida_id'] ?? 0);
$movimientos = $datos['movimientos'] ?? [];
if ($partidaId <= 0 || !is_array($movimientos)) { http_response_code(400); echo json_encode(['error'=>'Datos inválidos']); exit; }
if (count($movimientos) > 8) { http_response_code(400); echo json_encode(['error'=>'La rutina no puede superar 8 movimientos']); exit; }
try {
  $pdo->beginTransaction();
  $pdo->prepare("DELETE FROM equipo_partida WHERE partida_id=:partida")->execute(['partida'=>$partidaId]);
  $ins=$pdo->prepare("INSERT INTO equipo_partida(partida_id,movimiento_id,slot) VALUES(:partida,:movimiento,:slot)");
  foreach($movimientos as $m){
    $mov=(int)($m['movimiento_id']??0); $slot=(int)($m['slot']??0);
    if($mov<=0 || $slot<1 || $slot>8) throw new RuntimeException('Movimiento o posición inválidos');
    $ins->execute(['partida'=>$partidaId,'movimiento'=>$mov,'slot'=>$slot]);
  }
  $pdo->commit(); echo json_encode(['ok'=>true]);
} catch(Throwable $e) {
  if($pdo->inTransaction()) $pdo->rollBack(); http_response_code(400); echo json_encode(['error'=>$e->getMessage()]);
}
