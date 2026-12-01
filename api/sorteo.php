<?php
require 'cors.php';
require 'conexion.php';

$metodo = $_SERVER['REQUEST_METHOD'];
if ($metodo === 'POST') {
    $datos = json_decode(file_get_contents('php://input'), true) ?: [];
    $nivelId = (int)($datos['nivel_id'] ?? 0);
    $partidaId = (int)($datos['partida_id'] ?? 0);
    $categoriaActual = (int)($datos['categoria_actual_id'] ?? 0);
    $esResorteo = true;
} else {
    $nivelId = (int)($_GET['nivel_id'] ?? 0);
    $partidaId = (int)($_GET['partida_id'] ?? 0);
    $categoriaActual = 0;
    $esResorteo = false;
}

if ($nivelId <= 0 || $partidaId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Faltan datos válidos de nivel o partida']);
    exit;
}

try {
    if ($esResorteo) {
        $pdo->beginTransaction();
        $actualizar = $pdo->prepare("UPDATE partidas
            SET sorteos_usados = sorteos_usados + 1
            WHERE id = :partida AND nivel_id = :nivel
              AND estado = 'en_curso' AND sorteos_usados < 3");
        $actualizar->execute(['partida' => $partidaId, 'nivel' => $nivelId]);
        if ($actualizar->rowCount() !== 1) {
            $estado = $pdo->prepare("SELECT sorteos_usados, estado FROM partidas WHERE id = :partida AND nivel_id = :nivel");
            $estado->execute(['partida' => $partidaId, 'nivel' => $nivelId]);
            $fila = $estado->fetch();
            if (!$fila) throw new RuntimeException('No se encontró la partida seleccionada.');
            if ($fila['estado'] !== 'en_curso') throw new RuntimeException('La partida ya está finalizada.');
            throw new RuntimeException('Ya utilizaste los 3 resortes disponibles en esta partida.');
        }
    }

    $sql = "SELECT c.id AS categoria_id, c.nombre AS categoria, c.descripcion,
                   n.id AS nivel_id, n.nombre AS nivel
            FROM categorias c
            JOIN movimientos m ON m.categoria_id = c.id AND m.nivel_id = :nivel
            JOIN niveles n ON n.id = m.nivel_id
            WHERE NOT EXISTS (
                SELECT 1 FROM equipo_partida ep
                WHERE ep.partida_id = :partida AND ep.movimiento_id = m.id
            )";
    $params = ['nivel' => $nivelId, 'partida' => $partidaId];
    if ($esResorteo && $categoriaActual > 0) {
        $sql .= " AND c.id <> :categoria_actual";
        $params['categoria_actual'] = $categoriaActual;
    }
    $sql .= " GROUP BY c.id, c.nombre, c.descripcion, n.id, n.nombre ORDER BY RAND() LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resultado = $stmt->fetch();

    // Si la categoría actual es la única que conserva movimientos, permitir
    // igualmente el resorteo dentro de ella en lugar de bloquear la partida.
    if (!$resultado && $esResorteo && $categoriaActual > 0) {
        $sql = str_replace(' AND c.id <> :categoria_actual', '', $sql);
        unset($params['categoria_actual']);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $resultado = $stmt->fetch();
    }

    if (!$resultado) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['error' => 'No quedan movimientos disponibles para esta rutina.']);
        exit;
    }
    if ($pdo->inTransaction()) $pdo->commit();
    echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo realizar el sorteo.']);
}
