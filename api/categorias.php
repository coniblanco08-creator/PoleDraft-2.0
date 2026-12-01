<?php
require 'cors.php';
require 'conexion.php';
$filas = $pdo->query("SELECT id, nombre, descripcion FROM categorias ORDER BY id")->fetchAll();
echo json_encode($filas, JSON_UNESCAPED_UNICODE);
