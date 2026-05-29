<?php
session_start();
include 'auth.php';
include 'db.php';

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

$resultados = [];
$accion_ejecutada = false;

function registrarLogSimple($pdo, $accion, $tabla, $registro_id) {
    try {
        $usuario_id = $_SESSION['usuario_id'] ?? 0;
        $usuario_nombre = $_SESSION['username'] ?? 'desconocido';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $pdo->prepare("INSERT INTO logs (usuario_id, usuario_nombre, accion, tabla_afectada, registro_id, ip_address, fecha) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$usuario_id, $usuario_nombre, $accion, $tabla, $registro_id, $ip]);
    } catch (Exception $e) {}
}

// TODAS las tablas del sistema EXCEPTO usuarios
$tablas_datos = [
    'asignaciones_instrumentos', 'asistencia', 'catedras',
    'categorias_instrumentos', 'clases', 'configuracion_exportacion',
    'estudiantes', 'evaluaciones', 'horarios', 'inscripciones_clases',
    'instrumentos', 'logs', 'logs_intentos', 'niveles',
    'programas', 'representantes'
];

$tablas_contadores = [
    'asignaciones_instrumentos', 'asistencia', 'catedras',
    'categorias_instrumentos', 'clases', 'configuracion_exportacion',
    'estudiantes', 'evaluaciones', 'horarios', 'inscripciones_clases',
    'instrumentos', 'logs', 'logs_intentos', 'niveles',
    'programas', 'representantes'
];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion'])) {
    $accion = $_POST['accion'];
    $accion_ejecutada = true;
    
    try {
        $pdo->beginTransaction();
        
        switch($accion) {
            case 'reset_contadores':
                foreach ($tablas_contadores as $tabla) {
                    try {
                        $pdo->exec("ALTER TABLE `$tabla` AUTO_INCREMENT = 1");
                        $resultados[] = ["type" => "success", "msg" => "✅ Contador restablecido: $tabla"];
                    } catch (Exception $e) {}
                }
                registrarLogSimple($pdo, "Restableció TODOS los contadores AUTO_INCREMENT", 'sistema', 0);
                break;
                
            case 'limpiar_datos_prueba':
                foreach ($tablas_datos as $tabla) {
                    $pdo->exec("DELETE FROM `$tabla`");
                }
                $resultados[] = ["type" => "success", "msg" => "✅ TODOS los datos eliminados (excepto usuarios)"];
                registrarLogSimple($pdo, "Eliminó TODOS los datos del sistema", 'sistema', 0);
                break;
                
            case 'reset_completo':
                foreach ($tablas_datos as $tabla) {
                    $pdo->exec("DELETE FROM `$tabla`");
                }
                foreach ($tablas_contadores as $tabla) {
                    try {
                        $pdo->exec("ALTER TABLE `$tabla` AUTO_INCREMENT = 1");
                    } catch (Exception $e) {}
                }

                // Reinsertar datos base del sistema
                $pdo->exec("INSERT INTO programas (nombre, orden) VALUES ('Iniciación', 1), ('Alma Llanera', 2), ('Coral', 3), ('Orquestal', 4)");

                $pdo->exec("INSERT INTO catedras (id, nombre, activo) VALUES 
                    (1, 'Instrumento Principal', 1), (2, 'Lenguaje Musical', 1), 
                    (3, 'Coro', 1), (4, 'Ensamble', 1), (5, 'Taller Complementario', 1)");
                $pdo->exec("ALTER TABLE catedras AUTO_INCREMENT = 6");

                $pdo->exec("INSERT INTO categorias_instrumentos (id, nombre, descripcion) VALUES 
                    (1, '🎻 Cuerdas', 'Violines, Violas, Violonchelos, Contrabajos'),
                    (2, '🎷 Vientos Madera', 'Flautas, Clarinetes, Oboes, Fagots, Saxofones'),
                    (3, '🎺 Vientos Metal', 'Trompetas, Trombones, Trompas, Tubas'),
                    (4, '🥁 Percusión', 'Baterías, Tambores, Láminas, Accesorios'),
                    (5, '🎹 Teclados', 'Pianos, Órganos, Teclados electrónicos'),
                    (6, '🎸 Cuerdas Pulsadas', 'Guitarras, Cuatros, Mandolinas, Arpas'),
                    (7, '🎧 Equipos', 'Amplificadores, Micrófonos, Cables, Accesorios')");
                $pdo->exec("ALTER TABLE categorias_instrumentos AUTO_INCREMENT = 8");

                $pdo->exec("INSERT INTO niveles (id, nombre, orden) VALUES 
                    (1, 'Iniciación', 1), (2, 'Intermedio', 2), 
                    (3, 'Avanzado', 3), (4, 'Superior', 4)");
                $pdo->exec("ALTER TABLE niveles AUTO_INCREMENT = 5");

                $pdo->exec("INSERT INTO horarios (id, nombre) VALUES 
                    (1, '08:00 - 09:00 AM'), (2, '09:00 - 10:00 AM'), (3, '10:00 - 11:00 AM'),
                    (4, '11:00 - 12:00 PM'), (5, '01:00 - 02:00 PM'), (6, '02:00 - 03:00 PM'),
                    (7, '03:00 - 04:00 PM'), (8, '04:00 - 05:00 PM')");
                $pdo->exec("ALTER TABLE horarios AUTO_INCREMENT = 9");

                $pdo->exec("INSERT IGNORE INTO configuracion_exportacion (id, nucleo, director) VALUES (1, 'Santa Teresa del Tuy', 'Por asignar')");

                $resultados[] = ["type" => "success", "msg" => "✅ Reset completo realizado"];
                $resultados[] = ["type" => "info", "msg" => "ℹ️ Usuarios conservados + datos base restaurados"];
                registrarLogSimple($pdo, "Ejecutó reset completo con datos base", 'sistema', 0);
                break;
                
            case 'mantener_activos':
                $count = $pdo->exec("DELETE FROM estudiantes WHERE estado != 'activo'");
                $resultados[] = ["type" => "success", "msg" => "✅ Estudiantes no activos eliminados: $count registros"];
                registrarLogSimple($pdo, "Eliminó estudiantes no activos", 'sistema', 0);
                break;

            case 'limpiar_logs':
                $pdo->exec("DELETE FROM logs");
                $pdo->exec("DELETE FROM logs_intentos");
                $pdo->exec("ALTER TABLE logs AUTO_INCREMENT = 1");
                $pdo->exec("ALTER TABLE logs_intentos AUTO_INCREMENT = 1");
                $resultados[] = ["type" => "success", "msg" => "✅ Todos los logs eliminados y contadores reseteados"];
                registrarLogSimple($pdo, "Eliminó todos los logs", 'sistema', 0);
                break;

            case 'reset_programas':
                $pdo->exec("DELETE FROM programas");
                $pdo->exec("ALTER TABLE programas AUTO_INCREMENT = 1");
                $pdo->exec("INSERT INTO programas (nombre, orden) VALUES ('Iniciación', 1), ('Alma Llanera', 2), ('Coral', 3), ('Orquestal', 4)");
                $resultados[] = ["type" => "success", "msg" => "✅ Programas restaurados a valores por defecto"];
                registrarLogSimple($pdo, "Restauró programas por defecto", 'sistema', 0);
                break;

            case 'limpiar_devueltos':
                $pdo->exec("DELETE FROM asignaciones_instrumentos WHERE estado_asignacion = 'devuelto'");
                $count = $pdo->exec("UPDATE instrumentos SET estado = 'disponible' WHERE estado = 'asignado' AND id NOT IN (SELECT instrumento_id FROM asignaciones_instrumentos WHERE estado_asignacion = 'activo')");
                $resultados[] = ["type" => "success", "msg" => "✅ Asignaciones devueltas eliminadas, instrumentos liberados: $count"];
                registrarLogSimple($pdo, "Limpió asignaciones devueltas", 'sistema', 0);
                break;

            case 'reset_clases':
                $pdo->exec("DELETE FROM inscripciones_clases");
                $pdo->exec("DELETE FROM asistencia");
                $pdo->exec("DELETE FROM clases");
                $pdo->exec("ALTER TABLE inscripciones_clases AUTO_INCREMENT = 1");
                $pdo->exec("ALTER TABLE asistencia AUTO_INCREMENT = 1");
                $pdo->exec("ALTER TABLE clases AUTO_INCREMENT = 1");
                $resultados[] = ["type" => "success", "msg" => "✅ Clases, inscripciones y asistencia eliminados"];
                registrarLogSimple($pdo, "Eliminó todas las clases e inscripciones", 'sistema', 0);
                break;

            case 'reset_instrumentos':
                $pdo->exec("DELETE FROM asignaciones_instrumentos");
                $pdo->exec("DELETE FROM instrumentos");
                $pdo->exec("ALTER TABLE asignaciones_instrumentos AUTO_INCREMENT = 1");
                $pdo->exec("ALTER TABLE instrumentos AUTO_INCREMENT = 1");
                $resultados[] = ["type" => "success", "msg" => "✅ Instrumentos y asignaciones eliminados"];
                registrarLogSimple($pdo, "Eliminó todos los instrumentos", 'sistema', 0);
                break;
                
            default:
                $resultados[] = ["type" => "danger", "msg" => "❌ Acción no reconocida"];
        }
        
        $pdo->commit();
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $resultados[] = ["type" => "danger", "msg" => "❌ Error: " . $e->getMessage()];
    }
}

$stats = [];
$stats['estudiantes'] = $pdo->query("SELECT COUNT(*) FROM estudiantes")->fetchColumn();
$stats['clases'] = $pdo->query("SELECT COUNT(*) FROM clases")->fetchColumn();
$stats['evaluaciones'] = $pdo->query("SELECT COUNT(*) FROM evaluaciones")->fetchColumn();
$stats['instrumentos'] = $pdo->query("SELECT COUNT(*) FROM instrumentos")->fetchColumn();
$stats['asistencia'] = $pdo->query("SELECT COUNT(*) FROM asistencia")->fetchColumn();
$stats['usuarios'] = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$stats['logs'] = $pdo->query("SELECT COUNT(*) FROM logs")->fetchColumn();
$stats['inscripciones'] = $pdo->query("SELECT COUNT(*) FROM inscripciones_clases")->fetchColumn();
$stats['representantes'] = $pdo->query("SELECT COUNT(*) FROM representantes")->fetchColumn();
$stats['asignaciones'] = $pdo->query("SELECT COUNT(*) FROM asignaciones_instrumentos")->fetchColumn();
$stats['programas'] = $pdo->query("SELECT COUNT(*) FROM programas")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Sistema | MUSELINK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 40px 0; font-family: 'Segoe UI', sans-serif; min-height: 100vh; }
        .card { border: none; border-radius: 28px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); overflow: hidden; }
        .card-header { background: linear-gradient(135deg, #dc2626, #991b1b); color: white; padding: 20px 25px; }
        .stat-box { background: #f8fafc; border-radius: 16px; padding: 15px; text-align: center; margin-bottom: 15px; transition: transform 0.2s; }
        .stat-box:hover { transform: translateY(-3px); }
        .stat-number { font-size: 1.8rem; font-weight: 800; color: #2563eb; }
        .stat-label { font-size: 0.7rem; color: #64748b; }
        .option-card { transition: all 0.2s; cursor: pointer; height: 100%; border: 1px solid #e2e8f0; border-radius: 20px; background: white; }
        .option-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-color: #2563eb; }
        .stats-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px; margin-bottom: 30px; }
        @media (max-width: 768px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        .section-title { border-left: 4px solid #dc2626; padding-left: 12px; margin: 30px 0 15px; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h3 class="mb-0"><i class="fas fa-database me-2"></i>Mantenimiento del Sistema</h3>
                    <p class="mb-0 mt-1 opacity-75">Eliminar datos, resetear contadores y restaurar valores por defecto</p>
                </div>
                <a href="index.php" class="btn btn-light"><i class="fas fa-arrow-left me-2"></i>Volver</a>
            </div>
        </div>
        <div class="card-body p-4">
            
            <?php if($accion_ejecutada && !empty($resultados)): ?>
                <div class="alert alert-info mb-4">
                    <strong><i class="fas fa-info-circle"></i> Resultado:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach($resultados as $r): ?>
                            <li class="text-<?php echo $r['type']; ?>"><?php echo $r['msg']; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <h6 class="fw-bold mb-3"><i class="fas fa-chart-bar me-2"></i>Estadísticas Actuales</h6>
            <div class="stats-grid">
                <div class="stat-box"><div class="stat-number"><?php echo $stats['estudiantes']; ?></div><div class="stat-label">Estudiantes</div></div>
                <div class="stat-box"><div class="stat-number"><?php echo $stats['representantes']; ?></div><div class="stat-label">Representantes</div></div>
                <div class="stat-box"><div class="stat-number"><?php echo $stats['clases']; ?></div><div class="stat-label">Clases</div></div>
                <div class="stat-box"><div class="stat-number"><?php echo $stats['inscripciones']; ?></div><div class="stat-label">Inscripciones</div></div>
                <div class="stat-box"><div class="stat-number"><?php echo $stats['evaluaciones']; ?></div><div class="stat-label">Evaluaciones</div></div>
                <div class="stat-box"><div class="stat-number"><?php echo $stats['instrumentos']; ?></div><div class="stat-label">Instrumentos</div></div>
                <div class="stat-box"><div class="stat-number"><?php echo $stats['asignaciones']; ?></div><div class="stat-label">Asignaciones</div></div>
                <div class="stat-box"><div class="stat-number"><?php echo $stats['asistencia']; ?></div><div class="stat-label">Asistencias</div></div>
                <div class="stat-box"><div class="stat-number"><?php echo $stats['logs']; ?></div><div class="stat-label">Logs</div></div>
                <div class="stat-box"><div class="stat-number"><?php echo $stats['usuarios']; ?></div><div class="stat-label">Usuarios</div></div>
                <div class="stat-box"><div class="stat-number"><?php echo $stats['programas']; ?></div><div class="stat-label">Programas</div></div>
            </div>

            <h5 class="section-title"><i class="fas fa-bomb me-2 text-danger"></i>Acciones Globales</h5>
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="card option-card h-100" onclick="ejecutarAccion('limpiar_datos_prueba', 'Limpiar TODOS los Datos', '⚠️ ¡ATENCIÓN! Eliminará TODOS los datos del sistema (estudiantes, clases, evaluaciones, instrumentos, logs, programas, etc.) pero conservará los usuarios. ¿Estás completamente seguro?')">
                        <div class="card-body text-center">
                            <i class="fas fa-trash-alt fa-3x text-warning mb-3"></i>
                            <h5>Limpiar Todo</h5>
                            <p class="small text-muted">Elimina todos los datos (conserva usuarios)</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card option-card h-100" onclick="ejecutarAccion('reset_completo', 'Reset Completo del Sistema', '🚨 ¡PELIGRO! Eliminará TODOS los datos y restaurará valores por defecto (programas, catedras, categorías, niveles, horarios). Escribe &quot;RESET&quot; para confirmar.')">
                        <div class="card-body text-center">
                            <i class="fas fa-database fa-3x text-danger mb-3"></i>
                            <h5>Reset Completo</h5>
                            <p class="small text-muted">Limpia todo + restaura datos base</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card option-card h-100" onclick="ejecutarAccion('reset_contadores', 'Restablecer Contadores', '¿Restablecer los contadores AUTO_INCREMENT de TODAS las tablas? Los IDs comenzarán desde 1.')">
                        <div class="card-body text-center">
                            <i class="fas fa-sync-alt fa-3x text-primary mb-3"></i>
                            <h5>Reset Contadores</h5>
                            <p class="small text-muted">Reinicia AUTO_INCREMENT de todas las tablas</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card option-card h-100" onclick="ejecutarAccion('mantener_activos', 'Mantener Solo Activos', '¿Eliminar todos los estudiantes inactivos, retirados y egresados?')">
                        <div class="card-body text-center">
                            <i class="fas fa-user-check fa-3x text-success mb-3"></i>
                            <h5>Solo Activos</h5>
                            <p class="small text-muted">Elimina inactivos, retirados y egresados</p>
                        </div>
                    </div>
                </div>
            </div>

            <h5 class="section-title"><i class="fas fa-layer-group me-2 text-info"></i>Acciones por Módulo</h5>
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="card option-card h-100" onclick="ejecutarAccion('limpiar_logs', 'Eliminar Todos los Logs', '¿Eliminar TODOS los logs del sistema y del sistema de intentos? Esta acción no se puede deshacer.')">
                        <div class="card-body text-center">
                            <i class="fas fa-clipboard-list fa-3x text-secondary mb-3"></i>
                            <h5>Limpiar Logs</h5>
                            <p class="small text-muted">Elimina logs y logs_intentos</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card option-card h-100" onclick="ejecutarAccion('reset_programas', 'Restaurar Programas', '¿Eliminar programas personalizados y restaurar los 4 por defecto (Iniciación, Alma Llanera, Coral, Orquestal)?')">
                        <div class="card-body text-center">
                            <i class="fas fa-folder-tree fa-3x text-info mb-3"></i>
                            <h5>Reset Programas</h5>
                            <p class="small text-muted">Restaura programas por defecto</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card option-card h-100" onclick="ejecutarAccion('reset_clases', 'Eliminar Clases', '¿Eliminar TODAS las clases, inscripciones y registros de asistencia?')">
                        <div class="card-body text-center">
                            <i class="fas fa-chalkboard fa-3x text-warning mb-3"></i>
                            <h5>Reset Clases</h5>
                            <p class="small text-muted">Elimina clases, inscripciones y asistencia</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card option-card h-100" onclick="ejecutarAccion('reset_instrumentos', 'Eliminar Instrumentos', '¿Eliminar TODOS los instrumentos y sus asignaciones?')">
                        <div class="card-body text-center">
                            <i class="fas fa-guitar fa-3x text-danger mb-3"></i>
                            <h5>Reset Instrumentos</h5>
                            <p class="small text-muted">Elimina instrumentos y asignaciones</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card option-card h-100" onclick="ejecutarAccion('limpiar_devueltos', 'Limpiar Devueltos', '¿Eliminar asignaciones con estado &quot;devuelto&quot; y liberar instrumentos sin asignación activa?')">
                        <div class="card-body text-center">
                            <i class="fas fa-undo fa-3x text-success mb-3"></i>
                            <h5>Limpiar Devueltos</h5>
                            <p class="small text-muted">Elimina devueltos y libera instrumentos</p>
                        </div>
                    </div>
                </div>
            </div>

            <form method="POST" id="resetForm">
                <input type="hidden" name="accion" id="accion">
            </form>

            <div class="alert alert-danger mt-4">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>¡ADVERTENCIA!</strong> Estas acciones son irreversibles.
                <hr class="my-2">
                <small class="d-block">
                    <i class="fas fa-shield-alt me-1"></i> Usuario: <strong><?php echo $_SESSION['username'] ?? 'Desconocido'; ?></strong>
                    <?php if($esMaster): ?>
                        <span class="text-success"><i class="fas fa-check-circle"></i> Super Master confirmado</span>
                    <?php else: ?>
                        <span class="text-danger"><i class="fas fa-times-circle"></i> Sin permisos</span>
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function ejecutarAccion(accion, titulo, mensaje) {
    if (accion === 'reset_completo') {
        Swal.fire({
            title: titulo,
            html: mensaje + '<br><br><input type="text" id="confirmText" class="swal2-input" placeholder="Escribe RESET para confirmar">',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, ejecutar',
            cancelButtonText: 'Cancelar',
            preConfirm: () => {
                const input = document.getElementById('confirmText').value;
                if (input !== 'RESET') {
                    Swal.showValidationMessage('Debes escribir "RESET" para confirmar');
                    return false;
                }
                return true;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('accion').value = accion;
                document.getElementById('resetForm').submit();
            }
        });
    } else {
        Swal.fire({
            title: titulo,
            html: mensaje,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, ejecutar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('accion').value = accion;
                document.getElementById('resetForm').submit();
            }
        });
    }
}
</script>
</body>
</html>
