<?php
include 'db.php';

define('MASTER_KEY', 'Muselink2024SecureMasterKey');

$username = 'master';
$password = '123456';
$nombre_completo = 'Soporte Master';

$password_hash = password_hash($password . MASTER_KEY . $username, PASSWORD_DEFAULT);

try {
    $pdo->prepare("DELETE FROM usuarios WHERE username = ?")->execute([$username]);
    
    $stmt = $pdo->prepare("INSERT INTO usuarios (username, nombre_completo, password, rol, activo) VALUES (?, ?, ?, 'super_master', 1)");
    $stmt->execute([$username, $nombre_completo, $password_hash]);
    
    echo "✅ Usuario MASTER creado!<br>";
    echo "Usuario: <strong>master</strong><br>";
    echo "Contraseña: <strong>{$password}</strong><br>";
    echo '<br><a href="login.php">Ir al login</a>';
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>