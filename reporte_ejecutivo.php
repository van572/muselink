<?php
include 'auth.php';
if (!tienePermiso('reportes_ver') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';
include 'funciones.php';

// Verificar conexión a la base de datos
if (!$pdo) {
    die("Error de conexión a la base de datos");
}

// Obtener estadísticas con try-catch para evitar errores
try {
    // Estadísticas de estudiantes
    $total_estudiantes = $pdo->query("SELECT COUNT(*) FROM estudiantes WHERE estado = 'activo'")->fetchColumn();
    $total_estudiantes_inactivos = $pdo->query("SELECT COUNT(*) FROM estudiantes WHERE estado IN ('inactivo', 'retirado')")->fetchColumn();
    $total_egresados = $pdo->query("SELECT COUNT(*) FROM estudiantes WHERE estado = 'egresado'")->fetchColumn();
    $total_estudiantes_total = $total_estudiantes + $total_estudiantes_inactivos + $total_egresados;
    
    // Estadísticas de profesores y clases
    $total_profesores = $pdo->query("SELECT COUNT(DISTINCT profesor) FROM clases WHERE profesor IS NOT NULL AND profesor != ''")->fetchColumn();
    $total_clases = $pdo->query("SELECT COUNT(*) FROM clases WHERE activo = 1")->fetchColumn();
    
    // Estadísticas de instrumentos
    $total_instrumentos = $pdo->query("SELECT COUNT(*) FROM instrumentos")->fetchColumn();
    $total_instrumentos_asignados = $pdo->query("SELECT COUNT(*) FROM instrumentos WHERE estado = 'asignado'")->fetchColumn();
    
    // Top programas
    $programas = $pdo->query("SELECT programa, COUNT(*) as total FROM estudiantes WHERE estado = 'activo' GROUP BY programa ORDER BY total DESC LIMIT 10")->fetchAll();
    
    // Distribución por género (si existe la columna)
    try {
        $total_masculino = $pdo->query("SELECT COUNT(*) FROM estudiantes WHERE genero = 'Masculino' AND estado = 'activo'")->fetchColumn();
        $total_femenino = $pdo->query("SELECT COUNT(*) FROM estudiantes WHERE genero = 'Femenino' AND estado = 'activo'")->fetchColumn();
        $total_genero_null = $total_estudiantes - $total_masculino - $total_femenino;
    } catch (Exception $e) {
        $total_masculino = 0;
        $total_femenino = 0;
        $total_genero_null = $total_estudiantes;
    }
    
    // Distribución por estado
    $estados_distribucion = [
        'Activos' => $total_estudiantes,
        'Inactivos' => $total_estudiantes_inactivos,
        'Egresados' => $total_egresados
    ];
    
} catch (Exception $e) {
    // Valores por defecto si hay error
    $total_estudiantes = 0;
    $total_estudiantes_inactivos = 0;
    $total_egresados = 0;
    $total_estudiantes_total = 0;
    $total_profesores = 0;
    $total_clases = 0;
    $total_instrumentos = 0;
    $total_instrumentos_asignados = 0;
    $programas = [];
    $total_masculino = 0;
    $total_femenino = 0;
    $total_genero_null = 0;
    $estados_distribucion = ['Activos' => 0, 'Inactivos' => 0, 'Egresados' => 0];
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Ejecutivo MUSELINK</title>
    <style>
        @media print {
            body { margin: 0; padding: 0; }
            .no-print { display: none; }
            .page-break { page-break-before: always; }
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', 'Arial', sans-serif; 
            background: white; 
            padding: 20px;
            color: #1e293b;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { 
            text-align: center; 
            margin-bottom: 30px; 
            padding-bottom: 20px;
            border-bottom: 3px solid #2563eb;
        }
        .header h1 { 
            color: #2563eb; 
            font-size: 28px;
            margin-bottom: 5px;
        }
        .header h2 { 
            color: #475569; 
            font-size: 18px;
            font-weight: normal;
            margin-bottom: 10px;
        }
        .date { 
            text-align: right; 
            color: #64748b; 
            font-size: 12px;
            margin-bottom: 20px;
        }
        .section { 
            margin-bottom: 30px;
            background: #f8fafc;
            border-radius: 12px;
            padding: 15px;
        }
        .section-title { 
            font-size: 18px; 
            font-weight: 600; 
            color: #1e293b;
            margin-bottom: 15px;
            padding-left: 10px;
            border-left: 4px solid #2563eb;
        }
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 15px; 
            margin-bottom: 20px;
        }
        .stat-card { 
            background: white; 
            border-radius: 12px; 
            padding: 15px; 
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
        }
        .stat-number { 
            font-size: 28px; 
            font-weight: 700; 
            color: #2563eb;
        }
        .stat-label { 
            font-size: 12px; 
            color: #64748b;
            margin-top: 5px;
        }
        .stat-number-success { color: #10b981; }
        .stat-number-warning { color: #f59e0b; }
        .stat-number-danger { color: #ef4444; }
        
        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 10px;
            background: white;
            border-radius: 8px;
            overflow: hidden;
        }
        .data-table th, .data-table td { 
            border: 1px solid #e2e8f0; 
            padding: 10px; 
            text-align: left;
        }
        .data-table th { 
            background: #f1f5f9; 
            font-weight: 600;
            color: #1e293b;
        }
        .data-table tr:hover { background: #f8fafc; }
        
        .footer { 
            text-align: center; 
            margin-top: 40px; 
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            font-size: 11px;
            color: #94a3b8;
        }
        .btn-print {
            background: #2563eb;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 10px;
        }
        .btn-back {
            background: #64748b;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-print:hover, .btn-back:hover { opacity: 0.9; transform: translateY(-1px); }
        .progress-bar {
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            height: 8px;
            margin-top: 5px;
        }
        .progress-fill {
            background: #2563eb;
            height: 100%;
            border-radius: 10px;
        }
        @media (max-width: 768px) {
            body { padding: 10px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .data-table { font-size: 12px; }
        }
    </style>
</head>
<body>
<div class="container">
    <!-- Botones de acción (no se imprimen) -->
    <div class="no-print" style="margin-bottom: 30px; text-align: center;">
        <button onclick="window.print()" class="btn-print">
            <i class="fas fa-print"></i> 🖨️ Imprimir / Guardar PDF
        </button>
        <a href="index.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> ← Volver
        </a>
    </div>

    <!-- Encabezado del reporte -->
    <div class="header">
        <h1>🎵 MUSELINK</h1>
        <h2>Reporte Ejecutivo de Gestión Académica</h2>
        <p>Año Electivo 2024-2025</p>
    </div>

    <div class="date">
        Fecha de emisión: <?php echo date('d/m/Y \a \l\a\s H:i:s'); ?>
    </div>

    <!-- Resumen General -->
    <div class="section">
        <div class="section-title">📊 Resumen General</div>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($total_estudiantes); ?></div>
                <div class="stat-label">Estudiantes Activos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-number-warning"><?php echo number_format($total_estudiantes_inactivos); ?></div>
                <div class="stat-label">Inactivos/Retirados</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-number-success"><?php echo number_format($total_egresados); ?></div>
                <div class="stat-label">Egresados</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($total_estudiantes_total); ?></div>
                <div class="stat-label">Total Registrados</div>
            </div>
        </div>
    </div>

    <!-- Recursos Académicos -->
    <div class="section">
        <div class="section-title">🎓 Recursos Académicos</div>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($total_profesores); ?></div>
                <div class="stat-label">Profesores</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($total_clases); ?></div>
                <div class="stat-label">Clases Activas</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($total_instrumentos); ?></div>
                <div class="stat-label">Instrumentos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-number-warning"><?php echo number_format($total_instrumentos_asignados); ?></div>
                <div class="stat-label">Instrumentos Asignados</div>
            </div>
        </div>
    </div>

    <!-- Top Programas -->
    <div class="section">
        <div class="section-title">🎵 Programas con más estudiantes</div>
        <?php if(count($programas) > 0): ?>
        <table class="data-table">
            <thead>
                <tr><th>Programa / Instrumento</th><th>Cantidad</th><th>Porcentaje</th></tr>
            </thead>
            <tbody>
                <?php foreach($programas as $p): 
                    $porcentaje = $total_estudiantes > 0 ? round(($p['total'] / $total_estudiantes) * 100, 1) : 0;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($p['programa'] ?: 'No especificado'); ?></td>
                    <td class="stat-number-primary"><?php echo $p['total']; ?></td>
                    <td>
                        <?php echo $porcentaje; ?>%
                        <div class="progress-bar"><div class="progress-fill" style="width: <?php echo $porcentaje; ?>%;"></div></div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p class="text-muted">No hay datos de programas disponibles.</p>
        <?php endif; ?>
    </div>

    <!-- Distribución por Género -->
    <div class="section">
        <div class="section-title">👥 Distribución por Género</div>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number stat-number-primary"><?php echo number_format($total_masculino); ?></div>
                <div class="stat-label">👨 Masculino</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-number-success"><?php echo number_format($total_femenino); ?></div>
                <div class="stat-label">👩 Femenino</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-number-warning"><?php echo number_format($total_genero_null); ?></div>
                <div class="stat-label">📋 No especificado</div>
            </div>
        </div>
    </div>

    <!-- Distribución por Estatus -->
    <div class="section">
        <div class="section-title">📌 Distribución por Estatus</div>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number stat-number-primary"><?php echo number_format($estados_distribucion['Activos']); ?></div>
                <div class="stat-label">Activos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-number-warning"><?php echo number_format($estados_distribucion['Inactivos']); ?></div>
                <div class="stat-label">Inactivos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-number-success"><?php echo number_format($estados_distribucion['Egresados']); ?></div>
                <div class="stat-label">Egresados</div>
            </div>
        </div>
    </div>

    <!-- Pie de página -->
    <div class="footer">
        <p>MUSELINK - Sistema de Gestión Académica</p>
        <p>Reporte generado automáticamente el <?php echo date('d/m/Y \a \l\a\s H:i:s'); ?></p>
        <p>* Este documento es una constancia oficial del estado académico de la institución.</p>
    </div>
</div>

<script>
// Solo para mostrar mensaje al imprimir
window.onbeforeprint = function() {
    console.log('Preparando impresión...');
};
</script>
</body>
</html>