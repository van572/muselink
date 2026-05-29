<?php
include 'auth.php';
requerirPermiso('notas_cargar');
include 'db.php';
include 'funciones.php';

$mensaje = "";
$mensaje_tipo = "";
$estudiante_id = $_GET['estudiante'] ?? null;

// Obtener filtros
$filtro_categoria = $_GET['categoria'] ?? '';
$filtro_programa = $_GET['programa'] ?? '';
$filtro_anio = $_GET['anio'] ?? date('Y') . '-' . (date('Y') + 1);
$filtro_lapso = $_GET['lapso'] ?? '';
$filtro_clase = $_GET['clase'] ?? '';
$filtro_tipo_evaluacion = $_GET['tipo_evaluacion'] ?? '';
$filtro_nota = $_GET['nota'] ?? '';
$buscar_nota = $_GET['buscar_nota'] ?? '';

// Años escolares disponibles
$anios_escolares = [];
for ($i = -3; $i <= 1; $i++) {
    $inicio = date('Y') + $i;
    $fin = $inicio + 1;
    $anios_escolares[] = $inicio . '-' . $fin;
}

// Definir categorías de programas
try {
    $programas_db = $pdo->query("SELECT nombre FROM programas WHERE activo = 1 ORDER BY orden, nombre")->fetchAll();
} catch (Exception $e) {
    // Si la tabla no existe, crearla con valores por defecto
    $pdo->exec("CREATE TABLE IF NOT EXISTS programas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL UNIQUE,
        activo TINYINT(1) DEFAULT 1,
        orden INT DEFAULT 0
    )");
    $pdo->exec("INSERT IGNORE INTO programas (nombre, orden) VALUES 
        ('Iniciación', 1), ('Alma Llanera', 2), ('Coral', 3), ('Orquestal', 4)");
    $programas_db = $pdo->query("SELECT nombre FROM programas WHERE activo = 1 ORDER BY orden, nombre")->fetchAll();
}
$categorias_programas = [];
foreach ($programas_db as $p) {
    $categorias_programas[$p['nombre']] = ['nombre' => $p['nombre'], 'programas' => []];
}

// Mapeo de letras a rangos numéricos
$rangos_letras = [
    'A' => ['min' => 19, 'max' => 20, 'label' => 'A - Excelente (19-20)'],
    'B' => ['min' => 16, 'max' => 18, 'label' => 'B - Muy Bueno (16-18)'],
    'C' => ['min' => 14, 'max' => 15, 'label' => 'C - Bueno (14-15)'],
    'D' => ['min' => 12, 'max' => 13, 'label' => 'D - Regular (12-13)'],
    'E' => ['min' => 10, 'max' => 11, 'label' => 'E - Aprobado (10-11)'],
    'F' => ['min' => 0, 'max' => 9, 'label' => 'F - Reprobado (0-9)']
];

// Rangos numéricos predefinidos
$rangos_numericos = [
    'excelente' => ['min' => 18, 'max' => 20, 'label' => 'Excelente (18-20)'],
    'aprobado' => ['min' => 10, 'max' => 17, 'label' => 'Aprobado (10-17)'],
    'reprobado' => ['min' => 0, 'max' => 9, 'label' => 'Reprobado (0-9)']
];

// Guardar nota
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['guardar_nota'])) {
    try {
        $estudiante_id_post = $_POST['estudiante_id'];
        $clase_id_post = !empty($_POST['clase_id']) ? $_POST['clase_id'] : null;
        $tipo_evaluacion = $_POST['tipo_evaluacion'];
        $lapso = $_POST['lapso'];
        $anio_escolar = $_POST['anio_escolar'];
        $sistema = $_POST['sistema_notas'];
        
        if ($sistema == 'letras') {
            $nota_letra = $_POST['nota_letra'];
            $nota_valor = letraANumero($nota_letra);
            $observaciones = "Calificación por letras: " . $nota_letra;
        } else {
            $nota_valor = floatval($_POST['nota']);
            $observaciones = trim($_POST['observaciones']);
        }
        
        $fecha_evaluacion = $_POST['fecha_evaluacion'];
        
        $stmt = $pdo->prepare("INSERT INTO evaluaciones (estudiante_id, clase_id, tipo_evaluacion, nota, fecha_evaluacion, observaciones, lapso, anio_escolar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $estudiante_id_post,
            $clase_id_post,
            $tipo_evaluacion,
            $nota_valor,
            $fecha_evaluacion,
            $observaciones,
            $lapso,
            $anio_escolar
        ]);
        
        registrarLog($pdo, "registró nota para estudiante ID: $estudiante_id_post", 'evaluaciones', $pdo->lastInsertId());
        $mensaje = "✅ Nota guardada correctamente";
        $mensaje_tipo = "success";
        header("Location: cargar_notas.php?msg=ok&anio=" . urlencode($anio_escolar) . "&categoria=" . urlencode($filtro_categoria) . "&programa=" . urlencode($filtro_programa));
        exit;
    } catch (Exception $e) {
        $mensaje = "❌ Error: " . $e->getMessage();
        $mensaje_tipo = "error";
    }
}

function letraANumero($letra) {
    $tabla = ['A' => 20, 'B' => 16, 'C' => 14, 'D' => 12, 'E' => 10, 'F' => 8];
    return $tabla[strtoupper($letra)] ?? 0;
}

function numeroALetra($nota) {
    if ($nota >= 19) return 'A';
    if ($nota >= 16) return 'B';
    if ($nota >= 14) return 'C';
    if ($nota >= 12) return 'D';
    if ($nota >= 10) return 'E';
    return 'F';
}

if (isset($_GET['eliminar'])) {
    $id_nota = $_GET['eliminar'];
    try {
        $pdo->prepare("DELETE FROM evaluaciones WHERE id = ?")->execute([$id_nota]);
        header("Location: cargar_notas.php?msg=deleted&anio=" . urlencode($filtro_anio));
        exit;
    } catch (Exception $e) {
        $mensaje = "❌ Error al eliminar: " . $e->getMessage();
    }
}

// Construir consulta de estudiantes para el formulario
$where_estudiantes = ["e.estado = 'activo'"];
$params_est = [];

if (!empty($filtro_programa)) {
    $where_estudiantes[] = "e.programa = ?";
    $params_est[] = $filtro_programa;
} elseif (!empty($filtro_categoria) && isset($categorias_programas[$filtro_categoria])) {
    $programas_list = $categorias_programas[$filtro_categoria]['programas'];
    $placeholders = implode(',', array_fill(0, count($programas_list), '?'));
    $where_estudiantes[] = "e.programa IN ($placeholders)";
    $params_est = array_merge($params_est, $programas_list);
}

$sql_estudiantes = "SELECT e.id, e.nombre_apellido, e.ci, e.programa FROM estudiantes e WHERE " . implode(" AND ", $where_estudiantes) . " ORDER BY e.programa, e.nombre_apellido";
$estudiantes_form = $pdo->prepare($sql_estudiantes);
$estudiantes_form->execute($params_est);
$estudiantes = $estudiantes_form->fetchAll();

// Obtener todas las clases activas
$clases = $pdo->query("SELECT id, nombre_clase, tipo_clase, profesor FROM clases WHERE activo = 1 ORDER BY nombre_clase")->fetchAll();

// Construir consulta de notas con TODOS los filtros
$where_notas = ["1=1"];
$params_notas = [];

if (!empty($filtro_programa)) {
    $where_notas[] = "e.programa = ?";
    $params_notas[] = $filtro_programa;
} elseif (!empty($filtro_categoria) && isset($categorias_programas[$filtro_categoria])) {
    $programas_list = $categorias_programas[$filtro_categoria]['programas'];
    $placeholders = implode(',', array_fill(0, count($programas_list), '?'));
    $where_notas[] = "e.programa IN ($placeholders)";
    $params_notas = array_merge($params_notas, $programas_list);
}

if (!empty($filtro_clase)) {
    $where_notas[] = "ev.clase_id = ?";
    $params_notas[] = $filtro_clase;
}

if (!empty($filtro_tipo_evaluacion)) {
    $where_notas[] = "ev.tipo_evaluacion = ?";
    $params_notas[] = $filtro_tipo_evaluacion;
}

if (!empty($filtro_anio)) {
    $where_notas[] = "ev.anio_escolar = ?";
    $params_notas[] = $filtro_anio;
}

if (!empty($filtro_lapso)) {
    $where_notas[] = "ev.lapso = ?";
    $params_notas[] = $filtro_lapso;
}

// Filtro por nota (numérico o por letra)
if (!empty($filtro_nota)) {
    if (isset($rangos_letras[$filtro_nota])) {
        // Filtro por letra (A, B, C, D, E, F)
        $rango = $rangos_letras[$filtro_nota];
        $where_notas[] = "ev.nota BETWEEN ? AND ?";
        $params_notas[] = $rango['min'];
        $params_notas[] = $rango['max'];
    } elseif (isset($rangos_numericos[$filtro_nota])) {
        // Filtro por rango numérico predefinido
        $rango = $rangos_numericos[$filtro_nota];
        $where_notas[] = "ev.nota BETWEEN ? AND ?";
        $params_notas[] = $rango['min'];
        $params_notas[] = $rango['max'];
    } elseif (strpos($filtro_nota, '-') !== false) {
        // Filtro por rango personalizado (ej: 10-15)
        $partes = explode('-', $filtro_nota);
        if (count($partes) == 2 && is_numeric($partes[0]) && is_numeric($partes[1])) {
            $where_notas[] = "ev.nota BETWEEN ? AND ?";
            $params_notas[] = (float)$partes[0];
            $params_notas[] = (float)$partes[1];
        }
    } elseif (is_numeric($filtro_nota)) {
        // Filtro por nota exacta
        $where_notas[] = "ev.nota = ?";
        $params_notas[] = (float)$filtro_nota;
    }
}

if (!empty($buscar_nota)) {
    $where_notas[] = "(e.nombre_apellido LIKE ? OR e.ci LIKE ? OR ev.tipo_evaluacion LIKE ?)";
    $params_notas[] = "%$buscar_nota%";
    $params_notas[] = "%$buscar_nota%";
    $params_notas[] = "%$buscar_nota%";
}

$sql_notas = "SELECT ev.*, e.nombre_apellido, e.programa, e.ci, c.nombre_clase
              FROM evaluaciones ev
              JOIN estudiantes e ON ev.estudiante_id = e.id
              LEFT JOIN clases c ON ev.clase_id = c.id
              WHERE " . implode(" AND ", $where_notas) . "
              ORDER BY ev.fecha_evaluacion DESC, e.programa
              LIMIT 200";
$notas = $pdo->prepare($sql_notas);
$notas->execute($params_notas);
$lista_notas = $notas->fetchAll();

$tipos_evaluacion = [
    'clase_individual' => '🎵 Clase Individual',
    'recital' => '🎤 Recital / Presentación',
    'lenguaje_musical' => '📖 Lenguaje Musical'
];

$lapsos = ['1er Lapso', '2do Lapso', '3er Lapso'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Cargar Notas | Muselink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: linear-gradient(135deg, #fef3c7, #fde68a); padding: 20px 0; font-family: 'Segoe UI', sans-serif; }
        .card { border: none; border-radius: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); overflow: hidden; margin-bottom: 25px; }
        .card-header { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; padding: 18px 24px; }
        .filter-bar { background: white; border-radius: 20px; padding: 20px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .nota-badge { padding: 5px 12px; border-radius: 20px; font-weight: bold; font-size: 0.85rem; display: inline-block; }
        .nota-aprobado { background: #10b981; color: white; }
        .nota-reprobado { background: #ef4444; color: white; }
        .nota-excelente { background: #3b82f6; color: white; }
        .nota-letra { background: #8b5cf6; color: white; font-weight: bold; }
        .btn-letra { background: #8b5cf6; color: white; border: none; }
        .btn-letra:hover { background: #7c3aed; }
        .filter-badge { background: #e2e8f0; padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; margin: 2px; display: inline-block; }
        .nota-option { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; cursor: pointer; transition: all 0.2s; }
        .nota-option:hover { background: #e2e8f0; }
        .nota-option.active { background: #f59e0b; color: white; }
        @media (max-width: 768px) {
            body { padding: 10px; }
            .table-responsive { font-size: 12px; }
            .filter-bar .row > div { margin-bottom: 12px; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold text-warning"><i class="fas fa-star me-2"></i>Carga de Notas</h2>
            <p class="text-muted small mb-0">Registro y búsqueda de evaluaciones por lapsos, años académicos y calificaciones</p>
        </div>
        <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Volver</a>
    </div>

    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'ok'): ?>
        <div class="alert alert-success">✅ Nota guardada correctamente</div>
    <?php elseif(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
        <div class="alert alert-info">🗑️ Nota eliminada correctamente</div>
    <?php endif; ?>

    <!-- Panel de filtros mejorado -->
    <div class="filter-bar">
        <h6 class="fw-bold mb-3"><i class="fas fa-filter me-2"></i>Filtros de búsqueda</h6>
        <form method="GET" class="row g-3" id="filtrosForm">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Categoría</label>
                <select name="categoria" class="form-select" onchange="this.form.submit()">
                    <option value="">Todas las categorías</option>
                    <?php foreach($categorias_programas as $key => $cat): ?>
                        <option value="<?php echo $key; ?>" <?php echo $filtro_categoria == $key ? 'selected' : ''; ?>><?php echo $cat['nombre']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Programa</label>
                <select name="programa" class="form-select" onchange="this.form.submit()">
                    <option value="">Todos los programas</option>
                    <?php
                    $programas_mostrar = [];
                    if (!empty($filtro_categoria) && isset($categorias_programas[$filtro_categoria])) {
                        $programas_mostrar = $categorias_programas[$filtro_categoria]['programas'];
                    } else {
                        foreach ($categorias_programas as $cat) {
                            $programas_mostrar = array_merge($programas_mostrar, $cat['programas']);
                        }
                    }
                    $programas_mostrar = array_unique($programas_mostrar);
                    sort($programas_mostrar);
                    foreach ($programas_mostrar as $p): ?>
                        <option value="<?php echo htmlspecialchars($p); ?>" <?php echo $filtro_programa == $p ? 'selected' : ''; ?>><?php echo htmlspecialchars($p); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Clase</label>
                <select name="clase" class="form-select" onchange="this.form.submit()">
                    <option value="">Todas las clases</option>
                    <?php foreach($clases as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $filtro_clase == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['nombre_clase']); ?> - <?php echo $c['profesor']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Tipo Evaluación</label>
                <select name="tipo_evaluacion" class="form-select" onchange="this.form.submit()">
                    <option value="">Todos los tipos</option>
                    <?php foreach($tipos_evaluacion as $key => $label): ?>
                        <option value="<?php echo $key; ?>" <?php echo $filtro_tipo_evaluacion == $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Año Escolar</label>
                <select name="anio" class="form-select" onchange="this.form.submit()">
                    <?php foreach($anios_escolares as $anio): ?>
                        <option value="<?php echo $anio; ?>" <?php echo $filtro_anio == $anio ? 'selected' : ''; ?>><?php echo $anio; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Lapso</label>
                <select name="lapso" class="form-select" onchange="this.form.submit()">
                    <option value="">Todos los lapsos</option>
                    <?php foreach($lapsos as $l): ?>
                        <option value="<?php echo $l; ?>" <?php echo $filtro_lapso == $l ? 'selected' : ''; ?>><?php echo $l; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Calificación</label>
                <select name="nota" class="form-select" onchange="this.form.submit()">
                    <option value="">Todas las calificaciones</option>
                    <optgroup label="Por Letras">
                        <option value="A" <?php echo $filtro_nota == 'A' ? 'selected' : ''; ?>>⭐ A - Excelente (19-20)</option>
                        <option value="B" <?php echo $filtro_nota == 'B' ? 'selected' : ''; ?>>👍 B - Muy Bueno (16-18)</option>
                        <option value="C" <?php echo $filtro_nota == 'C' ? 'selected' : ''; ?>>👌 C - Bueno (14-15)</option>
                        <option value="D" <?php echo $filtro_nota == 'D' ? 'selected' : ''; ?>>📖 D - Regular (12-13)</option>
                        <option value="E" <?php echo $filtro_nota == 'E' ? 'selected' : ''; ?>>✅ E - Aprobado (10-11)</option>
                        <option value="F" <?php echo $filtro_nota == 'F' ? 'selected' : ''; ?>>❌ F - Reprobado (0-9)</option>
                    </optgroup>
                    <optgroup label="Por Rangos Numéricos">
                        <option value="excelente" <?php echo $filtro_nota == 'excelente' ? 'selected' : ''; ?>>🏆 Excelente (18-20)</option>
                        <option value="aprobado" <?php echo $filtro_nota == 'aprobado' ? 'selected' : ''; ?>>✅ Aprobado (10-17)</option>
                        <option value="reprobado" <?php echo $filtro_nota == 'reprobado' ? 'selected' : ''; ?>>❌ Reprobado (0-9)</option>
                    </optgroup>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">🔍 Buscar texto</label>
                <div class="input-group">
                    <input type="text" name="buscar_nota" class="form-control" placeholder="Estudiante, cédula..." value="<?php echo htmlspecialchars($buscar_nota); ?>">
                    <button type="submit" class="btn btn-dark"><i class="fas fa-search"></i></button>
                </div>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <?php if(!empty($filtro_categoria) || !empty($filtro_programa) || !empty($filtro_clase) || !empty($filtro_tipo_evaluacion) || !empty($filtro_anio) || !empty($filtro_lapso) || !empty($filtro_nota) || !empty($buscar_nota)): ?>
                    <a href="cargar_notas.php" class="btn btn-outline-danger w-100"><i class="fas fa-times"></i> Limpiar filtros</a>
                <?php endif; ?>
            </div>
        </form>
        
        <!-- Mostrar filtros activos -->
        <?php if(!empty($filtro_categoria) || !empty($filtro_programa) || !empty($filtro_clase) || !empty($filtro_tipo_evaluacion) || !empty($filtro_anio) || !empty($filtro_lapso) || !empty($filtro_nota)): ?>
        <div class="mt-3 pt-2 border-top">
            <small class="text-muted"><i class="fas fa-info-circle"></i> Filtros activos:</small>
            <?php if(!empty($filtro_categoria)): ?>
                <span class="filter-badge">📁 Categoría: <?php echo $filtro_categoria; ?></span>
            <?php endif; ?>
            <?php if(!empty($filtro_programa)): ?>
                <span class="filter-badge">🎵 Programa: <?php echo $filtro_programa; ?></span>
            <?php endif; ?>
            <?php if(!empty($filtro_clase)): ?>
                <span class="filter-badge">📚 Clase: <?php $cl = array_filter($clases, fn($c) => $c['id'] == $filtro_clase); $cl = reset($cl); echo $cl ? $cl['nombre_clase'] : $filtro_clase; ?></span>
            <?php endif; ?>
            <?php if(!empty($filtro_tipo_evaluacion)): ?>
                <span class="filter-badge">📝 Tipo: <?php echo $tipos_evaluacion[$filtro_tipo_evaluacion] ?? $filtro_tipo_evaluacion; ?></span>
            <?php endif; ?>
            <?php if(!empty($filtro_anio)): ?>
                <span class="filter-badge">📅 Año: <?php echo $filtro_anio; ?></span>
            <?php endif; ?>
            <?php if(!empty($filtro_lapso)): ?>
                <span class="filter-badge">📖 Lapso: <?php echo $filtro_lapso; ?></span>
            <?php endif; ?>
            <?php if(!empty($filtro_nota)): ?>
                <span class="filter-badge">⭐ Calificación: <?php 
                    if(isset($rangos_letras[$filtro_nota])) echo $rangos_letras[$filtro_nota]['label'];
                    elseif(isset($rangos_numericos[$filtro_nota])) echo $rangos_numericos[$filtro_nota]['label'];
                    else echo $filtro_nota;
                ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Formulario para registrar nota -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Registrar Nueva Evaluación</h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" class="row g-3">
                <input type="hidden" name="anio_escolar" value="<?php echo $filtro_anio; ?>">
                <input type="hidden" name="sistema_notas" id="sistema_notas" value="numerico">
                
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Estudiante <span class="text-danger">*</span></label>
                    <select name="estudiante_id" class="form-select" required>
                        <option value="">Seleccione un estudiante...</option>
                        <?php foreach($estudiantes as $e): ?>
                            <option value="<?php echo $e['id']; ?>"><?php echo htmlspecialchars($e['nombre_apellido']); ?> - <?php echo $e['ci'] ?: 'Sin CI'; ?> (<?php echo $e['programa']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tipo de Evaluación <span class="text-danger">*</span></label>
                    <select name="tipo_evaluacion" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <?php foreach($tipos_evaluacion as $key => $label): ?>
                            <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Lapso <span class="text-danger">*</span></label>
                    <select name="lapso" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <?php foreach($lapsos as $l): ?>
                            <option value="<?php echo $l; ?>"><?php echo $l; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Fecha <span class="text-danger">*</span></label>
                    <input type="date" name="fecha_evaluacion" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Clase (opcional)</label>
                    <select name="clase_id" class="form-select">
                        <option value="">Sin clase específica</option>
                        <?php foreach($clases as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nombre_clase']); ?> - <?php echo $c['profesor']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3" id="nota_numerica_div">
                    <label class="form-label fw-semibold">Nota (0-20) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="nota" class="form-control" min="0" max="20">
                </div>
                <div class="col-md-3" id="nota_letras_div" style="display: none;">
                    <label class="form-label fw-semibold">Calificación <span class="text-danger">*</span></label>
                    <select name="nota_letra" class="form-select">
                        <option value="A">⭐ A - Excelente (20-19)</option>
                        <option value="B">👍 B - Muy Bueno (18-16)</option>
                        <option value="C">👌 C - Bueno (15-14)</option>
                        <option value="D">📖 D - Regular (13-12)</option>
                        <option value="E">✅ E - Aprobado (11-10)</option>
                        <option value="F">❌ F - Reprobado (9-0)</option>
                    </select>
                </div>
                <div class="col-md-5" id="observaciones_div">
                    <label class="form-label fw-semibold">Observaciones</label>
                    <input type="text" name="observaciones" class="form-control" placeholder="Observaciones (opcional)">
                </div>
                <div class="col-12">
                    <button type="button" class="btn btn-outline-secondary btn-sm me-2" id="toggleNotasBtn">
                        <i class="fas fa-exchange-alt"></i> Cambiar a calificación por letras
                    </button>
                    <button type="submit" name="guardar_nota" class="btn btn-warning fw-bold px-4">
                        <i class="fas fa-save me-2"></i>Guardar Nota
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Historial de notas -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Historial de Notas</h5>
            <small><?php echo $filtro_anio; ?> <?php echo $filtro_lapso ? '- ' . $filtro_lapso : ''; ?> | Mostrando <?php echo count($lista_notas); ?> registros</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="tablaNotas">
                    <thead class="table-light">
                        <tr>
                            <th>Estudiante</th>
                            <th>Programa</th>
                            <th>Tipo</th>
                            <th>Clase</th>
                            <th>Lapso</th>
                            <th>Nota</th>
                            <th>Letra</th>
                            <th>Fecha</th>
                            <th>Observaciones</th>
                            <th class="text-end">Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($lista_notas)): ?>
                            <tr><td colspan="10" class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-2 d-block"></i>
                                No hay notas registradas con los filtros seleccionados
                            </td></tr>
                        <?php else: ?>
                            <?php foreach($lista_notas as $n): 
                                $nota_valor = floatval($n['nota']);
                                $nota_letra = numeroALetra($nota_valor);
                                if ($nota_valor >= 18) $nota_clase = 'nota-excelente';
                                elseif ($nota_valor >= 14) $nota_clase = 'nota-aprobado';
                                else $nota_clase = 'nota-reprobado';
                                $tipo_texto = $tipos_evaluacion[$n['tipo_evaluacion']] ?? $n['tipo_evaluacion'];
                                $es_iniciacion = ($n['programa'] === 'Iniciación');
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($n['nombre_apellido']); ?></strong><br><small class="text-muted"><?php echo $n['ci'] ?: ''; ?></small></td>
                                <td><?php echo $n['programa']; ?></td>
                                <td><?php echo $tipo_texto; ?></td>
                                <td><?php echo $n['nombre_clase'] ?: '---'; ?></td>
                                <td><span class="badge bg-secondary"><?php echo $n['lapso']; ?></span></td>
                                <td><span class="nota-badge <?php echo $nota_clase; ?>"><?php echo number_format($nota_valor, 1); ?></span></td>
                                <td><?php if($es_iniciacion): ?><span class="nota-badge nota-letra"><?php echo $nota_letra; ?></span><?php else: ?><span class="text-muted">---</span><?php endif; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($n['fecha_evaluacion'])); ?></td>
                                <td><?php echo htmlspecialchars($n['observaciones'] ?? '-'); ?></td>
                                <td class="text-end">
                                    <a href="?eliminar=<?php echo $n['id']; ?>&anio=<?php echo urlencode($filtro_anio); ?>&categoria=<?php echo urlencode($filtro_categoria); ?>&programa=<?php echo urlencode($filtro_programa); ?>&clase=<?php echo urlencode($filtro_clase); ?>&tipo_evaluacion=<?php echo urlencode($filtro_tipo_evaluacion); ?>&lapso=<?php echo urlencode($filtro_lapso); ?>&nota=<?php echo urlencode($filtro_nota); ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('¿Eliminar esta nota?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                  </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle entre notas numéricas y por letras
let modoLetras = false;
const toggleBtn = document.getElementById('toggleNotasBtn');
const notaNumericaDiv = document.getElementById('nota_numerica_div');
const notaLetrasDiv = document.getElementById('nota_letras_div');
const sistemaNotasInput = document.getElementById('sistema_notas');

toggleBtn.addEventListener('click', function() {
    modoLetras = !modoLetras;
    if (modoLetras) {
        notaNumericaDiv.style.display = 'none';
        notaLetrasDiv.style.display = 'block';
        toggleBtn.innerHTML = '<i class="fas fa-exchange-alt"></i> Cambiar a calificación numérica';
        toggleBtn.classList.remove('btn-outline-secondary');
        toggleBtn.classList.add('btn-letra');
        sistemaNotasInput.value = 'letras';
    } else {
        notaNumericaDiv.style.display = 'block';
        notaLetrasDiv.style.display = 'none';
        toggleBtn.innerHTML = '<i class="fas fa-exchange-alt"></i> Cambiar a calificación por letras';
        toggleBtn.classList.remove('btn-letra');
        toggleBtn.classList.add('btn-outline-secondary');
        sistemaNotasInput.value = 'numerico';
    }
});
</script>
</body>
</html>