<?php
include 'auth.php';
if (!tienePermiso('instrumentos_gestionar') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';
include 'funciones.php';

$id = $_GET['id'] ?? null;
$accion = $_GET['accion'] ?? null;
$mensaje = "";
$mensaje_tipo = "";

// Obtener parámetros de filtro
$search = $_GET['search'] ?? '';
$filtro_categoria = $_GET['categoria'] ?? '';
$filtro_estatus = $_GET['estatus'] ?? '';
$orden = $_GET['orden'] ?? 'numero_inventario';

// Eliminar instrumento
if ($id && $accion == 'eliminar') {
    try {
        $check = $pdo->prepare("SELECT id FROM asignaciones_instrumentos WHERE instrumento_id = ? AND estado_asignacion = 'activo'");
        $check->execute([$id]);
        if ($check->fetch()) {
            $mensaje = "❌ No se puede eliminar: el instrumento está asignado a un estudiante";
            $mensaje_tipo = "error";
        } else {
            $stmt = $pdo->prepare("DELETE FROM instrumentos WHERE id = ?");
            $stmt->execute([$id]);
            registrarLog($pdo, "eliminó instrumento ID: $id", 'instrumentos', $id);
            $mensaje = "✅ Instrumento eliminado correctamente";
            $mensaje_tipo = "success";
        }
    } catch (Exception $e) {
        $mensaje = "❌ Error: " . $e->getMessage();
        $mensaje_tipo = "error";
    }
}

// Guardar o actualizar instrumento
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['guardar_instrumento'])) {
    try {
        $numero_inventario = strtoupper(trim($_POST['numero_inventario']));
        $nombre = trim($_POST['nombre']);
        $marca = trim($_POST['marca']);
        $modelo = trim($_POST['modelo']);
        $serial = trim($_POST['serial']);
        $categoria_id = !empty($_POST['categoria_id']) ? $_POST['categoria_id'] : null;
        $estado = $_POST['estado'];
        $fecha_adquisicion = !empty($_POST['fecha_adquisicion']) ? $_POST['fecha_adquisicion'] : null;
        $costo = !empty($_POST['costo']) ? $_POST['costo'] : null;
        $proveedor = trim($_POST['proveedor']);
        $observaciones = trim($_POST['observaciones']);
        
        if ($id && $accion == 'editar') {
            $sql = "UPDATE instrumentos SET 
                    numero_inventario = ?, 
                    nombre = ?, 
                    marca = ?, 
                    modelo = ?, 
                    serial = ?, 
                    categoria_id = ?, 
                    estado = ?, 
                    fecha_adquisicion = ?, 
                    costo = ?, 
                    proveedor = ?, 
                    observaciones = ? 
                    WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$numero_inventario, $nombre, $marca, $modelo, $serial, $categoria_id, $estado, $fecha_adquisicion, $costo, $proveedor, $observaciones, $id]);
            registrarLog($pdo, "editó instrumento: $nombre (INV: $numero_inventario)", 'instrumentos', $id);
            $mensaje = "✅ Instrumento actualizado";
        } else {
            $sql = "INSERT INTO instrumentos (numero_inventario, nombre, marca, modelo, serial, categoria_id, estado, fecha_adquisicion, costo, proveedor, observaciones) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$numero_inventario, $nombre, $marca, $modelo, $serial, $categoria_id, $estado, $fecha_adquisicion, $costo, $proveedor, $observaciones]);
            registrarLog($pdo, "creó instrumento: $nombre (INV: $numero_inventario)", 'instrumentos', $pdo->lastInsertId());
            $mensaje = "✅ Instrumento registrado";
        }
        $mensaje_tipo = "success";
        header("Location: gestion_instrumentos.php?msg=ok");
        exit;
    } catch (Exception $e) {
        $mensaje = "❌ Error: " . $e->getMessage();
        $mensaje_tipo = "error";
    }
}

// Obtener datos para edición
$edit_data = null;
if ($id && $accion == 'editar') {
    $stmt = $pdo->prepare("SELECT * FROM instrumentos WHERE id = ?");
    $stmt->execute([$id]);
    $edit_data = $stmt->fetch();
}

// Obtener listas
$categorias = $pdo->query("SELECT * FROM categorias_instrumentos ORDER BY nombre")->fetchAll();

// Construir consulta con filtros
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(i.numero_inventario LIKE ? OR i.nombre LIKE ? OR i.marca LIKE ? OR i.serial LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (!empty($filtro_categoria)) {
    $where_conditions[] = "i.categoria_id = ?";
    $params[] = $filtro_categoria;
}
if (!empty($filtro_estatus)) {
    $where_conditions[] = "i.estado = ?";
    $params[] = $filtro_estatus;
}

$where_sql = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Ordenamiento
$orden_map = [
    'numero_inventario' => "i.numero_inventario ASC",
    'nombre_asc' => "i.nombre ASC",
    'nombre_desc' => "i.nombre DESC",
    'estado' => "FIELD(i.estado, 'disponible', 'asignado', 'en_mantenimiento', 'dado_baja')",
    'categoria' => "c.nombre ASC",
    'fecha_adquisicion' => "i.fecha_adquisicion DESC"
];
$orden_sql = $orden_map[$orden] ?? "i.numero_inventario ASC";

// Obtener instrumentos
$sql = "SELECT i.*, c.nombre as categoria_nombre,
        (SELECT COUNT(*) FROM asignaciones_instrumentos WHERE instrumento_id = i.id AND estado_asignacion = 'activo') as asignado
        FROM instrumentos i
        LEFT JOIN categorias_instrumentos c ON i.categoria_id = c.id
        $where_sql
        ORDER BY $orden_sql";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$instrumentos = $stmt->fetchAll();

// Estadísticas
$total_disponibles = $pdo->query("SELECT COUNT(*) FROM instrumentos WHERE estado = 'disponible'")->fetchColumn();
$total_asignados = $pdo->query("SELECT COUNT(*) FROM instrumentos WHERE estado = 'asignado'")->fetchColumn();
$total_mantenimiento = $pdo->query("SELECT COUNT(*) FROM instrumentos WHERE estado = 'en_mantenimiento'")->fetchColumn();
$total_baja = $pdo->query("SELECT COUNT(*) FROM instrumentos WHERE estado = 'dado_baja'")->fetchColumn();

$estados = [
    'disponible' => ['label' => 'Disponible', 'icon' => 'check-circle', 'color' => 'success'],
    'asignado' => ['label' => 'Asignado', 'icon' => 'user-check', 'color' => 'primary'],
    'en_mantenimiento' => ['label' => 'Mantenimiento', 'icon' => 'tools', 'color' => 'warning'],
    'dado_baja' => ['label' => 'Dado de Baja', 'icon' => 'times-circle', 'color' => 'danger']
];

$clear_url = "gestion_instrumentos.php";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario de Instrumentos | Muselink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-600: #4b5563;
            --gray-700: #374151;
        }
        
        body { 
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%); 
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            padding: 24px 0;
            min-height: 100vh;
        }
        
        .page-header {
            margin-bottom: 28px;
        }
        
        .page-title {
            font-size: 1.75rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin: 0;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 28px;
        }
        
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.03);
            transition: all 0.2s ease;
            cursor: pointer;
            border: 1px solid var(--gray-200);
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
            border-color: transparent;
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 12px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--gray-700);
            line-height: 1.2;
        }
        
        .stat-label {
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--gray-600);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Filter Bar */
        .filter-bar {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 24px;
            border: 1px solid var(--gray-200);
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        }
        
        .filter-label {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--gray-600);
            margin-bottom: 6px;
            display: block;
        }
        
        /* Main Card */
        .main-card {
            background: white;
            border-radius: 20px;
            border: 1px solid var(--gray-200);
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        .card-header-custom {
            padding: 16px 20px;
            background: var(--gray-50);
            border-bottom: 1px solid var(--gray-200);
        }
        
        .card-header-custom h5 {
            font-weight: 600;
            font-size: 1rem;
            margin: 0;
            color: var(--gray-700);
        }
        
        /* Table */
        .inventory-table {
            width: 100%;
            margin: 0;
        }
        
        .inventory-table th {
            background: var(--gray-50);
            padding: 14px 16px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--gray-600);
            border-bottom: 1px solid var(--gray-200);
        }
        
        .inventory-table td {
            padding: 14px 16px;
            font-size: 0.85rem;
            vertical-align: middle;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .inventory-table tr:hover {
            background: var(--gray-50);
        }
        
        /* Badges */
        .badge-custom {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 100px;
            font-size: 0.7rem;
            font-weight: 500;
        }
        
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-primary { background: #dbeafe; color: #1e40af; }
        .badge-warning { background: #fed7aa; color: #9a3412; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        
        /* Buttons */
        .btn-icon {
            width: 32px;
            height: 32px;
            padding: 0;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        
        .btn-icon:hover {
            transform: translateY(-2px);
        }
        
        .btn-primary-custom {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 8px 20px;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .btn-primary-custom:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(37,99,235,0.25);
        }
        
        .btn-outline-custom {
            background: transparent;
            border: 1px solid var(--gray-200);
            border-radius: 12px;
            padding: 8px 16px;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--gray-600);
            transition: all 0.2s;
        }
        
        .btn-outline-custom:hover {
            background: var(--gray-50);
            border-color: var(--gray-300);
        }
        
        .btn-sm-custom {
            padding: 6px 14px;
            font-size: 0.75rem;
            border-radius: 10px;
        }
        
        /* Active Filters */
        .active-filters {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--gray-200);
        }
        
        .filter-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--gray-100);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            color: var(--gray-600);
        }
        
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .filter-bar .row > div { margin-bottom: 12px; }
            .inventory-table td, .inventory-table th { padding: 10px 12px; }
        }
    </style>
</head>
<body>
<div class="container">
    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h1 class="page-title"><i class="fas fa-boxes me-2"></i>Inventario de Instrumentos</h1>
            <p class="text-muted small mt-1 mb-0">Gestión de activos musicales y control de préstamos</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#instrumentoModal" onclick="resetForm()">
                <i class="fas fa-plus me-2"></i>Nuevo Instrumento
            </button>
            <a href="index.php" class="btn-outline-custom"><i class="fas fa-arrow-left me-2"></i>Volver</a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card" onclick="window.location.href='?estatus=disponible'">
            <div class="stat-icon" style="background: rgba(16,185,129,0.1); color: var(--success);">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-value"><?php echo $total_disponibles; ?></div>
            <div class="stat-label">Disponibles</div>
        </div>
        <div class="stat-card" onclick="window.location.href='?estatus=asignado'">
            <div class="stat-icon" style="background: rgba(37,99,235,0.1); color: var(--primary);">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-value"><?php echo $total_asignados; ?></div>
            <div class="stat-label">Asignados</div>
        </div>
        <div class="stat-card" onclick="window.location.href='?estatus=en_mantenimiento'">
            <div class="stat-icon" style="background: rgba(245,158,11,0.1); color: var(--warning);">
                <i class="fas fa-tools"></i>
            </div>
            <div class="stat-value"><?php echo $total_mantenimiento; ?></div>
            <div class="stat-label">Mantenimiento</div>
        </div>
        <div class="stat-card" onclick="window.location.href='?estatus=dado_baja'">
            <div class="stat-icon" style="background: rgba(239,68,68,0.1); color: var(--danger);">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-value"><?php echo $total_baja; ?></div>
            <div class="stat-label">Dados de Baja</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="filter-label"><i class="fas fa-search me-1"></i>Buscar</label>
                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="N° Inventario, nombre, marca, serial..." value="<?php echo htmlspecialchars($search); ?>" style="border-radius: 12px;">
                    <button type="submit" class="btn-primary-custom btn-sm-custom"><i class="fas fa-search"></i></button>
                </form>
            </div>
            <div class="col-md-3">
                <label class="filter-label"><i class="fas fa-tags me-1"></i>Categoría</label>
                <select name="categoria" class="form-select form-select-sm" style="border-radius: 12px;" onchange="aplicarFiltros()">
                    <option value="">Todas las categorías</option>
                    <?php foreach($categorias as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $filtro_categoria == $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="filter-label"><i class="fas fa-chart-line me-1"></i>Estatus</label>
                <select name="estatus" class="form-select form-select-sm" style="border-radius: 12px;" onchange="aplicarFiltros()">
                    <option value="">Todos</option>
                    <?php foreach($estados as $key => $info): ?>
                        <option value="<?php echo $key; ?>" <?php echo $filtro_estado == $key ? 'selected' : ''; ?>>
                            <?php echo $info['label']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="filter-label"><i class="fas fa-sort me-1"></i>Ordenar</label>
                <select name="orden" class="form-select form-select-sm" style="border-radius: 12px;" onchange="aplicarFiltros()">
                    <option value="numero_inventario" <?php echo $orden == 'numero_inventario' ? 'selected' : ''; ?>>N° Inventario</option>
                    <option value="nombre_asc" <?php echo $orden == 'nombre_asc' ? 'selected' : ''; ?>>Nombre (A-Z)</option>
                    <option value="nombre_desc" <?php echo $orden == 'nombre_desc' ? 'selected' : ''; ?>>Nombre (Z-A)</option>
                    <option value="estado" <?php echo $orden == 'estado' ? 'selected' : ''; ?>>Estatus</option>
                    <option value="categoria" <?php echo $orden == 'categoria' ? 'selected' : ''; ?>>Categoría</option>
                    <option value="fecha_adquisicion" <?php echo $orden == 'fecha_adquisicion' ? 'selected' : ''; ?>>Fecha adquisición</option>
                </select>
            </div>
        </div>
        
        <?php if(!empty($search) || !empty($filtro_categoria) || !empty($filtro_estado)): ?>
        <div class="active-filters d-flex flex-wrap align-items-center gap-2">
            <span class="text-muted small"><i class="fas fa-filter me-1"></i>Filtros activos:</span>
            <?php if(!empty($search)): ?>
                <span class="filter-tag"><i class="fas fa-search"></i> <?php echo htmlspecialchars($search); ?></span>
            <?php endif; ?>
            <?php if(!empty($filtro_categoria)): ?>
                <?php $cat_nombre = ''; foreach($categorias as $c) { if($c['id'] == $filtro_categoria) { $cat_nombre = $c['nombre']; break; } } ?>
                <span class="filter-tag"><i class="fas fa-tag"></i> <?php echo $cat_nombre; ?></span>
            <?php endif; ?>
            <?php if(!empty($filtro_estado)): ?>
                <span class="filter-tag"><i class="fas fa-chart-line"></i> <?php echo $estados[$filtro_estatus]['label']; ?></span>
            <?php endif; ?>
            <a href="<?php echo $clear_url; ?>" class="filter-tag text-danger" style="background: #fee2e2;"><i class="fas fa-times"></i> Limpiar filtros</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Results Summary -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="text-muted small">
            <i class="fas fa-chart-simple me-1"></i>Mostrando <strong><?php echo count($instrumentos); ?></strong> instrumentos
<?php if(!empty($search) || !empty($filtro_categoria) || !empty($filtro_estatus)): ?>
                <span class="text-muted">| <a href="<?php echo $clear_url; ?>" class="text-decoration-none">Ver todos</a></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Table -->
    <div class="main-card">
        <div class="card-header-custom">
            <h5><i class="fas fa-list me-2"></i>Listado de Instrumentos</h5>
        </div>
        <div class="table-responsive">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th>N° Inventario</th>
                        <th>Instrumento</th>
                        <th>Marca / Modelo</th>
                        <th>Serial</th>
                        <th>Estatus</th>
                        <th>Asignado a</th>
                        <th style="width: 100px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($instrumentos)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                <p class="text-muted mb-2">No hay instrumentos registrados</p>
                                <button class="btn-primary-custom btn-sm-custom mt-2" data-bs-toggle="modal" data-bs-target="#instrumentoModal" onclick="resetForm()">
                                    <i class="fas fa-plus me-1"></i>Registrar primer instrumento
                                </button>
                            </td>
                        </tr>
                    <?php endif; ?>
                    
                    <?php foreach($instrumentos as $item): 
                        $estado_info = $estados[$item['estado']];
                        $badge_class = match($item['estado']) {
                            'disponible' => 'badge-success',
                            'asignado' => 'badge-primary',
                            'en_mantenimiento' => 'badge-warning',
                            'dado_baja' => 'badge-danger',
                            default => 'badge-secondary'
                        };
                        
                        // Obtener estudiante asignado
                        $asignado_html = '<span class="text-muted">—</span>';
                        $asignacion_id = 0;
                        if($item['asignado'] > 0) {
                            $stmt2 = $pdo->prepare("SELECT a.id as asignacion_id, e.nombre_apellido, e.id FROM asignaciones_instrumentos a JOIN estudiantes e ON a.estudiante_id = e.id WHERE a.instrumento_id = ? AND a.estado_asignacion = 'activo' LIMIT 1");
                            $stmt2->execute([$item['id']]);
                            $est = $stmt2->fetch();
                            if($est) {
                                $asignacion_id = $est['asignacion_id'];
                                $asignado_html = '<a href="consultar.php?id=' . $est['id'] . '" class="text-decoration-none"><i class="fas fa-user-graduate me-1"></i>' . htmlspecialchars($est['nombre_apellido']) . '</a>';
                            }
                        }
                    ?>
                        <tr>
                            <td><code class="fw-semibold"><?php echo htmlspecialchars($item['numero_inventario']); ?></code></td>
                            <td>
                                <div class="fw-semibold"><?php echo htmlspecialchars($item['nombre']); ?></div>
                                <div class="small text-muted"><?php echo htmlspecialchars($item['categoria_nombre'] ?: 'Sin categoría'); ?></div>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($item['marca'] ?: '—'); ?>
                                <?php if($item['modelo']): ?><br><small class="text-muted"><?php echo htmlspecialchars($item['modelo']); ?></small><?php endif; ?>
                            </td>
                            <td><small><?php echo htmlspecialchars($item['serial'] ?: '—'); ?></small></td>
                            <td><span class="badge-custom <?php echo $badge_class; ?>"><i class="fas fa-<?php echo $estado_info['icon']; ?> me-1"></i><?php echo $estado_info['label']; ?></span></td>
                            <td><?php echo $asignado_html; ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <?php if($item['estado'] == 'disponible'): ?>
                                        <a href="asignar_instrumento.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-success btn-icon" title="Asignar">
                                            <i class="fas fa-user-plus"></i>
                                        </a>
                                    <?php elseif($item['estado'] == 'asignado' && $asignacion_id): ?>
                                        <a href="devolver_instrumento.php?id=<?php echo $asignacion_id; ?>" class="btn btn-sm btn-outline-warning btn-icon" onclick="return confirm('¿Registrar devolución?')" title="Devolver">
                                            <i class="fas fa-undo-alt"></i>
                                        </a>
                                    <?php endif; ?>
                                    <button onclick='editarInstrumento(<?php echo json_encode($item); ?>)' class="btn btn-sm btn-outline-primary btn-icon" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="?id=<?php echo $item['id']; ?>&accion=eliminar" class="btn btn-sm btn-outline-danger btn-icon" onclick="return confirm('¿Eliminar este instrumento?')" title="Eliminar">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="instrumentoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius: 24px; border: none;">
            <div class="modal-header" style="background: linear-gradient(135deg, #2563eb, #1e40af); color: white; border-radius: 24px 24px 0 0; border: none;">
                <h5 class="modal-title"><i class="fas fa-box me-2"></i>Registrar Instrumento</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="instrumentoForm">
                <div class="modal-body">
                    <input type="hidden" name="id" id="instrumento_id">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">N° Inventario <span class="text-danger">*</span></label>
                            <input type="text" name="numero_inventario" id="numero_inventario" class="form-control" required placeholder="Ej: INV-001">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Nombre del Instrumento <span class="text-danger">*</span></label>
                            <input type="text" name="nombre" id="nombre" class="form-control" required placeholder="Ej: Violín, Trompeta, Piano...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Categoría</label>
                            <select name="categoria_id" id="categoria_id" class="form-select">
                                <option value="">Seleccione...</option>
                                <?php foreach($categorias as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Marca</label>
                            <input type="text" name="marca" id="marca" class="form-control" placeholder="Ej: Yamaha">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Modelo</label>
                            <input type="text" name="modelo" id="modelo" class="form-control" placeholder="Ej: V5">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">N° Serial</label>
                            <input type="text" name="serial" id="serial" class="form-control" placeholder="Número único">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Estatus</label>
                            <select name="estado" id="estado" class="form-select">
                                <option value="disponible">✅ Disponible</option>
                                <option value="asignado">📌 Asignado</option>
                                <option value="en_mantenimiento">🔧 Mantenimiento</option>
                                <option value="dado_baja">❌ Dado de Baja</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Costo</label>
                            <input type="number" step="0.01" name="costo" id="costo" class="form-control" placeholder="0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Proveedor</label>
                            <input type="text" name="proveedor" id="proveedor" class="form-control" placeholder="Casa musical">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Fecha Adquisición</label>
                            <input type="date" name="fecha_adquisicion" id="fecha_adquisicion" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Observaciones</label>
                            <textarea name="observaciones" id="observaciones" class="form-control" rows="2" placeholder="Notas adicionales..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #e5e7eb;">
                    <button type="button" class="btn-outline-custom" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" name="guardar_instrumento" class="btn-primary-custom">Guardar Instrumento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function aplicarFiltros() {
    let search = document.querySelector('input[name="search"]').value;
    let categoria = document.querySelector('select[name="categoria"]').value;
    let estado = document.querySelector('select[name="estatus"]').value;
    let orden = document.querySelector('select[name="orden"]').value;
    window.location.href = `?search=${encodeURIComponent(search)}&categoria=${categoria}&estatus=${estado}&orden=${orden}`;
}

function resetForm() {
    document.getElementById('instrumento_id').value = '';
    document.getElementById('numero_inventario').value = '';
    document.getElementById('nombre').value = '';
    document.getElementById('marca').value = '';
    document.getElementById('modelo').value = '';
    document.getElementById('serial').value = '';
    document.getElementById('categoria_id').value = '';
    document.getElementById('estado').value = 'disponible';
    document.getElementById('fecha_adquisicion').value = '';
    document.getElementById('costo').value = '';
    document.getElementById('proveedor').value = '';
    document.getElementById('observaciones').value = '';
    document.getElementById('instrumentoForm').action = 'gestion_instrumentos.php';
}

function editarInstrumento(data) {
    document.getElementById('instrumento_id').value = data.id;
    document.getElementById('numero_inventario').value = data.numero_inventario;
    document.getElementById('nombre').value = data.nombre;
    document.getElementById('marca').value = data.marca || '';
    document.getElementById('modelo').value = data.modelo || '';
    document.getElementById('serial').value = data.serial || '';
    document.getElementById('categoria_id').value = data.categoria_id || '';
    document.getElementById('estado').value = data.estado;
    document.getElementById('fecha_adquisicion').value = data.fecha_adquisicion || '';
    document.getElementById('costo').value = data.costo || '';
    document.getElementById('proveedor').value = data.proveedor || '';
    document.getElementById('observaciones').value = data.observaciones || '';
    document.getElementById('instrumentoForm').action = 'gestion_instrumentos.php?id=' + data.id + '&accion=editar';
    
    new bootstrap.Modal(document.getElementById('instrumentoModal')).show();
}

<?php if(isset($_GET['msg']) && $_GET['msg'] == 'ok'): ?>
Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Éxito', text: 'Operación completada', showConfirmButton: false, timer: 3000 });
<?php endif; ?>
</script>
</body>
</html>