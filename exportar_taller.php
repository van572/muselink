<?php
// exportar_taller.php - Redirige a la versión Excel
$clase_id = $_GET['clase_id'] ?? 0;
header("Location: exportar_taller_excel.php?clase_id=$clase_id&formato=excel");
exit;
?>