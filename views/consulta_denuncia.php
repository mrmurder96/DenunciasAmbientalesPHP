<?php
// Página pública para consultar denuncias
$pageTitle = 'Consultar Denuncia';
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
                <a href="consulta_denuncia.php" class="nav-link text-color3 font-medium">Consultar Denuncia</a>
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
            <a href="Main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Inicio</a>
            <a href="denuncia_main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Denunciar</a>
            <a href="consulta_denuncia.php" class="nav-link text-color3 font-medium">Consultar Denuncia</a>
            <a href="contacto_main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Contacto</a>
            <a href="login.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Iniciar Sesión</a>
        </div>
    </div>
</nav>

<!-- Contenido principal -->
<div class="pt-20 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-color3 mb-4">
                <i class="fas fa-search mr-3"></i>Consultar Denuncia
            </h1>
            <p class="text-lg text-gray-600">
                Ingresa tu código de seguimiento para consultar el estado de tu denuncia
            </p>
        </div>

        <!-- Formulario de consulta -->
        <div class="max-w-2xl mx-auto bg-white rounded-lg shadow-lg p-8 mb-8">
            <form id="consultaForm" class="space-y-6">
                <div>
                    <label for="codigoSeguimiento" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-barcode text-color3 mr-2"></i>Código de Seguimiento
                    </label>
                    <div class="relative">
                        <input type="text" 
                               id="codigoSeguimiento" 
                               name="codigoSeguimiento" 
                               required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-color3 focus:border-color3 text-center text-lg font-mono tracking-widest uppercase"
                               placeholder="Ej: ABC123DEF456"
                               maxlength="50">
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                    </div>
                    <p class="text-sm text-gray-500 mt-2">
                        El código de seguimiento fue proporcionado cuando registraste tu denuncia
                    </p>
                </div>

                <button type="submit" 
                        class="w-full bg-color3 hover:bg-color2 text-white font-semibold py-3 px-6 rounded-lg transition-colors">
                    <i class="fas fa-search mr-2"></i>Consultar Denuncia
                </button>
            </form>
        </div>

        <!-- Área de resultados -->
        <div id="resultadosArea" class="hidden">
            <div id="loadingDiv" class="text-center py-8 hidden">
                <i class="fas fa-spinner fa-spin text-3xl text-color3 mb-4"></i>
                <p class="text-lg text-gray-600">Consultando denuncia...</p>
            </div>

            <div id="resultadoDiv" class="max-w-4xl mx-auto bg-white rounded-lg shadow-lg p-8 hidden">
                <!-- Contenido del resultado se llena dinámicamente -->
            </div>

            <div id="errorDiv" class="max-w-2xl mx-auto bg-red-50 border border-red-200 rounded-lg p-6 hidden">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-red-500 text-xl mr-3"></i>
                    <div>
                        <h3 class="text-lg font-semibold text-red-800">Denuncia no encontrada</h3>
                        <p class="text-red-600 mt-1">
                            No se encontró ninguna denuncia with código proporcionado. 
                            Verifica que el código sea correcto e intenta nuevamente.
                        </p>
                    </div>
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

// Consulta de denuncia
document.getElementById('consultaForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const codigo = document.getElementById('codigoSeguimiento').value.trim().toUpperCase();
    
    if (!codigo) {
        alert('Por favor ingresa un código de seguimiento');
        return;
    }
    
    // Mostrar área de resultados
    document.getElementById('resultadosArea').classList.remove('hidden');
    document.getElementById('loadingDiv').classList.remove('hidden');
    document.getElementById('resultadoDiv').classList.add('hidden');
    document.getElementById('errorDiv').classList.add('hidden');
    
    // Simular consulta AJAX
    fetch(`../controllers/DenunciasConsultaController.php?codigo=${encodeURIComponent(codigo)}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('loadingDiv').classList.add('hidden');
            
            if (data.success && data.denuncia) {
                mostrarResultado(data.denuncia);
            } else {
                document.getElementById('errorDiv').classList.remove('hidden');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('loadingDiv').classList.add('hidden');
            document.getElementById('errorDiv').classList.remove('hidden');
        });
});

function mostrarResultado(denuncia) {
    const resultadoDiv = document.getElementById('resultadoDiv');
    
    const estadoClass = {
        'Pendiente': 'bg-yellow-100 text-yellow-800 border-yellow-300',
        'En Proceso': 'bg-blue-100 text-blue-800 border-blue-300',
        'Resuelto': 'bg-green-100 text-green-800 border-green-300',
        'Rechazado': 'bg-red-100 text-red-800 border-red-300',
        'En Revisión': 'bg-purple-100 text-purple-800 border-purple-300',
        'Suspendido': 'bg-gray-100 text-gray-800 border-gray-300',
        'Cerrado': 'bg-gray-100 text-gray-800 border-gray-300'
    };

    const estadoIcon = {
        'Pendiente': '⏳',
        'En Proceso': '🔄',
        'Resuelto': '✅',
        'Rechazado': '❌',
        'En Revisión': '👁️',
        'Suspendido': '⏸️',
        'Cerrado': '🔒'
    };
    
    resultadoDiv.innerHTML = `
        <div class="border-b border-gray-200 pb-6 mb-8">
            <div class="flex flex-col md:flex-row md:justify-between md:items-start gap-4">
                <div class="flex-1">
                    <h2 class="text-3xl font-bold text-gray-800 mb-3">${denuncia.titulo}</h2>
                    <div class="flex items-center space-x-4 text-sm text-gray-600 mb-4">
                        <span class="flex items-center">
                            <i class="fas fa-barcode mr-2"></i>
                            Código: <span class="font-mono font-semibold ml-1">${denuncia.codigoSeguimiento}</span>
                        </span>
                        <span class="flex items-center">
                            <i class="fas fa-calendar mr-2"></i>
                            ${new Date(denuncia.fechaPresentacion).toLocaleDateString('es-ES', {
                                year: 'numeric', month: 'long', day: 'numeric'
                            })}
                        </span>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <span class="px-4 py-2 rounded-full text-sm font-semibold border-2 ${estadoClass[denuncia.estado] || 'bg-gray-100 text-gray-800 border-gray-300'}">
                        ${estadoIcon[denuncia.estado] || '❓'} ${denuncia.estado}
                    </span>
                    ${denuncia.estadisticas && denuncia.estadisticas.ultimaActualizacion ? `
                        <span class="text-xs text-gray-500">
                            Actualizada: ${new Date(denuncia.estadisticas.ultimaActualizacion).toLocaleDateString('es-ES')}
                        </span>
                    ` : ''}
                </div>
            </div>
        </div>
        
        <!-- Estadísticas rápidas -->
        ${denuncia.estadisticas ? `
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                <div class="flex items-center">
                    <i class="fas fa-list-alt text-2xl text-blue-500 mr-3"></i>
                    <div>
                        <p class="text-blue-800 font-semibold">${denuncia.estadisticas.totalSeguimientos}</p>
                        <p class="text-sm text-blue-600">Seguimientos</p>
                    </div>
                </div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                <div class="flex items-center">
                    <i class="fas fa-paperclip text-2xl text-green-500 mr-3"></i>
                    <div>
                        <p class="text-green-800 font-semibold">${denuncia.estadisticas.totalEvidencias}</p>
                        <p class="text-sm text-green-600">Evidencias</p>
                    </div>
                </div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                <div class="flex items-center">
                    <i class="fas fa-building text-2xl text-purple-500 mr-3"></i>
                    <div>
                        <p class="text-purple-800 font-semibold text-sm">${denuncia.entidadEncargada || 'No Asignada'}</p>
                        <p class="text-sm text-purple-600">Entidad Encargada</p>
                    </div>
                </div>
            </div>
        </div>
        ` : ''}
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Información General -->
            <div class="bg-gray-50 p-6 rounded-lg">
                <h3 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-info-circle text-blue-500 mr-3"></i>
                    Información General
                </h3>
                <div class="space-y-4">
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Categoría:</span>
                        <span class="font-semibold text-blue-600">${denuncia.nombreCategoria || 'No especificada'}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Subcategoría:</span>
                        <span class="font-semibold text-blue-600">${denuncia.nombreSubcategoria || 'No especificada'}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Denunciante:</span>
                        <span class="font-semibold">${denuncia.denunciante || 'No especificado'}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Entidad Encargada:</span>
                        <span class="font-semibold text-green-600">${denuncia.entidadEncargada || 'No asignada'}</span>
                    </div>
                    ${denuncia.fechaUltimaActualizacion ? `
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Última actualización:</span>
                        <span class="font-semibold">${new Date(denuncia.fechaUltimaActualizacion).toLocaleDateString('es-ES')}</span>
                    </div>
                    ` : ''}
                </div>
            </div>
            
            <!-- Ubicación -->
            <div class="bg-gray-50 p-6 rounded-lg">
                <h3 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-map-marker-alt text-red-500 mr-3"></i>
                    Ubicación
                </h3>
                <div class="space-y-4">
                    <div>
                        <span class="text-gray-600 font-medium">Descripción del lugar:</span>
                        <p class="font-semibold mt-1 text-gray-800">${denuncia.lugarDescripcion}</p>
                    </div>
                    ${denuncia.latitud && denuncia.longitud ? `
                        <div>
                            <span class="text-gray-600 font-medium">Coordenadas GPS:</span>
                            <p class="font-mono text-sm mt-1 p-2 bg-white rounded border">${denuncia.latitud}, ${denuncia.longitud}</p>
                            <div class="mt-3">
                                <a href="https://www.google.com/maps/search/?api=1&query=${denuncia.latitud},${denuncia.longitud}" 
                                   target="_blank" 
                                   class="inline-flex items-center px-4 py-2 bg-blue-500 text-white text-sm rounded-lg hover:bg-blue-600 transition-colors shadow-md">
                                    <i class="fas fa-external-link-alt mr-2"></i>Ver en Google Maps
                                </a>
                            </div>
                        </div>
                    ` : `
                        <div class="text-gray-500 italic">
                            <i class="fas fa-info-circle mr-2"></i>
                            Coordenadas GPS no disponibles
                        </div>
                    `}
                </div>
            </div>
        </div>
        
        <!-- Descripción -->
        <div class="mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-file-alt text-green-500 mr-3"></i>
                Descripción de la Denuncia
            </h3>
            <div class="bg-gray-50 p-6 rounded-lg">
                <p class="text-gray-700 leading-relaxed whitespace-pre-wrap">${denuncia.descripcion}</p>
            </div>
        </div>
        
        <!-- Seguimientos -->
        ${denuncia.seguimientos && denuncia.seguimientos.length > 0 ? `
        <div class="mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-history text-purple-500 mr-3"></i>
                Historial de Seguimientos (${denuncia.seguimientos.length})
            </h3>
            <div class="space-y-4">
                ${denuncia.seguimientos.map(seg => `
                    <div class="border-l-4 border-blue-500 bg-blue-50 p-4 rounded-r-lg">
                        <div class="flex flex-col md:flex-row md:justify-between md:items-start mb-2">
                            <div class="flex items-center space-x-3 mb-2 md:mb-0">
                                <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded text-xs font-medium">
                                    ${estadoIcon[seg.nuevoEstado] || '❓'} ${seg.nuevoEstado}
                                </span>
                            </div>
                            <div class="text-sm text-gray-600">
                                <div class="flex items-center">
                                    <i class="fas fa-user mr-1"></i>
                                    ${seg.nombreUsuario && seg.apellidoUsuario ? 
                                        seg.nombreUsuario + ' ' + seg.apellidoUsuario : 'Sistema'}
                                </div>
                                <div class="flex items-center mt-1">
                                    <i class="fas fa-clock mr-1"></i>
                                    ${new Date(seg.fechaActualizacion).toLocaleDateString('es-ES', {
                                        year: 'numeric', month: 'long', day: 'numeric',
                                        hour: '2-digit', minute: '2-digit'
                                    })}
                                </div>
                            </div>
                        </div>
                        ${seg.comentario ? `
                            <div class="mt-3 p-3 bg-white rounded border-l-2 border-blue-300">
                                <p class="text-gray-700 text-sm leading-relaxed">${seg.comentario}</p>
                            </div>
                        ` : ''}
                    </div>
                `).join('')}
            </div>
        </div>
        ` : `
        <div class="mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-history text-purple-500 mr-3"></i>
                Historial de Seguimientos
            </h3>
            <div class="bg-gray-50 p-6 rounded-lg text-center">
                <i class="fas fa-info-circle text-3xl text-gray-400 mb-3"></i>
                <p class="text-gray-600">Aún no hay seguimientos registrados para esta denuncia.</p>
            </div>
        </div>
        `}
        
        <!-- Evidencias -->
        ${denuncia.evidencias && denuncia.evidencias.length > 0 ? `
        <div class="mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-paperclip text-orange-500 mr-3"></i>
                Evidencias Adjuntas (${denuncia.evidencias.length})
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                ${denuncia.evidencias.map(ev => `
                    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden hover:shadow-md transition-shadow">
                        ${ev.tipo && ev.tipo.includes('image') ? `
                            <div class="h-40 bg-gray-100 flex items-center justify-center relative">
                                <img src="../public/IMG/evidencias/${ev.nombre}" 
                                     alt="Evidencia" 
                                     class="max-h-full max-w-full object-contain rounded-t-lg"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="absolute inset-0 bg-gray-200 flex items-center justify-center" style="display: none;">
                                    <div class="text-center">
                                        <i class="fas fa-image text-4xl text-gray-400 mb-2"></i>
                                        <p class="text-sm text-gray-500">Imagen no disponible</p>
                                    </div>
                                </div>
                            </div>
                        ` : `
                            <div class="h-16 bg-gray-100 flex items-center justify-center">
                                <i class="fas fa-file text-3xl text-blue-500"></i>
                            </div>
                        `}
                        <div class="p-4">
                            <div class="flex items-start mb-2">
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900 truncate" title="${ev.nombre}">
                                        ${ev.nombre}
                                    </p>
                                    <p class="text-xs text-gray-500">${ev.tipo || 'Tipo no especificado'}</p>
                                </div>
                            </div>
                            ${ev.descripcion ? `
                                <p class="text-sm text-gray-600 mb-2">${ev.descripcion}</p>
                            ` : ''}
                            <div class="text-xs text-gray-500">
                                <i class="fas fa-calendar mr-1"></i>
                                ${new Date(ev.fecha).toLocaleDateString('es-ES')}
                            </div>
                        </div>
                    </div>
                `).join('')}
            </div>
        </div>
        ` : `
        <div class="mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-paperclip text-orange-500 mr-3"></i>
                Evidencias Adjuntas
            </h3>
            <div class="bg-gray-50 p-6 rounded-lg text-center">
                <i class="fas fa-file-alt text-3xl text-gray-400 mb-3"></i>
                <p class="text-gray-600">No hay evidencias adjuntas a esta denuncia.</p>
            </div>
        </div>
        `}
        
        <!-- Información adicional -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
            <h4 class="text-lg font-semibold text-blue-800 mb-3">
                <i class="fas fa-lightbulb mr-2"></i>
                Información Importante
            </h4>
            <div class="text-sm text-blue-700 space-y-2">
                <p><i class="fas fa-check-circle mr-2"></i>Esta consulta muestra el estado actual de tu denuncia.</p>
                <p><i class="fas fa-clock mr-2"></i>Los seguimientos se actualizan cuando hay cambios en el proceso.</p>
                <p><i class="fas fa-shield-alt mr-2"></i>Tu información personal está protegida y no se muestra públicamente.</p>
                <p><i class="fas fa-envelope mr-2"></i>Si proporcionaste un email, recibirás notificaciones de cambios importantes.</p>
            </div>
        </div>
    `;
    
    resultadoDiv.classList.remove('hidden');
}

// Formatear input a mayúsculas
document.getElementById('codigoSeguimiento').addEventListener('input', function(e) {
    e.target.value = e.target.value.toUpperCase();
});
</script>

</body>
</html>