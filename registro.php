<?php
include 'auth.php';
requerirPermiso('estudiantes_crear');
include 'db.php';
include 'funciones.php';
include 'upload_config.php';

try {
    $programas = $pdo->query("SELECT nombre FROM programas WHERE activo = 1 ORDER BY orden, nombre")->fetchAll();
} catch (Exception $e) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS programas (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL UNIQUE, activo TINYINT(1) DEFAULT 1, orden INT DEFAULT 0)");
    $pdo->exec("INSERT IGNORE INTO programas (nombre, orden) VALUES ('Iniciación', 1), ('Alma Llanera', 2), ('Coral', 3), ('Orquestal', 4)");
    $programas = $pdo->query("SELECT nombre FROM programas WHERE activo = 1 ORDER BY orden, nombre")->fetchAll();
}

$mensaje = "";
$mensaje_tipo = "";

if (isset($_GET['buscar_rep'])) {
    $ci_buscar = preg_replace('/[^0-9]/', '', $_GET['ci_buscar']);
    if ($ci_buscar) {
        $stmt = $pdo->prepare("SELECT * FROM representantes WHERE ci = ?");
        $stmt->execute([$ci_buscar]);
        $representante = $stmt->fetch();
        echo json_encode($representante ?: ['existe' => false]);
    } else {
        echo json_encode(['existe' => false]);
    }
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $pdo->beginTransaction();
        
        function insertarRep($pdo, $nom, $ci, $mov, $fix, $em, $dir) {
            if (empty($nom)) return null;
            $ci_clean = limpiarCedula($ci);
            $mov_clean = validarTelefono($mov);
            $fix_clean = validarTelefono($fix);
            $em_clean = validarEmail($em);
            $sql = "INSERT INTO representantes (nombre_apellido, ci, telf_movil, telf_fijo, email, direccion) VALUES (?,?,?,?,?,?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([trim($nom), $ci_clean, $mov_clean, $fix_clean, $em_clean, !empty($dir) ? trim($dir) : null]);
            return $pdo->lastInsertId();
        }
        
        $tipo_documento = $_POST['e_tipo_doc'] ?? 'V';
        $numero_ci = limpiarCedula($_POST['e_ci'] ?? '');
        $email_estudiante = validarEmail($_POST['e_em'] ?? '');
        $genero = $_POST['e_genero'] ?? null;
        $direccion_estudiante = !empty($_POST['e_dir']) ? trim($_POST['e_dir']) : null;
        $programa = $_POST['e_programa'] ?? '';
        $instrumento = !empty($_POST['e_instrumento']) ? $_POST['e_instrumento'] : null;
        
        $id_madre = !empty($_POST['m_nom']) ? insertarRep($pdo, $_POST['m_nom'], $_POST['m_ci'] ?? '', $_POST['m_mov'] ?? '', $_POST['m_fix'] ?? '', $_POST['m_em'] ?? '', $_POST['m_dir'] ?? '') : null;
        $id_padre = !empty($_POST['p_nom']) ? insertarRep($pdo, $_POST['p_nom'], $_POST['p_ci'] ?? '', $_POST['p_mov'] ?? '', $_POST['p_fix'] ?? '', $_POST['p_em'] ?? '', $_POST['p_dir'] ?? '') : null;
        $id_legal = !empty($_POST['l_nom']) ? insertarRep($pdo, $_POST['l_nom'], $_POST['l_ci'] ?? '', $_POST['l_mov'] ?? '', $_POST['l_fix'] ?? '', $_POST['l_em'] ?? '', $_POST['l_dir'] ?? '') : null;

        $sqlE = "INSERT INTO estudiantes (nombre_apellido, tipo_documento, ci, email, fecha_nacimiento, genero, direccion, programa, agrupacion, id_madre, id_padre, id_legal, rep_principal, condiciones_medicas, estado) 
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $stmtE = $pdo->prepare($sqlE);
        $stmtE->execute([
            trim($_POST['e_nom']), $tipo_documento, $numero_ci, $email_estudiante, 
            $_POST['e_fn'], $genero, $direccion_estudiante, $programa, $instrumento,
            $id_madre, $id_padre, $id_legal, $_POST['rep_principal'],
            !empty($_POST['condiciones_medicas']) ? trim($_POST['condiciones_medicas']) : null,
            'activo'
        ]);
        
        $nuevo_id = $pdo->lastInsertId();
        $nombre_estudiante = $_POST['e_nom'];
        
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == UPLOAD_ERR_OK) {
            $result = subirArchivo($_FILES['foto'], 'foto', $nuevo_id);
            if ($result['success'] && move_uploaded_file($_FILES['foto']['tmp_name'], $result['path'])) {
                $pdo->prepare("UPDATE estudiantes SET foto = ? WHERE id = ?")->execute([$result['filename'], $nuevo_id]);
            }
        }
        
        if (isset($_FILES['documentos'])) {
            $docs_array = [];
            foreach ($_FILES['documentos']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['documentos']['error'][$key] == UPLOAD_ERR_OK) {
                    $fake_file = ['name' => $_FILES['documentos']['name'][$key], 'tmp_name' => $tmp_name, 'size' => $_FILES['documentos']['size'][$key], 'error' => $_FILES['documentos']['error'][$key]];
                    $result = subirArchivo($fake_file, 'documento', $nuevo_id);
                    if ($result['success'] && move_uploaded_file($tmp_name, $result['path'])) {
                        $docs_array[] = $result['filename'];
                    }
                }
            }
            if (!empty($docs_array)) {
                $pdo->prepare("UPDATE estudiantes SET documentos = ? WHERE id = ?")->execute([json_encode($docs_array), $nuevo_id]);
            }
        }
        
        registrarLog($pdo, "creó un nuevo estudiante: $nombre_estudiante (ID: $nuevo_id)", 'estudiantes', $nuevo_id);
        $pdo->commit();
        
        echo "<script>
            Swal.fire({ icon: 'success', title: '✨ ¡Inscripción exitosa!', text: 'El estudiante $nombre_estudiante ha sido registrado correctamente', confirmButtonColor: '#2563eb', confirmButtonText: 'Ir al panel' })
            .then((result) => { if (result.isConfirmed) window.location.href = 'index.php?msg=creado'; });
        </script>";
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $mensaje = "❌ Error: " . $e->getMessage();
        $mensaje_tipo = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Registro | Muselink</title>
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
        .buscador-card { background: linear-gradient(135deg, #e0e7ff, #c7d2fe); border-radius: 16px; padding: 15px; margin-bottom: 25px; }
        .medicas-card { background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 16px; padding: 15px; }
        .rep-card { background: #f8fafc; border-radius: 16px; padding: 15px; border: 1px solid #e2e8f0; height: 100%; }
        .btn-primary { background: #2563eb; border: none; border-radius: 12px; padding: 12px; font-weight: 600; }
        .btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); }
        .instrumento-section { background: #f0fdf4; border-radius: 16px; padding: 15px; border: 1px solid #bbf7d0; }
        @media (max-width: 768px) { .glass-card { padding: 15px; } .section-header { font-size: 1.1rem; } .form-control, .form-select { padding: 0.5rem 0.75rem; } .rep-card { margin-bottom: 15px; } }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-11">
            <div class="glass-card">
                <div class="text-center mb-4">
                    <h1 class="text-primary fw-bold">🎵 MUSELINK</h1>
                    <p class="text-secondary">Sistema de Inscripción Unificado</p>
                </div>

                <?php if($mensaje): ?>
                    <div class="alert alert-<?php echo $mensaje_tipo == 'success' ? 'success' : 'danger'; ?>"><?php echo $mensaje; ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="formRegistro">
                    
                    <div class="mb-4">
                        <h5 class="section-header"><i class="fas fa-file-upload"></i> ARCHIVOS DEL ESTUDIANTE <span class="small text-muted">(Opcional)</span></h5>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label"><i class="fas fa-camera"></i> Foto del estudiante</label>
                                <input type="file" name="foto" id="foto" class="form-control" accept="image/*" onchange="validarFoto(this)">
                                <small class="text-muted">JPG, PNG, WEBP, GIF. Máx 6MB</small>
                                <div id="previewFoto" class="mt-2"></div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label"><i class="fas fa-paperclip"></i> Documentos adicionales</label>
                                <input type="file" name="documentos[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png" multiple>
                                <small class="text-muted">PDF, JPG, PNG. Máx 6MB por archivo</small>
                            </div>
                        </div>
                    </div>
                    
                    <h5 class="section-header"><i class="fas fa-user-graduate"></i> DATOS PERSONALES</h5>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label required-label">Nombres y Apellidos</label>
                            <input type="text" name="e_nom" id="e_nom" class="form-control" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label required-label">Fecha Nacimiento</label>
                            <input type="date" name="e_fn" id="e_fn" class="form-control" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label required-label">Género</label>
                            <select name="e_genero" class="form-select" required>
                                <option value="">Seleccione...</option>
                                <option value="Masculino">👨 Masculino</option>
                                <option value="Femenino">👩 Femenino</option>
                            </select>
                        </div>
                        <div class="col-3 col-md-2">
                            <label class="form-label">Tipo Doc.</label>
                            <select name="e_tipo_doc" id="tipo_doc" class="form-select">
                                <option value="V">V</option>
                                <option value="E">E</option>
                                <option value="P">P</option>
                            </select>
                        </div>
                        <div class="col-9 col-md-4">
                            <label class="form-label">N° Documento</label>
                            <input type="text" name="e_ci" id="e_ci" class="form-control" maxlength="15" placeholder="Solo números" onkeypress="return soloNumeros(event)">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label required-label">Programa</label>
                            <select name="e_programa" id="e_programa" class="form-select" required>
                                <option value="">Seleccione un programa...</option>
                                <?php foreach($programas as $prog): ?>
                                    <option value="<?php echo htmlspecialchars($prog['nombre']); ?>"><?php echo htmlspecialchars($prog['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="instrumento-section">
                                <label class="form-label"><i class="fas fa-guitar me-1"></i> Instrumento / Cátedra <span class="small text-muted">(Opcional)</span></label>
                                <select name="e_instrumento" id="e_instrumento" class="form-select">
                                    <option value="">Sin instrumento asignado</option>
                                    <optgroup label="🎸 Alma Llanera">
                                        <option value="Cuatro">Cuatro</option>
                                        <option value="Guitarra">Guitarra</option>
                                        <option value="Mandolina">Mandolina</option>
                                        <option value="Mandola">Mandola</option>
                                        <option value="Bandola">Bandola</option>
                                        <option value="Arpa">Arpa Llanera</option>
                                        <option value="Maraca">Maracas</option>
                                        <option value="Contrabajo Llanero">Contrabajo Llanero</option>
                                    </optgroup>
                                    <optgroup label="🎻 Orquestal - Cuerdas">
                                        <option value="Violin">Violín</option>
                                        <option value="Viola">Viola</option>
                                        <option value="Violonchelo">Violonchelo</option>
                                        <option value="Contrabajo">Contrabajo</option>
                                    </optgroup>
                                    <optgroup label="🎷 Orquestal - Maderas">
                                        <option value="Flauta Transversa">Flauta Transversa</option>
                                        <option value="Oboe">Oboe</option>
                                        <option value="Clarinete">Clarinete</option>
                                        <option value="Fagot">Fagot</option>
                                        <option value="Saxo">Saxo</option>
                                    </optgroup>
                                    <optgroup label="🎺 Orquestal - Metales">
                                        <option value="Trompeta">Trompeta</option>
                                        <option value="Corno">Corno Francés</option>
                                        <option value="Trombon">Trombón</option>
                                        <option value="Tuba">Tuba</option>
                                    </optgroup>
                                    <optgroup label="🥁 Orquestal - Percusión">
                                        <option value="Percusion">Percusión Académica</option>
                                        <option value="Piano">Piano</option>
                                        <option value="Arpa Clasica">Arpa Clásica</option>
                                    </optgroup>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label">Correo Electrónico</label>
                            <input type="email" name="e_em" class="form-control" placeholder="correo@ejemplo.com">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Dirección</label>
                            <textarea name="e_dir" class="form-control" rows="2" placeholder="Dirección completa"></textarea>
                        </div>
                    </div>

                    <h5 class="section-header"><i class="fas fa-notes-medical"></i> CONDICIONES MÉDICAS</h5>
                    <div class="medicas-card mb-4">
                        <textarea name="condiciones_medicas" class="form-control" rows="3" placeholder="Alergias, asma, diabetes, medicamentos, restricciones físicas..."></textarea>
                        <small class="text-muted mt-2 d-block"><i class="fas fa-info-circle"></i> Esta información es confidencial</small>
                    </div>

                    <h5 class="section-header"><i class="fas fa-search"></i> BUSCAR REPRESENTANTE EXISTENTE</h5>
                    <div class="buscador-card mb-4">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <i class="fas fa-search fa-2x text-primary"></i>
                            <div class="flex-grow-1">
                                <label class="fw-bold mb-1">🔍 Buscar por cédula</label>
                                <div class="input-group">
                                    <input type="text" id="buscar_ci" class="form-control" placeholder="Ingrese cédula del representante" onkeypress="return soloNumeros(event)">
                                    <button type="button" class="btn btn-primary" onclick="buscarRepresentante()"><i class="fas fa-search"></i> Buscar</button>
                                </div>
                            </div>
                        </div>
                        <div id="resultado_busqueda" class="mt-3"></div>
                    </div>

                    <h5 class="section-header"><i class="fas fa-users"></i> REPRESENTANTES</h5>
                    <p class="text-muted small mb-3">Complete solo los que apliquen. Todos son opcionales.</p>
                    
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="rep-card">
                                <h6 class="fw-bold text-danger mb-3"><i class="fas fa-female"></i> MADRE <span class="small text-muted">(Opcional)</span></h6>
                                <input type="text" name="m_nom" id="m_nom" class="form-control mb-2" placeholder="Nombre completo">
                                <input type="text" name="m_ci" id="m_ci" class="form-control mb-2" placeholder="Cédula" onkeypress="return soloNumeros(event)">
                                <input type="text" name="m_mov" id="m_mov" class="form-control mb-2" placeholder="Teléfono móvil" onkeypress="return soloNumeros(event)">
                                <input type="text" name="m_fix" class="form-control mb-2" placeholder="Teléfono fijo" onkeypress="return soloNumeros(event)">
                                <input type="email" name="m_em" id="m_em" class="form-control mb-2" placeholder="Correo electrónico">
                                <input type="text" name="m_dir" class="form-control" placeholder="Dirección">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="rep-card">
                                <h6 class="fw-bold text-success mb-3"><i class="fas fa-male"></i> PADRE <span class="small text-muted">(Opcional)</span></h6>
                                <input type="text" name="p_nom" class="form-control mb-2" placeholder="Nombre completo">
                                <input type="text" name="p_ci" class="form-control mb-2" placeholder="Cédula" onkeypress="return soloNumeros(event)">
                                <input type="text" name="p_mov" class="form-control mb-2" placeholder="Teléfono móvil" onkeypress="return soloNumeros(event)">
                                <input type="text" name="p_fix" class="form-control mb-2" placeholder="Teléfono fijo" onkeypress="return soloNumeros(event)">
                                <input type="email" name="p_em" class="form-control mb-2" placeholder="Correo electrónico">
                                <input type="text" name="p_dir" class="form-control" placeholder="Dirección">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="rep-card">
                                <h6 class="fw-bold text-warning mb-3"><i class="fas fa-gavel"></i> TUTOR / REP. LEGAL <span class="small text-muted">(Opcional)</span></h6>
                                <input type="text" name="l_nom" class="form-control mb-2" placeholder="Nombre completo">
                                <input type="text" name="l_ci" class="form-control mb-2" placeholder="Cédula" onkeypress="return soloNumeros(event)">
                                <input type="text" name="l_mov" class="form-control mb-2" placeholder="Teléfono móvil" onkeypress="return soloNumeros(event)">
                                <input type="text" name="l_fix" class="form-control mb-2" placeholder="Teléfono fijo" onkeypress="return soloNumeros(event)">
                                <input type="email" name="l_em" class="form-control mb-2" placeholder="Correo electrónico">
                                <input type="text" name="l_dir" class="form-control" placeholder="Dirección">
                            </div>
                        </div>
                    </div>

                    <div class="text-center bg-primary bg-opacity-10 rounded-4 p-3 my-4">
                        <label class="fw-bold d-block mb-3"><i class="fas fa-file-signature"></i> Representante Principal para firmas:</label>
                        <div class="d-flex justify-content-center gap-4 flex-wrap">
                            <div class="form-check"><input class="form-check-input" type="radio" name="rep_principal" id="rM" value="Madre" checked><label class="form-check-label" for="rM">👩 Madre</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="rep_principal" id="rP" value="Padre"><label class="form-check-label" for="rP">👨 Padre</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="rep_principal" id="rL" value="Legal"><label class="form-check-label" for="rL">⚖️ Tutor Legal</label></div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button type="submit" class="btn btn-primary btn-lg" id="btnSubmit"><i class="fas fa-save"></i> Finalizar Inscripción</button>
                        <a href="index.php" class="btn btn-link text-secondary">← Volver al Inicio</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function soloNumeros(event) { const key = event.which ? event.which : event.keyCode; if (key > 31 && (key < 48 || key > 57)) { event.preventDefault(); return false; } return true; }
function validarFoto(input) { const preview = document.getElementById('previewFoto'); preview.innerHTML = ''; if (input.files && input.files[0]) { if (input.files[0].size > 6 * 1024 * 1024) { Swal.fire({ icon: 'error', title: 'Archivo grande', text: 'Máximo 6MB', toast: true, position: 'top-end', showConfirmButton: false, timer: 3000 }); input.value = ''; return; } const reader = new FileReader(); reader.onload = function(e) { const img = document.createElement('img'); img.src = e.target.result; img.style.cssText = 'width:100px;height:100px;object-fit:cover;border-radius:50%;margin-top:10px;border:3px solid #2563eb'; preview.appendChild(img); }; reader.readAsDataURL(input.files[0]); } }
function buscarRepresentante() { let ci = document.getElementById('buscar_ci').value.trim(); let resultado = document.getElementById('resultado_busqueda'); if (ci.length < 5) { resultado.innerHTML = '<div class="alert alert-warning">⚠️ Ingrese al menos 5 dígitos</div>'; setTimeout(() => resultado.innerHTML = '', 3000); return; } resultado.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin"></i> Buscando...</div>'; fetch(`registro.php?buscar_rep=1&ci_buscar=${ci}`).then(res => res.json()).then(data => { if (data && data.id) { resultado.innerHTML = `<div class="alert alert-success">✅ Encontrado: ${data.nombre_apellido}</div>`; Swal.fire({ title: '¿Cargar datos?', text: `Usar datos de ${data.nombre_apellido} para la MADRE`, icon: 'question', showCancelButton: true, confirmButtonText: 'Sí' }).then((result) => { if (result.isConfirmed) { document.getElementById('m_nom').value = data.nombre_apellido || ''; document.getElementById('m_ci').value = data.ci || ''; document.getElementById('m_mov').value = data.telf_movil || ''; document.getElementById('m_em').value = data.email || ''; resultado.innerHTML = '<div class="alert alert-success">✅ Datos cargados en MADRE</div>'; setTimeout(() => resultado.innerHTML = '', 3000); } else { resultado.innerHTML = ''; } }); } else { resultado.innerHTML = '<div class="alert alert-warning">⚠️ No encontrado. Complete manualmente.</div>'; setTimeout(() => resultado.innerHTML = '', 3000); } }); }
document.getElementById('e_ci')?.addEventListener('input', function(e) { this.value = this.value.replace(/[^0-9]/g, '').slice(0, 15); });
document.getElementById('buscar_ci')?.addEventListener('keypress', function(e) { if(e.key === 'Enter') buscarRepresentante(); });
document.getElementById('formRegistro')?.addEventListener('submit', function(e) { const nombre = document.getElementById('e_nom').value.trim(); const fecha = document.getElementById('e_fn').value; const programa = document.getElementById('e_programa').value; if (!nombre || !fecha || !programa) { e.preventDefault(); Swal.fire({ icon: 'error', title: 'Campos requeridos', text: 'Complete nombre, fecha y programa' }); return false; } const btn = document.getElementById('btnSubmit'); btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...'; });
</script>
</body>
</html>
