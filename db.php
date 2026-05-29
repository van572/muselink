<?php
$host = 'sql309.infinityfree.com'; 
// PRUEBA CON EL NOMBRE LARGO QUE SALÍA EN TU PHPMYADMIN:
$db   = 'if0_41761921_if0_382xxx_muselink'; 
$user = 'if0_41761921'; 
$pass = '8vB6gHJDA52Z'; // Verifica que esta sea la clave que sale al darle al "ojo" en el panel
$charset = 'utf8mb4';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Migración: agregar columna programa si no existe
    $colExists = $pdo->query("SHOW COLUMNS FROM estudiantes LIKE 'programa'")->fetch();
    if (!$colExists) {
        $pdo->exec("ALTER TABLE estudiantes ADD COLUMN programa VARCHAR(100) DEFAULT NULL AFTER agrupacion");

        // Mapear valores antiguos de agrupacion a programa
        $pdo->exec("UPDATE estudiantes SET programa = 'Iniciación' WHERE agrupacion LIKE 'Iniciacion%'");
        $pdo->exec("UPDATE estudiantes SET programa = 'Coral' WHERE agrupacion IN ('Coro Infantil', 'Coral')");
        $pdo->exec("UPDATE estudiantes SET programa = 'Orquestal' WHERE agrupacion IN ('Violin','Viola','Violonchelo','Contrabajo','Flauta Transversa','Oboe','Clarinete','Fagot','Saxo','Trompeta','Corno','Trombon','Tuba','Percusion','Piano','Arpa Clasica','Flauta Dulce')");
        $pdo->exec("UPDATE estudiantes SET programa = 'Alma Llanera' WHERE agrupacion IN ('Cuatro','Guitarra','Mandolina','Mandola','Bandola','Arpa','Maraca','Contrabajo Llanero')");
    }
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>