<?php
function registrarLog($pdo, $accion, $tabla = null, $registro_id = null, $detalles = null) {
    if (!isset($_SESSION['usuario_id'])) return;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $pdo->prepare("INSERT INTO logs (usuario_id, usuario_nombre, accion, tabla_afectada, registro_id, detalles, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['usuario_id'], $_SESSION['username'] ?? 'desconocido', $accion, $tabla, $registro_id, $detalles, $ip]);
}

function limpiarCedula($cedula) {
    if (empty($cedula)) return null;
    $cedula = preg_replace('/[^0-9]/', '', $cedula);
    return !empty($cedula) ? $cedula : null;
}

function validarEmail($email) {
    if (empty($email)) return null;
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
}

function validarTelefono($telefono) {
    if (empty($telefono)) return null;
    $telefono = preg_replace('/[^0-9]/', '', $telefono);
    return !empty($telefono) ? $telefono : null;
}

function formatearDocumento($tipo, $numero) {
    if (empty($numero)) return 'No registrado';
    $tipo_nombre = ['V' => 'Venezolano', 'E' => 'Extranjero', 'P' => 'Pasaporte'];
    return $tipo_nombre[$tipo] . ': ' . $numero;
}
?>