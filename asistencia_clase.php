<?php
include 'auth.php';
requerirPermiso('asistencia_registrar');
include 'db.php';

$clase_id = $_GET['clase'] ?? null;
$mensaje = "";
$error = "";

if (!$clase_id) {
    header("Location: gestion_clases.php");
    exit;
}

// Obtener información de la clase
$stmt = $pdo->prepare("SELECT * FROM clases WHERE id = ?");
$stmt->execute([$clase_id]);
$clase = $stmt->fetch();

if (!$clase) {
    header("Location: gestion_clases.php");
    exit;
}

// Obtener estudiantes inscritos
$estudiantes = $pdo->prepare("
    SELECT e.id, e.nombre_apellido, e.ci, e.programa
    FROM inscripciones_clases ic
    JOIN estudiantes e ON ic.estudiante_id = e.id
    WHERE ic.clase_id = ? AND ic.estado = 'activo'
    ORDER BY e.nombre_apellido
");
$estudiantes->execute([$clase_id]);
$inscritos = $estudiantes->fetchAll();

// Procesar asistencia
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['guardar_asistencia'])) {
    $fecha = $_POST['fecha'];
    
    try {
        foreach ($inscritos as $e) {
            $presente = isset($_POST['presente_' . $e['id']]) ? 1 : 0;
            $observacion = $_POST['observacion_' . $e['id']] ?? '';
            
            // Verificar si ya existe
            $check = $pdo->prepare("SELECT id FROM asistencia WHERE estudiante_id = ? AND clase_id = ? AND fecha = ?");
            $check->execute([$e['id'], $clase_id, $fecha]);
            
            if ($check->fetch()) {
                $update = $pdo->prepare("UPDATE asistencia SET presente = ?, observacion = ? WHERE estudiante_id = ? AND clase_id = ? AND fecha = ?");
                $update->execute([$presente, $observacion, $e['id'], $clase_id, $fecha]);
            } else {
                $insert = $pdo->prepare("INSERT INTO asistencia (estudiante_id, clase_id, fecha, presente, observacion) VALUES (?, ?, ?, ?, ?)");
                $insert->execute([$e['id'], $clase_id, $fecha, $presente, $observacion]);
            }
        }
        $mensaje = "✅ Asistencia guardada para el " . date('d/m/Y', strtotime($fecha));
    } catch (Exception $e) {
        $error = "❌ Error: " . $e->getMessage();
    }
}

$fecha_mostrar = $_GET['fecha'] ?? date('Y-m-d');

// Obtener asistencias previas
$asistencias_previas = [];
if ($fecha_mostrar) {
    $stmt = $pdo->prepare("SELECT estudiante_id, presente FROM asistencia WHERE clase_id = ? AND fecha = ?");
    $stmt->execute([$clase_id, $fecha_mostrar]);
    $result = $stmt->fetchAll();
    foreach($result as $r) {
        $asistencias_previas[$r['estudiante_id']] = $r['presente'];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Asistencia - <?= htmlspecialchars($clase['nombre_clase']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">
<div class="container">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h4>📋 Asistencia: <?= htmlspecialchars($clase['nombre_clase']) ?></h4>
        </div>
        <div class="card-body">
            
            <?php if($mensaje): ?>
                <div class="alert alert-success"><?= $mensaje ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            
            <!-- Info clase -->
            <div class="row mb-3">
                <div class="col-md-4"><strong>Profesor:</strong> <?= htmlspecialchars($clase['profesor']) ?></div>
                <div class="col-md-4"><strong>Horario:</strong> <?= $clase['dia_semana'] ?> <?= substr($clase['hora_inicio'],0,5) ?>-<?= substr($clase['hora_fin'],0,5) ?></div>
                <div class="col-md-4"><strong>Inscritos:</strong> <?= count($inscritos) ?></div>
            </div>
            
            <!-- Selector fecha -->
            <form method="GET" class="row g-2 mb-4">
                <input type="hidden" name="clase" value="<?= $clase_id ?>">
                <div class="col-auto">
                    <input type="date" name="fecha" class="form-control" value="<?= $fecha_mostrar ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Ver fecha</button>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-success" onclick="marcarTodos(true)">Todos Presentes</button>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-danger" onclick="marcarTodos(false)">Todos Ausentes</button>
                </div>
            </form>
            
            <?php if(count($inscritos) > 0): ?>
                <form method="POST">
                    <input type="hidden" name="fecha" value="<?= $fecha_mostrar ?>">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="table-dark">
                                <tr><th>#</th><th>Estudiante</th><th>CI</th><th>Programa</th><th>Presente</th><th>Observación</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($inscritos as $idx => $e): 
                                    $presente = isset($asistencias_previas[$e['id']]) ? $asistencias_previas[$e['id']] : null;
                                ?>
                                <tr>
                                    <td><?= $idx+1 ?></td>
                                    <td><strong><?= htmlspecialchars($e['nombre_apellido']) ?></strong></td>
                                    <td><?= $e['ci'] ?></td>
                                    <td><?= $e['programa'] ?></td>
                                    <td class="text-center">
                                        <input type="checkbox" name="presente_<?= $e['id'] ?>" value="1" <?= $presente == 1 ? 'checked' : '' ?>>
                                    </td>
                                    <td>
                                        <input type="text" name="observacion_<?= $e['id'] ?>" class="form-control form-control-sm" placeholder="Observación">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <button type="submit" name="guardar_asistencia" class="btn btn-primary">💾 Guardar Asistencia</button>
                        <a href="gestion_clases.php" class="btn btn-secondary">← Volver</a>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-warning">
                    No hay estudiantes inscritos. 
                    <a href="inscribir_estudiante.php?clase=<?= $clase_id ?>">Inscribir ahora</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function marcarTodos(estado) {
    var checkboxes = document.querySelectorAll('input[type="checkbox"][name^="presente_"]');
    checkboxes.forEach(function(cb) { cb.checked = estado; });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>