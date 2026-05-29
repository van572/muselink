<?php
include 'auth.php';
if (!tienePermiso('exportar_datos') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';

// Requerir dompdf (instalar con composer: composer require dompdf/dompdf)
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$tipo = $_GET['tipo'] ?? 'estudiantes';
$id = $_GET['id'] ?? 0;

$options = new Options();
$options->set('defaultFont', 'DejaVu Sans');
$dompdf = new Dompdf($options);

ob_start();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reporte MUSELINK</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #2563eb; padding-bottom: 20px; }
        .header h1 { color: #2563eb; margin: 0; font-size: 24px; }
        .header p { color: #64748b; margin: 5px 0 0; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .table th { background: #f1f5f9; font-weight: bold; }
        .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 10px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🎵 MUSELINK</h1>
        <p>Sistema de Gestión Académica - Reporte Oficial</p>
        <p>Generado: <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>

    <?php if($tipo == 'estudiantes'): ?>
        <?php
        $estudiantes = $pdo->query("SELECT e.*, m.nombre_apellido as madre FROM estudiantes e LEFT JOIN representantes m ON e.id_madre = m.id ORDER BY e.nombre_apellido")->fetchAll();
        ?>
        <h3>Listado de Estudiantes</h3>
        <table class="table">
            <thead>
                <tr><th>Estudiante</th><th>Cédula</th><th>Programa</th><th>Madre</th><th>Estatus</th></tr>
            </thead>
            <tbody>
                <?php foreach($estudiantes as $e): ?>
                <tr><td><?php echo htmlspecialchars($e['nombre_apellido']); ?></td><td><?php echo $e['ci'] ?: '-'; ?></td><td><?php echo htmlspecialchars($e['programa']); ?></td><td><?php echo htmlspecialchars($e['madre'] ?? '-'); ?></td><td><?php echo $e['estado']; ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php elseif($tipo == 'estudiante' && $id): ?>
        <?php
        $e = $pdo->prepare("SELECT e.*, m.nombre_apellido as madre, m.telf_movil as telf_madre, p.nombre_apellido as padre, p.telf_movil as telf_padre FROM estudiantes e LEFT JOIN representantes m ON e.id_madre = m.id LEFT JOIN representantes p ON e.id_padre = p.id WHERE e.id = ?");
        $e->execute([$id]);
        $estudiante = $e->fetch();
        ?>
        <h3>Ficha del Estudiante</h3>
        <table class="table" style="width: 80%; margin: 0 auto;">
            <tr><th width="30%">Nombre:</th><td><?php echo htmlspecialchars($estudiante['nombre_apellido']); ?></td></tr>
            <tr><th>Cédula:</th><td><?php echo $estudiante['ci'] ?: '-'; ?></td></tr>
            <tr><th>Fecha Nacimiento:</th><td><?php echo date('d/m/Y', strtotime($estudiante['fecha_nacimiento'])); ?></td></tr>
            <tr><th>Programa:</th><td><?php echo htmlspecialchars($estudiante['programa']); ?></td></tr>
            <tr><th>Madre:</th><td><?php echo htmlspecialchars($estudiante['madre'] ?? '-'); ?> - Tel: <?php echo $estudiante['telf_madre'] ?? '-'; ?></td></tr>
            <tr><th>Padre:</th><td><?php echo htmlspecialchars($estudiante['padre'] ?? '-'); ?> - Tel: <?php echo $estudiante['telf_padre'] ?? '-'; ?></td></tr>
        </table>
    <?php elseif($tipo == 'clase' && $id): ?>
        <?php
        $clase = $pdo->prepare("SELECT * FROM clases WHERE id = ?");
        $clase->execute([$id]);
        $c = $clase->fetch();
        $inscritos = $pdo->prepare("SELECT e.nombre_apellido FROM inscripciones_clases ic JOIN estudiantes e ON ic.estudiante_id = e.id WHERE ic.clase_id = ?");
        $inscritos->execute([$id]);
        $lista = $inscritos->fetchAll();
        ?>
        <h3>Lista de Clase: <?php echo htmlspecialchars($c['nombre_clase']); ?></h3>
        <table class="table">
            <thead><tr><th>#</th><th>Estudiante</th></tr></thead>
            <tbody>
                <?php foreach($lista as $idx => $l): ?>
                <tr><td><?php echo $idx+1; ?></td><td><?php echo htmlspecialchars($l['nombre_apellido']); ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="footer">
        <p>Documento generado automáticamente por MUSELINK</p>
        <p><?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
</body>
</html>

<?php
$html = ob_get_clean();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("reporte_muselink_" . date('Y-m-d') . ".pdf", array("Attachment" => false));
?>