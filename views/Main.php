<!-- Página pública inicial, sin verificación de sesión -->
<?php
// Obtener denuncias recientes para mostrar en la página principal
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}
require_once BASE_PATH . 'utils/db.php';

try {
    $db = getDB();
    // Obtener las 3 denuncias más recientes que estén activas
    $denunciasRecientes = $db->select('denuncias', [
        '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria'],
        '[>]categoriasdenuncias' => ['subcategoriasdenuncias.idCategoria' => 'idCategoria']
    ], [
        'denuncias.idDenuncia',
        'denuncias.titulo',
        'denuncias.descripcion',
        'denuncias.fechaPresentacion',
        'denuncias.estadoDenuncia',
        'categoriasdenuncias.nombreCategoria(categoria)'
    ], [
        'denuncias.estado' => 'A',
        'ORDER' => ['denuncias.fechaPresentacion' => 'DESC'],
        'LIMIT' => 3
    ]);
} catch (Exception $e) {
    $denunciasRecientes = [];
    error_log('Error al obtener denuncias recientes: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGMAEC - Denuncias Ambientales</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../public/CSS/main.css">
</head>
<body>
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

<!-- Hero Section with Image Carousel -->
<div class="carousel-container">
    <!-- Carousel Slides (Image backgrounds) -->
    <div class="carousel-slide active" style="background-image: url('../public/IMG/image1.jpg');"></div>
    <div class="carousel-slide" style="background-image: url('../public/IMG/image2.jpg');"></div>
    <div class="carousel-slide" style="background-image: url('../public/IMG/image3.jpg');"></div>

    <!-- Content Overlay (Stays Fixed) -->
    <div class="content-overlay">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-4xl md:text-5xl font-bold mb-4">Protege el Medio Ambiente</h1>
            <p class="text-xl md:text-2xl mb-8">Registra y consulta denuncias ambientales para proteger nuestros ecosistemas. Tu acción puede prevenir daños irreparables.</p>
            <div class="flex flex-col md:flex-row gap-4 justify-center">
                <a href="denuncia_main.php" class="btn-primary px-8 py-3 rounded-lg text-lg font-semibold shadow-lg">Registrar Denuncia</a>
            </div>
        </div>
    </div>
</div>

<!-- Features Section -->
<section class="py-16 bg-gray-50">
    <div class="container mx-auto px-4">
        <h2 class="text-3xl font-bold text-center text-color3 mb-12">¿Cómo Registrar una Denuncia?</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Feature 1 -->
            <div class="feature-card bg-white p-6 rounded-lg shadow-md">
                <div class="bg-color1 rounded-full w-16 h-16 flex items-center justify-center mb-4 mx-auto">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-color3 text-center mb-3">Localiza el Problema</h3>
                <p class="text-gray-600 text-center">Selecciona la ubicación del daño ambiental en el mapa o ingresa las coordenadas para identificar el lugar exacto.</p>
            </div>

            <!-- Feature 2 -->
            <div class="feature-card bg-white p-6 rounded-lg shadow-md">
                <div class="bg-color2 rounded-full w-16 h-16 flex items-center justify-center mb-4 mx-auto">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4 5a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2V7a2 2 0 00-2-2h-1.586a1 1 0 01-.707-.293l-1.121-1.121A2 2 0 0011.172 3H8.828a2 2 0 00-1.414.586L6.293 4.707A1 1 0 015.586 5H4zm6 9a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-color3 text-center mb-3">Documenta la Evidencia</h3>
                <p class="text-gray-600 text-center">Carga fotos, videos o documentos que demuestren el problema ambiental para respaldar tu denuncia.</p>
            </div>

            <!-- Feature 3 -->
            <div class="feature-card bg-white p-6 rounded-lg shadow-md">
                <div class="bg-color3 rounded-full w-16 h-16 flex items-center justify-center mb-4 mx-auto">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z" />
                        <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-color3 text-center mb-3">Envía tu Denuncia</h3>
                <p class="text-gray-600 text-center">Completa los detalles en el formulario y envía la denuncia. Recibirás un código de seguimiento para monitorear el proceso.</p>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="py-16 bg-color3 text-white">
    <div class="container mx-auto px-4">
        <h2 class="text-3xl font-bold text-center mb-12">Nuestro Impacto</h2>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 text-center">
            <div>
                <div class="text-4xl font-bold mb-2" id="denuncias-recibidas">0</div>
                <div class="text-xl">Denuncias Recibidas</div>
            </div>
            <div>
                <div class="text-4xl font-bold mb-2" id="casos-resueltos">0</div>
                <div class="text-xl">Casos Resueltos</div>
            </div>
            <div>
                <div class="text-4xl font-bold mb-2" id="hectareas-protegidas">0</div>
                <div class="text-xl">Hectáreas Protegidas</div>
            </div>
            <div>
                <div class="text-4xl font-bold mb-2" id="comunidades-beneficiadas">0</div>
                <div class="text-xl">Comunidades Beneficiadas</div>
            </div>
        </div>
    </div>
</section>

<!-- Recent Reports Section -->
<section class="py-16 bg-white">
    <div class="container mx-auto px-4">
        <h2 class="text-3xl font-bold text-center text-color3 mb-12">Denuncias Recientes</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <?php if (!empty($denunciasRecientes)): ?>
                <?php foreach ($denunciasRecientes as $index => $denuncia): ?>
                    <?php
                    $colors = ['color1', 'color2', 'color3'];
                    $color = $colors[$index % 3];
                    
                    // Determinar color del estado
                    $estadoClass = 'bg-gray-100 text-gray-800';
                    switch (strtolower($denuncia['estadoDenuncia'])) {
                        case 'pendiente':
                            $estadoClass = 'bg-yellow-100 text-yellow-800';
                            break;
                        case 'en proceso':
                        case 'en_proceso':
                            $estadoClass = 'bg-blue-100 text-blue-800';
                            break;
                        case 'resuelto':
                        case 'finalizado':
                            $estadoClass = 'bg-green-100 text-green-800';
                            break;
                        case 'rechazado':
                            $estadoClass = 'bg-red-100 text-red-800';
                            break;
                    }
                    
                    // Calcular días transcurridos
                    $fecha = new DateTime($denuncia['fechaPresentacion']);
                    $ahora = new DateTime();
                    $diferencia = $ahora->diff($fecha);
                    $tiempoTranscurrido = $diferencia->days == 0 ? 'Hoy' : 'Hace ' . $diferencia->days . ' día' . ($diferencia->days > 1 ? 's' : '');
                    ?>
                    
                    <div class="bg-gray-50 rounded-lg overflow-hidden shadow-md">
                        <div class="h-48 bg-<?php echo $color; ?> relative">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 100" width="100%" height="100%" preserveAspectRatio="xMidYMid slice">
                                <rect width="100%" height="100%" fill="var(--<?php echo $color; ?>)"/>
                                <g fill="#ffffff" opacity="0.2">
                                    <circle cx="50" cy="30" r="20"/>
                                    <circle cx="150" cy="70" r="30"/>
                                    <path d="M0,80 Q50,60 100,80 T200,80 L200,100 L0,100 Z"/>
                                </g>
                            </svg>
                            <div class="absolute top-4 right-4 bg-white text-color3 px-3 py-1 rounded-full text-sm font-medium">
                                <?php echo htmlspecialchars($denuncia['categoria'] ?? 'General'); ?>
                            </div>
                        </div>
                        <div class="p-6">
                            <h3 class="text-xl font-semibold text-color3 mb-2">
                                <?php echo htmlspecialchars($denuncia['titulo'] ?? 'Denuncia #' . str_pad($denuncia['idDenuncia'], 4, '0', STR_PAD_LEFT)); ?>
                            </h3>
                            <p class="text-gray-600 mb-4">
                                <?php echo htmlspecialchars(substr($denuncia['descripcion'], 0, 100)) . (strlen($denuncia['descripcion']) > 100 ? '...' : ''); ?>
                            </p>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-500"><?php echo $tiempoTranscurrido; ?></span>
                                <span class="<?php echo $estadoClass; ?> px-3 py-1 rounded-full text-sm font-medium">
                                    <?php echo ucfirst(str_replace('_', ' ', $denuncia['estadoDenuncia'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Mostrar mensaje si no hay denuncias -->
                <div class="col-span-3 text-center py-12">
                    <div class="text-gray-400 mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No hay denuncias recientes</h3>
                    <p class="text-gray-500">Cuando se registren denuncias aparecerán aquí</p>
                    <a href="denuncia_main.php" class="inline-block mt-4 bg-color3 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition duration-300">
                        Registrar Denuncia
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="text-center mt-10">
            <a href="consulta_denuncia.php" class="btn-primary px-6 py-3 rounded-lg text-lg font-semibold shadow-lg">Ver tus Denuncias</a>
        </div>
    </div>
</section>

<!-- Call to Action with Video Background -->
<section class="video-background">
    <video autoplay muted loop playsinline>
        <source src="../public/IMG/background-video.mp4" type="video/mp4">
    </video>
    <div class="video-overlay py-16 text-white">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl font-bold mb-6">¿Detectaste un problema ambiental?</h2>
            <p class="text-xl mb-8 max-w-3xl mx-auto">Registra tu denuncia ahora y contribuye a la protección de nuestro medio ambiente. Cada acción cuenta.</p>
            <a href="denuncia_main.php" class="bg-white text-color3 px-8 py-3 rounded-lg text-lg font-semibold shadow-lg hover:bg-gray-100 transition-all">Registrar Denuncia Ahora</a>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="bg-color5 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- Column 1 -->
            <div>
                <div class="flex items-center space-x-2 mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/>
                    </svg>
                    <span class="text-xl font-bold">SIGMAEC</span>
                </div>
                <p class="text-gray-300 mb-4">Sistema para registrar y gestionar denuncias ambientales, promoviendo la protección de los recursos naturales en Ecuador.</p>
                <div class="flex space-x-4">
                    <a href="#" class="text-white hover:text-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.84 3.44 8.87 8 9.8V15H8v-3h2V9.5C10 7.57 11.57 6 13.5 6H16v3h-2c-.55 0-1 .45-1 1v2h3v3h-3v6.95c5.05-.5 9-4.76 9-9.95z"/>
                        </svg>
                    </a>
                    <a href="#" class="text-white hover:text-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M22.46 6c-.77.35-1.6.58-2.46.69.88-.53 1.56-1.37 1.88-2.38-.83.5-1.75.85-2.72 1.05C18.37 4.5 17.26 4 16 4c-2.35 0-4.27 1.92-4.27 4.29 0 .34.04.67.11.98C8.28 9.09 5.11 7.38 3 4.79c-.37.63-.58 1.37-.58 2.15 0 1.49.75 2.81 1.91 3.56-.71 0-1.37-.2-1.95-.5v.03c0 2.08 1.48 3.82 3.44 4.21a4.22 4.22 0 0 1-1.93.07 4.28 4.28 0 0 0 4 2.98 8.521 8.521 0 0 1-5.33 1.84c-.34 0-.68-.02-1.02-.06C3.44 20.29 5.7 21 8.12 21 16 21 20.33 14.46 20.33 8.79c0-.19 0-.37-.01-.56.84-.6 1.56-1.36 2.14-2.23z"/>
                        </svg>
                    </a>
                    <a href="#" class="text-white hover:text-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z"/>
                        </svg>
                    </a>
                    <a href="#" class="text-white hover:text-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M19.615 3.184c-3.604-.246-11.631-.245-15.23 0-3.897.266-4.356 2.62-4.385 8.816.029 6.185.484 8.549 4.385 8.816 3.6.245 11.626.246 15.23 0 3.897-.266 4.356-2.62 4.385-8.816-.029-6.185-.484-8.549-4.385-8.816zm-10.615 12.816v-8l8 3.993-8 4.007z"/>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Column 2 -->
            <div>
                <h3 class="text-lg font-semibold mb-4">Enlaces Rápidos</h3>
                <ul class="space-y-2">
                    <li><a href="index.html" class="text-gray-300 hover:text-white">Inicio</a></li>
                    <li><a href="denuncias.html" class="text-gray-300 hover:text-white">Registrar Denuncia</a></li>
                    <li><a href="#mapa" class="text-gray-300 hover:text-white">Mapa de Denuncias</a></li>
                    <li><a href="#estadisticas" class="text-gray-300 hover:text-white">Estadísticas</a></li>
                    <li><a href="#consultar" class="text-gray-300 hover:text-white">Consultar Denuncia</a></li>
                </ul>
            </div>

            <!-- Column 3 -->
            <div>
                <h3 class="text-lg font-semibold mb-4">Información Legal</h3>
                <ul class="space-y-2">
                    <li><a href="#" class="text-gray-300 hover:text-white">Términos y Condiciones</a></li>
                    <li><a href="#" class="text-gray-300 hover:text-white">Política de Privacidad</a></li>
                    <li><a href="#" class="text-gray-300 hover:text-white">Aviso Legal</a></li>
                    <li><a href="#" class="text-gray-300 hover:text-white">Cookies</a></li>
                    <li><a href="#" class="text-gray-300 hover:text-white">Preguntas Frecuentes</a></li>
                </ul>
            </div>

            <!-- Column 4 -->
            <div>
                <h3 class="text-lg font-semibold mb-4">Contacto</h3>
                <ul class="space-y-2">
                    <li class="flex items-start space-x-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                        </svg>
                        <span class="text-gray-300">Av. Amazonas y Naciones Unidas, Quito</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z" />
                        </svg>
                        <span class="text-gray-300">+593 99 123 4567</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z" />
                            <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z" />
                        </svg>
                        <span class="text-gray-300">contacto@sigamaec.ec</span>
                    </li>
                </ul>

                <h3 class="text-lg font-semibold mt-6 mb-4">Boletín Informativo</h3>
                <div class="flex">
                    <form method="POST" action="../controllers/CorreoController.php" class="flex w-full">
                        <input type="email" name="boletin_email" required placeholder="Tu correo electrónico" class="px-4 py-2 rounded-l-lg w-full focus:outline-none text-gray-800">
                        <button type="submit" name="enviar_boletin" class="bg-color1 hover:bg-color2 px-4 py-2 rounded-r-lg transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="border-t border-gray-700 mt-10 pt-6 text-center text-gray-400">
            <p>© 2025 SIGMAEC. Todos los derechos reservados.</p>
            <?php
            if (isset($_GET['boletin']) && $_GET['boletin'] === 'ok') {
                echo '<div class="mt-4 text-green-400">¡Te has suscrito exitosamente al boletín!</div>';
            } elseif (isset($_GET['boletin']) && $_GET['boletin'] === 'error') {
                echo '<div class="mt-4 text-red-400">Hubo un error al suscribirte. Intenta nuevamente.</div>';
            }
            ?>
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

    // Carousel Functionality
    const slides = document.querySelectorAll('.carousel-slide');
    let currentSlide = 0;

    function showSlide(index) {
        slides.forEach(slide => slide.classList.remove('active'));
        slides[index].classList.add('active');
    }

    function nextSlide() {
        currentSlide = (currentSlide + 1) % slides.length;
        showSlide(currentSlide);
    }

    // Change slide every 4 seconds
    setInterval(nextSlide, 4000);

    // Initialize
    showSlide(currentSlide);

    // Cargar estadísticas dinámicamente
    async function cargarEstadisticas() {
        try {
            const response = await fetch('../ajax/estadisticas.php');
            const data = await response.json();
            
            if (data.success) {
                // Animar contadores
                animarContador('denuncias-recibidas', data.data.denunciasRecibidas);
                animarContador('casos-resueltos', data.data.casosResueltos);
                animarContador('hectareas-protegidas', data.data.hectareasProtegidas);
                animarContador('comunidades-beneficiadas', data.data.comunidadesBeneficiadas);
            } else {
                console.error('Error al cargar estadísticas:', data.error);
            }
        } catch (error) {
            console.error('Error al conectar con el servidor:', error);
        }
    }

    // Función para animar contadores
    function animarContador(elementId, targetValue) {
        const element = document.getElementById(elementId);
        const startValue = 0;
        const duration = 2000; // 2 segundos
        const startTime = performance.now();

        function updateCounter(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            // Función de easing suave
            const easeOutQuart = 1 - Math.pow(1 - progress, 4);
            const currentValue = Math.floor(startValue + (targetValue - startValue) * easeOutQuart);
            
            element.textContent = currentValue.toLocaleString();
            
            if (progress < 1) {
                requestAnimationFrame(updateCounter);
            } else {
                element.textContent = targetValue.toLocaleString();
            }
        }
        
        requestAnimationFrame(updateCounter);
    }

    // Cargar estadísticas cuando la página esté lista
    document.addEventListener('DOMContentLoaded', cargarEstadisticas);

    // Observer para cargar estadísticas cuando la sección sea visible
    const estadisticasSection = document.querySelector('#denuncias-recibidas').closest('section');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.dataset.loaded) {
                cargarEstadisticas();
                entry.target.dataset.loaded = 'true';
            }
        });
    });
    
    if (estadisticasSection) {
        observer.observe(estadisticasSection);
    }
</script>
</body>
</html>