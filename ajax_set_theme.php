<?php
$theme = $_GET['theme'] ?? 'light';
setcookie('dark_mode', $theme, time() + 365 * 24 * 60 * 60, '/');
echo json_encode(['success' => true]);
?>