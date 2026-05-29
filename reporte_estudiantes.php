<?php
include 'auth.php';
if (!tienePermiso('reportes_ver') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';

$programa = $_GET['programa'] ?? '';
$programas = $pdo->query("SELECT DISTINCT programa FROM estudiantes WHERE programa IS NOT NULL ORDER BY programa")->fetchAll();

// Prevención de inyección SQL
$sql = "SELECT e.*, m.nombre_apellido as madre, p.nombre_apellido as padre
        FROM estudiantes e
        LEFT JOIN representantes m ON e.id_madre = m.id
        LEFT JOIN representantes p ON e.id_padre = p.id";

$params = [];
if ($programa) {
    $sql .= " WHERE e.programa = ?";
    $params[] = $programa;
}
$sql .= " ORDER BY e.programa, e.nombre_apellido";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$estudiantes = $stmt->fetchAll();

$agrupados = [];
foreach($estudiantes as $e) { $agrupados[$e['programa']][] = $e; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Estudiantes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #f8fafc, #e2e8f0); padding: 40px 0; font-family: 'Segoe UI', sans-serif; }
        .glass-card { background: rgba(255,255,255,0.95); border-radius: 24px; padding: 25px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
        .programa-header { background: linear-gradient(135deg, #2563eb, #1e40af); color: white; padding: 15px 20px; border-radius: 12px; margin: 20px 0 15px 0; }
        @media print { .no-print { display: none; } body { background: white; } .glass-card { box-shadow: none; padding: 0; } }
    </style>
</head>
<body>
<div class="container">
    <div class="glass-card">
        <h3 class="text-primary mb-4 no-print"><i class="fas fa-chart-bar"></i> Reporte por Programa</h3>
        
        <form method="GET" class="row g-3 mb-4 no-print bg-light p-3 rounded-4">
            <div class="col-md-5">
                <select name="programa" class="form-select">
                    <option value="">Todos los programas</option>
                    <?php foreach($programas as $p): ?>
                        <option value="<?= htmlspecialchars($p['programa']) ?>" <?= $programa == $p['programa'] ? 'selected' : '' ?>><?= htmlspecialchars($p['programa']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filtrar</button>
                <button type="button" class="btn btn-outline-success" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
            </div>
        </form>
        
        <?php if(empty($agrupados)): ?>
            <div class="alert alert-info">No se encontraron estudiantes para los criterios seleccionados.</div>
        <?php endif; ?>

        <?php foreach($agrupados as $programa_nombre => $lista): ?>
            <div class="programa-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-music"></i> <?= htmlspecialchars($programa_nombre) ?></h5>
                <span class="badge bg-light text-primary"><?= count($lista) ?> estudiantes</span>
            </div>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light"><tr><th>#</th><th>Estudiante</th><th>C.I.</th><th>Madre</th><th>Padre</th><th>Edad</th></tr></thead>
                    <tbody>
                        <?php foreach($lista as $idx => $e): 
                            $edad = date_diff(date_create($e['fecha_nacimiento']), date_create('today'))->y;
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><strong><?= htmlspecialchars($e['nombre_apellido']) ?></strong></td>
                            <td><?= htmlspecialchars($e['ci']) ?></td>
                            <td><?= htmlspecialchars($e['madre'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($e['padre'] ?? '-') ?></td>
                            <td><?= $edad ?> años</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
        <div class="no-print"><a href="index.php" class="btn btn-outline-secondary">← Volver al Inicio</a></div>
    </div>
</div>
</body>
</html>