<?php
// Configuración de envío de correos
// Para InfinityFree, usa SMTP alternativo o deja que mail() funcione

define('MAIL_FROM', 'no-reply@muselink.gt.tc');
define('MAIL_FROM_NAME', 'MUSELINK - Sistema Académico');
define('MAIL_SUBJECT_PREFIX', '[MUSELINK] ');

// Configuración SMTP (opcional - para usar con PHPMailer)
define('SMTP_HOST', 'smtp.gmail.com'); // Cambiar según proveedor
define('SMTP_PORT', 587);
define('SMTP_USER', 'tu_correo@gmail.com');
define('SMTP_PASS', 'tu_contraseña');
define('SMTP_SECURE', 'tls');

function enviarCorreo($destinatario, $asunto, $mensajeHtml) {
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">\r\n";
    $headers .= "Reply-To: " . MAIL_FROM . "\r\n";
    
    return mail($destinatario, MAIL_SUBJECT_PREFIX . $asunto, $mensajeHtml, $headers);
}
?>