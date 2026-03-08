<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoAlerta - Iniciar Sesión</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../public/CSS/login.css">
</head>
<body>
<!-- Navbar -->
<nav class="bg-white shadow-md fixed w-full z-50">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-4">
            <div class="flex items-center space-x-2">
                <img src="../public/IMG/logosinfondo.png" alt="SIGMAEC Logo" class="h-10 w-10 object-contain" />
                <span class="text-2xl font-bold text-color3">EcoAlerta</span>
            </div>

            <!-- Desktop Menu -->
            <div class="hidden md:flex items-center space-x-8">
                <a href="Main.php" class="nav-link text-color3 font-medium">Inicio</a>
                <a href="denuncias.html" class="nav-link text-gray-600 hover:text-color3 font-medium">Denunciar</a>
                <a href="#consultar" class="nav-link text-gray-600 hover:text-color3 font-medium">Consultar Denuncia</a>
                <a href="#contacto" class="nav-link text-gray-600 hover:text-color3 font-medium">Contacto</a>
                <a href="login.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Iniciar Sesión</a>
            </div>

            <!-- Mobile Menu Button -->
            <div class="md:hidden">
                <button id="mobile-menu-button" class="text-gray-600 hover:text-color3 focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="md:hidden hidden pb-4">
            <a href="Main.php" class="nav-link text-color3 font-medium">Inicio</a>
            <a href="denuncias.html" class="nav-link text-gray-600 hover:text-color3 font-medium">Denunciar</a>
            <a href="#consultar" class="nav-link text-gray-600 hover:text-color3 font-medium">Consultar Denuncia</a>
            <a href="#contacto" class="nav-link text-gray-600 hover:text-color3 font-medium">Contacto</a>
            <a href="login.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Iniciar Sesión</a>
        </div>
    </div>
</nav>

<!-- Login Section -->
<?php
require_once __DIR__ . '/../controllers/RecuperaContrasenaController.php';
require_once __DIR__ . '/../vendor/autoload.php';
use Medoo\Medoo;

$db = new Medoo([
    'database_type' => 'mysql',
    'database_name' => 'basedatosdenunciasambientales',
    'server' => 'localhost',
    'username' => 'root',
    'password' => '',
]);

$controller = new RecuperaContrasenaController($db);
$mensaje = '';
$token = $_GET['token'] ?? '';
$validToken = false;
$idUsuario = null;
if ($token) {
    $validacion = $controller->validarToken($token);
    if (isset($validacion['success'])) {
        $validToken = true;
        $idUsuario = $validacion['idUsuario'];
    } else {
        $mensaje = '<div class="alert alert-danger">' . $validacion['error'] . '</div>';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'], $_POST['confirmar'], $_POST['token'])) {
    $validacion = $controller->validarToken($_POST['token']);
    if (!isset($validacion['success'])) {
        $mensaje = '<div class="alert alert-danger">Token inválido o expirado.</div>';
    } elseif ($_POST['password'] !== $_POST['confirmar']) {
        $mensaje = '<div class="alert alert-danger">Las contraseñas no coinciden.</div>';
    } else {
        $controller->cambiarContrasena($validacion['idUsuario'], $_POST['password'], $_POST['token']);
        echo '<script>window.location.href="login.php?changed=1";</script>';
        exit;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nombreUsuario'])) {
    $result = $controller->solicitarRecuperacion($_POST['nombreUsuario']);
    if (isset($result['error'])) {
        echo $result['error'];
    } else {
        echo 'Si el usuario existe, se ha enviado un correo con las instrucciones para recuperar tu contraseña. Revisa tu bandeja de entrada.';
    }
    exit;
}
?>
<section class="login-container">
    <div class="login-form">
        <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-color3">Recuperación de Contraseña</h2>
            <p class="text-gray-600 mt-2">Ingrese su nueva contraseña</p>
        </div>
        <?php if ($mensaje) echo $mensaje; ?>
        <?php if ($validToken): ?>
        <form method="POST" id="form-recupera" class="space-y-4">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Nueva Contraseña</label>
                <input type="password" id="password" name="password" class="form-input mt-1" required>
                <div id="validaciones" class="mt-2 text-sm">
                    <span id="val-mayus" class="val-item">• Al menos una mayúscula</span><br>
                    <span id="val-num" class="val-item">• Al menos un número</span><br>
                    <span id="val-esp" class="val-item">• Al menos un signo especial</span><br>
                    <span id="val-len" class="val-item">• Mínimo 8 caracteres</span>
                </div>
            </div>
            <div>
                <label for="confirmar" class="block text-sm font-medium text-gray-700">Confirmar Contraseña</label>
                <div style="position:relative;">
                    <input type="password" id="confirmar" name="confirmar" class="form-input mt-1" required style="padding-right:2.5rem;">
                    <span id="check-coincide" style="position:absolute;top:50%;right:0.5rem;transform:translateY(-50%);font-size:1.3em;"></span>
                </div>
            </div>
            <button type="submit" id="btn-cambiar" class="btn-primary w-full py-2 rounded-lg text-lg font-semibold shadow-lg" disabled>Cambiar Contraseña</button>
        </form>
        <?php endif; ?>
        <p class="text-center text-sm text-gray-600 mt-4">
            ¿Ya tienes cuenta? <a href="login.php" class="text-color1 hover:underline">Iniciar Sesión</a>
        </p>
    </div>
</section>
<style>
.val-item { color: #d9534f; transition: color 0.2s; }
.val-item.val-ok { color: #5cb85c; font-weight: bold; }
.alert { padding: 1rem; border-radius: 6px; margin-bottom: 1rem; }
.alert-danger { background: #d9534f; color: #fff; }
</style>
<script>
function validarPassword(pw) {
    return {
        mayus: /[A-Z]/.test(pw),
        num: /[0-9]/.test(pw),
        esp: /[!@#$%^&*(),.?":{}|<>]/.test(pw),
        len: pw.length >= 8
    };
}
const password = document.getElementById('password');
const confirmar = document.getElementById('confirmar');
const btnCambiar = document.getElementById('btn-cambiar');
const valMayus = document.getElementById('val-mayus');
const valNum = document.getElementById('val-num');
const valEsp = document.getElementById('val-esp');
const valLen = document.getElementById('val-len');
const checkCoincide = document.getElementById('check-coincide');
function actualizarValidaciones() {
    const val = validarPassword(password.value);
    valMayus.classList.toggle('val-ok', val.mayus);
    valNum.classList.toggle('val-ok', val.num);
    valEsp.classList.toggle('val-ok', val.esp);
    valLen.classList.toggle('val-ok', val.len);
    const coinciden = password.value === confirmar.value && password.value.length > 0;
    if (confirmar.value.length > 0) {
        if (coinciden) {
            checkCoincide.innerHTML = '✔️';
            checkCoincide.style.color = '#5cb85c';
        } else {
            checkCoincide.innerHTML = '❌';
            checkCoincide.style.color = '#d9534f';
        }
    } else {
        checkCoincide.innerHTML = '';
    }
    const todoOk = val.mayus && val.num && val.esp && val.len && coinciden;
    btnCambiar.disabled = !todoOk;
}
if (password && confirmar) {
    password.addEventListener('input', actualizarValidaciones);
    confirmar.addEventListener('input', actualizarValidaciones);
}
</script>
</body>
</html>