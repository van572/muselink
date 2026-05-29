<?php
include 'auth.php';
permitirSoloLectura();
include 'db.php';
include 'funciones.php';

$id = $_GET['id'] ?? null;
if (!$id) { 
    header("Location: index.php"); 
    exit; 
}

// Obtener todos los datos del estudiante
$stmt = $pdo->prepare("SELECT e.*, 
                       m.nombre_apellido as m_nom, m.ci as m_ci, m.telf_movil as m_mov, m.telf_fijo as m_fix, m.email as m_em, m.fecha_nacimiento as m_fn, m.direccion as m_dir,
                       p.nombre_apellido as p_nom, p.ci as p_ci, p.telf_movil as p_mov, p.telf_fijo as p_fix, p.email as p_em, p.fecha_nacimiento as p_fn, p.direccion as p_dir,
                       l.nombre_apellido as l_nom, l.ci as l_ci, l.telf_movil as l_mov, l.telf_fijo as l_fix, l.email as l_em, l.fecha_nacimiento as l_fn, l.direccion as l_dir
                       FROM estudiantes e 
                       LEFT JOIN representantes m ON e.id_madre = m.id 
                       LEFT JOIN representantes p ON e.id_padre = p.id 
                       LEFT JOIN representantes l ON e.id_legal = l.id 
                       WHERE e.id = ?");
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    header("Location: index.php");
    exit;
}

// Obtener clases del estudiante
$clases = $pdo->prepare("
    SELECT c.*, ic.fecha_inscripcion, ic.estado
    FROM inscripciones_clases ic
    JOIN clases c ON ic.clase_id = c.id
    WHERE ic.estudiante_id = ? AND ic.estado = 'activo'
    ORDER BY c.dia_semana, c.hora_inicio
");
$clases->execute([$id]);
$clases_inscritas = $clases->fetchAll();

// Obtener evaluaciones del estudiante
$evaluaciones = $pdo->prepare("
    SELECT * FROM evaluaciones 
    WHERE estudiante_id = ? 
    ORDER BY fecha_evaluacion DESC 
    LIMIT 10
");
$evaluaciones->execute([$id]);
$notas = $evaluaciones->fetchAll();

// Calcular edad
function calcularEdad($fecha_nacimiento) {
    $hoy = new DateTime();
    $fn = new DateTime($fecha_nacimiento);
    $edad = $hoy->diff($fn);
    return $edad->y;
}

$edad = calcularEdad($data['fecha_nacimiento']);
$documentos = $data['documentos'] ? json_decode($data['documentos'], true) : [];

// Determinar clase de nota
function getNotaClase($nota) {
    if ($nota >= 18) return ['clase' => 'excelente', 'texto' => 'Excelente'];
    if ($nota >= 16) return ['clase' => 'muy-bueno', 'texto' => 'Muy Bueno'];
    if ($nota >= 14) return ['clase' => 'bueno', 'texto' => 'Bueno'];
    if ($nota >= 10) return ['clase' => 'aprobado', 'texto' => 'Aprobado'];
    return ['clase' => 'reprobado', 'texto' => 'Reprobado'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Muselink | Ficha del Estudiante</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary: #2563eb; --success: #22c55e; --danger: #ef4444; --warning: #f59e0b; --info: #3b82f6; }
        body { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); min-height: 100vh; font-family: 'Segoe UI', system-ui, sans-serif; padding: 40px 0; }
        .card { border: none; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); transition: transform 0.2s; overflow: hidden; margin-bottom: 25px; }
        .card-header { background: linear-gradient(135deg, var(--primary), #1e40af); color: white; padding: 20px 25px; border: none; }
        .section-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 1.25rem; padding-bottom: 0.5rem; border-bottom: 2px solid #e2e8f0; color: var(--primary); }
        .info-row { display: flex; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
        .info-label { width: 140px; font-weight: 600; color: #475569; }
        .info-value { flex: 1; color: #1e293b; }
        .foto-perfil { width: 150px; height: 150px; object-fit: cover; border-radius: 50%; border: 4px solid white; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-top: -40px; background: white; }
        .badge-edad { background: var(--primary); color: white; padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; }
        .medicas-card { background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 16px; padding: 15px; }
        .documento-item { display: inline-block; margin: 5px; padding: 8px 15px; background: #e2e8f0; border-radius: 25px; font-size: 0.8rem; transition: all 0.2s; }
        .documento-item:hover { background: #cbd5e1; transform: translateY(-2px); }
        .nota-card { text-align: center; padding: 10px; border-radius: 12px; margin-bottom: 10px; }
        .nota-excelente { background: #10b981; color: white; }
        .nota-muy-bueno { background: #3b82f6; color: white; }
        .nota-bueno { background: #8b5cf6; color: white; }
        .nota-aprobado { background: #f59e0b; color: white; }
        .nota-reprobado { background: #ef4444; color: white; }
        .clase-item { padding: 10px; border-radius: 12px; margin-bottom: 10px; border: 1px solid #e2e8f0; transition: all 0.2s; }
        .clase-item:hover { background: #f8fafc; border-color: var(--primary); }
        @media (max-width: 768px) {
            body { padding: 20px 0; }
            .info-row { flex-direction: column; }
            .info-label { width: 100%; margin-bottom: 5px; }
            .foto-perfil { width: 100px; height: 100px; margin-top: -30px; }
            .card-header { padding: 15px; }
        }
        @media print {
            body { background: white; padding: 0; }
            .no-print { display: none; }
            .card { box-shadow: none; border: 1px solid #ddd; }
            .btn, .acciones-print { display: none; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            
            <!-- Acciones superiores (no se imprimen) -->
            <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
                <div>
                    <?php if(tienePermiso('estudiantes_editar')): ?>
                        <a href="edit.php?id=<?php echo $id; ?>" class="btn btn-primary">
                            <i class="fas fa-edit"></i> Editar
                        </a>
                    <?php endif; ?>
                    <button onclick="window.print()" class="btn btn-info">
                        <i class="fas fa-print"></i> Imprimir
                    </button>
                </div>
            </div>

            <!-- Tarjeta principal -->
            <div class="card">
                <div class="card-header text-center">
                    <h3 class="mb-0">
                        <i class="fas fa-user-graduate"></i> Ficha del Estudiante
                    </h3>
                    <p class="mb-0 mt-2 opacity-75">Información académica y personal</p>
                </div>
                
                <div class="card-body p-4">
                    
                    <!-- Foto y nombre -->
                    <div class="text-center mb-4">
                        <?php if($data['foto'] && file_exists('uploads/fotos/' . $data['foto'])): ?>
                            <img src="uploads/fotos/<?php echo $data['foto']; ?>" class="foto-perfil" alt="Foto">
                        <?php else: ?>
                            <div class="foto-perfil d-flex align-items-center justify-content-center bg-light" style="font-size: 60px;">
                                <i class="fas fa-user-graduate text-muted"></i>
                            </div>
                        <?php endif; ?>
                        <h2 class="mt-3 mb-1"><?php echo htmlspecialchars($data['nombre_apellido']); ?></h2>
                        <span class="badge-edag"><i class="fas fa-calendar-alt"></i> <?php echo $edad; ?> años</span>
                        <span class="badge bg-info ms-2">ID: #<?php echo $id; ?></span>
                    </div>

                    <!-- DATOS PERSONALES -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="section-title">
                                <i class="fas fa-id-card"></i> Datos Personales
                            </div>
                            <div class="info-row">
                                <div class="info-label"><i class="fas fa-id-card"></i> Cédula:</div>
                                <div class="info-value"><?php echo $data['ci'] ?: 'No registrada'; ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label"><i class="fas fa-calendar"></i> Fecha Nac.:</div>
                                <div class="info-value"><?php echo date('d/m/Y', strtotime($data['fecha_nacimiento'])); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label"><i class="fas fa-map-marker-alt"></i> Dirección:</div>
                                <div class="info-value"><?php echo htmlspecialchars($data['direccion']) ?: 'No registrada'; ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="section-title">
                                <i class="fas fa-music"></i> Información Académica
                            </div>
                            <div class="info-row">
                                <div class="info-label"><i class="fas fa-music"></i> Programa:</div>
                                <div class="info-value"><?php echo htmlspecialchars($data['programa'] ?? 'Sin programa'); ?></div>
                            </div>
                            <?php if(!empty($data['agrupacion'])): ?>
                            <div class="info-row">
                                <div class="info-label"><i class="fas fa-guitar"></i> Instrumento:</div>
                                <div class="info-value">
                                    <?php 
                                    $icono_inst = '🎵';
                                    switch($data['agrupacion']) {
                                        case 'Coral': $icono_inst = '🎤'; break;
                                        case 'Violin': case 'Viola': case 'Violonchelo': case 'Contrabajo': $icono_inst = '🎻'; break;
                                        case 'Flauta Transversa': case 'Oboe': case 'Clarinete': case 'Fagot': case 'Saxo': $icono_inst = '🎷'; break;
                                        case 'Trompeta': case 'Corno': case 'Trombon': case 'Tuba': $icono_inst = '🎺'; break;
                                        case 'Percusion': $icono_inst = '🥁'; break;
                                        case 'Piano': $icono_inst = '🎹'; break;
                                        case 'Cuatro': case 'Guitarra': case 'Mandolina': case 'Bandola': case 'Arpa': $icono_inst = '🎸'; break;
                                    }
                                    echo $icono_inst . ' ' . htmlspecialchars($data['agrupacion']); 
                                    ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="info-row">
                                <div class="info-label"><i class="fas fa-file-signature"></i> Rep. Principal:</div>
                                <div class="info-value">
                                    <?php 
                                    $rep_icono = '';
                                    switch($data['rep_principal']) {
                                        case 'Madre': $rep_icono = '👩'; break;
                                        case 'Padre': $rep_icono = '👨'; break;
                                        case 'Legal': $rep_icono = '⚖️'; break;
                                        default: $rep_icono = '📋';
                                    }
                                    echo $rep_icono . ' ' . htmlspecialchars($data['rep_principal']); 
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CONDICIONES MÉDICAS -->
                    <?php if(!empty($data['condiciones_medicas'])): ?>
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="section-title">
                                <i class="fas fa-notes-medical"></i> Condiciones Médicas
                            </div>
                            <div class="medicas-card">
                                <i class="fas fa-heartbeat text-danger me-2"></i>
                                <?php echo nl2br(htmlspecialchars($data['condiciones_medicas'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- REPRESENTANTES -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="section-title">
                                <i class="fas fa-users"></i> Representantes
                            </div>
                        </div>
                        
                        <!-- Madre -->
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <h6 class="text-danger mb-3"><i class="fas fa-female"></i> Madre</h6>
                                    <?php if(!empty($data['m_nom'])): ?>
                                        <p class="mb-1"><strong><?php echo htmlspecialchars($data['m_nom']); ?></strong></p>
                                        <p class="mb-1 small"><i class="fas fa-id-card"></i> CI: <?php echo $data['m_ci'] ?: 'N/A'; ?></p>
                                        <p class="mb-1 small"><i class="fas fa-phone"></i> <?php echo $data['m_mov'] ?: 'N/A'; ?></p>
                                        <p class="mb-0 small"><i class="fas fa-envelope"></i> <?php echo $data['m_em'] ?: 'N/A'; ?></p>
                                    <?php else: ?>
                                        <p class="text-muted">No registrada</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Padre -->
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <h6 class="text-success mb-3"><i class="fas fa-male"></i> Padre</h6>
                                    <?php if(!empty($data['p_nom'])): ?>
                                        <p class="mb-1"><strong><?php echo htmlspecialchars($data['p_nom']); ?></strong></p>
                                        <p class="mb-1 small"><i class="fas fa-id-card"></i> CI: <?php echo $data['p_ci'] ?: 'N/A'; ?></p>
                                        <p class="mb-1 small"><i class="fas fa-phone"></i> <?php echo $data['p_mov'] ?: 'N/A'; ?></p>
                                        <p class="mb-0 small"><i class="fas fa-envelope"></i> <?php echo $data['p_em'] ?: 'N/A'; ?></p>
                                    <?php else: ?>
                                        <p class="text-muted">No registrado</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Representante Legal -->
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <h6 class="text-warning mb-3"><i class="fas fa-gavel"></i> Representante Legal</h6>
                                    <?php if(!empty($data['l_nom'])): ?>
                                        <p class="mb-1"><strong><?php echo htmlspecialchars($data['l_nom']); ?></strong></p>
                                        <p class="mb-1 small"><i class="fas fa-id-card"></i> CI: <?php echo $data['l_ci'] ?: 'N/A'; ?></p>
                                        <p class="mb-1 small"><i class="fas fa-phone"></i> <?php echo $data['l_mov'] ?: 'N/A'; ?></p>
                                        <p class="mb-0 small"><i class="fas fa-envelope"></i> <?php echo $data['l_em'] ?: 'N/A'; ?></p>
                                    <?php else: ?>
                                        <p class="text-muted">No registrado</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CLASES INSCRITAS -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="section-title">
                                <i class="fas fa-calendar-alt"></i> Clases Inscritas
                            </div>
                            <?php if(count($clases_inscritas) > 0): ?>
                                <div class="row">
                                    <?php foreach($clases_inscritas as $clase): ?>
                                    <div class="col-md-6">
                                        <div class="clase-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($clase['nombre_clase']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-chalkboard-user"></i> <?php echo htmlspecialchars($clase['profesor']); ?>
                                                    </small>
                                                </div>
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($clase['tipo_clase']); ?></span>
                                            </div>
                                            <div class="mt-2 small">
                                                <i class="fas fa-calendar"></i> <?php echo $clase['dia_semana']; ?> 
                                                <?php echo substr($clase['hora_inicio'], 0, 5); ?> - <?php echo substr($clase['hora_fin'], 0, 5); ?>
                                                <br>
                                                <i class="fas fa-door-open"></i> Aula: <?php echo htmlspecialchars($clase['aula']) ?: 'Por definir'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info text-center">
                                    <i class="fas fa-info-circle"></i> No está inscrito en ninguna clase actualmente
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- EVALUACIONES / NOTAS -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="section-title">
                                <i class="fas fa-star"></i> Historial de Evaluaciones
                            </div>
                            <?php if(count($notas) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Tipo</th>
                                                <th>Nota</th>
                                                <th>Observaciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($notas as $nota): 
                                                $nota_info = getNotaClase(floatval($nota['nota']));
                                            ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($nota['fecha_evaluacion'])); ?></td>
                                                <td>
                                                    <?php
                                                    $tipo_texto = '';
                                                    switch($nota['tipo_evaluacion']) {
                                                        case 'clase_individual': $tipo_texto = '🎵 Clase Individual'; break;
                                                        case 'recital': $tipo_texto = '🎤 Recital'; break;
                                                        case 'lenguaje_musical': $tipo_texto = '📖 Lenguaje Musical'; break;
                                                        default: $tipo_texto = $nota['tipo_evaluacion'];
                                                    }
                                                    echo $tipo_texto;
                                                    ?>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo 'nota-' . $nota_info['clase']; ?>" style="padding: 5px 12px; border-radius: 20px;">
                                                        <?php echo number_format($nota['nota'], 1); ?> / 20
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($nota['observaciones'] ?? '-'); ?> </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-secondary text-center">
                                    <i class="fas fa-chart-line"></i> No hay evaluaciones registradas aún
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- DOCUMENTOS ADJUNTOS -->
                    <?php if(!empty($documentos)): ?>
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="section-title">
                                <i class="fas fa-paperclip"></i> Documentos Adjuntos
                            </div>
                            <div>
                                <?php foreach($documentos as $doc): ?>
                                <a href="uploads/documentos/<?php echo $doc; ?>" target="_blank" class="documento-item text-decoration-none">
                                    <i class="fas fa-file-alt"></i> <?php echo htmlspecialchars($doc); ?>
                                    <i class="fas fa-external-link-alt ms-1 small"></i>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- ACCIONES ADICIONALES -->
                    <div class="row mt-4 no-print">
                        <div class="col-12 text-center">
                            <hr>
                            <div class="d-flex justify-content-center gap-3 flex-wrap">
                                <?php if(tienePermiso('estudiantes_editar')): ?>
                                    <a href="edit.php?id=<?php echo $id; ?>" class="btn btn-primary">
                                        <i class="fas fa-edit"></i> Editar estudiante
                                    </a>
                                <?php endif; ?>
                                <?php if(tienePermiso('notas_cargar')): ?>
                                    <a href="cargar_notas.php?estudiante=<?php echo $id; ?>" class="btn btn-warning">
                                        <i class="fas fa-star"></i> Agregar evaluación
                                    </a>
                                <?php endif; ?>
                                <?php if(tienePermiso('clases_gestionar')): ?>
                                    <a href="inscribir_estudiante.php?estudiante=<?php echo $id; ?>" class="btn btn-info">
                                        <i class="fas fa-calendar-plus"></i> Inscribir a clase
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Información de auditoría -->
                    <div class="row mt-4 no-print">
                        <div class="col-12 text-center small text-muted">
                            <hr>
                            <i class="fas fa-clock"></i> Ficha generada el: <?php echo date('d/m/Y H:i:s'); ?>
                            <br>
                            <i class="fas fa-database"></i> Registro ID: #<?php echo $id; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Tooltips
document.querySelectorAll('[title]').forEach(el => {
    el.addEventListener('mouseenter', function(e) {
        // Mostrar tooltip simple
    });
});

// Confirmación para acciones
function confirmarAccion(mensaje, url) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: mensaje,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Sí, continuar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = url;
        }
    });
    return false;
}
</script>
</body>
</html>