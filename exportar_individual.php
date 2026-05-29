<?php
// exportar_individual.php - Redirige a la versión Excel
$clase_id = $_GET['clase_id'] ?? 0;
header("Location: exportar_individual_excel.php?clase_id=$clase_id&formato=excel");
exit;
?>