<?php
include 'auth.php';
if (!tienePermiso('exportar_datos') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';

// Obtener datos para filtros
$programas = $pdo->query("SELECT DISTINCT programa FROM estudiantes WHERE programa IS NOT NULL ORDER BY programa")->fetchAll();
$clases = $pdo->query("SELECT id, nombre_clase FROM clases WHERE activo = 1 ORDER BY nombre_clase")->fetchAll();

// Procesar exportación múltiple
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $formatos = $_POST['formatos'] ?? [];
    $programa = $_POST['programa'] ?? '';
    $clase = $_POST['clase'] ?? '';
    
    foreach ($formatos as $formato) {
        // Redirigir a exportar_lista.php con los parámetros
        $url = "exportar_lista.php?formato=" . $formato;
        if ($programa) $url .= "&programa=" . urlencode($programa);
        if ($clase) $url .= "&clase=" . urlencode($clase);
        
        // Si es múltiple, abrir en nueva pestaña (solo el primero)
        if (count($formatos) > 1 && $formato !== reset($formatos)) {
            echo "<script>window.open('$url', '_blank');</script>";
        } else {
            header("Location: $url");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exportar Reportes - MUSELINK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 40px 0; font-family: 'Segoe UI', system-ui, sans-serif; }
        .card { border: none; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
        .card-header { background: linear-gradient(135deg, #2563eb, #1e40af); color: white; padding: 20px 25px; }
        .formato-card { border: 2px solid #e2e8f0; border-radius: 16px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.2s; }
        .formato-card:hover { border-color: #2563eb; transform: translateY(-3px); }
        .formato-card.selected { border-color: #2563eb; background: #e0e7ff; }
        .formato-icon { font-size: 48px; margin-bottom: 10px; }
        @media (max-width: 768px) { body { padding: 20px 0; } }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-0"><i class="fas fa-download"></i> Exportar Reportes</h3>
                    <p class="mb-0 mt-2 opacity-75">Seleccione el formato y los filtros para exportar</p>
                </div>
                <div class="card-body p-4">
                    
                    <form method="POST" id="exportForm">
                        <!-- Formatos de exportación -->
                        <div class="mb-4">
                            <label class="fw-bold mb-3">📁 Seleccione formato(s):</label>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="formato-card" data-formato="excel" onclick="seleccionarFormato(this, 'excel')">
                                        <div class="formato-icon"><i class="fas fa-file-excel" style="color: #22c55e;"></i></div>
                                        <h5>Excel (.xls)</h5>
                                        <small class="text-muted">Compatible con versiones antiguas</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="formato-card" data-formato="pdf" onclick="seleccionarFormato(this, 'pdf')">
                                        <div class="formato-icon"><i class="fas fa-file-pdf" style="color: #ef4444;"></i></div>
                                        <h5>HTML (Imprimible)</h5>
                                        <small class="text-muted">Versión para impresión o PDF</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="formato-card" data-formato="csv" onclick="seleccionarFormato(this, 'csv')">
                                        <div class="formato-icon"><i class="fas fa-file-csv" style="color: #f59e0b;"></i></div>
                                        <h5>CSV</h5>
                                        <small class="text-muted">Para análisis de datos</small>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="formatos" id="formatosInput" value="">
                            <small class="text-muted d-block mt-2">* Puede seleccionar múltiples formatos manteniendo Ctrl o seleccionando uno por uno</small>
                        </div>
                        
                        <!-- Filtros -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="fw-bold"><i class="fas fa-filter"></i> Filtrar por programa:</label>
                                <select name="programa" class="form-select mt-1">
                                    <option value="">Todos los programas</option>
                                    <?php foreach($programas as $p): ?>
                                        <option value="<?php echo htmlspecialchars($p['programa']); ?>">
                                            <?php echo htmlspecialchars($p['programa']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="fw-bold"><i class="fas fa-chalkboard"></i> Filtrar por clase:</label>
                                <select name="clase" class="form-select mt-1">
                                    <option value="">Todas las clases</option>
                                    <?php foreach($clases as $c): ?>
                                        <option value="<?php echo $c['id']; ?>">
                                            <?php echo htmlspecialchars($c['nombre_clase']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <!-- Botones -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-download"></i> Exportar
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-body">
                    <h6><i class="fas fa-info-circle"></i> Información:</h6>
                    <ul class="small text-muted mb-0">
                        <li><strong>Excel (.xls)</strong> - Formato compatible con Microsoft Excel y LibreOffice</li>
                        <li><strong>HTML/PDF</strong> - Versión optimizada para impresión y guardar como PDF</li>
                        <li><strong>CSV</strong> - Para importar a otros sistemas o análisis avanzado</li>
                        <li>Los reportes incluyen: datos del estudiante, representantes, clases inscritas y condiciones médicas</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let formatosSeleccionados = [];

function seleccionarFormato(elemento, formato) {
    const index = formatosSeleccionados.indexOf(formato);
    if (index === -1) {
        formatosSeleccionados.push(formato);
        elemento.classList.add('selected');
    } else {
        formatosSeleccionados.splice(index, 1);
        elemento.classList.remove('selected');
    }
    document.getElementById('formatosInput').value = formatosSeleccionados.join(',');
}

// Seleccionar Excel por defecto
document.querySelector('.formato-card[data-formato="excel"]').click();
</script>
</body>
</html>