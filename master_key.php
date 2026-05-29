<?php
include 'auth.php';
include 'db.php';

session_start();

$masterToken = 'Muselink2024Master';
$hasMasterAccess = true;

if (!$hasMasterAccess) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM usuarios");
    $userCount = $stmt->fetchColumn();
    if ($userCount > 0 && !(isset($_SESSION['rol']) && $_SESSION['rol'] === 'directora')) {
        header("Location: login.php");
        exit;
    }
}

$mensaje = "";

// ==================== GESTIÓN DE PROGRAMAS ====================
$programas_default = ['Iniciación', 'Alma Llanera', 'Coral', 'Orquestal'];

// Crear tabla si no existe
$pdo->exec("CREATE TABLE IF NOT EXISTS programas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    activo TINYINT(1) DEFAULT 1,
    orden INT DEFAULT 0
)");

// Insertar defaults
foreach ($programas_default as $idx => $p) {
    $stmt = $pdo->prepare("INSERT IGNORE INTO programas (nombre, orden) VALUES (?, ?)");
    $stmt->execute([$p, $idx]);
}

// CRUD Programas
if (isset($_POST['accion_programa'])) {
    $accion = $_POST['accion_programa'];
    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre_programa']);
        if ($nombre) {
            $stmt = $pdo->prepare("INSERT INTO programas (nombre) VALUES (?)");
            $stmt->execute([$nombre]);
            $mensaje = "<div class='alert alert-success'>✅ Programa creado</div>";
        }
    } elseif ($accion === 'editar') {
        $id = $_POST['programa_id'];
        $nombre = trim($_POST['nombre_programa']);
        if ($nombre && $id) {
            $stmt = $pdo->prepare("UPDATE programas SET nombre = ? WHERE id = ?");
            $stmt->execute([$nombre, $id]);
            $mensaje = "<div class='alert alert-success'>✅ Programa actualizado</div>";
        }
    } elseif ($accion === 'eliminar') {
        $id = $_POST['programa_id'];
        $stmt = $pdo->prepare("DELETE FROM programas WHERE id = ?");
        $stmt->execute([$id]);
        $mensaje = "<div class='alert alert-success'>✅ Programa eliminado</div>";
    }
}

$programas = $pdo->query("SELECT * FROM programas ORDER BY orden, nombre")->fetchAll();

// ==================== GESTIÓN DE USUARIOS ====================
$permisos_def = [
    'estudiantes_crear'     => ['icono' => 'fa-user-plus',     'grupo' => 'Estudiantes',       'label' => 'Crear estudiantes'],
    'estudiantes_editar'    => ['icono' => 'fa-user-edit',     'grupo' => 'Estudiantes',       'label' => 'Editar estudiantes'],
    'estudiantes_retirar'   => ['icono' => 'fa-user-minus',    'grupo' => 'Estudiantes',       'label' => 'Retirar estudiantes'],
    'clases_gestionar'      => ['icono' => 'fa-chalkboard',    'grupo' => 'Clases',            'label' => 'Gestionar clases'],
    'instrumentos_asignar'  => ['icono' => 'fa-hand-holding',  'grupo' => 'Instrumentos',      'label' => 'Asignar instrumentos'],
    'instrumentos_gestionar'=> ['icono' => 'fa-guitar',        'grupo' => 'Instrumentos',      'label' => 'Gestionar inventario'],
    'notas_cargar'          => ['icono' => 'fa-star',          'grupo' => 'Evaluaciones',      'label' => 'Cargar notas'],
    'asistencia_registrar'  => ['icono' => 'fa-check-circle',  'grupo' => 'Evaluaciones',      'label' => 'Registrar asistencia'],
    'reportes_ver'          => ['icono' => 'fa-chart-bar',     'grupo' => 'Reportes',          'label' => 'Ver reportes'],
    'exportar_datos'        => ['icono' => 'fa-file-export',   'grupo' => 'Reportes',          'label' => 'Exportar datos'],
    'usuarios_gestionar'    => ['icono' => 'fa-users-cog',     'grupo' => 'Administración',    'label' => 'Gestionar usuarios'],
    'mantenimiento'         => ['icono' => 'fa-database',      'grupo' => 'Administración',    'label' => 'Mantenimiento sistema'],
];

if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['accion_programa'])) {
    $username = strtolower(trim($_POST['username']));
    $password_base = $_POST['password'];
    $rol = $_POST['rol'];
    $nombre_completo = trim($_POST['nombre_completo']);
    
    $permisos_seleccionados = [];
    foreach ($permisos_def as $key => $def) {
        if (isset($_POST['perm_' . $key])) {
            $permisos_seleccionados[] = $key;
        }
    }
    $permisos_json = json_encode($permisos_seleccionados);
    
    $password_hash = generarPasswordConLlave($password_base, $username);
    
    try {
        $check = $pdo->prepare("SELECT id FROM usuarios WHERE username = ?");
        $check->execute([$username]);
        
        if ($check->fetch()) {
            if (!empty($password_base)) {
                $stmt = $pdo->prepare("UPDATE usuarios SET password = ?, rol = ?, nombre_completo = ?, permisos = ?, activo = 1 WHERE username = ?");
                $stmt->execute([$password_hash, $rol, $nombre_completo, $permisos_json, $username]);
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET rol = ?, nombre_completo = ?, permisos = ?, activo = 1 WHERE username = ?");
                $stmt->execute([$rol, $nombre_completo, $permisos_json, $username]);
            }
            $mensaje = "<div class='alert alert-success'>✅ Usuario actualizado correctamente</div>";
        } else {
            $stmt = $pdo->prepare("INSERT INTO usuarios (username, password, rol, nombre_completo, permisos, activo) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$username, $password_hash, $rol, $nombre_completo, $permisos_json]);
            $mensaje = "<div class='alert alert-success'>✅ Usuario creado correctamente</div>";
        }
    } catch (Exception $e) {
        $mensaje = "<div class='alert alert-danger'>❌ Error: " . $e->getMessage() . "</div>";
    }
}

$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY rol, username")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>MUSELINK | Llave Maestra</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); min-height: 100vh; padding: 40px 0; font-family: 'Inter', sans-serif; }
        .card { border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .card-header { background: linear-gradient(135deg, #2563eb, #1e40af); color: white; border-radius: 20px 20px 0 0; padding: 20px; font-weight: bold; }
        .badge-role { padding: 6px 12px; border-radius: 20px; font-size: 12px; }
        .role-super_master { background: #dc2626; color: white; }
        .role-directora { background: #8b5cf6; color: white; }
        .role-coordinadora { background: #06b6d4; color: white; }
        .role-secretaria { background: #f59e0b; color: white; }
        .role-control { background: #10b981; color: white; }
        .role-admin_bienes { background: #6366f1; color: white; }
        .permiso-check { display: flex; align-items: center; gap: 8px; padding: 6px 0; }
        .permiso-check input[type="checkbox"] { width: 18px; height: 18px; accent-color: #2563eb; }
        .permiso-check label { cursor: pointer; font-size: 0.9rem; margin: 0; }
        .perm-grupo { font-weight: 700; color: #2563eb; margin-top: 12px; margin-bottom: 4px; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e2e8f0; padding-bottom: 4px; }
        .perm-grupo:first-child { margin-top: 0; }
        .perm-tag { display: inline-flex; align-items: center; gap: 4px; background: #e0e7ff; color: #1e40af; padding: 2px 8px; border-radius: 10px; font-size: 0.7rem; margin: 2px; }
        .perm-tag i { font-size: 0.6rem; }
        .sin-permisos { color: #999; font-style: italic; font-size: 0.8rem; }
        .nav-tabs-custom { border-bottom: 2px solid #e2e8f0; margin-bottom: 20px; }
        .nav-tabs-custom .nav-link { border: none; color: #64748b; font-weight: 600; padding: 12px 24px; }
        .nav-tabs-custom .nav-link.active { color: #2563eb; border-bottom: 3px solid #2563eb; background: transparent; }
        .programa-item { display: flex; align-items: center; justify-content: space-between; padding: 10px 16px; background: #f8fafc; border-radius: 12px; margin-bottom: 8px; border: 1px solid #e2e8f0; }
        .programa-item:hover { background: #e0e7ff; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header text-center">
                    <h3 class="mb-0">🔑 Llave Maestra</h3>
                    <p class="mb-0 mt-2 small opacity-75">Usuarios, permisos y programas del sistema</p>
                </div>
                <div class="card-body p-4">
                    <?= $mensaje ?>
                    
                    <ul class="nav nav-tabs-custom" id="masterTabs">
                        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tabUsuarios"><i class="fas fa-users me-2"></i>Usuarios</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tabProgramas"><i class="fas fa-music me-2"></i>Programas</a></li>
                    </ul>
                    
                    <div class="tab-content">
                        <!-- TAB USUARIOS -->
                        <div class="tab-pane fade show active" id="tabUsuarios">
                            <form method="POST" class="mb-4">
                                <h5 class="mb-3 fw-bold">➕ Crear / Modificar Usuario</h5>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Nombre completo</label>
                                        <input type="text" name="nombre_completo" id="nombre_completo" class="form-control" required placeholder="Nombre y apellido">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Usuario (username)</label>
                                        <input type="text" name="username" id="username" class="form-control" required placeholder="ej: directora1">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Contraseña base</label>
                                        <input type="text" name="password" id="password" class="form-control" placeholder="Dejar vacío para no cambiar">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Rol</label>
                                        <select name="rol" id="rol" class="form-select" required>
                                            <option value="super_master">👑 Super Master</option>
                                            <option value="directora">🎓 Directora</option>
                                            <option value="coordinadora">📋 Coordinadora</option>
                                            <option value="secretaria">📄 Secretaria</option>
                                            <option value="control_seguimiento">🔍 Control Seguimiento</option>
                                            <option value="admin_bienes">🏗️ Administración de Bienes</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <hr class="my-4">
                                
                                <h5 class="mb-3 fw-bold"><i class="fas fa-key me-2"></i>Permisos Individuales</h5>
                                <p class="text-muted small mb-3">Sin permisos = solo lectura.</p>
                                
                                <div class="row g-3">
                                    <?php 
                                    $grupo_actual = '';
                                    foreach ($permisos_def as $key => $def): 
                                        if ($def['grupo'] !== $grupo_actual):
                                            if ($grupo_actual !== '') echo '</div>';
                                            $grupo_actual = $def['grupo'];
                                            echo '<div class="col-md-4"><div class="perm-grupo"><i class="fas fa-folder me-1"></i>' . htmlspecialchars($def['grupo']) . '</div>';
                                        endif;
                                    ?>
                                        <div class="permiso-check">
                                            <input type="checkbox" name="perm_<?= $key ?>" id="perm_<?= $key ?>" value="1">
                                            <label for="perm_<?= $key ?>"><i class="fas <?= $def['icono'] ?> me-1 text-muted"></i><?= $def['label'] ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                </div>
                                
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-primary w-100">💾 Guardar Usuario</button>
                                </div>
                            </form>
                            
                            <hr>
                            
                            <h5 class="mb-3 fw-bold">👥 Usuarios Registrados</h5>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Permisos</th><th>Estatus</th><th>Acciones</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($usuarios as $u): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($u['nombre_completo']) ?></td>
                                            <td><?= htmlspecialchars($u['username']) ?></td>
                                            <td>
                                                <?php
                                                $badgeClass = 'role-' . $u['rol'];
                                                $badgeText = match($u['rol']) {
                                                    'super_master' => '👑 Super Master',
                                                    'directora' => '🎓 Directora',
                                                    'coordinadora' => '📋 Coordinadora',
                                                    'secretaria' => '📄 Secretaria',
                                                    'control_seguimiento' => '🔍 Control',
                                                    'admin_bienes' => '🏗️ Admin Bienes',
                                                    default => $u['rol']
                                                };
                                                ?>
                                                <span class="badge-role <?= $badgeClass ?>"><?= $badgeText ?></span>
                                            </td>
                                            <td>
                                                <?php
                                                $perms = json_decode($u['permisos'] ?? '[]', true);
                                                if (empty($perms)):
                                                ?>
                                                    <span class="sin-permisos">Solo lectura</span>
                                                <?php else: ?>
                                                    <?php foreach($perms as $p): ?>
                                                        <?php if(isset($permisos_def[$p])): ?>
                                                            <span class="perm-tag"><i class="fas <?= $permisos_def[$p]['icono'] ?>"></i><?= $permisos_def[$p]['label'] ?></span>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $u['activo'] ? '✅ Activo' : '❌ Inactivo' ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-secondary" onclick="cargarUsuario('<?= htmlspecialchars($u['username']) ?>', '<?= htmlspecialchars($u['nombre_completo']) ?>', '<?= $u['rol'] ?>', <?= htmlspecialchars($u['permisos'] ?? '[]') ?>)">Editar</button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- TAB PROGRAMAS -->
                        <div class="tab-pane fade" id="tabProgramas">
                            <h5 class="mb-3 fw-bold">🎵 Gestión de Programas</h5>
                            <p class="text-muted small mb-3">Estos son los programas que aparecen al inscribir un estudiante.</p>
                            
                            <form method="POST" class="mb-4">
                                <div class="input-group">
                                    <input type="hidden" name="accion_programa" value="crear">
                                    <input type="text" name="nombre_programa" class="form-control" placeholder="Nuevo programa..." required>
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Agregar</button>
                                </div>
                            </form>
                            
                            <div id="listaProgramas">
                                <?php foreach($programas as $prog): ?>
                                <div class="programa-item">
                                    <span class="fw-semibold"><?= htmlspecialchars($prog['nombre']) ?></span>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editarPrograma(<?= $prog['id'] ?>, '<?= addslashes($prog['nombre']) ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este programa?')">
                                            <input type="hidden" name="accion_programa" value="eliminar">
                                            <input type="hidden" name="programa_id" value="<?= $prog['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Modal editar programa -->
                            <div class="modal fade" id="editProgramaModal" tabindex="-1">
                                <div class="modal-dialog modal-sm">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h6 class="modal-title">Editar Programa</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="accion_programa" value="editar">
                                                <input type="hidden" name="programa_id" id="edit_prog_id">
                                                <label class="form-label small fw-bold">Nombre</label>
                                                <input type="text" name="nombre_programa" id="edit_prog_nombre" class="form-control" required>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                                                <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="index.php" class="btn btn-secondary">← Volver al Sistema</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function cargarUsuario(username, nombre, rol, permisos) {
    document.getElementById('nombre_completo').value = nombre;
    document.getElementById('username').value = username;
    document.getElementById('rol').value = rol;
    document.getElementById('password').value = '';
    
    <?php foreach($permisos_def as $key => $def): ?>
    document.getElementById('perm_<?= $key ?>').checked = false;
    <?php endforeach; ?>
    
    if (Array.isArray(permisos)) {
        permisos.forEach(function(p) {
            var el = document.getElementById('perm_' + p);
            if (el) el.checked = true;
        });
    }
    
    document.querySelector('#tabUsuarios form').scrollIntoView({ behavior: 'smooth' });
}

function editarPrograma(id, nombre) {
    document.getElementById('edit_prog_id').value = id;
    document.getElementById('edit_prog_nombre').value = nombre;
    new bootstrap.Modal(document.getElementById('editProgramaModal')).show();
}
</script>
</body>
</html>
