<?php
include 'auth.php';
if (!tienePermiso('exportar_datos') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';

$clase_id = $_GET['clase_id'] ?? 0;
$formato = $_GET['formato'] ?? 'html';

if (!$clase_id) {
    die("ID de clase no especificado");
}

// Obtener información de la clase
$clase = $pdo->prepare("SELECT * FROM clases WHERE id = ?");
$clase->execute([$clase_id]);
$info_clase = $clase->fetch();

if (!$info_clase) {
    die("Clase no encontrada");
}

// Obtener estudiantes inscritos
$estudiantes = $pdo->prepare("
    SELECT e.nombre_apellido, e.id, e.ci
    FROM inscripciones_clases ic 
    JOIN estudiantes e ON ic.estudiante_id = e.id 
    WHERE ic.clase_id = ? AND ic.estado = 'activo'
    ORDER BY e.nombre_apellido
");
$estudiantes->execute([$clase_id]);
$lista_estudiantes = $estudiantes->fetchAll();

$config = $pdo->query("SELECT * FROM configuracion_exportacion LIMIT 1")->fetch();
$nucleo = $config['nucleo'] ?? 'Santa Teresa del Tuy';

// Versión HTML responsive para móviles
if ($formato == 'html') {
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
        <title>Clase Individual - <?php echo htmlspecialchars($info_clase['nombre_clase']); ?></title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background: #f5f5f5; padding: 16px; }
            .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #8b5cf6, #6d28d9); color: white; padding: 20px; text-align: center; }
            .header h1 { font-size: 1.3rem; margin-bottom: 8px; }
            .header p { font-size: 0.75rem; opacity: 0.9; }
            .info-card { background: #f8fafc; padding: 15px; margin: 16px; border-radius: 12px; border-left: 4px solid #8b5cf6; }
            .info-card p { margin: 6px 0; font-size: 0.8rem; }
            .lapso-badge { background: #e0e7ff; padding: 8px 12px; margin: 16px; border-radius: 20px; display: inline-block; font-size: 0.75rem; font-weight: 600; }
            .student-list { margin: 0 16px 16px 16px; }
            .student-card { background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px; margin-bottom: 10px; }
            .student-name { font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; }
            .student-doc { font-size: 0.7rem; color: #64748b; margin-bottom: 10px; }
            .lapsos-grid { display: flex; flex-direction: column; gap: 10px; margin-top: 8px; }
            .lapso-row { display: flex; flex-wrap: wrap; align-items: center; gap: 5px; }
            .lapso-label { font-size: 0.7rem; font-weight: 600; width: 60px; }
            .attendance-grid { display: flex; flex-wrap: wrap; gap: 4px; flex: 1; }
            .attendance-cell { background: #f1f5f9; border-radius: 6px; padding: 4px 6px; text-align: center; min-width: 32px; }
            .attendance-cell span { display: block; font-size: 0.55rem; color: #64748b; }
            .attendance-cell strong { font-size: 0.7rem; }
            .nl-cell { background: #fee2e2; }
            .signature { margin: 16px; padding: 16px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 16px; }
            .signature div { text-align: center; flex: 1; }
            .signature hr { margin-top: 25px; border: none; border-top: 1px solid #000; width: 80%; margin-left: auto; margin-right: auto; }
            .btn-print { display: block; margin: 16px; padding: 12px; background: #8b5cf6; color: white; text-align: center; text-decoration: none; border-radius: 12px; font-weight: 600; }
            .btn-back { background: #64748b; margin-top: 8px; }
            @media print {
                body { background: white; padding: 0; }
                .btn-print { display: none; }
                .container { box-shadow: none; }
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🎵 <?php echo htmlspecialchars($info_clase['nombre_clase']); ?></h1>
                <p>Registro de Asistencia - Individual (3 Lapsos x 12 Clases)</p>
            </div>
            
            <div class="info-card">
                <p><strong>📌 Núcleo:</strong> <?php echo htmlspecialchars($nucleo); ?></p>
                <p><strong>👨‍🏫 Profesor:</strong> <?php echo htmlspecialchars($info_clase['profesor']); ?></p>
                <p><strong>📅 Horario:</strong> <?php echo htmlspecialchars($info_clase['dia_semana']); ?> <?php echo substr($info_clase['hora_inicio'], 0, 5); ?> - <?php echo substr($info_clase['hora_fin'], 0, 5); ?></p>
                <p><strong>👥 Estudiantes:</strong> <?php echo count($lista_estudiantes); ?></p>
            </div>
            
            <div class="text-center">
                <span class="lapso-badge">📖 Primer Lapso (Clases 1-12)</span>
                <span class="lapso-badge">📖 Segundo Lapso (Clases 13-24)</span>
                <span class="lapso-badge">📖 Tercer Lapso (Clases 25-36)</span>
            </div>
            
            <div class="student-list">
                <h3 style="font-size: 0.9rem; margin-bottom: 12px;"><i class="fas fa-users"></i> Lista de Estudiantes</h3>
                <?php if(empty($lista_estudiantes)): ?>
                    <div class="student-card" style="text-align: center; color: #64748b;">No hay estudiantes inscritos</div>
                <?php endif; ?>
                <?php foreach($lista_estudiantes as $idx => $est): ?>
                <div class="student-card">
                    <div class="student-name"><?php echo ($idx+1) . '. ' . htmlspecialchars($est['nombre_apellido']); ?></div>
                    <div class="student-doc">CI: <?php echo htmlspecialchars($est['ci'] ?: 'No registrada'); ?></div>
                    <div class="lapsos-grid">
                        <?php for($lapso = 0; $lapso < 3; $lapso++): ?>
                            <div class="lapso-row">
                                <div class="lapso-label"><?php echo $lapso == 0 ? '1er Lapso' : ($lapso == 1 ? '2do Lapso' : '3er Lapso'); ?>:</div>
                                <div class="attendance-grid">
                                    <?php for($i = 1; $i <= 12; $i++): ?>
                                        <div class="attendance-cell">
                                            <span>Clase</span>
                                            <strong><?php echo $i; ?></strong>
                                        </div>
                                    <?php endfor; ?>
                                    <div class="attendance-cell nl-cell">
                                        <span>NL</span>
                                        <strong>✗</strong>
                                    </div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="signature">
                <div>
                    <hr>
                    <small>Firma del Profesor(a)</small>
                </div>
                <div>
                    <hr>
                    <small>Firma y Sello de Dirección</small>
                </div>
            </div>
            
            <a href="#" class="btn-print" onclick="window.print(); return false;">🖨️ Imprimir / Guardar como PDF</a>
            <a href="exportar_individual_excel.php?clase_id=<?php echo $clase_id; ?>&formato=excel" class="btn-print btn-back" style="background: #22c55e;">📊 Descargar Excel</a>
            <a href="gestion_clases.php" class="btn-print btn-back" style="background: #64748b;">← Volver a Clases</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Versión Excel
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="individual_' . $info_clase['id'] . '_' . date('Y-m-d') . '.xls"');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Individual - <?php echo htmlspecialchars($info_clase['nombre_clase']); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Arial', sans-serif; padding: 20px; }
        .header-table { width: 100%; margin-bottom: 15px; }
        .header-table td { padding: 4px; }
        .title-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .title-table th, .title-table td { border: 1px solid #000; padding: 6px; text-align: center; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table td, .data-table th { border: 1px solid #000; padding: 4px; font-size: 9pt; }
        .data-table th { background: #e0e0e0; text-align: center; }
        .col-nombre { width: 200px; }
        .col-dia { width: 30px; text-align: center; }
        .col-nl { width: 30px; text-align: center; background: #fff3cd; }
        .signature { margin-top: 30px; width: 100%; }
        .signature td { padding-top: 30px; text-align: center; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr><td><strong>Núcleo:</strong> <?php echo htmlspecialchars($nucleo); ?></td><td><strong>Año Electivo:</strong> 2024-2025</tr>
        <tr><td><strong>Profesor(a):</strong> <?php echo htmlspecialchars($info_clase['profesor']); ?></td><td><strong>Momentos:</strong> 3 Lapsos x 12 Clases</td></tr>
        <tr><td><strong>Cátedra:</strong> <?php echo htmlspecialchars($info_clase['nombre_clase']); ?></td><td></td></tr>
        <tr><td><strong>Nivel:</strong> <?php echo htmlspecialchars($info_clase['nivel'] ?? 'Iniciación'); ?></td><td></td></tr>
        <tr><td><strong>Horario:</strong> <?php echo htmlspecialchars($info_clase['dia_semana']); ?> <?php echo substr($info_clase['hora_inicio'], 0, 5); ?> - <?php echo substr($info_clase['hora_fin'], 0, 5); ?></td><td></td></tr>
    </table>

    <table class="title-table">
        <tr><th rowspan="3">Nombre Y Apellido</th><th colspan="13">Primer Lapso</th><th colspan="13">Segundo Lapso</th><th colspan="13">Tercer Lapso</th><th rowspan="3">Obs</th></tr>
        <tr><?php for($i = 1; $i <= 12; $i++): ?><th><?php echo $i; ?></th><?php endfor; ?><th>NL</th><?php for($i = 1; $i <= 12; $i++): ?><th><?php echo $i; ?></th><?php endfor; ?><th>NL</th><?php for($i = 1; $i <= 12; $i++): ?><th><?php echo $i; ?></th><?php endfor; ?><th>NL</th></tr>
    </table>

    <table class="data-table">
        <tbody>
            <?php if(empty($lista_estudiantes)): ?>
                <tr><td colspan="40" style="text-align: center;">No hay estudiantes inscritos</td></tr>
            <?php else: ?>
                <?php foreach($lista_estudiantes as $est): ?>
                <tr>
                    <td class="col-nombre"><strong><?php echo htmlspecialchars($est['nombre_apellido']); ?></strong></td>
                    <?php for($i = 0; $i < 39; $i++): ?><td class="col-dia"></td><?php endfor; ?>
                    <td></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="signature">
        <tr><td style="width: 50%; border-top: 1px solid #000; text-align: center;">Firma del Profesor(a)</td>
            <td style="width: 50%; border-top: 1px solid #000; text-align: center;">Firma y Sello de Dirección</td></tr>
    </table>
</body>
</html>
<?php
exit;
?>