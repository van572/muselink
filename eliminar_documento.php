<?php
include 'auth.php';
requerirPermiso('estudiantes_editar');
include 'db.php';

$id = $_GET['id'] ?? null;
$doc = $_GET['doc'] ?? null;

if ($id && $doc) {
    $stmt = $pdo->prepare("SELECT documentos FROM estudiantes WHERE id = ?");
    $stmt->execute([$id]);
    $docs_json = $stmt->fetchColumn();
    $docs_array = json_decode($docs_json, true) ?: [];
    
    if (($key = array_search($doc, $docs_array)) !== false) {
        unset($docs_array[$key]);
        // Eliminar archivo físico
        $file_path = 'uploads/documentos/' . $doc;
        if (file_exists($file_path)) unlink($file_path);
        
        $pdo->prepare("UPDATE estudiantes SET documentos = ? WHERE id = ?")->execute([json_encode(array_values($docs_array)), $id]);
    }
}

header("Location: edit.php?id=$id");
exit;
?>