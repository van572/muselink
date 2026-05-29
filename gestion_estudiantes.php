<?php
include 'auth.php';
if (!tienePermiso('estudiantes_editar') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';
include 'funciones.php';

$id = $_GET['id'] ?? null;
$accion = $_GET['accion'] ?? null;

// --- PROCESAMIENTO DE ESTADOS ---
if ($id && $accion) {
    try {
        $pdo->beginTransaction();
        $estado = '';
        $fecha_egreso = null;
        $motivo = null;

        switch($accion) {
            case 'inactivar': 
                $estado = 'inactivo'; 
                break;
            case 'activar':   
                $estado = 'activo'; 
                break;
            case 'egresar':   
                $estado = 'egresado'; 
                $fecha_egreso = date('Y-m-d'); 
                $motivo = $_GET['motivo'] ?? 'Graduación'; 
                break;
            case 'retirar':   
                $estado = 'retirado'; 
                $fecha_egreso = date('Y-m-d'); 
                $motivo = $_GET['motivo'] ?? 'Retiro voluntario'; 
                break;
        }

        if ($estado) {
            $stmt = $pdo->prepare("UPDATE estudiantes SET estado = ?, fecha_egreso = ?, motivo_egreso = ? WHERE id = ?");
            $stmt->execute([$estado, $fecha_egreso, $motivo, $id]);
            registrarLog($pdo, "Cambio de estado: Estudiante #$id a $estado", 'estudiantes', $id);
        }
        $pdo->commit();
        header("Location: gestion_estudiantes.php?estatus=$estado&msg=success");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: gestion_estudiantes.php?msg=error");
        exit;
    }
}

// --- FILTROS Y BÚSQUEDA ---
$filtro_estado = $_GET['estatus'] ?? 'activo';
$busqueda = $_GET['q'] ?? '';

$sql = "SELECT * FROM estudiantes WHERE estado = ?";
$params = [$filtro_estado];

if (!empty($busqueda)) {
    $sql .= " AND (nombre_apellido LIKE ? OR ci LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

$sql .= " ORDER BY nombre_apellido ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lista = $stmt->fetchAll();

// Función para formatear documento (definida localmente)
function formatearDocumentoLocal($tipo, $numero) {
    if (empty($numero)) return 'No registrado';
    $tipos = ['V' => 'V', 'E' => 'E', 'P' => 'P'];
    $tipo_texto = $tipos[$tipo] ?? 'V';
    return $tipo_texto . '-' . $numero;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Gestión de Estudiantes | Muselink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --muselink-blue: #1e40af; }
        body { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); font-family: 'Segoe UI', system-ui, sans-serif; min-height: 100vh; }
        .glass-header { background: white; border-bottom: 1px solid #e2e8f0; padding: 1.5rem 0; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.03); }
        .stats-card { border: none; border-radius: 16px; transition: 0.3s; background: white; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .table-container { background: white; border-radius: 20px; padding: 20px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); }
        .badge-activo { background: #dcfce7; color: #166534; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .badge-inactivo { background: #fef9c3; color: #854d0e; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .badge-egresado { background: #dbeafe; color: #1e40af; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .badge-retirado { background: #fee2e2; color: #991b1b; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .btn-action { border-radius: 10px; width: 35px; height: 35px; display: inline-flex; align-items: center; justify-content: center; margin: 0 2px; transition: all 0.2s; }
        .btn-action:hover { transform: translateY(-2px); }
        .avatar { width: 40px; height: 40px; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        .btn-group-filter .btn { border-radius: 30px; margin: 0 3px; padding: 8px 20px; }
        .btn-group-filter .btn.active { background: #2563eb; color: white; border-color: #2563eb; }
        @media (max-width: 768px) {
            .glass-header { padding: 1rem 0; }
            .btn-group-filter { display: flex; flex-wrap: wrap; gap: 5px; }
            .btn-group-filter .btn { padding: 5px 12px; font-size: 0.75rem; }
            .table-container { padding: 10px; }
            .btn-action { width: 28px; height: 28px; }
        }
    </style>
</head>
<body>

<div class="glass-header">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h2 class="fw-bold text-dark mb-0"><i class="fas fa-users-cog text-primary me-2"></i> Gestión de Estudiantes</h2>
            <p class="text-muted small mb-0">Control de estados, inscripciones y egresos</p>
        </div>
        <a href="registro.php" class="btn btn-primary px-4 py-2 shadow-sm rounded-pill">
            <i class="fas fa-user-plus me-2"></i> Nuevo Estudiante
        </a>
    </div>
</div>

<div class="container">
    <!-- BARRA DE FILTROS -->
    <div class="row mb-4">
        <div class="col-12 col-md-7 mb-2 mb-md-0">
            <div class="btn-group-filter d-flex flex-wrap gap-2">
                <a href="?estatus=activo" class="btn btn-outline-primary rounded-pill <?php echo $filtro_estado == 'activo' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i> Activos
                </a>
                <a href="?estatus=inactivo" class="btn btn-outline-warning rounded-pill <?php echo $filtro_estado == 'inactivo' ? 'active' : ''; ?>">
                    <i class="fas fa-pause-circle"></i> Inactivos
                </a>
                <a href="?estatus=egresado" class="btn btn-outline-info rounded-pill <?php echo $filtro_estado == 'egresado' ? 'active' : ''; ?>">
                    <i class="fas fa-graduation-cap"></i> Egresados
                </a>
                <a href="?estatus=retirado" class="btn btn-outline-danger rounded-pill <?php echo $filtro_estado == 'retirado' ? 'active' : ''; ?>">
                    <i class="fas fa-user-slash"></i> Retirados
                </a>
            </div>
        </div>
        <div class="col-12 col-md-5">
            <form class="d-flex gap-2">
                <input type="hidden" name="estatus" value="<?php echo $filtro_estado; ?>">
                <input type="text" name="q" class="form-control rounded-pill px-4" placeholder="Buscar por nombre o cédula..." value="<?php echo htmlspecialchars($busqueda); ?>">
                <button type="submit" class="btn btn-dark rounded-pill px-4"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>

    <!-- TABLA DE RESULTADOS -->
    <div class="table-container">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Estudiante</th>
                        <th>Identificación</th>
                        <th>Programa</th>
                        <th>Estatus</th>
                        <th>Último Cambio</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($lista)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                <p class="text-muted">No se encontraron estudiantes en esta categoría</p>
                                <a href="registro.php" class="btn btn-primary btn-sm">+ Registrar estudiante</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                    
                    <?php foreach($lista as $e): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar">
                                    <i class="fas fa-user text-secondary"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($e['nombre_apellido']); ?></div>
                                    <div class="small text-muted">ID: #<?php echo $e['id']; ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php 
                            $tipo = $e['tipo_documento'] ?? 'V';
                            $numero = $e['ci'] ?? '';
                            echo formatearDocumentoLocal($tipo, $numero);
                            ?>
                        </td>
                        <td><span class="text-primary fw-medium"><?php echo htmlspecialchars($e['programa'] ?? 'Sin programa'); ?></span><?php if(!empty($e['agrupacion'])): ?><br><small class="text-muted"><i class="fas fa-guitar me-1"></i><?php echo htmlspecialchars($e['agrupacion']); ?></small><?php endif; ?></td>
                        <td>
                            <?php
                            $estado_clase = '';
                            $estado_texto = '';
                            switch($e['estado']) {
                                case 'activo': $estado_clase = 'badge-activo'; $estado_texto = 'ACTIVO'; break;
                                case 'inactivo': $estado_clase = 'badge-inactivo'; $estado_texto = 'INACTIVO'; break;
                                case 'egresado': $estado_clase = 'badge-egresado'; $estado_texto = 'EGRESADO'; break;
                                case 'retirado': $estado_clase = 'badge-retirado'; $estado_texto = 'RETIRADO'; break;
                                default: $estado_clase = 'badge-activo'; $estado_texto = 'ACTIVO';
                            }
                            ?>
                            <span class="<?php echo $estado_clase; ?>"><?php echo $estado_texto; ?></span>
                        </td>
                        <td class="small">
                            <?php echo $e['fecha_egreso'] ? '<i class="far fa-calendar-alt me-1"></i>' . date('d/m/Y', strtotime($e['fecha_egreso'])) : '<span class="text-muted">---</span>'; ?>
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <a href="consultar.php?id=<?php echo $e['id']; ?>" class="btn btn-action btn-outline-info" title="Ver">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?php echo $e['id']; ?>" class="btn btn-action btn-outline-primary" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <?php if($e['estado'] == 'activo'): ?>
                                    <button onclick="confirmarEstado(<?php echo $e['id']; ?>, 'inactivar', 'inactivar')" class="btn btn-action btn-outline-warning" title="Inactivar">
                                        <i class="fas fa-pause"></i>
                                    </button>
                                    <button onclick="formEgreso(<?php echo $e['id']; ?>, 'egresar')" class="btn btn-action btn-outline-success" title="Egresar">
                                        <i class="fas fa-graduation-cap"></i>
                                    </button>
                                    <button onclick="formEgreso(<?php echo $e['id']; ?>, 'retirar')" class="btn btn-action btn-outline-danger" title="Retirar">
                                        <i class="fas fa-user-slash"></i>
                                    </button>
                                <?php elseif($e['estado'] == 'inactivo'): ?>
                                    <button onclick="confirmarEstado(<?php echo $e['id']; ?>, 'activar', 'reactivar')" class="btn btn-action btn-outline-success" title="Reactivar">
                                        <i class="fas fa-play"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="mt-4 text-center">
        <a href="index.php" class="btn btn-link text-secondary">
            <i class="fas fa-chevron-left"></i> Volver al Inicio
        </a>
    </div>
</div>

<script>
// Mensaje de éxito/error
const urlParams = new URLSearchParams(window.location.search);
if(urlParams.get('msg') === 'success') {
    Swal.fire({ 
        icon: 'success', 
        title: '¡Hecho!', 
        text: 'El estado del estudiante ha sido actualizado.', 
        timer: 2000, 
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    });
}

function confirmarEstado(id, accion, texto) {
    const mensaje = accion === 'activar' ? 'reactivar' : accion;
    Swal.fire({
        title: '¿Estás seguro?',
        text: `¿Deseas ${mensaje} a este estudiante?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, proceder',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `?id=${id}&accion=${accion}`;
        }
    });
}

function formEgreso(id, accion) {
    const titulo = accion === 'egresar' ? '🎓 Graduación de Estudiante' : '📋 Retiro Administrativo';
    const mensaje = accion === 'egresar' ? 'Especifique el motivo de la graduación:' : 'Especifique el motivo del retiro:';
    const placeholder = accion === 'egresar' ? 'Ej: Culminación de estudios, Traslado...' : 'Ej: Retiro voluntario, Inasistencia...';
    
    Swal.fire({
        title: titulo,
        text: mensaje,
        input: 'textarea',
        inputPlaceholder: placeholder,
        showCancelButton: true,
        confirmButtonText: 'Guardar cambios',
        cancelButtonText: 'Cancelar',
        inputValidator: (value) => {
            if (!value) {
                return '¡El motivo es obligatorio!';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `?id=${id}&accion=${accion}&motivo=${encodeURIComponent(result.value)}`;
        }
    });
}
</script>
</body>
</html>