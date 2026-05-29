<?php
include 'auth.php';
requerirPermiso('clases_gestionar');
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

// Procesar inscripción
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['inscribir'])) {
    $estudiante_id = $_POST['estudiante_id'];
    $fecha_inscripcion = date('Y-m-d');
    
    try {
        // Verificar si ya está inscrito
        $check = $pdo->prepare("SELECT id FROM inscripciones_clases WHERE estudiante_id = ? AND clase_id = ? AND estado = 'activo'");
        $check->execute([$estudiante_id, $clase_id]);
        
        if ($check->fetch()) {
            $error = "⚠️ Este estudiante ya está inscrito en esta clase";
        } else {
            $stmt = $pdo->prepare("INSERT INTO inscripciones_clases (estudiante_id, clase_id, fecha_inscripcion, estado) VALUES (?, ?, ?, 'activo')");
            $stmt->execute([$estudiante_id, $clase_id, $fecha_inscripcion]);
            $mensaje = "✅ Estudiante inscrito correctamente";
        }
    } catch (Exception $e) {
        $error = "❌ Error: " . $e->getMessage();
    }
}

// Eliminar inscripción
if (isset($_GET['remove'])) {
    $inscripcion_id = $_GET['remove'];
    try {
        $stmt = $pdo->prepare("DELETE FROM inscripciones_clases WHERE id = ?");
        $stmt->execute([$inscripcion_id]);
        $mensaje = "✅ Inscripción eliminada";
        header("Location: inscribir_estudiante.php?clase=" . $clase_id);
        exit;
    } catch (Exception $e) {
        $error = "❌ Error al eliminar";
    }
}

// Listar estudiantes NO inscritos en esta clase
$estudiantes_disponibles = $pdo->prepare("
    SELECT e.id, e.nombre_apellido, e.ci, e.programa 
    FROM estudiantes e
    WHERE e.id NOT IN (
        SELECT estudiante_id FROM inscripciones_clases 
        WHERE clase_id = ? AND estado = 'activo'
    )
    ORDER BY e.nombre_apellido
");
$estudiantes_disponibles->execute([$clase_id]);
$disponibles = $estudiantes_disponibles->fetchAll();

// Listar estudiantes INSCRITOS en esta clase
$estudiantes_inscritos = $pdo->prepare("
    SELECT ic.id as inscripcion_id, e.id, e.nombre_apellido, e.ci, e.programa, ic.fecha_inscripcion
    FROM inscripciones_clases ic
    JOIN estudiantes e ON ic.estudiante_id = e.id
    WHERE ic.clase_id = ? AND ic.estado = 'activo'
    ORDER BY e.nombre_apellido
");
$estudiantes_inscritos->execute([$clase_id]);
$inscritos = $estudiantes_inscritos->fetchAll();

// Contar cupos disponibles
$capacidad = $clase['capacidad'];
$cupos_disponibles = $capacidad ? $capacidad - count($inscritos) : 'Ilimitado';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inscribir Estudiantes - <?= htmlspecialchars($clase['nombre_clase']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 40px 0; }
        .card { border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .tipo-individual { border-left: 4px solid #10b981; }
        .tipo-taller { border-left: 4px solid #3b82f6; }
        .tipo-seccional { border-left: 4px solid #f59e0b; }
        .tipo-ensayo { border-left: 4px solid #ef4444; }
    </style>
</head>
<body>
<div class="container">
    <div class="row">
        <div class="col-lg-10 mx-auto">
            <!-- Info de la clase -->
            <div class="card tipo-<?= $clase['tipo_clase'] ?>">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">
                        <i class="fas fa-chalkboard"></i> 
                        <?= htmlspecialchars($clase['nombre_clase']) ?>
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <strong><i class="fas fa-tag"></i> Tipo:</strong><br>
                            <?php
                            $tipoTexto = '';
                            switch($clase['tipo_clase']) {
                                case 'individual': $tipoTexto = '🎵 Individual (3x12)'; break;
                                case 'taller': $tipoTexto = '🔧 Taller (1x24)'; break;
                                case 'seccional': $tipoTexto = '📊 Seccional (1x24)'; break;
                                case 'ensayo': $tipoTexto = '🎼 Ensayo (1x24)'; break;
                                case 'lenguaje_musical': $tipoTexto = '📖 Lenguaje Musical'; break;
                            }
                            echo $tipoTexto;
                            ?>
                        </div>
                        <div class="col-md-3">
                            <strong><i class="fas fa-chalkboard-user"></i> Profesor:</strong><br>
                            <?= htmlspecialchars($clase['profesor']) ?>
                        </div>
                        <div class="col-md-3">
                            <strong><i class="fas fa-calendar"></i> Horario:</strong><br>
                            <?= $clase['dia_semana'] ?> <?= substr($clase['hora_inicio'], 0, 5) ?> - <?= substr($clase['hora_fin'], 0, 5) ?>
                        </div>
                        <div class="col-md-3">
                            <strong><i class="fas fa-users"></i> Cupos:</strong><br>
                            <?= count($inscritos) ?> / <?= $capacidad ?: '∞' ?> (Disponibles: <?= is_numeric($cupos_disponibles) ? $cupos_disponibles : '∞' ?>)
                        </div>
                    </div>
                    
                    <?php if($mensaje): ?>
                        <div class="alert alert-success"><?= $mensaje ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <!-- Formulario de inscripción -->
                    <?php if(count($disponibles) > 0 && (is_numeric($cupos_disponibles) ? $cupos_disponibles > 0 : true)): ?>
                        <div class="card bg-light mb-4">
                            <div class="card-body">
                                <h5><i class="fas fa-user-plus"></i> Inscribir nuevo estudiante</h5>
                                <form method="POST" class="row g-3">
                                    <div class="col-md-8">
                                        <select name="estudiante_id" class="form-select" required>
                                            <option value="">Seleccionar estudiante...</option>
                                            <?php foreach($disponibles as $e): ?>
                                                <option value="<?= $e['id'] ?>">
                                                    <?= htmlspecialchars($e['nombre_apellido']) ?> - <?= $e['ci'] ?> (<?= $e['programa'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" name="inscribir" class="btn btn-success w-100">
                                            <i class="fas fa-save"></i> Inscribir
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle"></i> No hay cupos disponibles o no hay estudiantes para inscribir.
                        </div>
                    <?php endif; ?>
                    
                    <!-- Lista de inscritos -->
                    <h5><i class="fas fa-list"></i> Estudiantes Inscritos (<?= count($inscritos) ?>)</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Estudiante</th>
                                    <th>C.I.</th>
                                    <th>Programa</th>
                                    <th>Fecha Inscripción</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($inscritos) > 0): ?>
                                    <?php foreach($inscritos as $idx => $e): ?>
                                    <tr>
                                        <td><?= $idx + 1 ?></td>
                                        <td><strong><?= htmlspecialchars($e['nombre_apellido']) ?></strong></td>
                                        <td><?= $e['ci'] ?: '-' ?></td>
                                        <td><?= htmlspecialchars($e['programa']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($e['fecha_inscripcion'])) ?></td>
                                        <td>
                                            <a href="?clase=<?= $clase_id ?>&remove=<?= $e['inscripcion_id'] ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('¿Eliminar esta inscripción?')">
                                                <i class="fas fa-trash"></i> Eliminar
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <i class="fas fa-users fa-2x text-muted mb-2 d-block"></i>
                                            No hay estudiantes inscritos en esta clase
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4">
                        <a href="gestion_clases.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver a Clases
                        </a>
                        <?php if(count($inscritos) > 0): ?>
                            <a href="asistencia_clase.php?clase=<?= $clase_id ?>" class="btn btn-info">
                                <i class="fas fa-check-circle"></i> Registrar Asistencia
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>