<?php
// Configuración de subida de archivos
define('MAX_FILE_SIZE', 6 * 1024 * 1024); // 6MB
define('UPLOAD_DIR_FOTOS', 'uploads/fotos/');
define('UPLOAD_DIR_DOCS', 'uploads/documentos/');

// Crear directorios si no existen
function crearDirectorios() {
    $dirs = [UPLOAD_DIR_FOTOS, UPLOAD_DIR_DOCS];
    foreach ($dirs as $dir) {
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
    }
}

// Validar y subir archivo con verificación MIME
function subirArchivo($file, $tipo, $id_estudiante) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Error al procesar el archivo.'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'error' => 'El archivo supera el límite de 6MB.'];
    }
    
    // Verificación de tipo MIME real (seguridad)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowed_fotos_mime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $allowed_docs_mime = ['application/pdf', 'image/jpeg', 'image/png'];
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if ($tipo == 'foto') {
        if (!in_array($mime, $allowed_fotos_mime)) return ['success' => false, 'error' => 'Formato de foto no válido.'];
        $new_filename = 'estudiante_' . $id_estudiante . '_' . time() . '.' . $ext;
        $upload_path = UPLOAD_DIR_FOTOS . $new_filename;
    } else {
        if (!in_array($mime, $allowed_docs_mime)) return ['success' => false, 'error' => 'Formato de documento no válido.'];
        $new_filename = 'doc_' . $id_estudiante . '_' . time() . '_' . uniqid() . '.' . $ext;
        $upload_path = UPLOAD_DIR_DOCS . $new_filename;
    }
    
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return ['success' => true, 'filename' => $new_filename, 'path' => $upload_path];
    } else {
        return ['success' => false, 'error' => 'Error al guardar el archivo en el servidor.'];
    }
}

crearDirectorios();
?>