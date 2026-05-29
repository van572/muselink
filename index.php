<?php 
include 'auth.php';
permitirSoloLectura();
include 'db.php';
include 'funciones.php';

// Obtener parámetros con validación
$search = trim($_GET['q'] ?? '');
$filtro = $_GET['filtro'] ?? 'nombre_apellido';
$programa_filtro = $_GET['programa'] ?? '';
$estado_filtro = $_GET['estatus'] ?? 'todos';
$puedeEscribir = tieneAccesoEscritura();

// Validar filtros
if (!in_array($filtro, ['nombre_apellido', 'ci'])) $filtro = 'nombre_apellido';
$estados_validos = ['todos', 'activo', 'inactivo', 'egresado', 'retirado'];
if (!in_array($estado_filtro, $estados_validos)) $estado_filtro = 'todos';

// Construir consulta WHERE
$where_conditions = [];
$params = [];

if ($estado_filtro !== 'todos') {
    if ($estado_filtro === 'inactivo') {
        $where_conditions[] = "e.estado IN ('inactivo', 'retirado')";
    } else {
        $where_conditions[] = "e.estado = ?";
        $params[] = $estado_filtro;
    }
}

if (!empty($search)) {
    if ($filtro == 'ci') {
        $search_clean = preg_replace('/[^0-9]/', '', $search);
        if (!empty($search_clean)) {
            $where_conditions[] = "e.ci LIKE ?";
            $params[] = "%$search_clean%";
        }
    } else {
        $where_conditions[] = "e.nombre_apellido LIKE ?";
        $params[] = "%$search%";
    }
}

if (!empty($programa_filtro)) {
    $where_conditions[] = "e.programa = ?";
    $params[] = $programa_filtro;
}

$where_sql = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "WHERE 1=1";

try {
    $sql = "SELECT e.*, m.nombre_apellido as madre, p.nombre_apellido as padre
            FROM estudiantes e
            LEFT JOIN representantes m ON e.id_madre = m.id
            LEFT JOIN representantes p ON e.id_padre = p.id
            $where_sql
            ORDER BY FIELD(e.estado, 'activo', 'inactivo', 'retirado', 'egresado'), e.nombre_apellido";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $estudiantes = []; }

// Estadísticas
try {
    $total_activos = $pdo->query("SELECT COUNT(*) FROM estudiantes WHERE estado = 'activo'")->fetchColumn();
    $total_inactivos = $pdo->query("SELECT COUNT(*) FROM estudiantes WHERE estado IN ('inactivo', 'retirado')")->fetchColumn();
    $total_egresados = $pdo->query("SELECT COUNT(*) FROM estudiantes WHERE estado = 'egresado'")->fetchColumn();
    $total_estudiantes = $total_activos + $total_inactivos + $total_egresados;
    $total_clases = $pdo->query("SELECT COUNT(*) FROM clases WHERE activo = 1")->fetchColumn();
} catch (Exception $e) {
    $total_activos = $total_inactivos = $total_egresados = $total_estudiantes = $total_clases = 0;
}

// Datos para gráficos
try {
    $programas_data = $pdo->query("SELECT programa, COUNT(*) as total FROM estudiantes WHERE estado = 'activo' AND programa IS NOT NULL AND programa != '' GROUP BY programa ORDER BY total DESC LIMIT 10")->fetchAll();
} catch (Exception $e) { $programas_data = []; }

$programas_labels = json_encode(array_column($programas_data, 'programa'));
$programas_counts = json_encode(array_column($programas_data, 'total'));

$estado_data = ['Activos' => $total_activos, 'Inactivos' => $total_inactivos, 'Egresados' => $total_egresados];
$estado_labels = json_encode(array_keys($estado_data));
$estado_counts = json_encode(array_values($estado_data));

// Asistencia
try {
    $asistencia_data = $pdo->query("SELECT COALESCE(SUM(presente),0) as presentes, COALESCE(COUNT(*) - SUM(presente),0) as ausentes, COUNT(*) as total FROM asistencia WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetch();
} catch (Exception $e) { $asistencia_data = ['presentes' => 0, 'ausentes' => 0, 'total' => 0]; }

$presentes = $asistencia_data['presentes'] ?? 0;
$ausentes = $asistencia_data['ausentes'] ?? 0;
$total_asistencia = $asistencia_data['total'] ?? 0;

try {
    $asistencia_semanal = $pdo->query("SELECT DATE_FORMAT(fecha, '%a') as dia, ROUND(AVG(presente) * 100, 1) as porcentaje, DATE(fecha) as fecha_orden FROM asistencia WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(fecha) ORDER BY fecha_orden")->fetchAll();
} catch (Exception $e) { $asistencia_semanal = []; }

$dias_labels = json_encode(array_column($asistencia_semanal, 'dia'));
$porcentajes_data = json_encode(array_column($asistencia_semanal, 'porcentaje'));
$promedio_asistencia = !empty($asistencia_semanal) ? round(array_sum(array_column($asistencia_semanal, 'porcentaje')) / count($asistencia_semanal), 1) : 0;

try {
    $programas_unicos = $pdo->query("SELECT DISTINCT programa FROM estudiantes WHERE programa IS NOT NULL AND programa != '' ORDER BY programa")->fetchAll();
} catch (Exception $e) { $programas_unicos = []; }

$rolActual = getRolActual();
$nombreRol = match($rolActual) {
    'super_master' => '👑 Super Master',
    'directora' => '🎓 Directora',
    'coordinadora' => '📋 Coordinadora',
    'secretaria' => '📄 Secretaria',
    'control_seguimiento' => '🔍 Control Seguimiento',
    'admin_bienes' => '🏗️ Administración de Bienes',
    default => '👤 Usuario'
};
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Muselink | Panel Principal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --bg-color: #f8fafc;
            --card-bg: white;
            --text-color: #1e293b;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --navbar-bg: rgba(255,255,255,0.98);
            --table-hover: #f1f5f9;
            --gradient-start: #2563eb;
            --gradient-end: #1e40af;
        }
        body.dark-mode {
            --bg-color: #0f172a;
            --card-bg: #1e293b;
            --text-color: #f1f5f9;
            --text-muted: #94a3b8;
            --border-color: #334155;
            --navbar-bg: rgba(30,41,59,0.98);
            --table-hover: #334155;
            --gradient-start: #3b82f6;
            --gradient-end: #2563eb;
        }
        body { 
            background: var(--bg-color); 
            font-family: 'Inter', system-ui, -apple-system, sans-serif; 
            min-height: 100vh;
            transition: background 0.3s, color 0.3s;
        }
        .navbar { background: var(--navbar-bg); backdrop-filter: blur(10px); border-bottom: 1px solid var(--border-color); padding: 0.75rem 0; position: sticky; top: 0; z-index: 1000; }
        .navbar-brand { font-weight: 800; font-size: 1.5rem; background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end)); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .card { border: none; border-radius: 24px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: transform 0.2s, box-shadow 0.2s; background: var(--card-bg); color: var(--text-color); }
        .card:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .stat-card { background: var(--card-bg); border-radius: 24px; padding: 1.25rem; text-align: center; transition: all 0.3s; border: 1px solid var(--border-color); cursor: pointer; height: 100%; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.1); border-color: var(--gradient-start); }
        .stat-number { font-size: 2rem; font-weight: 800; line-height: 1.2; }
        .stat-number-primary { color: #3b82f6; }
        .stat-number-success { color: #10b981; }
        .stat-number-warning { color: #f59e0b; }
        .stat-label { color: var(--text-muted); font-size: 0.75rem; margin-top: 0.5rem; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
        .table th { background: var(--card-bg); font-weight: 600; font-size: 0.75rem; padding: 1rem 0.75rem; border-bottom: 2px solid var(--border-color); color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
        .table td { padding: 0.75rem; vertical-align: middle; font-size: 0.85rem; color: var(--text-color); border-bottom-color: var(--border-color); }
        .table tbody tr:hover { background: var(--table-hover); }
        .btn-primary { background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end)); border: none; border-radius: 12px; padding: 0.5rem 1.25rem; font-weight: 500; transition: all 0.2s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37,99,235,0.3); }
        .badge-rol { padding: 0.35rem 0.85rem; border-radius: 50px; font-size: 0.7rem; font-weight: 600; background: var(--border-color); color: var(--text-color); }
        .badge-estado { padding: 0.25rem 0.75rem; border-radius: 50px; font-size: 0.7rem; font-weight: 600; }
        .estado-activo { background: #dbeafe; color: #1e40af; }
        .estado-inactivo { background: #fed7aa; color: #9a3412; }
        .estado-egresado { background: #d1fae5; color: #065f46; }
        .estado-retirado { background: #fee2e2; color: #991b1b; }
        body.dark-mode .estado-activo { background: #1e40af; color: #dbeafe; }
        body.dark-mode .estado-inactivo { background: #9a3412; color: #fed7aa; }
        body.dark-mode .estado-egresado { background: #065f46; color: #d1fae5; }
        body.dark-mode .estado-retirado { background: #991b1b; color: #fee2e2; }
        .badge-programa { background: #e0e7ff; color: #1e40af; padding: 0.25rem 0.75rem; border-radius: 50px; font-size: 0.7rem; font-weight: 500; }
        .chart-card { padding: 1.25rem; background: var(--card-bg); }
        .chart-title { font-size: 0.85rem; font-weight: 600; color: var(--text-color); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem; }
        .filtros-bar { background: var(--card-bg); border-radius: 20px; padding: 1.25rem; margin-bottom: 1.5rem; border: 1px solid var(--border-color); }
        .pagination-container { display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; flex-wrap: wrap; gap: 0.5rem; padding: 0.75rem; background: var(--card-bg); border-radius: 16px; border-top: 1px solid var(--border-color); }
        .stats-grid-5 { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
        .footer-text { font-size: 0.7rem; color: var(--text-muted); text-align: center; margin-top: 2rem; padding: 1rem; border-top: 1px solid var(--border-color); }
        .btn-group-mobile { display: flex; gap: 0.25rem; flex-wrap: wrap; justify-content: flex-end; }
        .btn-group-mobile .btn { padding: 0.3rem 0.6rem; font-size: 0.7rem; border-radius: 8px; }
        .theme-toggle { position: fixed; bottom: 20px; left: 20px; z-index: 1000; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 50px; padding: 8px 16px; cursor: pointer; color: var(--text-color); transition: all 0.2s; }
        .theme-toggle:hover { transform: scale(1.05); }
        @media (max-width: 768px) { 
            .stats-grid-5 { grid-template-columns: repeat(2, 1fr); gap: 0.75rem; }
            .pagination-container { flex-direction: column; align-items: center; }
            .filtros-bar .row > div { margin-bottom: 0.75rem; }
            .stat-number { font-size: 1.5rem; }
        }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fadeInUp { animation: fadeInUp 0.5s ease-out; }
    </style>
</head>
<body>

<div class="theme-toggle" onclick="toggleDarkMode()">
    <i class="fas fa-moon"></i> <span>Modo Oscuro</span>
</div>

<nav class="navbar mb-3 mb-md-4">
    <div class="container">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="navbar-brand fw-bold">🎵 MUSELINK</span>
            <span class="badge-rol"><?php echo $nombreRol; ?></span>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if(tienePermiso('estudiantes_crear')): ?>
                <a href="registro.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> <span class="d-none d-sm-inline">Nuevo</span></a>
            <?php endif; ?>
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-chart-line"></i> <span class="d-none d-sm-inline">Reportes</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php if(tienePermiso('clases_gestionar')): ?>
                        <li><a class="dropdown-item" href="gestion_clases.php"><i class="fas fa-calendar-alt"></i> 📚 Clases</a></li>
                    <?php endif; ?>
                    <?php if(tienePermiso('notas_cargar')): ?>
                        <li><a class="dropdown-item" href="cargar_notas.php"><i class="fas fa-star"></i> 📝 Notas</a></li>
                    <?php endif; ?>
                    <?php if(tienePermiso('estudiantes_editar')): ?>
                        <li><a class="dropdown-item" href="gestion_estudiantes.php"><i class="fas fa-user-graduate"></i> 📋 Gestión</a></li>
                    <?php endif; ?>
                    <?php if(tienePermiso('instrumentos_gestionar') || tienePermiso('instrumentos_asignar') || puedeGestionarInstrumentos()): ?>
                        <li><a class="dropdown-item" href="gestion_instrumentos.php"><i class="fas fa-guitar"></i> 🎸 Inventario</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <?php if(tienePermiso('reportes_ver') || esSuperMaster()): ?>
                        <li><a class="dropdown-item" href="ver_logs.php"><i class="fas fa-history"></i> 📜 Auditoría</a></li>
                        <li><a class="dropdown-item" href="reporte_estudiantes.php"><i class="fas fa-users"></i> 📊 Reporte</a></li>
                        <li><a class="dropdown-item" href="reporte_ejecutivo.php"><i class="fas fa-file-pdf"></i> 📄 Reporte Ejecutivo</a></li>
                    <?php endif; ?>
                    <?php if(tienePermiso('usuarios_gestionar') || esSuperMaster() || $rolActual === 'directora'): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="solo_master.php"><i class="fas fa-shield-alt"></i> 🔧 Panel Master</a></li>
                    <?php endif; ?>
                    <?php if(tienePermiso('mantenimiento') || esSuperMaster()): ?>
                        <li><a class="dropdown-item" href="reset_sistema.php"><i class="fas fa-database"></i> 🧹 Mantenimiento</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <?php if($rolActual === 'directora' || $rolActual === 'super_master'): ?>
                <a href="master_key.php?token=Muselink2024Master" class="btn btn-outline-danger btn-sm"><i class="fas fa-key"></i> <span class="d-none d-md-inline">Llave</span></a>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sign-out-alt"></i> <span class="d-none d-sm-inline">Salir</span></a>
        </div>
    </div>
</nav>

<div class="container animate-fadeInUp">
    
    <div class="stats-grid-5">
        <div class="stat-card" onclick="window.location.href='?estatus=todos'">
            <div class="stat-number stat-number-primary"><?php echo $total_estudiantes; ?></div>
            <div class="stat-label"><i class="fas fa-users"></i> Total Estudiantes</div>
        </div>
        <div class="stat-card" onclick="window.location.href='?estatus=activo'">
            <div class="stat-number stat-number-success"><?php echo $total_activos; ?></div>
            <div class="stat-label"><i class="fas fa-user-check"></i> Activos</div>
        </div>
        <div class="stat-card" onclick="window.location.href='?estatus=inactivo'">
            <div class="stat-number stat-number-warning"><?php echo $total_inactivos; ?></div>
            <div class="stat-label"><i class="fas fa-user-slash"></i> Inactivos/Retirados</div>
        </div>
        <div class="stat-card" onclick="window.location.href='?estatus=egresado'">
            <div class="stat-number stat-number-primary"><?php echo $total_egresados; ?></div>
            <div class="stat-label"><i class="fas fa-graduation-cap"></i> Egresados</div>
        </div>
        <div class="stat-card">
            <div class="stat-number stat-number-primary"><?php echo $total_clases; ?></div>
            <div class="stat-label"><i class="fas fa-chalkboard"></i> Clases Activas</div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php if(count($programas_data) > 0): ?>
        <div class="col-12 col-md-6">
            <div class="card chart-card h-100">
                <div class="chart-title d-flex justify-content-between align-items-center">
                    <div><i class="fas fa-chart-bar text-primary"></i> Estudiantes por Programa</div>
                    <div><span class="badge bg-primary"><?php echo array_sum(json_decode($programas_counts, true)); ?> estudiantes</span></div>
                </div>
                <canvas id="programasChart" height="200" style="max-height: 250px;"></canvas>
                <div class="text-muted small mt-2 text-center">Distribución de estudiantes activos</div>
            </div>
        </div>
        <?php endif; ?>
        <div class="col-12 col-md-6">
            <div class="card chart-card h-100">
                <div class="chart-title d-flex justify-content-between align-items-center">
                    <div><i class="fas fa-chart-pie text-success"></i> Distribución por Estatus</div>
                    <div><span class="badge bg-success">Total: <?php echo $total_estudiantes; ?></span></div>
                </div>
                <canvas id="estadoChart" height="200" style="max-height: 250px;"></canvas>
                <div class="text-muted small mt-2 text-center">Estatus actual de los estudiantes</div>
            </div>
        </div>
    </div>

    <?php if(count($asistencia_semanal) > 0 && $total_asistencia > 0): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card chart-card">
                <div class="chart-title d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div><i class="fas fa-chart-line text-warning"></i> Tendencia de Asistencia</div>
                    <div><span class="badge bg-success me-2"><i class="fas fa-chart-simple"></i> Promedio: <?php echo $promedio_asistencia; ?>%</span>
                    <span class="badge bg-info"><i class="fas fa-users"></i> <?php echo $total_asistencia; ?> registros</span></div>
                </div>
                <canvas id="tendenciaChart" height="80" style="max-height: 180px;"></canvas>
                <div class="text-muted small mt-2 text-center">Asistencia diaria durante la última semana</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="filtros-bar">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold"><i class="fas fa-search"></i> Buscar</label>
                <form method="GET" class="d-flex gap-2" id="searchForm">
                    <input type="text" name="q" id="searchInput" class="form-control form-control-sm" placeholder="Nombre o cédula..." value="<?php echo htmlspecialchars($search); ?>">
                    <select name="filtro" class="form-select form-select-sm w-auto">
                        <option value="nombre_apellido" <?php echo $filtro == 'nombre_apellido' ? 'selected' : ''; ?>>Nombre</option>
                        <option value="ci" <?php echo $filtro == 'ci' ? 'selected' : ''; ?>>Cédula</option>
                    </select>
                    <input type="hidden" name="estatus" value="<?php echo $estado_filtro; ?>">
                    <input type="hidden" name="programa" value="<?php echo $programa_filtro; ?>">
                    <button type="submit" class="btn btn-dark btn-sm"><i class="fas fa-search"></i></button>
                    <?php if(!empty($search) || !empty($programa_filtro) || $estado_filtro != 'todos'): ?>
                        <a href="index.php" class="btn btn-outline-secondary btn-sm" title="Limpiar filtros"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold"><i class="fas fa-filter"></i> Programa</label>
                <select name="programa_select" class="form-select form-select-sm" onchange="aplicarFiltros()">
                    <option value="">Todos los programas</option>
                    <?php foreach($programas_unicos as $p): ?>
                        <option value="<?php echo htmlspecialchars($p['programa']); ?>" <?php echo $programa_filtro == $p['programa'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['programa']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold"><i class="fas fa-tag"></i> Estatus</label>
                <select name="estado_select" class="form-select form-select-sm" onchange="aplicarFiltros()">
                    <option value="todos" <?php echo $estado_filtro == 'todos' ? 'selected' : ''; ?>>📊 Todos</option>
                    <option value="activo" <?php echo $estado_filtro == 'activo' ? 'selected' : ''; ?>>✅ Activos</option>
                    <option value="inactivo" <?php echo $estado_filtro == 'inactivo' ? 'selected' : ''; ?>>⚠️ Inactivos</option>
                    <option value="egresado" <?php echo $estado_filtro == 'egresado' ? 'selected' : ''; ?>>🎓 Egresados</option>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-bold">&nbsp;</label>
                <button class="btn btn-sm btn-outline-primary w-100" onclick="aplicarFiltros()"><i class="fas fa-sync-alt"></i> Aplicar</button>
            </div>
        </div>
        <?php if($estado_filtro != 'todos' || !empty($programa_filtro) || !empty($search)): ?>
        <div class="mt-3 pt-2 border-top">
            <small class="text-muted"><i class="fas fa-info-circle"></i> Filtros activos:</small>
            <?php if($estado_filtro != 'todos'): ?>
                <span class="badge bg-secondary ms-2">Estatus: <?php echo ucfirst($estado_filtro); ?></span>
            <?php endif; ?>
            <?php if(!empty($programa_filtro)): ?>
                <span class="badge bg-secondary ms-2">Programa: <?php echo htmlspecialchars($programa_filtro); ?></span>
            <?php endif; ?>
            <?php if(!empty($search)): ?>
                <span class="badge bg-secondary ms-2">Búsqueda: "<?php echo htmlspecialchars($search); ?>"</span>
            <?php endif; ?>
            <span class="badge bg-primary ms-2">Resultados: <?php echo count($estudiantes); ?></span>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="table-responsive-custom">
            <table class="table table-hover mb-0" id="tablaEstudiantes">
                <thead>
                    <tr><th>Estudiante</th><th>Documento</th><th>Programa</th><th>Edad</th><th>Estatus</th><th class="text-end">Acciones</th></tr>
                </thead>
                <tbody>
                    <?php if(count($estudiantes) > 0): ?>
                        <?php foreach($estudiantes as $e): 
                            $edad = date_diff(date_create($e['fecha_nacimiento']), date_create('today'))->y;
                            $estado_clase = match($e['estado']) {
                                'activo' => 'estado-activo', 'inactivo' => 'estado-inactivo',
                                'egresado' => 'estado-egresado', 'retirado' => 'estado-retirado',
                                default => 'estado-activo'
                            };
                            $estado_texto = ucfirst($e['estado'] ?? 'Activo');
                            $tipo = $e['tipo_documento'] ?? 'V';
                            $documento = !empty($e['ci']) ? ($tipo . '-' . $e['ci']) : 'No registrado';
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($e['nombre_apellido']); ?></strong>
                                <?php if(!empty($e['foto'])): ?><i class="fas fa-camera text-muted ms-1" style="font-size: 0.65rem;"></i><?php endif; ?>
                                <?php if(!empty($e['condiciones_medicas'])): ?><i class="fas fa-heartbeat text-danger ms-1" style="font-size: 0.65rem;" title="Condiciones médicas"></i><?php endif; ?></td>
                            <td><?php echo $documento; ?></td>
                            <td><span class="badge-programa"><?php echo htmlspecialchars($e['programa'] ?? 'Sin programa'); ?></span><?php if(!empty($e['agrupacion'])): ?><br><small class="text-muted"><i class="fas fa-guitar me-1"></i><?php echo htmlspecialchars($e['agrupacion']); ?></small><?php endif; ?></td>
                            <td><?php echo $edad; ?> años</small></td>
                            <td><span class="badge-estado <?php echo $estado_clase; ?>"><?php echo $estado_texto; ?></span></td>
                            <td class="text-end">
                                <div class="btn-group-mobile">
                                    <a href="consultar.php?id=<?php echo $e['id']; ?>" class="btn btn-outline-info btn-sm"><i class="fas fa-eye"></i></a>
                                    <?php if(tienePermiso('estudiantes_editar') && $e['estado'] == 'activo'): ?>
                                        <a href="edit.php?id=<?php echo $e['id']; ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-edit"></i></a>
                                    <?php endif; ?>
                                    <?php if(tienePermiso('estudiantes_retirar') && $e['estado'] == 'activo'): ?>
                                        <button class="btn btn-outline-danger btn-sm" onclick="confirmarRetiro(<?php echo $e['id']; ?>, '<?php echo addslashes($e['nombre_apellido']); ?>')"><i class="fas fa-trash"></i></button>
                                    <?php elseif(tienePermiso('estudiantes_editar') && $e['estado'] == 'inactivo'): ?>
                                        <a href="gestion_estudiantes.php" class="btn btn-outline-success btn-sm"><i class="fas fa-play"></i></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-5"><i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i><p class="text-muted">No hay estudiantes con los filtros seleccionados</p><a href="registro.php" class="btn btn-primary btn-sm mt-2">+ Registrar estudiante</a></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="footer-text">
        <i class="fas fa-music"></i> MUSELINK - Sistema de Gestión Académica | Mostrando <?php echo count($estudiantes); ?> estudiantes | <?php echo date('d/m/Y H:i'); ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    const isDark = document.body.classList.contains('dark-mode');
    localStorage.setItem('dark_mode', isDark ? 'dark' : 'light');
    document.querySelector('.theme-toggle i').className = isDark ? 'fas fa-sun' : 'fas fa-moon';
    document.querySelector('.theme-toggle span').textContent = isDark ? 'Modo Claro' : 'Modo Oscuro';
}

if (localStorage.getItem('dark_mode') === 'dark') {
    document.body.classList.add('dark-mode');
    document.querySelector('.theme-toggle i').className = 'fas fa-sun';
    document.querySelector('.theme-toggle span').textContent = 'Modo Claro';
}

function aplicarFiltros() {
    const estado = document.querySelector('select[name="estado_select"]').value;
    const programa = document.querySelector('select[name="programa_select"]').value;
    const search = document.getElementById('searchInput').value;
    const filtro = document.querySelector('select[name="filtro"]').value;
    let url = 'index.php?';
    if (estado !== 'todos') url += `estatus=${estado}&`;
    if (programa) url += `programa=${encodeURIComponent(programa)}&`;
    if (search) url += `q=${encodeURIComponent(search)}&filtro=${filtro}&`;
    window.location.href = url.slice(0, -1);
}

class Paginador {
    constructor(tablaId, registrosPorPagina = 20) {
        this.tabla = document.getElementById(tablaId);
        if (!this.tabla) return;
        this.cuerpo = this.tabla.querySelector('tbody');
        this.filas = Array.from(this.cuerpo.querySelectorAll('tr'));
        this.totalFilas = this.filas.length;
        this.registrosPorPagina = registrosPorPagina;
        this.paginaActual = 1;
        if (this.totalFilas > this.registrosPorPagina) this.init();
    }
    init() {
        this.totalPaginas = Math.ceil(this.totalFilas / this.registrosPorPagina);
        this.crearControles();
        this.mostrarPagina(1);
    }
    crearControles() {
        const contenedor = document.createElement('div');
        contenedor.className = 'pagination-container';
        contenedor.innerHTML = `
            <div class="text-muted small"><i class="fas fa-database"></i> Mostrando <span id="inicio">0</span> - <span id="fin">0</span> de <span id="total">${this.totalFilas}</span> registros</div>
            <div class="btn-group btn-group-sm">
                <button class="btn btn-outline-secondary btn-paginar" data-pagina="1"><i class="fas fa-angle-double-left"></i></button>
                <button class="btn btn-outline-secondary btn-paginar" data-pagina="${this.paginaActual - 1}"><i class="fas fa-chevron-left"></i></button>
                <span class="btn btn-outline-secondary disabled">Pág. <span id="pagina_actual">1</span> de <span id="total_paginas">${this.totalPaginas}</span></span>
                <button class="btn btn-outline-secondary btn-paginar" data-pagina="${this.paginaActual + 1}"><i class="fas fa-chevron-right"></i></button>
                <button class="btn btn-outline-secondary btn-paginar" data-pagina="${this.totalPaginas}"><i class="fas fa-angle-double-right"></i></button>
            </div>
            <div><select class="form-select form-select-sm" id="registros_por_pagina" style="width: auto;"><option value="10">10</option><option value="20" selected>20</option><option value="50">50</option><option value="100">100</option></select>
            <input type="text" id="buscar_tabla" class="form-control form-control-sm" placeholder="🔍 Buscar..." style="width: 150px; display: inline-block; margin-left: 10px;"></div>
        `;
        this.tabla.parentNode.insertBefore(contenedor, this.tabla.nextSibling);
        contenedor.querySelectorAll('.btn-paginar').forEach(btn => btn.addEventListener('click', (e) => { let pag = parseInt(btn.dataset.pagina); if (!isNaN(pag)) this.mostrarPagina(pag); }));
        contenedor.querySelector('#registros_por_pagina').addEventListener('change', (e) => { this.registrosPorPagina = parseInt(e.target.value); this.totalPaginas = Math.ceil(this.totalFilas / this.registrosPorPagina); this.mostrarPagina(1); document.getElementById('total_paginas').textContent = this.totalPaginas; });
        contenedor.querySelector('#buscar_tabla').addEventListener('keyup', (e) => this.filtrar(e.target.value));
    }
    filtrar(texto) {
        const filtro = texto.toLowerCase();
        let visibles = 0;
        this.filas.forEach(f => { if (f.textContent.toLowerCase().includes(filtro)) { f.style.display = ''; visibles++; } else { f.style.display = 'none'; } });
        this.totalFilas = visibles;
        this.totalPaginas = Math.ceil(this.totalFilas / this.registrosPorPagina);
        this.mostrarPagina(1);
        document.getElementById('total').textContent = this.totalFilas;
        document.getElementById('total_paginas').textContent = this.totalPaginas;
    }
    mostrarPagina(pagina) {
        this.paginaActual = Math.max(1, Math.min(pagina, this.totalPaginas));
        const inicio = (this.paginaActual - 1) * this.registrosPorPagina;
        const fin = inicio + this.registrosPorPagina;
        let idx = 0;
        this.filas.forEach(f => { if (f.style.display !== 'none') { f.style.display = (idx >= inicio && idx < fin) ? '' : 'none'; idx++; } });
        document.getElementById('inicio').textContent = Math.min(inicio + 1, this.totalFilas);
        document.getElementById('fin').textContent = Math.min(fin, this.totalFilas);
        document.getElementById('pagina_actual').textContent = this.paginaActual;
        [...document.querySelectorAll('.btn-paginar')].forEach(btn => { let pag = parseInt(btn.dataset.pagina); btn.disabled = (pag === this.paginaActual || pag < 1 || pag > this.totalPaginas); });
    }
}

document.addEventListener('DOMContentLoaded', () => { if (document.getElementById('tablaEstudiantes')?.querySelectorAll('tbody tr').length > 20) new Paginador('tablaEstudiantes', 20); });

<?php if(isset($_GET['msg'])): ?>
    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: '✅ Éxito', text: 'Operación completada', showConfirmButton: false, timer: 3000 });
<?php endif; ?>

function confirmarRetiro(id, nombre) { 
    Swal.fire({ title: '¿Retirar estudiante?', html: `¿Estás seguro de retirar a <strong>${nombre}</strong>?`, icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Sí, retirar' }).then(r => { if (r.isConfirmed) window.location.href = `delete.php?id=${id}`; }); 
}

<?php if(count($programas_data) > 0): ?>
new Chart(document.getElementById('programasChart'), { type: 'bar', data: { labels: <?php echo $programas_labels; ?>, datasets: [{ label: 'Estudiantes', data: <?php echo $programas_counts; ?>, backgroundColor: '#3b82f6', borderRadius: 8 }] }, options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } } });
<?php endif; ?>

new Chart(document.getElementById('estadoChart'), { type: 'doughnut', data: { labels: <?php echo $estado_labels; ?>, datasets: [{ data: <?php echo $estado_counts; ?>, backgroundColor: ['#10b981', '#f59e0b', '#3b82f6'], borderRadius: 8 }] }, options: { responsive: true, plugins: { legend: { position: 'bottom' } } } });

<?php if(count($asistencia_semanal) > 0 && $total_asistencia > 0): ?>
new Chart(document.getElementById('tendenciaChart'), { type: 'line', data: { labels: <?php echo $dias_labels; ?>, datasets: [{ label: 'Asistencia (%)', data: <?php echo $porcentajes_data; ?>, borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.08)', borderWidth: 3, pointRadius: 5, tension: 0.3, fill: true }] }, options: { responsive: true, scales: { y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } } } } });
<?php endif; ?>
</script>
</body>
</html>