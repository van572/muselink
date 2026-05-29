<?php
session_start();

// Roles del sistema
define('ROL_DIRECTORA', 'directora');
define('ROL_COORDINADORA', 'coordinadora');
define('ROL_SECRETARIA', 'secretaria');
define('ROL_CONTROL', 'control_seguimiento');
define('ROL_MASTER', 'super_master');
define('ROL_ADMIN_BIENES', 'admin_bienes');

// Llave maestra
define('MASTER_KEY', 'Muselink2024SecureMasterKey');

// Verificar si es SUPER MASTER
function esSuperMaster() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === ROL_MASTER;
}

// Verificar si es Administrador de Bienes
function esAdminBienes() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === ROL_ADMIN_BIENES;
}

// Verificar si puede gestionar instrumentos (Admin Bienes o Super Master o Directora)
function puedeGestionarInstrumentos() {
    if (!estaLogueado()) return false;
    $rol = $_SESSION['rol'];
    return in_array($rol, [ROL_ADMIN_BIENES, ROL_MASTER, ROL_DIRECTORA]);
}

// Verificar si el usuario está logueado
function estaLogueado() {
    return isset($_SESSION['usuario_id']);
}

// Verificar rol específico
function tieneRol($rol) {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === $rol;
}

// Verificar permiso específico del usuario
function tienePermiso($permiso) {
    if (!estaLogueado()) return false;
    $rol = $_SESSION['rol'];
    if ($rol === ROL_MASTER) return true;
    if (empty($_SESSION['permisos'])) return false;
    $perms = $_SESSION['permisos'];
    return in_array($permiso, $perms);
}

// Verificar si tiene acceso de escritura
function tieneAccesoEscritura() {
    if (!estaLogueado()) return false;
    $rol = $_SESSION['rol'];
    if ($rol === ROL_MASTER) return true;
    if ($rol === ROL_ADMIN_BIENES) return true;
    if ($rol === ROL_SECRETARIA) return true;
    return $rol !== ROL_SECRETARIA;
}

// Bloquear escritura (excepto para Admin Bienes)
function bloquearEscritura() {
    if (!estaLogueado()) {
        header("Location: login.php");
        exit;
    }
    if (!tieneAccesoEscritura()) {
        header("Location: index.php?error=sin_permiso");
        exit;
    }
}

// Bloquear por permiso específico
function requerirPermiso($permiso) {
    if (!estaLogueado()) {
        header("Location: login.php");
        exit;
    }
    if (!tienePermiso($permiso)) {
        header("Location: index.php?error=sin_permiso");
        exit;
    }
}

// Verificar acceso solo lectura
function permitirSoloLectura() {
    if (!estaLogueado()) {
        header("Location: login.php");
        exit;
    }
}

// Obtener rol del usuario actual
function getRolActual() {
    return $_SESSION['rol'] ?? null;
}

// Función para generar contraseña con llave maestra
function generarPasswordConLlave($passwordBase, $username) {
    return password_hash($passwordBase . MASTER_KEY . $username, PASSWORD_DEFAULT);
}

// Función para verificar contraseña con llave maestra
function verificarPasswordConLlave($password, $hash, $username) {
    return password_verify($password . MASTER_KEY . $username, $hash);
}
?>