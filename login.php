<?php
session_start();
include 'db.php';
include 'config_mail.php';

// Definir MASTER_KEY (debe coincidir con auth.php)
define('MASTER_KEY', 'Muselink2024SecureMasterKey');

// Verificar si ya está logueado
if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";
$dark_mode = $_COOKIE['dark_mode'] ?? 'light';

// Registrar intento fallido
function registrarIntentoFallido($pdo, $username) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $pdo->prepare("INSERT INTO logs_intentos (ip_address, username) VALUES (?, ?)");
    $stmt->execute([$ip, $username]);
}

// Verificar si usuario está bloqueado
function usuarioBloqueado($pdo, $username) {
    $stmt = $pdo->prepare("SELECT bloqueado_hasta FROM usuarios WHERE username = ?");
    $stmt->execute([$username]);
    $bloqueado = $stmt->fetchColumn();
    if ($bloqueado && new DateTime() < new DateTime($bloqueado)) {
        return true;
    }
    return false;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = strtolower(trim($_POST['username']));
    $password = $_POST['password'];
    $dark_mode_post = $_POST['dark_mode'] ?? 'light';
    
    // Guardar preferencia de modo oscuro
    setcookie('dark_mode', $dark_mode_post, time() + 365 * 24 * 60 * 60, '/');
    
    // Verificar bloqueo
    if (usuarioBloqueado($pdo, $username)) {
        $error = "❌ Cuenta bloqueada temporalmente. Intente más tarde.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE username = ? AND activo = 1");
        $stmt->execute([$username]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($password . MASTER_KEY . $username, $usuario['password'])) {
            // Login exitoso - resetear intentos
            $pdo->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?")->execute([$usuario['id']]);
            
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['username'] = $usuario['username'];
            $_SESSION['rol'] = $usuario['rol'];
            $_SESSION['nombre_completo'] = $usuario['nombre_completo'];
            $_SESSION['permisos'] = json_decode($usuario['permisos'] ?? '[]', true);
            
            header("Location: index.php");
            exit;
        } else {
            // Login fallido - incrementar intentos
            registrarIntentoFallido($pdo, $username);
            $stmt = $pdo->prepare("UPDATE usuarios SET intentos_fallidos = intentos_fallidos + 1 WHERE username = ?");
            $stmt->execute([$username]);
            
            // Verificar si alcanzó 5 intentos
            $stmt = $pdo->prepare("SELECT intentos_fallidos FROM usuarios WHERE username = ?");
            $stmt->execute([$username]);
            $intentos = $stmt->fetchColumn();
            
            if ($intentos >= 5) {
                $bloqueo_hasta = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                $pdo->prepare("UPDATE usuarios SET bloqueado_hasta = ? WHERE username = ?")->execute([$bloqueo_hasta, $username]);
                $error = "❌ Demasiados intentos fallidos. Cuenta bloqueada por 15 minutos.";
            } else {
                $error = "❌ Usuario o contraseña incorrectos. Intentos restantes: " . (5 - $intentos);
            }
        }
    }
}

$modo_clase = $dark_mode == 'dark' ? 'dark-mode' : '';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MUSELINK | Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-gradient-start: #0f172a;
            --bg-gradient-end: #1e293b;
            --card-bg: rgba(255,255,255,0.98);
            --text-color: #1e293b;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }
        
        body.dark-mode {
            --bg-gradient-start: #0a0a0a;
            --bg-gradient-end: #1a1a1a;
            --card-bg: rgba(20,20,20,0.98);
            --text-color: #f0f0f0;
            --text-muted: #a0a0a0;
            --border-color: #333;
        }
        
        body { 
            background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%); 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-family: 'Segoe UI', system-ui, sans-serif;
            transition: background 0.3s;
        }
        .login-card { 
            background: var(--card-bg);
            border-radius: 28px; 
            padding: 35px; 
            width: 420px; 
            max-width: 90%;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
            transition: background 0.3s, color 0.3s;
        }
        .login-card h2 { 
            color: var(--text-color);
            font-weight: 800; 
        }
        .form-control { 
            border-radius: 14px; 
            padding: 12px 15px; 
            border: 1px solid var(--border-color);
            background: var(--card-bg);
            color: var(--text-color);
        }
        .btn-primary { 
            background: linear-gradient(135deg, #2563eb, #1e40af); 
            border: none; 
            border-radius: 14px; 
            padding: 12px; 
            font-weight: 600; 
        }
        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 50px;
            padding: 8px 16px;
            cursor: pointer;
            z-index: 1000;
            transition: background 0.3s;
            color: var(--text-color);
        }
        .shortcut-hint {
            position: fixed;
            bottom: 20px;
            right: 20px;
            font-size: 11px;
            color: var(--text-muted);
            background: var(--card-bg);
            padding: 5px 10px;
            border-radius: 20px;
            border: 1px solid var(--border-color);
        }
    </style>
</head>
<body class="<?php echo $modo_clase; ?>">
    <div class="theme-toggle" onclick="toggleDarkMode()">
        <i class="fas <?php echo $dark_mode == 'dark' ? 'fa-sun' : 'fa-moon'; ?>"></i>
        <span><?php echo $dark_mode == 'dark' ? 'Modo Claro' : 'Modo Oscuro'; ?></span>
    </div>
    
    <div class="login-card">
        <div class="text-center mb-4">
            <h2 class="text-primary">🎵 MUSELINK</h2>
            <p class="text-muted">Sistema de Gestión Académica</p>
        </div>
        <?php if($error): ?>
            <div class="alert alert-danger py-2 small text-center"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="POST" id="loginForm">
            <input type="hidden" name="dark_mode" id="dark_mode_input" value="<?php echo $dark_mode; ?>">
            <div class="mb-3">
                <label class="form-label small fw-bold">Usuario</label>
                <input type="text" name="username" id="username" class="form-control" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-bold">Contraseña</label>
                <input type="password" name="password" id="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-bold py-2">Ingresar al Sistema</button>
        </form>
        <div class="text-center mt-3">
            <small class="text-muted">🔒 Sistema seguro · MUSELINK v3.0</small>
        </div>
    </div>
    
    <div class="shortcut-hint">
        <i class="fas fa-keyboard"></i> Atajos: Enter = Login
    </div>

    <script>
        // Modo oscuro
        function toggleDarkMode() {
            const body = document.body;
            const isDark = body.classList.contains('dark-mode');
            const newMode = isDark ? 'light' : 'dark';
            body.classList.toggle('dark-mode');
            document.getElementById('dark_mode_input').value = newMode;
            
            const icon = document.querySelector('.theme-toggle i');
            const text = document.querySelector('.theme-toggle span');
            if (newMode === 'dark') {
                if (icon) icon.className = 'fas fa-sun';
                if (text) text.textContent = 'Modo Claro';
            } else {
                if (icon) icon.className = 'fas fa-moon';
                if (text) text.textContent = 'Modo Oscuro';
            }
            
            fetch('ajax_set_theme.php?theme=' + newMode);
        }
        
        // Atajo de teclado: Enter = Login
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && document.activeElement?.tagName !== 'TEXTAREA') {
                const form = document.getElementById('loginForm');
                if (form) form.submit();
            }
        });
        
        // Ctrl+Alt+L = Login rápido
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.altKey && e.key === 'l') {
                e.preventDefault();
                document.getElementById('loginForm').submit();
            }
        });
    </script>
</body>
</html>