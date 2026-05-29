<?php
include 'db.php';
include 'config_mail.php';

$mensaje = "";
$error = "";
$paso = 1; // 1: solicitar email, 2: nueva contraseña

// Paso 2: Restablecer contraseña
if (isset($_POST['resetear']) && isset($_SESSION['reset_user'])) {
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    
    if ($password !== $confirm) {
        $error = "Las contraseñas no coinciden";
    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres";
    } else {
        $username = $_SESSION['reset_user'];
        $password_hash = password_hash($password . MASTER_KEY . $username, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE usuarios SET password = ?, reset_token = NULL, reset_expira = NULL WHERE username = ?");
        $stmt->execute([$password_hash, $username]);
        
        unset($_SESSION['reset_user']);
        $mensaje = "✅ Contraseña actualizada correctamente. <a href='login.php'>Ir al login</a>";
        $paso = 3;
    }
}

// Paso 1: Enviar enlace de recuperación
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['enviar'])) {
    $email = trim($_POST['email']);
    
    $stmt = $pdo->prepare("SELECT id, username, nombre_completo FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        $token = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $stmt = $pdo->prepare("UPDATE usuarios SET reset_token = ?, reset_expira = ? WHERE id = ?");
        $stmt->execute([$token, $expira, $user['id']]);
        
        $link = "https://" . $_SERVER['HTTP_HOST'] . "/reset_password.php?token=" . $token . "&user=" . urlencode($user['username']);
        
        $mensajeHtml = '
        <!DOCTYPE html>
        <html>
        <head><meta charset="UTF-8"></head>
        <body style="font-family: Arial, sans-serif; background: #f0f2f5; padding: 40px;">
            <div style="max-width: 500px; margin: 0 auto; background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                <div style="background: linear-gradient(135deg, #2563eb, #1e40af); padding: 25px; text-align: center;">
                    <h1 style="color: white; margin: 0; font-size: 24px;">🎵 MUSELINK</h1>
                    <p style="color: rgba(255,255,255,0.8); margin: 5px 0 0;">Sistema de Gestión Académica</p>
                </div>
                <div style="padding: 30px;">
                    <h2 style="color: #1e293b; margin-top: 0;">Recuperación de contraseña</h2>
                    <p>Hola <strong>' . htmlspecialchars($user['nombre_completo']) . '</strong>,</p>
                    <p>Hemos recibido una solicitud para restablecer tu contraseña. Haz clic en el siguiente botón para continuar:</p>
                    <div style="text-align: center; margin: 25px 0;">
                        <a href="' . $link . '" style="background: #2563eb; color: white; padding: 12px 30px; text-decoration: none; border-radius: 30px; display: inline-block;">Restablecer contraseña</a>
                    </div>
                    <p>Si no solicitaste este cambio, ignora este mensaje. El enlace expirará en 1 hora.</p>
                    <hr style="margin: 20px 0; border: none; border-top: 1px solid #e2e8f0;">
                    <p style="color: #64748b; font-size: 12px; text-align: center;">MUSELINK - Sistema de Gestión Académica</p>
                </div>
            </div>
        </body>
        </html>';
        
        if (enviarCorreo($email, "Recuperación de contraseña", $mensajeHtml)) {
            $mensaje = "✅ Se ha enviado un enlace de recuperación a tu correo electrónico. Revisa tu bandeja de entrada (o spam).";
            $paso = 3;
        } else {
            $error = "❌ Error al enviar el correo. Contacta al administrador.";
        }
    } else {
        $error = "❌ No existe una cuenta con ese correo electrónico.";
    }
}

// Verificar token para cambio de contraseña
if (isset($_GET['token']) && isset($_GET['user'])) {
    $token = $_GET['token'];
    $username = $_GET['user'];
    
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE username = ? AND reset_token = ? AND reset_expira > NOW()");
    $stmt->execute([$username, $token]);
    
    if ($stmt->fetch()) {
        $_SESSION['reset_user'] = $username;
        $_SESSION['reset_token'] = $token;
        $paso = 2;
    } else {
        $error = "❌ Enlace inválido o expirado. Solicita un nuevo enlace de recuperación.";
        $paso = 1;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña | MUSELINK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); min-height: 100vh; display: flex; align-items: center; font-family: 'Segoe UI', sans-serif; }
        .card { border: none; border-radius: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.2); overflow: hidden; }
        .card-header { background: linear-gradient(135deg, #2563eb, #1e40af); padding: 25px; text-align: center; }
        .card-header h3 { color: white; margin: 0; font-weight: 700; }
        .card-header p { color: rgba(255,255,255,0.8); margin: 5px 0 0; }
        .btn-primary { background: #2563eb; border: none; padding: 12px; border-radius: 12px; font-weight: 600; }
        .btn-primary:hover { background: #1d4ed8; transform: translateY(-2px); }
        .form-control { border-radius: 12px; padding: 12px; }
        @media (max-width: 768px) { .card { margin: 20px; } }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-key me-2"></i> MUSELINK</h3>
                    <p>Recuperación de contraseña</p>
                </div>
                <div class="card-body p-4">
                    
                    <?php if($mensaje): ?>
                        <div class="alert alert-success text-center"><?php echo $mensaje; ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger text-center"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if($paso == 1): ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="fas fa-envelope me-1"></i> Correo electrónico</label>
                                <input type="email" name="email" class="form-control" required placeholder="tu@email.com">
                                <small class="text-muted">Ingresa el correo con el que te registraste</small>
                            </div>
                            <button type="submit" name="enviar" class="btn btn-primary w-100">
                                <i class="fas fa-paper-plane me-2"></i>Enviar enlace de recuperación
                            </button>
                            <hr>
                            <div class="text-center">
                                <a href="login.php" class="text-decoration-none"><i class="fas fa-arrow-left me-1"></i>Volver al login</a>
                            </div>
                        </form>
                    <?php elseif($paso == 2): ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="fas fa-lock me-1"></i> Nueva contraseña</label>
                                <input type="password" name="password" id="password" class="form-control" required minlength="6">
                                <small class="text-muted">Mínimo 6 caracteres</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold"><i class="fas fa-check-circle me-1"></i> Confirmar contraseña</label>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                                <small id="passwordMatch" class="text-danger"></small>
                            </div>
                            <button type="submit" name="resetear" class="btn btn-primary w-100" id="resetBtn">
                                <i class="fas fa-save me-2"></i>Restablecer contraseña
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('confirm_password')?.addEventListener('keyup', function() {
    var pass = document.getElementById('password').value;
    var confirm = this.value;
    var btn = document.getElementById('resetBtn');
    if(pass !== confirm) {
        document.getElementById('passwordMatch').innerHTML = 'Las contraseñas no coinciden';
        btn.disabled = true;
    } else {
        document.getElementById('passwordMatch').innerHTML = '';
        btn.disabled = false;
    }
});
</script>
</body>
</html>