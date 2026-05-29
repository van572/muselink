<?php
include 'db.php';
include 'funciones.php';
include 'auth.php';

if (!tienePermiso('estudiantes_retirar')) {
    header("Location: index.php?error=sin_permiso");
    exit;
}

$id = $_GET['id'] ?? null;

if ($id) {
    try {
        // Obtener nombre antes de modificar
        $stmt = $pdo->prepare("SELECT nombre_apellido FROM estudiantes WHERE id = ?");
        $stmt->execute([$id]);
        $estudiante = $stmt->fetch();
        $nombre = $estudiante ? $estudiante['nombre_apellido'] : 'desconocido';
        
        // NO ELIMINAMOS - solo cambiamos el estado a 'retirado'
        $stmt = $pdo->prepare("UPDATE estudiantes SET estado = 'retirado', fecha_egreso = CURDATE(), motivo_egreso = 'Eliminado por el sistema' WHERE id = ?");
        $stmt->execute([$id]);
        
        // Registrar el log
        registrarLog($pdo, "marcó como retirado al estudiante: $nombre (ID: $id)", 'estudiantes', $id);
        
        // Mostrar mensaje de éxito
        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Estudiante retirado',
                text: 'El estudiante $nombre ha sido marcado como retirado',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                window.location.href = 'index.php';
            });
        </script>";
        exit;
    } catch (Exception $e) {
        registrarLog($pdo, "intentó retirar estudiante ID: $id pero falló: " . $e->getMessage(), 'estudiantes', $id);
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'No se pudo procesar la solicitud',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                window.location.href = 'index.php';
            });
        </script>";
        exit;
    }
}

header("Location: index.php");
exit;
?>