<?php
include 'db.php';
header('Content-Type: application/json');

$q = $_GET['q'] ?? '';
$resultados = [];

if (strlen($q) >= 2) {
    $stmt = $pdo->prepare("SELECT id, nombre_apellido, ci, programa FROM estudiantes WHERE estado = 'activo' AND (nombre_apellido LIKE ? OR ci LIKE ?) LIMIT 10");
    $stmt->execute(["%$q%", "%$q%"]);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode($resultados);
?>