<?php
include 'auth.php';
if (!tienePermiso('reportes_ver') && !esSuperMaster() && !tieneRol(ROL_DIRECTORA)) { header("Location: index.php?error=sin_permiso"); exit; }
include 'db.php';

// Corrección: Seleccionamos el username explícitamente para evitar errores
$logs = $pdo->query("
    SELECT l.*, u.username, u.nombre_completo 
    FROM logs l
    JOIN usuarios u ON l.usuario_id = u.id
    ORDER BY l.fecha DESC
    LIMIT 200
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Auditoría - MUSELINK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #f8fafc, #e2e8f0); padding: 40px 0; font-family: 'Segoe UI', sans-serif; }
        .glass-card { background: rgba(255,255,255,0.95); border-radius: 24px; padding: 25px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
        .table { font-size: 13.5px; vertical-align: middle; }
    </style>
</head>
<body>
<div class="container">
    <div class="glass-card">
        <h3 class="text-primary mb-4"><i class="fas fa-history"></i> Registro de Auditoría</h3>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Fecha/Hora</th>
                        <th>Usuario</th>
                        <th>Acción</th>
                        <th>Tabla</th>
                        <th>Detalles</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($logs as $log): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($log['fecha'])) ?></td>
                        <td><strong><?= htmlspecialchars($log['username']) ?></strong> <br><small class="text-muted"><?= htmlspecialchars($log['nombre_completo']) ?></small></td>
                        <td>
                            <?php
                            $icono = '📋';
                            if(strpos($log['accion'], 'eliminó') !== false) $icono = '🗑️';
                            elseif(strpos($log['accion'], 'editó') !== false) $icono = '✏️';
                            elseif(strpos($log['accion'], 'creó') !== false) $icono = '➕';
                            echo "$icono " . htmlspecialchars($log['accion']);
                            ?>
                        </td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($log['tabla_afectada'] ?? '-') ?></span></td>
                        <td><?= htmlspecialchars(substr($log['detalles'] ?? '-', 0, 80)) ?>...</td>
                        <td><small class="text-muted"><?= $log['ip_address'] ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <a href="index.php" class="btn btn-outline-secondary mt-3">← Volver al Panel</a>
    </div>
</div>
</body>
</html>