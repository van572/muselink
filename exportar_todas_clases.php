<?php
include 'auth.php';
if (!tienePermiso('exportar_datos') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';

$profesor = $_GET['profesor'] ?? '';
$tipo = $_GET['tipo'] ?? 'taller'; // taller o individual

if (empty($profesor)) {
    // Mostrar formulario para seleccionar profesor
    $profesores = $pdo->query("SELECT DISTINCT profesor FROM clases WHERE activo = 1 ORDER BY profesor")->fetchAll();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Exportar Clases por Profesor</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light py-5">
        <div class="container">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4><i class="fas fa-file-export"></i> Exportar Asistencias por Profesor</h4>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Seleccionar Profesor</label>
                            <select name="profesor" class="form-select" required>
                                <option value="">-- Seleccione --</option>
                                <?php foreach($profesores as $p): ?>
                                    <option value="<?php echo htmlspecialchars($p['profesor']); ?>"><?php echo htmlspecialchars($p['profesor']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Formato de Exportación</label>
                            <select name="tipo" class="form-select">
                                <option value="taller">Taller (24 Clases)</option>
                                <option value="individual">Individual (3x12 Clases)</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Exportar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Configurar headers para Excel
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="asistencias_' . $profesor . '_' . date('Y-m-d') . '.xls"');

// Obtener todas las clases del profesor
$clases = $pdo->prepare("SELECT * FROM clases WHERE profesor = ? AND activo = 1 ORDER BY nombre_clase");
$clases->execute([$profesor]);
$lista_clases = $clases->fetchAll();

$config = $pdo->query("SELECT * FROM configuracion_exportacion LIMIT 1")->fetch();
$nucleo = $config['nucleo'] ?? 'Santa Teresa del Tuy';
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Asistencias - Prof. <?php echo htmlspecialchars($profesor); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Arial', sans-serif; font-size: 10pt; padding: 20px; }
        .page-break { page-break-before: always; margin-top: 30px; }
        .header-clase { background: #f0f0f0; padding: 10px; margin: 20px 0 10px 0; border-left: 4px solid #2563eb; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .data-table td, .data-table th { border: 1px solid #000; padding: 4px; font-size: 9pt; }
        .data-table th { background: #e0e0e0; text-align: center; }
        .col-nombre { width: 200px; }
        .col-dia { width: 35px; text-align: center; }
    </style>
</head>
<body>

<?php foreach($lista_clases as $idx => $clase): 
    if($idx > 0): ?><div class="page-break"></div><?php endif; ?>
    
    <!-- Encabezado de la clase -->
    <div class="header-clase">
        <strong>Núcleo:</strong> <?php echo strtoupper(htmlspecialchars($nucleo)); ?> &nbsp;|&nbsp;
        <strong>Profesor:</strong> <?php echo htmlspecialchars($clase['profesor']); ?> &nbsp;|&nbsp;
        <strong>Cátedra:</strong> <?php echo htmlspecialchars($clase['nombre_clase']); ?> &nbsp;|&nbsp;
        <strong>Año Electivo:</strong> 2024-2025
    </div>
    
    <?php
    // Obtener estudiantes de esta clase
    $estudiantes = $pdo->prepare("
        SELECT e.nombre_apellido 
        FROM inscripciones_clases ic 
        JOIN estudiantes e ON ic.estudiante_id = e.id 
        WHERE ic.clase_id = ? AND ic.estado = 'activo'
        ORDER BY e.nombre_apellido
    ");
    $estudiantes->execute([$clase['id']]);
    $lista_estudiantes = $estudiantes->fetchAll();
    
    if($tipo == 'taller'): ?>
        <!-- Formato Taller 24 Clases -->
        <table class="data-table">
            <thead>
                <tr><th class="col-nombre">Nombre Y Apellido</th><?php for($i = 1; $i <= 24; $i++): ?><th class="col-dia"><?php echo $i; ?></th><?php endfor; ?><th>NL</th><th>Obs</th></tr>
            </thead>
            <tbody>
                <?php if(empty($lista_estudiantes)): ?>
                    <tr><td colspan="26" class="text-center">No hay estudiantes inscritos</td></tr>
                <?php else: ?>
                    <?php foreach($lista_estudiantes as $est): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($est['nombre_apellido']); ?></td>
                        <?php for($i = 1; $i <= 24; $i++): ?><td></td><?php endfor; ?>
                        <td></td><td></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php else: ?>
        <!-- Formato Individual 3x12 Clases -->
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-nombre" rowspan="2">Nombre Y Apellido</th>
                    <th colspan="13">Primer Lapso</th>
                    <th colspan="13">Segundo Lapso</th>
                    <th colspan="13">Tercer Lapso</th>
                    <th rowspan="2">Obs</th>
                </tr>
                <tr>
                    <?php for($i = 1; $i <= 12; $i++): ?><th><?php echo $i; ?></th><?php endfor; ?><th>NL</th>
                    <?php for($i = 1; $i <= 12; $i++): ?><th><?php echo $i; ?></th><?php endfor; ?><th>NL</th>
                    <?php for($i = 1; $i <= 12; $i++): ?><th><?php echo $i; ?></th><?php endfor; ?><th>NL</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($lista_estudiantes)): ?>
                    <tr><td colspan="40" class="text-center">No hay estudiantes inscritos</td></tr>
                <?php else: ?>
                    <?php foreach($lista_estudiantes as $est): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($est['nombre_apellido']); ?></td>
                        <?php for($i = 1; $i <= 12; $i++): ?><td></td><?php endfor; ?><td></td>
                        <?php for($i = 1; $i <= 12; $i++): ?><td></td><?php endfor; ?><td></td>
                        <?php for($i = 1; $i <= 12; $i++): ?><td></td><?php endfor; ?><td></td>
                        <td></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>
    
    <!-- Firmas -->
    <table style="width: 100%; margin-top: 20px;">
        <tr>
            <td style="width: 50%; border-top: 1px solid #000; text-align: center;">Firma del Profesor(a)</td>
            <td style="width: 50%; border-top: 1px solid #000; text-align: center;">Firma y Sello de Dirección</td>
        </tr>
    </table>

<?php endforeach; ?>

</body>
</html>