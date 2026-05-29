<?php
include 'auth.php';
if (!tienePermiso('instrumentos_asignar') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';
include 'funciones.php';

$instrumento_id = $_GET['id'] ?? null;
$search_estudiante = $_GET['search_estudiante'] ?? '';
$mensaje = "";
$mensaje_tipo = "";

if (!$instrumento_id) {
    header("Location: gestion_instrumentos.php");
    exit;
}

// Obtener datos del instrumento
$stmt = $pdo->prepare("SELECT * FROM instrumentos WHERE id = ?");
$stmt->execute([$instrumento_id]);
$instrumento = $stmt->fetch();

if (!$instrumento) {
    header("Location: gestion_instrumentos.php");
    exit;
}

// Procesar asignación
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['asignar'])) {
    try {
        $estudiante_id = $_POST['estudiante_id'];
        $fecha_asignacion = $_POST['fecha_asignacion'];
        $fecha_devolucion_estimada = !empty($_POST['fecha_devolucion_estimada']) ? $_POST['fecha_devolucion_estimada'] : null;
        $observaciones = trim($_POST['observaciones']);
        
        $check = $pdo->prepare("SELECT id FROM asignaciones_instrumentos WHERE instrumento_id = ? AND estado_asignacion = 'activo'");
        $check->execute([$instrumento_id]);
        if ($check->fetch()) {
            $mensaje = "❌ Este instrumento ya está asignado a otro estudiante";
            $mensaje_tipo = "error";
        } else {
            $stmt = $pdo->prepare("INSERT INTO asignaciones_instrumentos (instrumento_id, estudiante_id, fecha_asignacion, fecha_devolucion_estimada, observaciones, estado_asignacion) VALUES (?, ?, ?, ?, ?, 'activo')");
            $stmt->execute([$instrumento_id, $estudiante_id, $fecha_asignacion, $fecha_devolucion_estimada, $observaciones]);
            
            $pdo->prepare("UPDATE instrumentos SET estado = 'asignado' WHERE id = ?")->execute([$instrumento_id]);
            
            $stmt = $pdo->prepare("SELECT nombre_apellido FROM estudiantes WHERE id = ?");
            $stmt->execute([$estudiante_id]);
            $estudiante = $stmt->fetch();
            
            registrarLog($pdo, "asignó instrumento {$instrumento['nombre']} (INV: {$instrumento['numero_inventario']}) a {$estudiante['nombre_apellido']}", 'asignaciones_instrumentos', $pdo->lastInsertId());
            
            header("Location: gestion_instrumentos.php?msg=ok");
            exit;
        }
    } catch (Exception $e) {
        $mensaje = "❌ Error: " . $e->getMessage();
        $mensaje_tipo = "error";
    }
}

// Listar estudiantes activos con filtro de búsqueda
$estudiantes_sql = "SELECT id, nombre_apellido, ci, programa FROM estudiantes WHERE estado = 'activo'";
$estudiantes_params = [];

if (!empty($search_estudiante)) {
    $estudiantes_sql .= " AND (nombre_apellido LIKE ? OR ci LIKE ?)";
    $estudiantes_params[] = "%$search_estudiante%";
    $estudiantes_params[] = "%$search_estudiante%";
}
$estudiantes_sql .= " ORDER BY nombre_apellido";
$stmt = $pdo->prepare($estudiantes_sql);
$stmt->execute($estudiantes_params);
$estudiantes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asignar Instrumento | Muselink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #f8fafc, #e2e8f0); padding: 40px 0; font-family: 'Inter', sans-serif; }
        .card { border: none; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); overflow: hidden; }
        .card-header { background: linear-gradient(135deg, #2563eb, #1e40af); color: white; padding: 20px 24px; }
        .instrumento-info { background: #f8fafc; border-radius: 16px; padding: 20px; margin-bottom: 28px; border: 1px solid #e2e8f0; }
        .info-label { font-weight: 600; color: #475569; width: 140px; display: inline-block; }
        .required-label::after { content: " *"; color: #ef4444; }
        .search-box { position: relative; }
        .search-results { position: absolute; top: 100%; left: 0; right: 0; background: white; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); z-index: 1000; max-height: 300px; overflow-y: auto; display: none; }
        .search-result-item { padding: 12px 16px; cursor: pointer; border-bottom: 1px solid #e2e8f0; transition: background 0.2s; }
        .search-result-item:hover { background: #f1f5f9; }
        @media (max-width: 768px) { body { padding: 20px 0; } .info-label { width: 100%; display: block; margin-bottom: 4px; } }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0"><i class="fas fa-handshake me-2"></i>Asignar Instrumento</h4>
                    <p class="mb-0 mt-1 small opacity-75">Registre la entrega del instrumento al estudiante</p>
                </div>
                <div class="card-body p-4">
                    
                    <?php if($mensaje): ?>
                        <div class="alert alert-<?php echo $mensaje_tipo; ?> alert-dismissible fade show">
                            <i class="fas fa-<?php echo $mensaje_tipo == 'error' ? 'exclamation-circle' : 'check-circle'; ?> me-2"></i>
                            <?php echo $mensaje; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Información del instrumento -->
                    <div class="instrumento-info">
                        <h6 class="fw-semibold text-primary mb-3"><i class="fas fa-info-circle me-1"></i>Información del Instrumento</h6>
                        <div class="row">
                            <div class="col-md-6 mb-2"><span class="info-label"><i class="fas fa-hashtag me-1"></i>N° Inventario:</span> <strong><?php echo htmlspecialchars($instrumento['numero_inventario']); ?></strong></div>
                            <div class="col-md-6 mb-2"><span class="info-label"><i class="fas fa-guitar me-1"></i>Instrumento:</span> <strong><?php echo htmlspecialchars($instrumento['nombre']); ?></strong></div>
                            <div class="col-md-6 mb-2"><span class="info-label"><i class="fas fa-tag me-1"></i>Marca:</span> <?php echo htmlspecialchars($instrumento['marca'] ?: '—'); ?></div>
                            <div class="col-md-6 mb-2"><span class="info-label"><i class="fas fa-microchip me-1"></i>Modelo:</span> <?php echo htmlspecialchars($instrumento['modelo'] ?: '—'); ?></div>
                            <div class="col-md-6"><span class="info-label"><i class="fas fa-barcode me-1"></i>Serial:</span> <?php echo htmlspecialchars($instrumento['serial'] ?: '—'); ?></div>
                        </div>
                    </div>

                    <!-- Formulario de asignación -->
                    <form method="POST" id="asignacionForm">
                        <div class="mb-4">
                            <label class="form-label fw-semibold required-label"><i class="fas fa-user-graduate me-1"></i>Seleccionar Estudiante</label>
                            
                            <!-- Buscador con resultados en tiempo real -->
                            <div class="search-box">
                                <input type="text" id="search_estudiante_input" class="form-control" placeholder="Buscar por nombre o cédula..." autocomplete="off" value="<?php echo htmlspecialchars($search_estudiante); ?>" style="border-radius: 12px;">
                                <input type="hidden" name="estudiante_id" id="estudiante_id">
                                <div id="search_results" class="search-results"></div>
                            </div>
                            <div id="selected_estudiante" class="mt-2"></div>
                            
                            <?php if(empty($estudiantes)): ?>
                                <small class="text-danger d-block mt-1">No hay estudiantes activos registrados. <a href="registro.php">Registre un estudiante</a> primero.</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><i class="fas fa-calendar-alt me-1"></i>Fecha de Asignación</label>
                                <input type="date" name="fecha_asignacion" class="form-control" value="<?php echo date('Y-m-d'); ?>" required style="border-radius: 12px;">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold"><i class="fas fa-calendar-check me-1"></i>Fecha Estimada de Devolución</label>
                                <input type="date" name="fecha_devolucion_estimada" class="form-control" value="<?php echo date('Y-m-d', strtotime('+3 months')); ?>" style="border-radius: 12px;">
                                <small class="text-muted">Fecha prevista para la devolución</small>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><i class="fas fa-clipboard-list me-1"></i>Observaciones / Condiciones</label>
                            <textarea name="observaciones" class="form-control" rows="3" placeholder="Ej: Instrumento en buen estado, requiere cambio de cuerdas, presenta detalles estéticos..." style="border-radius: 12px;"></textarea>
                            <small class="text-muted">Describa el estado del instrumento al momento de la entrega</small>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="gestion_instrumentos.php" class="btn btn-outline-secondary px-4">Cancelar</a>
                            <button type="submit" name="asignar" class="btn btn-primary px-4" id="btnAsignar" disabled>
                                <i class="fas fa-save me-1"></i>Asignar Instrumento
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Nota informativa -->
            <div class="alert alert-info mt-3 small">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Nota:</strong> Una vez asignado, el instrumento cambiará automáticamente a estado "Asignado" y no podrá ser asignado a otro estudiante hasta que sea devuelto.
            </div>
        </div>
    </div>
</div>

<script>
// Búsqueda de estudiantes en tiempo real
const searchInput = document.getElementById('search_estudiante_input');
const resultsDiv = document.getElementById('search_results');
const estudianteIdInput = document.getElementById('estudiante_id');
const selectedDiv = document.getElementById('selected_estudiante');
const btnAsignar = document.getElementById('btnAsignar');

let searchTimeout;

searchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const query = this.value.trim();
    
    if (query.length < 2) {
        resultsDiv.style.display = 'none';
        return;
    }
    
    searchTimeout = setTimeout(() => {
        fetch(`buscar_estudiante_ajax.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    resultsDiv.innerHTML = data.map(est => `
                        <div class="search-result-item" onclick="seleccionarEstudiante(${est.id}, '${est.nombre_apellido}', '${est.ci}', '${est.programa}')">
                            <div class="fw-semibold">${est.nombre_apellido}</div>
                            <div class="small text-muted">CI: ${est.ci || 'N/A'} | ${est.programa}</div>
                        </div>
                    `).join('');
                    resultsDiv.style.display = 'block';
                } else {
                    resultsDiv.innerHTML = '<div class="search-result-item text-muted">No se encontraron estudiantes</div>';
                    resultsDiv.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                resultsDiv.innerHTML = '<div class="search-result-item text-danger">Error al buscar</div>';
                resultsDiv.style.display = 'block';
            });
    }, 300);
});

function seleccionarEstudiante(id, nombre, ci, programa) {
    estudianteIdInput.value = id;
    searchInput.value = nombre;
    selectedDiv.innerHTML = `
        <div class="alert alert-success mt-2 py-2">
            <i class="fas fa-check-circle me-1"></i>
            <strong>${nombre}</strong> seleccionado<br>
            <small>CI: ${ci || 'N/A'} | ${programa}</small>
        </div>
    `;
    resultsDiv.style.display = 'none';
    btnAsignar.disabled = false;
}

// Cerrar resultados al hacer clic fuera
document.addEventListener('click', function(e) {
    if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
        resultsDiv.style.display = 'none';
    }
});

// Pre-seleccionar si hay búsqueda por URL
<?php if(!empty($search_estudiante) && count($estudiantes) == 1): ?>
    <?php $est = $estudiantes[0]; ?>
    seleccionarEstudiante(<?php echo $est['id']; ?>, '<?php echo addslashes($est['nombre_apellido']); ?>', '<?php echo $est['ci']; ?>', '<?php echo addslashes($est['programa']); ?>');
<?php endif; ?>
</script>
</body>
</html>