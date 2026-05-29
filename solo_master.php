<?php
session_start();
include 'db.php';
include 'funciones.php';

$esMaster = false;
if (isset($_SESSION['usuario_id'])) {
    $check = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
    $check->execute([$_SESSION['usuario_id']]);
    $user = $check->fetch();
    $esMaster = ($user && $user['rol'] == 'super_master');
}
if (!$esMaster) { 
    header("Location: login.php"); 
    exit; 
}

$mensaje = ""; 
$tipo_msg = "";

// Eliminar usuario
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND rol != 'super_master'");
    $stmt->execute([$_GET['delete']]);
    header("Location: solo_master.php?msg=deleted"); 
    exit;
}

// Resetear contraseña
if (isset($_POST['reset'])) {
    define('MASTER_KEY', 'Muselink2024SecureMasterKey');
    $new_pass = password_hash($_POST['password'] . MASTER_KEY . $_POST['username'], PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?")->execute([$new_pass, $_POST['id']]);
    $mensaje = "Contraseña restablecida con éxito"; 
    $tipo_msg = "success";
}

// Cambiar estado del usuario (activar/desactivar)
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $user_toggle = $pdo->prepare("SELECT estado FROM usuarios WHERE id = ? AND rol != 'super_master'");
    $user_toggle->execute([$id]);
    $estado_actual = $user_toggle->fetchColumn();
    $nuevo_estado = $estado_actual ? 0 : 1;
    $pdo->prepare("UPDATE usuarios SET activo = ? WHERE id = ?")->execute([$nuevo_estado, $id]);
    header("Location: solo_master.php"); 
    exit;
}

// Obtener estadísticas
$total_usuarios = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$total_activos = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE activo = 1")->fetchColumn();
$total_super_master = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'super_master'")->fetchColumn();

$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY CASE rol WHEN 'super_master' THEN 1 WHEN 'directora' THEN 2 WHEN 'coordinadora' THEN 3 WHEN 'control_seguimiento' THEN 4 WHEN 'secretaria' THEN 5 END, username")->fetchAll();

// Función para mostrar notificaciones
function mostrarToast($tipo, $mensaje) {
    $icono = $tipo == 'success' ? 'success' : ($tipo == 'error' ? 'error' : 'info');
    echo "<script>Swal.fire({ toast: true, position: 'top-end', icon: '$icono', title: 'Notificación', text: '$mensaje', showConfirmButton: false, timer: 3000 });</script>";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Master | Muselink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary-dark: #1e1b4b; --danger: #dc2626; --success: #10b981; --warning: #f59e0b; }
        body { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 40px 0; font-family: 'Segoe UI', system-ui, sans-serif; min-height: 100vh; }
        .glass-card { background: rgba(255,255,255,0.98); backdrop-filter: blur(10px); border-radius: 28px; padding: 28px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); border-top: 5px solid #dc2626; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: linear-gradient(135deg, #1e293b, #0f172a); color: white; border-radius: 20px; padding: 20px; text-align: center; transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-number { font-size: 2.2rem; font-weight: 800; }
        .stat-label { font-size: 0.75rem; opacity: 0.8; text-transform: uppercase; letter-spacing: 1px; }
        .table-custom { border-radius: 20px; overflow: hidden; }
        .table-custom th { background: #1e293b; color: white; font-weight: 600; border: none; padding: 15px; }
        .table-custom td { vertical-align: middle; padding: 12px 15px; border-bottom: 1px solid #e2e8f0; }
        .table-custom tr:hover { background: #f8fafc; }
        .badge-rol { padding: 5px 12px; border-radius: 50px; font-size: 0.7rem; font-weight: 600; }
        .badge-super_master { background: #dc2626; color: white; }
        .badge-directora { background: #3b82f6; color: white; }
        .badge-coordinadora { background: #06b6d4; color: white; }
        .badge-control_seguimiento { background: #10b981; color: white; }
        .badge-secretaria { background: #f59e0b; color: white; }
        .flag-icon { width: 32px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: transform 0.2s; }
        .flag-icon:hover { transform: scale(1.05); }
        .btn-master { border-radius: 12px; padding: 8px 20px; font-weight: 500; transition: all 0.2s; }
        .btn-master:hover { transform: translateY(-2px); }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .glass-card { padding: 20px; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="glass-card">
        <!-- Header con banderas internacionales -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-danger rounded-circle p-3">
                    <i class="fas fa-shield-alt fa-2x text-white"></i>
                </div>
                <div>
                    <h3 class="text-danger mb-0 fw-bold">🔧 Panel Master</h3>
                    <p class="text-muted mb-0 small">Control avanzado de seguridad del sistema</p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 bg-light p-2 rounded-4 shadow-sm">
                <img src="https://flagcdn.com/w320/ve.png" alt="Venezuela" class="flag-icon" title="Venezuela">
                <img src="https://flagcdn.com/w320/de.png" alt="Alemania" class="flag-icon" title="Deutschland">
                <img src="https://flagcdn.com/w320/us.png" alt="USA" class="flag-icon" title="United States">
                <img src="https://flagcdn.com/w320/fr.png" alt="Francia" class="flag-icon" title="France">
                <span class="badge bg-dark ms-2"><i class="fas fa-globe"></i> Soporte Multilingüe</span>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if($mensaje): mostrarToast($tipo_msg, $mensaje); endif; ?>
        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
            <script>Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: 'Eliminado', text: 'Usuario eliminado correctamente', showConfirmButton: false, timer: 3000 });</script>
        <?php endif; ?>

        <!-- Estadísticas del sistema -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_usuarios; ?></div>
                <div class="stat-label"><i class="fas fa-users me-1"></i> Total Usuarios</div>
            </div>
            <div class="stat-card">
                <div class="stat-number text-success"><?php echo $total_activos; ?></div>
                <div class="stat-label"><i class="fas fa-user-check me-1"></i> Usuarios Activos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number text-warning"><?php echo $total_super_master; ?></div>
                <div class="stat-label"><i class="fas fa-crown me-1"></i> Super Master</div>
            </div>
        </div>

        <!-- Tabla de usuarios -->
        <div class="table-responsive">
            <table class="table table-custom table-hover mb-4">
                <thead>
                    <tr>
                        <th><i class="fas fa-user"></i> Usuario</th>
                        <th><i class="fas fa-id-card"></i> Nombre Completo</th>
                        <th><i class="fas fa-tag"></i> Rol</th>
                        <th><i class="fas fa-circle"></i> Estatus</th>
                        <th><i class="fas fa-cogs"></i> Acciones de Seguridad</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($usuarios as $u): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-user-circle fa-lg text-secondary"></i>
                                <strong><?php echo htmlspecialchars($u['username']); ?></strong>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($u['nombre_completo']); ?></td>
                        <td><span class="badge-rol badge-<?php echo str_replace('_', '', $u['rol']); ?>"><?php echo strtoupper(str_replace('_', ' ', $u['rol'])); ?></span></td>
                        <td>
                            <?php if($u['activo']): ?>
                                <span class="text-success"><i class="fas fa-check-circle"></i> Activo</span>
                            <?php else: ?>
                                <span class="text-danger"><i class="fas fa-times-circle"></i> Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2 flex-wrap">
                                <!-- Resetear contraseña -->
                                <button type="button" class="btn btn-warning btn-sm" onclick="resetPassword(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['username']); ?>')" title="Resetear contraseña">
                                    <i class="fas fa-key"></i>
                                </button>
                                
                                <!-- Activar/Desactivar usuario (excepto super_master) -->
                                <?php if($u['rol'] != 'super_master' && $u['id'] != $_SESSION['usuario_id']): ?>
                                    <a href="?toggle=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-<?php echo $u['activo'] ? 'secondary' : 'success'; ?>" title="<?php echo $u['activo'] ? 'Desactivar' : 'Activar'; ?> usuario" onclick="return confirm('¿<?php echo $u['activo'] ? 'Desactivar' : 'Activar'; ?> este usuario?')">
                                        <i class="fas fa-<?php echo $u['activo'] ? 'ban' : 'play'; ?>"></i>
                                    </a>
                                    
                                    <!-- Eliminar usuario -->
                                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmarEliminacion(<?php echo $u['id']; ?>, '<?php echo addslashes($u['username']); ?>')" title="Eliminar usuario">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Información y acciones -->
        <div class="row g-3 mt-2">
            <div class="col-md-6">
                <div class="alert alert-secondary mb-0">
                    <i class="fas fa-info-circle"></i> 
                    <strong>Panel de Control Avanzado</strong><br>
                    <small class="text-muted">Aquí puede gestionar contraseñas, activar/desactivar usuarios y mantener la seguridad del sistema.</small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex gap-3 justify-content-end">
                    <a href="index.php" class="btn btn-secondary btn-master">
                        <i class="fas fa-arrow-left me-2"></i>Volver al Sistema
                    </a>
                    <a href="master_key.php?token=Muselink2024Master" class="btn btn-info btn-master text-white">
                        <i class="fas fa-key me-2"></i>Llave Maestra
                    </a>
                    <a href="logout.php" class="btn btn-outline-danger btn-master">
                        <i class="fas fa-sign-out-alt me-2"></i>Cierre de Emergencia
                    </a>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-4 pt-3 border-top">
            <small class="text-muted">
                <i class="fas fa-shield-alt me-1"></i> Modo Super Master Activo | 
                <i class="fas fa-clock me-1"></i> <?php echo date('d/m/Y H:i:s'); ?> | 
                IP: <?php echo $_SERVER['REMOTE_ADDR'] ?? 'Desconocida'; ?>
            </small>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function resetPassword(id, username) {
    Swal.fire({
        title: 'Restablecer contraseña',
        html: `Usuario: <strong>${username}</strong><br><input type="password" id="new_password" class="swal2-input" placeholder="Nueva contraseña" autocomplete="off">`,
        showCancelButton: true,
        confirmButtonText: 'Restablecer',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
            const password = document.getElementById('new_password').value;
            if (!password) {
                Swal.showValidationMessage('Ingrese una contraseña');
                return false;
            }
            if (password.length < 6) {
                Swal.showValidationMessage('La contraseña debe tener al menos 6 caracteres');
                return false;
            }
            return { password: password };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            form.innerHTML = `<input type="hidden" name="id" value="${id}"><input type="hidden" name="username" value="${username}"><input type="hidden" name="password" value="${result.value.password}"><input type="hidden" name="reset" value="1">`;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function confirmarEliminacion(id, username) {
    Swal.fire({
        title: '¿Eliminar usuario?',
        html: `¿Estás seguro de eliminar a <strong>${username}</strong>?<br><small class="text-danger">Esta acción no se puede deshacer.</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `?delete=${id}`;
        }
    });
}
</script>
</body>
</html>