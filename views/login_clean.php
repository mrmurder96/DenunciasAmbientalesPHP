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

<?php
require_once __DIR__ . '/../controllers/LoginController.php';
$loginController = new LoginController();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Login tradicional
    $usuario = $_POST['usuario'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';
    $result = $loginController->login($usuario, $contrasena);
    if (isset($result['change_password'])) {
        header('Location: cambiar_contrasena.php?idUsuario=' . $result['idUsuario']);
        exit;
    } elseif (isset($result['success'])) {
        header('Location: Dashboard.php');
        exit;
    } else {
        $error = $result['error'];
    }
}
?>
    <!-- Navbar -->
    <nav class="bg-white shadow-md fixed w-full z-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-2">
                    <img src="../public/IMG/logosinfondo.png" alt="SIGMAEC Logo" class="h-10 w-10 object-contain" />
                    <span class="text-2xl font-bold text-color3">SIGMAEC</span>
                </div>

                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="Main.php" class="nav-link text-color3 font-medium">Inicio</a>
                    <a href="denuncia_main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Denunciar</a>
                    <a href="consulta_denuncia.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Consultar Denuncia</a>
                    <a href="contacto_main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Contacto</a>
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
                <a href="denuncia_main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Denunciar</a>
                <a href="consulta_denuncia.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Consultar Denuncia</a>
                <a href="contacto_main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Contacto</a>
                <a href="login.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Iniciar Sesión</a>
            </div>
        </div>
    </nav>

<!-- Login Section -->
<section class="login-container">
    <div class="login-form">
        <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-color3">Iniciar Sesión</h2>
            <p class="text-gray-600 mt-2">Accede a EcoAlerta para registrar y consultar denuncias ambientales</p>
        </div>
        
        <?php if ($error): ?>
            <label class="block text-red-600 text-center mb-2" id="error-label"><?php echo htmlspecialchars($error); ?></label>
        <?php endif; ?>
        
        <!-- Login Form -->
        <div id="login-form" class="login-method">
            <form action="login.php" method="post" class="space-y-4">
                <div>
                    <label for="usuario" class="block text-sm font-medium text-gray-700">Usuario</label>
                    <input type="text" id="usuario" name="usuario" class="form-input mt-1" placeholder="Nombre de usuario" required>
                </div>
                <div>
                    <label for="contrasena" class="block text-sm font-medium text-gray-700">Contraseña</label>
                    <input type="password" id="contrasena" name="contrasena" class="form-input mt-1" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn-primary w-full py-2 rounded-lg text-lg font-semibold shadow-lg">Iniciar Sesión</button>
            </form>
        </div>
        
        <p class="text-center text-sm text-gray-600 mt-4">
            ¿Olvidaste tu contraseña? <a href="#" id="recupera-link" class="text-color1 hover:underline">Recuperala aquí</a>
        </p>

        <!-- Modal Recuperación -->
        <div id="recupera-modal" class="fixed inset-0 bg-black bg-opacity-40 flex items-center justify-center z-50 hidden">
            <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md relative">
                <button id="close-modal" class="absolute top-2 right-2 text-gray-500 hover:text-color1 text-xl">&times;</button>
                <h3 class="text-xl font-bold text-color3 mb-2">Recuperar Contraseña</h3>
                <form id="recupera-form" class="space-y-4">
                    <div>
                        <label for="nombreUsuario" class="block text-sm font-medium text-gray-700">Nombre de Usuario</label>
                        <input type="text" id="nombreUsuario" name="nombreUsuario" class="form-input mt-1" placeholder="Ingresa tu nombre de usuario" required>
                    </div>
                    <button type="submit" class="btn-primary w-full py-2 rounded-lg text-lg font-semibold shadow-lg">Enviar</button>
                </form>
                <div id="recupera-mensaje" class="text-green-600 text-center mt-4 hidden"></div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
    const mobileMenuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');

    mobileMenuButton.addEventListener('click', () => {
        mobileMenu.classList.toggle('hidden');
    });

    // Recupera Modal
    const recuperaLink = document.getElementById('recupera-link');
    const recuperaModal = document.getElementById('recupera-modal');
    const closeModal = document.getElementById('close-modal');
    const recuperaForm = document.getElementById('recupera-form');
    const recuperaMensaje = document.getElementById('recupera-mensaje');

    recuperaLink.addEventListener('click', function(e) {
        e.preventDefault();
        recuperaModal.classList.remove('hidden');
    });

    closeModal.addEventListener('click', function() {
        recuperaModal.classList.add('hidden');
    });

    recuperaModal.addEventListener('click', function(e) {
        if (e.target === recuperaModal) {
            recuperaModal.classList.add('hidden');
        }
    });

    recuperaForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const nombreUsuario = document.getElementById('nombreUsuario').value;
        
        fetch('recupera_contrasena.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'nombreUsuario=' + encodeURIComponent(nombreUsuario)
        })
        .then(response => response.text())
        .then(data => {
            recuperaForm.classList.add('hidden');
            recuperaMensaje.textContent = 'Si el usuario existe, se ha enviado un correo con las instrucciones para recuperar tu contraseña. Revisa tu bandeja de entrada.';
            recuperaMensaje.classList.remove('hidden');
        })
        .catch(error => {
            recuperaMensaje.textContent = 'Error al enviar el correo.';
            recuperaMensaje.classList.remove('hidden');
        });
    });
});
</script>
</body>
</html>
