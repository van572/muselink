<?php
include 'auth.php';
if (!tienePermiso('exportar_datos') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';

$formato = $_GET['formato'] ?? 'excel';
$programa_filtro = $_GET['programa'] ?? '';
$clase_filtro = $_GET['clase'] ?? '';

// Construir consulta
$where = "1=1";
$params = [];

if (!empty($programa_filtro)) {
    $where .= " AND e.programa = ?";
    $params[] = $programa_filtro;
}

if (!empty($clase_filtro)) {
    $where .= " AND c.id = ?";
    $params[] = $clase_filtro;
}

// Obtener datos
$sql = "SELECT 
            e.id,
            e.nombre_apellido as estudiante,
            e.ci as cedula,
            e.fecha_nacimiento as fecha_nacimiento,
            DATE_FORMAT(e.fecha_nacimiento, '%Y') as ano_nacimiento,
            TIMESTAMPDIFF(YEAR, e.fecha_nacimiento, CURDATE()) as edad,
            e.programa,
            e.direccion as direccion,
            m.nombre_apellido as madre,
            m.telf_movil as telf_madre,
            m.email as email_madre,
            p.nombre_apellido as padre,
            p.telf_movil as telf_padre,
            p.email as email_padre,
            l.nombre_apellido as representante_legal,
            l.telf_movil as telf_legal,
            e.rep_principal as representante_principal,
            e.condiciones_medicas,
            (SELECT COUNT(*) FROM inscripciones_clases WHERE estudiante_id = e.id) as num_clases,
            (SELECT GROUP_CONCAT(DISTINCT c2.nombre_clase SEPARATOR ', ') 
             FROM inscripciones_clases ic2 
             JOIN clases c2 ON ic2.clase_id = c2.id 
             WHERE ic2.estudiante_id = e.id) as clases_inscritas
        FROM estudiantes e
        LEFT JOIN representantes m ON e.id_madre = m.id
        LEFT JOIN representantes p ON e.id_padre = p.id
        LEFT JOIN representantes l ON e.id_legal = l.id
        WHERE $where
        ORDER BY e.programa, e.nombre_apellido";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$estudiantes = $stmt->fetchAll();

// Obtener programas para filtro
$programas = $pdo->query("SELECT DISTINCT programa FROM estudiantes WHERE programa IS NOT NULL ORDER BY programa")->fetchAll();

// Obtener clases para filtro
$clases = $pdo->query("SELECT id, nombre_clase FROM clases WHERE activo = 1 ORDER BY nombre_clase")->fetchAll();

// Estadísticas
$total_estudiantes = count($estudiantes);
$total_mujeres = 0; // Si tuvieras género
$total_hombres = 0;
$total_con_condiciones = 0;

foreach ($estudiantes as $e) {
    if (!empty($e['condiciones_medicas'])) $total_con_condiciones++;
}

// Si es PDF (usando HTML con estilo para imprimir)
if ($formato == 'pdf') {
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="reporte_muselink_' . date('Y-m-d') . '.html"');
} else {
    // Excel
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="reporte_muselink_' . date('Y-m-d') . '.xls"');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte MUSELINK - <?php echo date('d/m/Y'); ?></title>
    <style>
        /* Estilos profesionales que Excel respeta */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Calibri', 'Segoe UI', Arial, sans-serif;
            font-size: 11pt;
            background: white;
            padding: 20px;
        }
        
        .report-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #2563eb;
        }
        
        .report-header h1 {
            font-size: 24pt;
            color: #2563eb;
            margin-bottom: 5px;
        }
        
        .report-header h2 {
            font-size: 16pt;
            color: #475569;
            font-weight: normal;
        }
        
        .report-header p {
            font-size: 10pt;
            color: #64748b;
            margin-top: 10px;
        }
        
        .info-box {
            margin-bottom: 20px;
            padding: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }
        
        .info-box table {
            width: 100%;
            font-size: 10pt;
        }
        
        .info-box td {
            padding: 3px 10px;
        }
        
        .info-box td:first-child {
            font-weight: bold;
            width: 150px;
        }
        
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 10pt;
        }
        
        table.data-table th {
            background: #2563eb;
            color: white;
            padding: 10px 8px;
            text-align: center;
            border: 1px solid #1e40af;
            font-weight: bold;
        }
        
        table.data-table td {
            padding: 8px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        
        table.data-table tr:nth-child(even) {
            background: #f8fafc;
        }
        
        table.data-table tr:hover {
            background: #e0e7ff;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-left {
            text-align: left;
        }
        
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 9pt;
            font-weight: bold;
        }
        
        .badge-programa {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .badge-edad {
            background: #fef3c7;
            color: #92400e;
        }
        
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 9pt;
            color: #64748b;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        @media print {
            body {
                padding: 0;
                margin: 0;
            }
            .no-print {
                display: none;
            }
            table.data-table th {
                background: #ccc !important;
                color: black !important;
            }
        }
        
        /* Estilos para columnas específicas */
        .col-programa { width: 15%; }
        .col-estudiante { width: 20%; }
        .col-cedula { width: 10%; }
        .col-edad { width: 5%; text-align: center; }
        .col-representante { width: 20%; }
        .col-contacto { width: 15%; }
        .col-clases { width: 15%; }
    </style>
</head>
<body>

<div class="report-header">
    <h1>🎵 MUSELINK</h1>
    <h2>Reporte General de Estudiantes</h2>
    <p>Generado el: <?php echo date('d/m/Y H:i:s'); ?></p>
</div>

<!-- Información del reporte -->
<div class="info-box">
    <table>
        <tr>
            <td>📊 Total de estudiantes:</td>
            <td><strong><?php echo $total_estudiantes; ?></strong></td>
            <td>📋 Total de programas:</td>
            <td><strong><?php echo count($programas); ?></strong></td>
        </tr>
        <tr>
            <td>🏥 Con condiciones médicas:</td>
            <td><strong><?php echo $total_con_condiciones; ?></strong></td>
            <td>📚 Total de clases activas:</td>
            <td><strong><?php echo count($clases); ?></strong></td>
        </tr>
        <?php if(!empty($programa_filtro)): ?>
        <tr>
            <td>🎯 Filtro por programa:</td>
            <td colspan="3"><strong><?php echo htmlspecialchars($programa_filtro); ?></strong></td>
        </tr>
        <?php endif; ?>
        <?php if(!empty($clase_filtro)): ?>
        <tr>
            <td>🎯 Filtro por clase:</td>
            <td colspan="3"><strong><?php echo htmlspecialchars($clase_filtro); ?></strong></td>
        </tr>
        <?php endif; ?>
    </table>
</div>

<!-- Tabla principal de estudiantes -->
<table class="data-table">
    <thead>
        <tr>
            <th class="col-programa">Programa</th>
            <th class="col-estudiante">Estudiante</th>
            <th class="col-cedula">Cédula</th>
            <th class="col-edad">Edad</th>
            <th class="col-representante">Representante Principal</th>
            <th class="col-contacto">Contacto</th>
            <th class="col-clases">Clases Inscritas</th>
        </tr>
    </thead>
    <tbody>
        <?php if(count($estudiantes) > 0): ?>
            <?php foreach($estudiantes as $e): ?>
                <?php
                // Determinar representante principal y su contacto
                $rep_nombre = '';
                $rep_telefono = '';
                $rep_email = '';
                
                switch($e['representante_principal']) {
                    case 'Madre':
                        $rep_nombre = $e['madre'];
                        $rep_telefono = $e['telf_madre'];
                        $rep_email = $e['email_madre'];
                        break;
                    case 'Padre':
                        $rep_nombre = $e['padre'];
                        $rep_telefono = $e['telf_padre'];
                        $rep_email = $e['email_padre'];
                        break;
                    case 'Legal':
                        $rep_nombre = $e['representante_legal'];
                        $rep_telefono = $e['telf_legal'];
                        $rep_email = $e['email_legal'];
                        break;
                    default:
                        $rep_nombre = $e['madre'] ?: $e['padre'] ?: $e['representante_legal'];
                        $rep_telefono = $e['telf_madre'] ?: $e['telf_padre'] ?: $e['telf_legal'];
                }
                ?>
                <tr>
                    <td>
                        <span class="badge badge-programa"><?php echo htmlspecialchars($e['programa']); ?></span>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($e['estudiante']); ?></strong>
                        <?php if(!empty($e['condiciones_medicas'])): ?>
                            <br><small style="color: #f59e0b;">⚠️ Condición médica</small>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><?php echo $e['cedula'] ?: '-'; ?></td>
                    <td class="text-center">
                        <span class="badge badge-edad"><?php echo $e['edad']; ?> años</span>
                    </td>
                    <td>
                        <?php if($rep_nombre): ?>
                            <strong><?php echo htmlspecialchars($rep_nombre); ?></strong><br>
                            <small> Rol: <?php echo $e['representante_principal']; ?></small>
                        <?php else: ?>
                            <span class="text-muted">No registrado</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($rep_telefono): ?>
                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($rep_telefono); ?><br>
                        <?php endif; ?>
                        <?php if($rep_email): ?>
                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($rep_email); ?>
                        <?php endif; ?>
                        <?php if(!$rep_telefono && !$rep_email): ?>
                            <span class="text-muted">Sin contacto</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($e['num_clases'] > 0): ?>
                            <span class="badge" style="background: #22c55e; color: white;"><?php echo $e['num_clases']; ?> clases</span>
                            <br>
                            <small><?php echo htmlspecialchars(substr($e['clases_inscritas'], 0, 50)); ?>...</small>
                        <?php else: ?>
                            <span class="text-muted">Sin inscripciones</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" class="text-center" style="padding: 50px;">
                    <i class="fas fa-inbox fa-2x text-muted mb-2 d-block"></i>
                    No hay estudiantes registrados con los filtros seleccionados
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="7" class="text-right">
                Total registros: <?php echo $total_estudiantes; ?>
            </th>
        </tr>
    </tfoot>
</table>

<!-- Resumen por programa -->
<?php if(empty($programa_filtro) && !$formato == 'pdf'): ?>
<div class="page-break"></div>
<div class="report-header">
    <h2>📊 Resumen por Programa</h2>
</div>

<table class="data-table">
    <thead>
        <tr><th>Programa</th><th>Cantidad</th><th>% del total</th></optgroup>
    </thead>
    <tbody>
        <?php
        $resumen_programas = [];
        foreach($estudiantes as $e) {
            $prog = $e['programa'];
            if(!isset($resumen_programas[$prog])) $resumen_programas[$prog] = 0;
            $resumen_programas[$prog]++;
        }
        foreach($resumen_programas as $prog => $cant):
            $porcentaje = round(($cant / $total_estudiantes) * 100, 1);
        ?>
        <tr>
            <td><?php echo htmlspecialchars($prog); ?></td>
            <td class="text-center"><?php echo $cant; ?></td>
            <td class="text-center"><?php echo $porcentaje; ?>%</td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<!-- Pie de página -->
<div class="footer">
    <p>
        MUSELINK - Sistema de Gestión Académica<br>
        Reporte generado automáticamente el <?php echo date('d/m/Y \a \l\a\s H:i:s'); ?>
    </p>
    <p>
        <small>* Este documento es válido como constancia de registro.</small>
    </p>
</div>

<!-- Scripts opcionales solo para pantalla (no afectan Excel) -->
<?php if($formato == 'pdf'): ?>
<script>
    window.onload = function() {
        window.print();
    }
</script>
<?php endif; ?>
</body>
</html>