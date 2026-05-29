<?php
include 'auth.php';
requerirPermiso('estudiantes_editar');
include 'db.php';
include 'funciones.php';

$id = $_GET['id'] ?? null;
$mensaje = "";
$mensaje_tipo = "";

if (!$id) { header("Location: index.php"); exit; }

if (isset($_GET['eliminar_foto'])) {
    $stmt = $pdo->prepare("SELECT foto FROM estudiantes WHERE id = ?");
    $stmt->execute([$id]);
    $foto = $stmt->fetchColumn();
    if ($foto && file_exists("uploads/fotos/$foto")) unlink("uploads/fotos/$foto");
    $pdo->prepare("UPDATE estudiantes SET foto = NULL WHERE id = ?")->execute([$id]);
    header("Location: edit.php?id=$id"); exit;
}

if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
    $max_size = 6 * 1024 * 1024;
    if (in_array($ext, $allowed) && $_FILES['foto']['size'] <= $max_size) {
        $new_filename = 'estudiante_' . $id . '_' . time() . '.' . $ext;
        $upload_path = 'uploads/fotos/' . $new_filename;
        if (!file_exists('uploads/fotos')) mkdir('uploads/fotos', 0777, true);
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
            $stmt = $pdo->prepare("SELECT foto FROM estudiantes WHERE id = ?");
            $stmt->execute([$id]);
            $foto_antigua = $stmt->fetchColumn();
            if ($foto_antigua && file_exists("uploads/fotos/$foto_antigua")) unlink("uploads/fotos/$foto_antigua");
            $pdo->prepare("UPDATE estudiantes SET foto = ? WHERE id = ?")->execute([$new_filename, $id]);
            $mensaje = "✅ Foto actualizada correctamente"; $mensaje_tipo = "success";
        }
    } else { $mensaje = "❌ Formato no permitido o archivo muy grande (max 6MB)"; $mensaje_tipo = "error"; }
}

$stmt = $pdo->prepare("SELECT e.*, m.id as m_id, m.nombre_apellido as m_nom, m.ci as m_ci, m.telf_movil as m_mov, m.telf_fijo as m_fix, m.email as m_em, m.direccion as m_dir, p.id as p_id, p.nombre_apellido as p_nom, p.ci as p_ci, p.telf_movil as p_mov, p.telf_fijo as p_fix, p.email as p_em, p.direccion as p_dir, l.id as l_id, l.nombre_apellido as l_nom, l.ci as l_ci, l.telf_movil as l_mov, l.telf_fijo as l_fix, l.email as l_em, l.direccion as l_dir FROM estudiantes e LEFT JOIN representantes m ON e.id_madre = m.id LEFT JOIN representantes p ON e.id_padre = p.id LEFT JOIN representantes l ON e.id_legal = l.id WHERE e.id = ?");
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$data) die("Estudiante no encontrado.");

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['actualizar'])) {
    try {
        $pdo->beginTransaction();
        function actualizarRepresentante($pdo, $id_rep, $nom, $ci, $mov, $fix, $em, $dir) {
            if (empty($nom)) { if ($id_rep) { $pdo->prepare("DELETE FROM representantes WHERE id = ?")->execute([$id_rep]); } return null; }
            $ci_clean = limpiarCedula($ci); $mov_clean = validarTelefono($mov); $fix_clean = validarTelefono($fix); $em_clean = validarEmail($em);
            if ($id_rep) { $pdo->prepare("UPDATE representantes SET nombre_apellido=?, ci=?, telf_movil=?, telf_fijo=?, email=?, direccion=? WHERE id=?")->execute([trim($nom), $ci_clean, $mov_clean, $fix_clean, $em_clean, !empty($dir) ? trim($dir) : null, $id_rep]); return $id_rep; }
            else { $pdo->prepare("INSERT INTO representantes (nombre_apellido, ci, telf_movil, telf_fijo, email, direccion) VALUES (?,?,?,?,?,?)")->execute([trim($nom), $ci_clean, $mov_clean, $fix_clean, $em_clean, !empty($dir) ? trim($dir) : null]); return $pdo->lastInsertId(); }
        }
        $tipo_documento = $_POST['e_tipo_doc'] ?? 'V';
        $numero_ci = limpiarCedula($_POST['e_ci'] ?? '');
        $id_madre = actualizarRepresentante($pdo, $data['m_id'] ?? null, $_POST['m_nom'] ?? '', $_POST['m_ci'] ?? '', $_POST['m_mov'] ?? '', $_POST['m_fix'] ?? '', $_POST['m_em'] ?? '', $_POST['m_dir'] ?? '');
        $id_padre = actualizarRepresentante($pdo, $data['p_id'] ?? null, $_POST['p_nom'] ?? '', $_POST['p_ci'] ?? '', $_POST['p_mov'] ?? '', $_POST['p_fix'] ?? '', $_POST['p_em'] ?? '', $_POST['p_dir'] ?? '');
        $id_legal = actualizarRepresentante($pdo, $data['l_id'] ?? null, $_POST['l_nom'] ?? '', $_POST['l_ci'] ?? '', $_POST['l_mov'] ?? '', $_POST['l_fix'] ?? '', $_POST['l_em'] ?? '', $_POST['l_dir'] ?? '');
        $stmt = $pdo->prepare("UPDATE estudiantes SET nombre_apellido=?, tipo_documento=?, ci=?, email=?, fecha_nacimiento=?, direccion=?, programa=?, agrupacion=?, rep_principal=?, condiciones_medicas=?, id_madre=?, id_padre=?, id_legal=? WHERE id=?");
        $stmt->execute([trim($_POST['e_nom']), $tipo_documento, $numero_ci, validarEmail($_POST['e_em'] ?? ''), $_POST['e_fn'], trim($_POST['e_dir'] ?? ''), $_POST['e_programa'], !empty($_POST['e_instrumento']) ? $_POST['e_instrumento'] : null, $_POST['rep_principal'], trim($_POST['condiciones_medicas'] ?? ''), $id_madre, $id_padre, $id_legal, $id]);
        registrarLog($pdo, "editó al estudiante: {$_POST['e_nom']} (ID: $id)", 'estudiantes', $id);
        $pdo->commit(); header("Location: edit.php?id=$id&msg=ok"); exit;
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $mensaje = "❌ Error: " . $e->getMessage(); $mensaje_tipo = "error"; }
}

$documentos = $data['documentos'] ? json_decode($data['documentos'], true) : [];
$programas = $pdo->query("SELECT nombre FROM programas WHERE activo = 1 ORDER BY orden, nombre")->fetchAll();
function selected($valor, $actual) { return ($valor == $actual) ? 'selected' : ''; }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Editar Estudiante | Muselink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: linear-gradient(135deg, #f8fafc, #e2e8f0); padding: 20px 0; font-family: 'Segoe UI', system-ui, sans-serif; }
        .glass-card { background: rgba(255,255,255,0.95); border-radius: 24px; padding: 25px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
        .section-header { padding-left: 1rem; margin: 25px 0 20px; font-weight: 700; color: #2563eb; border-left: 4px solid #2563eb; }
        .section-header:first-of-type { margin-top: 0; }
        .form-control, .form-select { border-radius: 12px; padding: 0.7rem 1rem; border: 1px solid #cbd5e1; }
        .form-control:focus, .form-select:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        .required-label::after { content: " *"; color: #ef4444; font-weight: bold; }
        .foto-preview { width: 130px; height: 130px; object-fit: cover; border-radius: 50%; border: 4px solid #2563eb; box-shadow: 0 4px 12px rgba(0,0,0,0.1); background: #f1f5f9; }
        .btn-primary { background: #2563eb; border: none; border-radius: 12px; padding: 12px 24px; font-weight: 600; }
        .btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); }
        .rep-card { background: #f8fafc; border-radius: 16px; padding: 15px; border: 1px solid #e2e8f0; height: 100%; }
        .instrumento-section { background: #f0fdf4; border-radius: 16px; padding: 15px; border: 1px solid #bbf7d0; }
        @media (max-width: 768px) { .glass-card { padding: 15px; } .section-header { font-size: 1.1rem; } .form-control, .form-select { padding: 0.5rem 0.75rem; } }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-11">
            <div class="glass-card">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <h2 class="text-primary fw-bold mb-0">✏️ Editar Estudiante</h2>
                    <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
                </div>

                <?php if(isset($_GET['msg']) && $_GET['msg'] == 'ok'): ?><div class="alert alert-success">✅ Datos actualizados correctamente</div><?php endif; ?>
                <?php if($mensaje): ?><div class="alert alert-<?php echo $mensaje_tipo == 'success' ? 'success' : 'danger'; ?>"><?php echo $mensaje; ?></div><?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="text-center mb-4">
                        <?php if($data['foto']): ?>
                            <img src="uploads/fotos/<?php echo $data['foto']; ?>" class="foto-preview mb-2" alt="Foto">
                            <div><a href="?id=<?php echo $id; ?>&eliminar_foto=1" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar foto?')"><i class="fas fa-trash"></i> Eliminar foto</a></div>
                        <?php else: ?>
                            <div class="mb-2"><i class="fas fa-user-circle fa-5x text-muted"></i></div>
                        <?php endif; ?>
                        <div class="mt-2"><input type="file" name="foto" class="form-control d-inline-block w-auto" accept="image/*" onchange="previewImage(this)"><small class="text-muted d-block">JPG, PNG, WEBP. Máx 6MB</small></div>
                    </div>

                    <h5 class="section-header"><i class="fas fa-user-graduate"></i> DATOS DEL ESTUDIANTE</h5>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label required-label">Nombres y Apellidos</label>
                            <input type="text" name="e_nom" class="form-control" value="<?php echo htmlspecialchars($data['nombre_apellido']); ?>" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label required-label">Fecha Nacimiento</label>
                            <input type="date" name="e_fn" class="form-control" value="<?php echo $data['fecha_nacimiento']; ?>" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label">Género</label>
                            <select name="e_genero" class="form-select">
                                <option value="">Seleccione...</option>
                                <option value="Masculino" <?php echo selected('Masculino', $data['genero']); ?>>Masculino</option>
                                <option value="Femenino" <?php echo selected('Femenino', $data['genero']); ?>>Femenino</option>
                            </select>
                        </div>
                        <div class="col-4 col-md-2">
                            <label class="form-label">Tipo Doc.</label>
                            <select name="e_tipo_doc" class="form-select">
                                <option value="V" <?php echo selected('V', $data['tipo_documento']); ?>>V</option>
                                <option value="E" <?php echo selected('E', $data['tipo_documento']); ?>>E</option>
                                <option value="P" <?php echo selected('P', $data['tipo_documento']); ?>>P</option>
                            </select>
                        </div>
                        <div class="col-8 col-md-4">
                            <label class="form-label">N° Documento</label>
                            <input type="text" name="e_ci" class="form-control" value="<?php echo htmlspecialchars($data['ci']); ?>" maxlength="15" placeholder="Solo números" onkeypress="return soloNumeros(event)">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label required-label">Programa</label>
                            <select name="e_programa" class="form-select" required>
                                <option value="">Seleccione...</option>
                                <?php foreach($programas as $prog): ?>
                                    <option value="<?php echo htmlspecialchars($prog['nombre']); ?>" <?php echo selected($prog['nombre'], $data['programa']); ?>><?php echo htmlspecialchars($prog['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="instrumento-section">
                                <label class="form-label"><i class="fas fa-guitar me-1"></i> Instrumento / Cátedra <span class="small text-muted">(Opcional)</span></label>
                                <select name="e_instrumento" class="form-select">
                                    <option value="">Sin instrumento asignado</option>
                                    <optgroup label="🎸 Alma Llanera">
                                        <option value="Cuatro" <?php echo selected('Cuatro', $data['agrupacion']); ?>>Cuatro</option>
                                        <option value="Guitarra" <?php echo selected('Guitarra', $data['agrupacion']); ?>>Guitarra</option>
                                        <option value="Mandolina" <?php echo selected('Mandolina', $data['agrupacion']); ?>>Mandolina</option>
                                        <option value="Mandola" <?php echo selected('Mandola', $data['agrupacion']); ?>>Mandola</option>
                                        <option value="Bandola" <?php echo selected('Bandola', $data['agrupacion']); ?>>Bandola</option>
                                        <option value="Arpa" <?php echo selected('Arpa', $data['agrupacion']); ?>>Arpa Llanera</option>
                                        <option value="Maraca" <?php echo selected('Maraca', $data['agrupacion']); ?>>Maracas</option>
                                        <option value="Contrabajo Llanero" <?php echo selected('Contrabajo Llanero', $data['agrupacion']); ?>>Contrabajo Llanero</option>
                                    </optgroup>
                                    <optgroup label="🎻 Orquestal - Cuerdas">
                                        <option value="Violin" <?php echo selected('Violin', $data['agrupacion']); ?>>Violín</option>
                                        <option value="Viola" <?php echo selected('Viola', $data['agrupacion']); ?>>Viola</option>
                                        <option value="Violonchelo" <?php echo selected('Violonchelo', $data['agrupacion']); ?>>Violonchelo</option>
                                        <option value="Contrabajo" <?php echo selected('Contrabajo', $data['agrupacion']); ?>>Contrabajo</option>
                                    </optgroup>
                                    <optgroup label="🎷 Orquestal - Maderas">
                                        <option value="Flauta Transversa" <?php echo selected('Flauta Transversa', $data['agrupacion']); ?>>Flauta Transversa</option>
                                        <option value="Oboe" <?php echo selected('Oboe', $data['agrupacion']); ?>>Oboe</option>
                                        <option value="Clarinete" <?php echo selected('Clarinete', $data['agrupacion']); ?>>Clarinete</option>
                                        <option value="Fagot" <?php echo selected('Fagot', $data['agrupacion']); ?>>Fagot</option>
                                        <option value="Saxo" <?php echo selected('Saxo', $data['agrupacion']); ?>>Saxo</option>
                                    </optgroup>
                                    <optgroup label="🎺 Orquestal - Metales">
                                        <option value="Trompeta" <?php echo selected('Trompeta', $data['agrupacion']); ?>>Trompeta</option>
                                        <option value="Corno" <?php echo selected('Corno', $data['agrupacion']); ?>>Corno Francés</option>
                                        <option value="Trombon" <?php echo selected('Trombon', $data['agrupacion']); ?>>Trombón</option>
                                        <option value="Tuba" <?php echo selected('Tuba', $data['agrupacion']); ?>>Tuba</option>
                                    </optgroup>
                                    <optgroup label="🥁 Orquestal - Percusión">
                                        <option value="Percusion" <?php echo selected('Percusion', $data['agrupacion']); ?>>Percusión Académica</option>
                                        <option value="Piano" <?php echo selected('Piano', $data['agrupacion']); ?>>Piano</option>
                                        <option value="Arpa Clasica" <?php echo selected('Arpa Clasica', $data['agrupacion']); ?>>Arpa Clásica</option>
                                    </optgroup>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label">Correo Electrónico</label>
                            <input type="email" name="e_em" class="form-control" value="<?php echo htmlspecialchars($data['email']); ?>" placeholder="correo@ejemplo.com">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Dirección</label>
                            <textarea name="e_dir" class="form-control" rows="2" placeholder="Dirección completa"><?php echo htmlspecialchars($data['direccion']); ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label"><i class="fas fa-heartbeat text-danger"></i> Condiciones Médicas</label>
                            <textarea name="condiciones_medicas" class="form-control" rows="2" placeholder="Alergias, asma, medicamentos, restricciones..."><?php echo htmlspecialchars($data['condiciones_medicas']); ?></textarea>
                        </div>
                    </div>

                    <h5 class="section-header"><i class="fas fa-users"></i> REPRESENTANTES</h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="rep-card">
                                <h6 class="fw-bold text-danger mb-3"><i class="fas fa-female"></i> MADRE <span class="small text-muted">(Opcional)</span></h6>
                                <input type="hidden" name="m_id" value="<?php echo $data['m_id']; ?>">
                                <input type="text" name="m_nom" class="form-control mb-2" placeholder="Nombre completo" value="<?php echo htmlspecialchars($data['m_nom'] ?? ''); ?>">
                                <input type="text" name="m_ci" class="form-control mb-2" placeholder="Cédula" value="<?php echo htmlspecialchars($data['m_ci'] ?? ''); ?>" onkeypress="return soloNumeros(event)">
                                <input type="text" name="m_mov" class="form-control mb-2" placeholder="Teléfono móvil" value="<?php echo htmlspecialchars($data['m_mov'] ?? ''); ?>" onkeypress="return soloNumeros(event)">
                                <input type="text" name="m_fix" class="form-control mb-2" placeholder="Teléfono fijo" value="<?php echo htmlspecialchars($data['m_fix'] ?? ''); ?>" onkeypress="return soloNumeros(event)">
                                <input type="email" name="m_em" class="form-control mb-2" placeholder="Correo electrónico" value="<?php echo htmlspecialchars($data['m_em'] ?? ''); ?>">
                                <input type="text" name="m_dir" class="form-control" placeholder="Dirección" value="<?php echo htmlspecialchars($data['m_dir'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="rep-card">
                                <h6 class="fw-bold text-success mb-3"><i class="fas fa-male"></i> PADRE <span class="small text-muted">(Opcional)</span></h6>
                                <input type="hidden" name="p_id" value="<?php echo $data['p_id']; ?>">
                                <input type="text" name="p_nom" class="form-control mb-2" placeholder="Nombre completo" value="<?php echo htmlspecialchars($data['p_nom'] ?? ''); ?>">
                                <input type="text" name="p_ci" class="form-control mb-2" placeholder="Cédula" value="<?php echo htmlspecialchars($data['p_ci'] ?? ''); ?>" onkeypress="return soloNumeros(event)">
                                <input type="text" name="p_mov" class="form-control mb-2" placeholder="Teléfono móvil" value="<?php echo htmlspecialchars($data['p_mov'] ?? ''); ?>" onkeypress="return soloNumeros(event)">
                                <input type="text" name="p_fix" class="form-control mb-2" placeholder="Teléfono fijo" value="<?php echo htmlspecialchars($data['p_fix'] ?? ''); ?>" onkeypress="return soloNumeros(event)">
                                <input type="email" name="p_em" class="form-control mb-2" placeholder="Correo electrónico" value="<?php echo htmlspecialchars($data['p_em'] ?? ''); ?>">
                                <input type="text" name="p_dir" class="form-control" placeholder="Dirección" value="<?php echo htmlspecialchars($data['p_dir'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="rep-card">
                                <h6 class="fw-bold text-warning mb-3"><i class="fas fa-gavel"></i> LEGAL <span class="small text-muted">(Opcional)</span></h6>
                                <input type="hidden" name="l_id" value="<?php echo $data['l_id']; ?>">
                                <input type="text" name="l_nom" class="form-control mb-2" placeholder="Nombre completo" value="<?php echo htmlspecialchars($data['l_nom'] ?? ''); ?>">
                                <input type="text" name="l_ci" class="form-control mb-2" placeholder="Cédula" value="<?php echo htmlspecialchars($data['l_ci'] ?? ''); ?>" onkeypress="return soloNumeros(event)">
                                <input type="text" name="l_mov" class="form-control mb-2" placeholder="Teléfono móvil" value="<?php echo htmlspecialchars($data['l_mov'] ?? ''); ?>" onkeypress="return soloNumeros(event)">
                                <input type="text" name="l_fix" class="form-control mb-2" placeholder="Teléfono fijo" value="<?php echo htmlspecialchars($data['l_fix'] ?? ''); ?>" onkeypress="return soloNumeros(event)">
                                <input type="email" name="l_em" class="form-control mb-2" placeholder="Correo electrónico" value="<?php echo htmlspecialchars($data['l_em'] ?? ''); ?>">
                                <input type="text" name="l_dir" class="form-control" placeholder="Dirección" value="<?php echo htmlspecialchars($data['l_dir'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="text-center bg-primary bg-opacity-10 rounded-4 p-3 my-4">
                        <label class="fw-bold d-block mb-3">👨‍👩‍👧 Representante Principal para firmas:</label>
                        <div class="d-flex justify-content-center gap-4 flex-wrap">
                            <div class="form-check"><input class="form-check-input" type="radio" name="rep_principal" value="Madre" <?php echo ($data['rep_principal'] == 'Madre') ? 'checked' : ''; ?>><label class="form-check-label">👩 Madre</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="rep_principal" value="Padre" <?php echo ($data['rep_principal'] == 'Padre') ? 'checked' : ''; ?>><label class="form-check-label">👨 Padre</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="rep_principal" value="Legal" <?php echo ($data['rep_principal'] == 'Legal') ? 'checked' : ''; ?>><label class="form-check-label">⚖️ Representante Legal</label></div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" name="actualizar" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Guardar Cambios</button>
                        <a href="index.php" class="btn btn-link text-secondary">Cancelar y Volver</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function soloNumeros(event) { const key = event.which ? event.which : event.keyCode; if (key > 31 && (key < 48 || key > 57)) { event.preventDefault(); return false; } return true; }
function previewImage(input) { const preview = document.querySelector('.foto-preview'); if (input.files && input.files[0]) { const reader = new FileReader(); reader.onload = function(e) { if (preview && preview.tagName === 'IMG') { preview.src = e.target.result; } else { const img = document.createElement('img'); img.src = e.target.result; img.className = 'foto-preview mb-2'; input.parentElement.previousElementSibling?.appendChild(img); } }; reader.readAsDataURL(input.files[0]); } }
document.querySelectorAll('input[name="e_ci"], input[name="m_ci"], input[name="p_ci"], input[name="l_ci"]').forEach(input => { if (input) { input.addEventListener('input', function(e) { this.value = this.value.replace(/[^0-9]/g, '').slice(0, 15); }); } });
<?php if(isset($_GET['msg']) && $_GET['msg'] == 'ok'): ?> Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: '✅ Actualizado', text: 'Estudiante actualizado correctamente', showConfirmButton: false, timer: 3000 }); <?php endif; ?>
</script>
</body>
</html>
