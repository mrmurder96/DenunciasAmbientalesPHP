<?php
// Página pública de contacto
$pageTitle = 'Contacto';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - SIGMAEC</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../public/CSS/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
<!-- Navbar pública -->
<nav class="bg-white shadow-md fixed w-full z-50">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-4">
            <div class="flex items-center space-x-2">
                <img src="../public/IMG/logosinfondo.png" alt="SIGMAEC Logo" class="h-10 w-10 object-contain" />
                <span class="text-2xl font-bold text-color3">SIGMAEC</span>
            </div>

            <!-- Desktop Menu -->
            <div class="hidden md:flex items-center space-x-8">
                <a href="Main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Inicio</a>
                <a href="denuncia_main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Denunciar</a>
                <a href="consulta_denuncia.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Consultar Denuncia</a>
                <a href="contacto_main.php" class="nav-link text-color3 font-medium">Contacto</a>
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
            <a href="Main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Inicio</a>
            <a href="denuncia_main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Denunciar</a>
            <a href="consulta_denuncia.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Consultar Denuncia</a>
            <a href="contacto_main.php" class="nav-link text-color3 font-medium">Contacto</a>
            <a href="login.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Iniciar Sesión</a>
        </div>
    </div>
</nav>

<!-- Contenido principal -->
<div class="pt-20 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-color3 mb-4">
                <i class="fas fa-envelope mr-3"></i>Contacto
            </h1>
            <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                ¿Tienes preguntas sobre SIGMAEC o necesitas ayuda? Estamos aquí para asistirte
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
            <!-- Información de contacto -->
            <div class="space-y-8">
                <div class="bg-white rounded-lg shadow-lg p-8">
                    <h2 class="text-2xl font-bold text-gray-800 mb-6">
                        <i class="fas fa-info-circle text-color3 mr-2"></i>Información de Contacto
                    </h2>
                    
                    <div class="space-y-6">
                        <div class="flex items-start space-x-4">
                            <div class="bg-color1 rounded-full p-3">
                                <i class="fas fa-map-marker-alt text-white"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-800">Dirección</h3>
                                <p class="text-gray-600">
                                    Av. Amazonas y Naciones Unidas<br>
                                    Edificio MAE, Piso 7<br>
                                    Quito, Ecuador
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-4">
                            <div class="bg-color2 rounded-full p-3">
                                <i class="fas fa-phone text-white"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-800">Teléfono</h3>
                                <p class="text-gray-600">
                                    +593 2 398-7600<br>
                                    +593 99 123-4567 (Móvil)
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-4">
                            <div class="bg-color3 rounded-full p-3">
                                <i class="fas fa-envelope text-white"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-800">Correo Electrónico</h3>
                                <p class="text-gray-600">
                                    info@sigmaec.gob.ec<br>
                                    denuncias@sigmaec.gob.ec
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-4">
                            <div class="bg-color4 rounded-full p-3">
                                <i class="fas fa-clock text-white"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-800">Horario de Atención</h3>
                                <p class="text-gray-600">
                                    Lunes a Viernes: 08:00 - 17:00<br>
                                    Sábados: 08:00 - 12:00<br>
                                    Domingos: Cerrado
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Redes sociales -->
                <div class="bg-white rounded-lg shadow-lg p-8">
                    <h2 class="text-2xl font-bold text-gray-800 mb-6">
                        <i class="fas fa-share-alt text-color3 mr-2"></i>Síguenos
                    </h2>
                    <div class="flex space-x-4">
                        <a href="#" class="bg-blue-600 hover:bg-blue-700 text-white p-3 rounded-full transition-colors">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="bg-blue-400 hover:bg-blue-500 text-white p-3 rounded-full transition-colors">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="bg-pink-600 hover:bg-pink-700 text-white p-3 rounded-full transition-colors">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="bg-red-600 hover:bg-red-700 text-white p-3 rounded-full transition-colors">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Formulario de contacto -->
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-paper-plane text-color3 mr-2"></i>Envíanos un Mensaje
                </h2>

                <form method="POST" action="../controllers/CorreoController.php" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="nombre" class="block text-sm font-medium text-gray-700 mb-2">
                                Nombre *
                            </label>
                            <input type="text" 
                                   id="nombre" 
                                   name="nombre" 
                                   required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-color3 focus:border-color3"
                                   placeholder="Tu nombre completo">
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                Correo Electrónico *
                            </label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-color3 focus:border-color3"
                                   placeholder="tu@email.com">
                        </div>
                    </div>

                    <div>
                        <label for="telefono" class="block text-sm font-medium text-gray-700 mb-2">
                            Teléfono
                        </label>
                        <input type="tel" 
                               id="telefono" 
                               name="telefono"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-color3 focus:border-color3"
                               placeholder="0999123456">
                    </div>

                    <div>
                        <label for="asunto" class="block text-sm font-medium text-gray-700 mb-2">
                            Asunto *
                        </label>
                        <select id="asunto" 
                                name="asunto" 
                                required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-color3 focus:border-color3">
                            <option value="">Selecciona un asunto</option>
                            <option value="consulta_general">Consulta General</option>
                            <option value="ayuda_denuncia">Ayuda para Registrar Denuncia</option>
                            <option value="consulta_estado">Consulta de Estado de Denuncia</option>
                            <option value="problema_tecnico">Problema Técnico</option>
                            <option value="sugerencia">Sugerencia</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>

                    <div>
                        <label for="mensaje" class="block text-sm font-medium text-gray-700 mb-2">
                            Mensaje *
                        </label>
                        <textarea id="mensaje" 
                                  name="mensaje" 
                                  required
                                  rows="5"
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-color3 focus:border-color3"
                                  placeholder="Escribe tu mensaje aquí..."></textarea>
                    </div>

                    <div class="flex items-center">
                        <input type="checkbox" 
                               id="acepto" 
                               name="acepto" 
                               required
                               class="h-4 w-4 text-color3 focus:ring-color3 border-gray-300 rounded">
                        <label for="acepto" class="ml-2 block text-sm text-gray-900">
                            Acepto la <a href="#" class="text-color3 hover:underline">política de privacidad</a> *
                        </label>
                    </div>

                    <button type="submit" 
                            class="w-full bg-color3 hover:bg-color2 text-white font-semibold py-3 px-6 rounded-lg transition-colors" name="enviar_contacto">
                        <i class="fas fa-paper-plane mr-2"></i>Enviar Mensaje
                    </button>
                </form>
            </div>
        </div>

        <!-- FAQ Section -->
        <div class="mt-16 bg-white rounded-lg shadow-lg p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-8 text-center">
                <i class="fas fa-question-circle text-color3 mr-2"></i>Preguntas Frecuentes
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div>
                    <h3 class="font-semibold text-gray-800 mb-2">¿Cómo registro una denuncia?</h3>
                    <p class="text-gray-600 mb-4">
                        Puedes registrar una denuncia desde la página "Denunciar" completando el formulario con los datos del incidente, ubicación y evidencias.
                    </p>
                </div>

                <div>
                    <h3 class="font-semibold text-gray-800 mb-2">¿Cómo consulto el estado de mi denuncia?</h3>
                    <p class="text-gray-600 mb-4">
                        Usa el código de seguimiento que recibiste al registrar tu denuncia en la página "Consultar Denuncia".
                    </p>
                </div>

                <div>
                    <h3 class="font-semibold text-gray-800 mb-2">¿Mis datos están seguros?</h3>
                    <p class="text-gray-600 mb-4">
                        Sí, todos los datos están protegidos y se manejan con estricta confidencialidad según la ley de protección de datos.
                    </p>
                </div>

                <div>
                    <h3 class="font-semibold text-gray-800 mb-2">¿Cuánto tiempo toma el proceso?</h3>
                    <p class="text-gray-600 mb-4">
                        El tiempo depende de la complejidad del caso, pero mantenemos informados a los denunciantes sobre el progreso.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-color5 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="text-center">
            <div class="flex items-center justify-center space-x-2 mb-6">
                <img src="../public/IMG/logosinfondo.png" alt="SIGMAEC Logo" class="h-8 w-8 object-contain" />
                <span class="text-xl font-bold">SIGMAEC</span>
            </div>
            <p class="text-gray-300 mb-4">Sistema para registrar y gestionar denuncias ambientales</p>
            <?php
            if (isset($_GET['contacto']) && $_GET['contacto'] === 'ok') {
                echo '<script>window.addEventListener("DOMContentLoaded",function(){showToast("¡Mensaje enviado correctamente! Te responderemos pronto.");});</script>';
            } elseif (isset($_GET['contacto']) && $_GET['contacto'] === 'error') {
                echo '<script>window.addEventListener("DOMContentLoaded",function(){showToast("Hubo un error al enviar el mensaje. Intenta nuevamente.",true);});</script>';
            }
            ?>
            <div class="border-t border-gray-700 pt-6">
                <p class="text-gray-400">© 2025 SIGMAEC. Todos los derechos reservados.</p>
            </div>
        </div>
    </div>
</footer>

<script>
// Mobile Menu Toggle
const mobileMenuButton = document.getElementById('mobile-menu-button');
const mobileMenu = document.getElementById('mobile-menu');

mobileMenuButton.addEventListener('click', () => {
    mobileMenu.classList.toggle('hidden');
});

// Toast function global
function showToast(message, error=false) {
    let toast = document.createElement('div');
    toast.className = 'fixed top-6 right-6 px-6 py-4 rounded-lg shadow-lg z-50 flex items-center space-x-3 animate-fade-in';
    toast.style.minWidth = '280px';
    toast.style.background = error ? '#dc2626' : '#427a35';
    toast.style.color = 'white';
    toast.innerHTML = `<span class="font-semibold mr-2"><i class='fas fa-${error ? 'times-circle' : 'check-circle'}'></i></span> ${message}`;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 500);
    }, 3500);
}
</script>

</body>
</html>
