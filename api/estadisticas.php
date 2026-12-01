<?php
require 'cors.php';
require 'conexion.php';
$generales = $pdo->query("SELECT COUNT(DISTINCT p.id) AS partidas,
ROUND(AVG(r.puntuacion_final),1) AS promedio,
ROUND(MAX(r.puntuacion_final),1) AS maxima,
ROUND(MIN(r.puntuacion_final),1) AS minima
FROM partidas p LEFT JOIN resultados r ON r.partida_id=p.id")->fetch();
$categorias = $pdo->query("SELECT c.nombre AS categoria,
COUNT(m.id) AS cantidad_movimientos,
ROUND(AVG(m.dificultad),1) AS dificultad_promedio,
ROUND(AVG(m.tecnica),1) AS tecnica_promedio,
ROUND(AVG(m.artistica),1) AS artistica_promedio
FROM categorias c
JOIN movimientos m ON m.categoria_id=c.id
GROUP BY c.id,c.nombre
HAVING COUNT(m.id)>0
ORDER BY dificultad_promedio DESC")->fetchAll();
$niveles = $pdo->query("SELECT n.nombre AS nivel, COUNT(m.id) AS cantidad_movimientos,
ROUND(AVG(m.dificultad),1) AS dificultad_promedio
FROM niveles n LEFT JOIN movimientos m ON m.nivel_id=n.id
GROUP BY n.id,n.nombre HAVING COUNT(m.id)>0 ORDER BY n.id")->fetchAll();
echo json_encode(['generales'=>$generales,'categorias'=>$categorias,'niveles'=>$niveles],JSON_UNESCAPED_UNICODE);
