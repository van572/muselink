<?php
include 'auth.php';
if (!tienePermiso('instrumentos_asignar') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';
include 'funciones.php';

$asignacion_id = $_GET['id'] ?? null;
$instrumento_id = $_GET['instrumento'] ?? null;

if ($asignacion_id) {
    try {
        // Obtener información antes de devolver
        $stmt = $pdo->prepare("SELECT a.*, i.nombre as instrumento_nombre, i.numero_inventario, e.nombre_apellido as estudiante_nombre 
                               FROM asignaciones_instrumentos a 
                               JOIN instrumentos i ON a.instrumento_id = i.id 
                               JOIN estudiantes e ON a.estudiante_id = e.id 
                               WHERE a.id = ?");
        $stmt->execute([$asignacion_id]);
        $asignacion = $stmt->fetch();
        
        if ($asignacion) {
            // Actualizar asignación
            $stmt = $pdo->prepare("UPDATE asignaciones_instrumentos SET fecha_devolucion = CURDATE(), estado_asignacion = 'devuelto' WHERE id = ?");
            $stmt->execute([$asignacion_id]);
            
            // Actualizar estado del instrumento a disponible
            $pdo->prepare("UPDATE instrumentos SET estado = 'disponible' WHERE id = ?")->execute([$asignacion['instrumento_id']]);
            
            registrarLog($pdo, "devolvió instrumento {$asignacion['instrumento_nombre']} (INV: {$asignacion['numero_inventario']}) de {$asignacion['estudiante_nombre']}", 'asignaciones_instrumentos', $asignacion_id);
            
            header("Location: gestion_instrumentos.php?msg=devuelto");
            exit;
        }
    } catch (Exception $e) {
        header("Location: gestion_instrumentos.php?msg=error");
        exit;
    }
}

header("Location: gestion_instrumentos.php");
exit;
?>