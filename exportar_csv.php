<?php
include 'auth.php';
if (!tienePermiso('exportar_datos') && !esSuperMaster()) { 
    header("Location: index.php?error=sin_permiso"); 
    exit; 
}
include 'db.php';

$programa_filtro = $_GET['programa'] ?? '';
$clase_filtro = $_GET['clase'] ?? '';

// Construir consulta (misma que exportar_lista.php)
$where = "1=1";
$params = [];

if (!empty($programa_filtro)) {
    $where .= " AND e.programa = ?";
    $params[] = $programa_filtro;
}

$sql = "SELECT 
            e.nombre_apellido as estudiante,
            e.ci as cedula,
            TIMESTAMPDIFF(YEAR, e.fecha_nacimiento, CURDATE()) as edad,
            e.programa,
            e.direccion as direccion,
            m.nombre_apellido as madre,
            m.telf_movil as telf_madre,
            p.nombre_apellido as padre,
            p.telf_movil as telf_padre,
            l.nombre_apellido as representante_legal,
            e.rep_principal as representante_principal,
            e.condiciones_medicas
        FROM estudiantes e
        LEFT JOIN representantes m ON e.id_madre = m.id
        LEFT JOIN representantes p ON e.id_padre = p.id
        LEFT JOIN representantes l ON e.id_legal = l.id
        WHERE $where
        ORDER BY e.programa, e.nombre_apellido";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$estudiantes = $stmt->fetchAll();

// Headers para CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="muselink_report_' . date('Y-m-d') . '.csv"');

// Crear archivo CSV
$output = fopen('php://output', 'w');

// Agregar BOM para UTF-8 en Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Encabezados
fputcsv($output, [
    'Estudiante', 'Cédula', 'Edad', 'Programa', 'Dirección',
    'Madre', 'Teléfono Madre', 'Padre', 'Teléfono Padre', 
    'Representante Legal', 'Rep. Principal', 'Condiciones Médicas'
]);

// Datos
foreach ($estudiantes as $e) {
    fputcsv($output, [
        $e['estudiante'],
        $e['cedula'],
        $e['edad'],
        $e['programa'],
        $e['direccion'],
        $e['madre'],
        $e['telf_madre'],
        $e['padre'],
        $e['telf_padre'],
        $e['representante_legal'],
        $e['representante_principal'],
        $e['condiciones_medicas']
    ]);
}

fclose($output);
exit;
?>