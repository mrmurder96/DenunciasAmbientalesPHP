
<?php
// Integrador/views/denuncia_main.php - Página pública para registrar denuncias
$pageTitle = 'Registrar Denuncia';

// Mensajes que vienen del controlador
$success = $_GET['success'] ?? false;
$trackingCode = $_GET['codigo'] ?? '';
$errorMsg = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - SIGMAEC</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/Integrador/public/CSS/main.css">
    <link rel="stylesheet" href="/Integrador/public/CSS/registrar_denuncia.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
</head>
<body>
<!-- Navbar pública -->
<nav class="bg-white shadow-md fixed w-full z-50">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-4">
            <div class="flex items-center space-x-2">
                <img src="/Integrador/public/IMG/logosinfondo.png" alt="SIGMAEC Logo" class="h-10 w-10 object-contain" />
                <span class="text-2xl font-bold text-color3">SIGMAEC</span>
            </div>

            <!-- Desktop Menu -->
            <div class="hidden md:flex items-center space-x-8">
                <a href="Main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Inicio</a>
                <a href="denuncia_main.php" class="nav-link text-color3 font-medium">Denunciar</a>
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
            <a href="Main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Inicio</a>
            <a href="denuncia_main.php" class="nav-link text-color3 font-medium">Denunciar</a>
            <a href="consulta_denuncia.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Consultar Denuncia</a>
            <a href="contacto_main.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Contacto</a>
            <a href="login.php" class="nav-link text-gray-600 hover:text-color3 font-medium">Iniciar Sesión</a>
        </div>
    </div>
</nav>

<!-- Contenido principal con padding-top para el navbar fijo -->
<div class="pt-20">

<div class="register-complaint max-w-4xl w-full mx-auto p-6 sm:p-8">
    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
            <strong>¡Denuncia registrada exitosamente!</strong><br>
            Su código de seguimiento es: <span class="font-bold text-lg"><?= htmlspecialchars($trackingCode) ?></span>
        </div>
    <?php elseif ($errorMsg): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
            <strong>Error:</strong> <?= htmlspecialchars($errorMsg) ?>
        </div>
    <?php endif; ?>

    <!-- Botón flotante para iniciar el tour -->
    <button class="tour-start-btn" id="startTourBtn">
        <i class="fas fa-question"></i>
    </button>

    <!-- Overlay del tour -->
    <div class="tour-overlay" id="tourOverlay"></div>

    <!-- Punto indicador -->
    <div class="tour-dot" id="tourDot"></div>

    <!-- Popup del tour -->
    <div class="tour-popup" id="tourPopup" style="display: none;">
        <h3 id="tourTitle">Bienvenido al Registro de Denuncias</h3>
        <p id="tourText">Te guiaremos a través del proceso para registrar una denuncia ambiental.</p>
        <div class="tour-actions">
            <button class="tour-btn tour-skip" id="skipTourBtn">Saltar Tour</button>
            <button class="tour-btn tour-next" id="nextTourBtn">Siguiente</button>
        </div>
    </div>

    <!-- Barra de progreso del tour -->
    <div class="tour-progress" id="tourProgress">
        Paso <span id="currentStep">1</span> de <span id="totalSteps">6</span>
    </div>

    <!-- Modal de confirmación -->
    <div class="modal-overlay" id="modalOverlay"></div>
    <div class="modal" id="successModal">
        <h3>Denuncia Enviada</h3>
        <p>Tu denuncia ha sido registrada con éxito.</p>
        <p class="tracking-code" id="trackingCode"></p>
        <div class="modal-buttons">
            <button class="modal-btn close" id="closeModalBtn">Cerrar</button>
            <button class="modal-btn details" id="viewDetailsBtn">Ver Detalle Completo</button>
        </div>
    </div>

    <!-- Encabezado -->
    <header class="text-center mb-12">
        <h1 class="text-4xl sm:text-5xl font-extrabold text-[var(--color3)] animate-pulse">Denuncias Ambientales</h1>
        <p class="text-black-100 mt-3 text-lg">Protege nuestro planeta reportando incidentes ambientales de forma rápida y segura.</p>
    </header>

    <!-- Barra de progreso -->
    <div class="mb-12">
        <div class="flex items-center justify-between relative">
            <div class="absolute top-1/2 left-0 right-0 h-1 bg-[var(--color5)] progress-line transform -translate-y-1/2" id="progress-line"></div>
            <div class="flex justify-between w-full relative z-10">
                <div class="text-center">
                    <div class="progress-circle bg-gray-300 text-gray-600 active" data-step="1">1</div>
                    <p class="mt-3 text-sm font-semibold text-black-100">Denunciante</p>
                </div>
                <div class="text-center">
                    <div class="progress-circle bg-gray-300 text-gray-600" data-step="2">2</div>
                    <p class="mt-3 text-sm font-semibold text-black-100">Detalles</p>
                </div>
                <div class="text-center">
                    <div class="progress-circle bg-gray-300 text-gray-600" data-step="3">3</div>
                    <p class="mt-3 text-sm font-semibold text-black-100">Ubicación</p>
                </div>
                <div class="text-center">
                    <div class="progress-circle bg-gray-300 text-gray-600" data-step="4">4</div>
                    <p class="mt-3 text-sm font-semibold text-black-100">Evidencias</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario -->
    <form id="complaint-form" class="bg-white p-6 sm:p-8 rounded-2xl shadow-2xl" method="POST" action="/Integrador/controllers/DenunciasController.php" enctype="multipart/form-data">
        <!-- Paso 1: Datos del Denunciante -->
        <div id="step-1" class="step-content fade-in active">
            <h2 class="text-2xl font-semibold text-[var(--color3)] mb-6">Información del Denunciante</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Nombre Completo *</label>
                    <input type="text" name="nombreCompleto" class="w-full p-3 border rounded-lg input-focus" required>
                    <p class="error text-red-500 text-sm mt-1 hidden"></p>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Cédula *</label>
                    <input type="text" name="cedula" class="w-full p-3 border rounded-lg input-focus" maxlength="10" required>
                    <p class="error text-red-500 text-sm mt-1 hidden"></p>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Correo Electrónico</label>
                    <input type="email" name="correo" class="w-full p-3 border rounded-lg input-focus">
                    <p class="error text-red-500 text-sm mt-1 hidden"></p>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Celular *</label>
                    <input type="text" name="numeroCelular" class="w-full p-3 border rounded-lg input-focus" maxlength="10" required>
                    <p class="error text-red-500 text-sm mt-1 hidden"></p>
                </div>
                <div class="mb-4 sm:col-span-2">
                    <label class="block text-gray-700 font-medium mb-2">Dirección</label>
                    <input type="text" name="direccion" class="w-full p-3 border rounded-lg input-focus">
                </div>
            </div>
        </div>

        <!-- Paso 2: Detalles de la Denuncia -->
        <div id="step-2" class="step-content fade-in hidden">
            <h2 class="text-2xl font-semibold text-[var(--color3)] mb-6">Detalles de la Denuncia</h2>
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Título *</label>
                <input type="text" name="titulo" class="w-full p-3 border rounded-lg input-focus" required>
                <p class="error text-red-500 text-sm mt-1 hidden"></p>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Descripción *</label>
                <textarea name="descripcion" class="w-full p-3 border rounded-lg input-focus" rows="5" required></textarea>
                <p class="error text-red-500 text-sm mt-1 hidden"></p>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Categoría *</label>
                <select name="idCategoria" id="idCategoria" class="w-full p-3 border rounded-lg input-focus" required>
                    <option value="">Seleccione una categoría</option>
                    <!-- Opciones se llenan dinámicamente -->
                </select>
                <p class="error text-red-500 text-sm mt-1 hidden"></p>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Subcategoría *</label>
                <select name="idSubcategoria" id="idSubcategoria" class="w-full p-3 border rounded-lg input-focus" required>
                    <option value="">Seleccione una subcategoría</option>
                    <!-- Opciones se llenan dinámicamente -->
                </select>
                <p class="error text-red-500 text-sm mt-1 hidden"></p>
            </div>
            <div class="mb-4">
                <!-- La entidad encargada se asigna automáticamente según la categoría/subcategoría -->
                <input type="hidden" name="idEntidadEncargada" id="idEntidadEncargada">
                <!-- El código de seguimiento se genera automáticamente en el servidor -->
                <input type="hidden" name="codigoSeguimiento" id="codigoSeguimiento">
            </div>
        </div>

        <!-- Paso 3: Ubicación -->
        <div id="step-3" class="step-content fade-in hidden">
            <br>
            <br>
            <br>
            <h2 class="text-2xl font-semibold text-[var(--color3)] mb-6">Ubicación de la Denuncia</h2>
            <div class="search-bar flex gap-2 items-center">
                <input type="text" id="map-search" class="w-full p-2 border rounded-lg input-focus-2" placeholder="Buscar ciudad, dirección...">
                <button type="button" id="map-search-btn" class="bg-[var(--color2)] text-white px-4 py-2 rounded-lg">Buscar</button>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Descripción del Lugar *</label>
                <input type="text" name="lugarDescripcion" class="w-full p-3 border rounded-lg input-focus" required>
                <p class="error text-red-500 text-sm mt-1 hidden"></p>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Seleccionar Ubicación en el Mapa *</label>
                <div id="map" class="mt-4"></div>
                <input type="hidden" name="latitud" id="latitud">
                <input type="hidden" name="longitud" id="longitud">
                <p class="error text-red-500 text-sm mt-1 hidden" id="map-error"></p>
            </div>
        </div>

        <!-- Paso 4: Evidencias -->
        <div id="step-4" class="step-content fade-in hidden">
            <div class="form-group">
                <label>Adjuntar Multimedia</label>
                <div class="media-option">
                    <div class="media-btn" id="imageBtn">
                        <i class="fas fa-images"></i>
                        <p>Subir Imágenes (Máx. 3)</p>
                    </div>
                    <div class="media-btn" id="videoBtn">
                        <i class="fas fa-video"></i>
                        <p>Subir Video (15 segundos)</p>
                    </div>
                </div>

                <input type="file" id="imageInput" name="imageInput[]" accept="image/*" multiple style="display: none;">
                <input type="file" id="videoInput" name="videoInput" accept="video/*" style="display: none;">
                <div id="fileErrorMsg" class="text-red-500 text-sm mt-2"></div>

                <div class="media-preview" id="imagePreview">
                    <div class="image-preview" id="imagePreviewContainer"></div>
                </div>

                <div class="media-preview" id="videoPreview">
                    <div class="video-preview">
                        <video id="videoPlayer" controls></video>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botones de navegación -->
        <div class="flex justify-between mt-8">
            <button type="button" id="prev-btn" class="btn-hover bg-[var(--color4)] text-white px-6 py-3 rounded-lg hidden">Anterior</button>
            <button type="button" id="next-btn" class="btn-hover bg-[var(--color2)] text-white px-6 py-3 rounded-lg">Siguiente</button>
            <button type="submit" id="submit-btn" class="btn-hover bg-[var(--color1)] text-white px-6 py-3 rounded-lg hidden">Enviar Denuncia</button>
        </div>
    </form>
</div>


    <script>
        // Tour Steps
        const tourSteps = [
            {
                title: "Bienvenido al Registro de Denuncias",
                text: "Aquí podrás registrar una denuncia ambiental en pasos simples.",
                element: "header",
                position: "bottom",
                offsetX: 0,
                offsetY: 20
            },
            {
                title: "Paso 1: Información del Denunciante",
                text: "Ingresa tus datos personales, como nombre y cédula.",
                element: "#step-1",
                position: "top",
                offsetX: 0,
                offsetY: -20
            },
            {
                title: "Paso 2: Detalles de la Denuncia",
                text: "Describe el incidente ambiental y selecciona una categoría.",
                element: "#step-2",
                position: "top",
                offsetX: 0,
                offsetY: -20
            },
            {
                title: "Paso 3: Ubicación",
                text: "Busca y selecciona la ubicación del incidente en el mapa.",
                element: "#map",
                position: "top",
                offsetX: 0,
                offsetY: -20
            },
            {
                title: "Paso 4: Evidencias",
                text: "Sube imágenes o un video para respaldar tu denuncia.",
                element: ".media-option",
                position: "top",
                offsetX: 0,
                offsetY: -20
            },
            {
                title: "Finalizar Denuncia",
                text: "Revisa y envía tu denuncia usando el botón de enviar.",
                element: "#submit-btn",
                position: "top",
                offsetX: 0,
                offsetY: -20
            }
        ];

        // Variables del tour
        let currentTourStep = 0;
        const tourOverlay = document.getElementById('tourOverlay');
        const tourPopup = document.getElementById('tourPopup');
        const tourDot = document.getElementById('tourDot');
        const tourTitle = document.getElementById('tourTitle');
        const tourText = document.getElementById('tourText');
        const nextTourBtn = document.getElementById('nextTourBtn');
        const skipTourBtn = document.getElementById('skipTourBtn');
        const tourProgress = document.getElementById('tourProgress');
        const currentStepSpan = document.getElementById('currentStep');
        const totalStepsSpan = document.getElementById('totalSteps');
        const startTourBtn = document.getElementById('startTourBtn');

        // Iniciar tour
        function startTour() {
            currentTourStep = 0;
            tourOverlay.style.display = 'block';
            tourPopup.style.display = 'block';
            tourProgress.style.display = 'block';
            totalStepsSpan.textContent = tourSteps.length;
            showTourStep(currentTourStep);
        }

        // Mostrar paso del tour
        function showTourStep(stepIndex) {
            const step = tourSteps[stepIndex];
            const element = document.querySelector(step.element);

            if (!element) {
                nextTourStep();
                return;
            }

            currentStepSpan.textContent = stepIndex + 1;
            tourTitle.textContent = step.title;
            tourText.textContent = step.text;

            // Obtener la posición del elemento
            const rect = element.getBoundingClientRect();
            const popup = tourPopup;
            const scrollX = window.scrollX || window.pageXOffset;
            const scrollY = window.scrollY || window.pageYOffset;

            // Ajustar la posición del punto indicador
            tourDot.style.display = 'block';
            tourDot.style.left = `${rect.left + scrollX + rect.width / 2 - 10}px`;
            tourDot.style.top = `${rect.top + scrollY + rect.height / 2 - 10}px`;

            // Posicionar el popup
            let top, left;
            switch(step.position) {
                case 'top':
                    top = rect.top + scrollY - popup.offsetHeight - step.offsetY;
                    left = rect.left + scrollX + rect.width / 2 - popup.offsetWidth / 2 + step.offsetX;
                    break;
                case 'bottom':
                    top = rect.bottom + scrollY + step.offsetY;
                    left = rect.left + scrollX + rect.width / 2 - popup.offsetWidth / 2 + step.offsetX;
                    break;
                case 'left':
                    top = rect.top + scrollY + rect.height / 2 - popup.offsetHeight / 2 + step.offsetY;
                    left = rect.left + scrollX - popup.offsetWidth - step.offsetX;
                    break;
                case 'right':
                    top = rect.top + scrollY + rect.height / 2 - popup.offsetHeight / 2 + step.offsetY;
                    left = rect.right + scrollX + step.offsetX;
                    break;
            }

            // Asegurarse de que el popup no se salga de la pantalla
            const popupRect = popup.getBoundingClientRect();
            const minMargin = 20;
            if (left + popupRect.width > window.innerWidth + scrollX - minMargin) {
                left = window.innerWidth + scrollX - popupRect.width - minMargin;
            }
            if (left < scrollX + minMargin) {
                left = scrollX + minMargin;
            }
            if (top + popupRect.height > window.innerHeight + scrollY - minMargin) {
                top = window.innerHeight + scrollY - popupRect.height - minMargin;
            }
            if (top < scrollY + minMargin) {
                top = scrollY + minMargin;
            }

            popup.style.top = `${top}px`;
            popup.style.left = `${left}px`;
        }

        // Siguiente paso del tour
        function nextTourStep() {
            currentTourStep++;
            if (currentTourStep >= tourSteps.length) {
                endTour();
                return;
            }
            showTourStep(currentTourStep);
        }

        // Finalizar tour
        function endTour() {
            tourOverlay.style.display = 'none';
            tourPopup.style.display = 'none';
            tourDot.style.display = 'none';
            tourProgress.style.display = 'none';
            localStorage.setItem('complaintTourCompleted', 'true');
        }

        // Event Listeners para el tour
        startTourBtn.addEventListener('click', startTour);
        nextTourBtn.addEventListener('click', nextTourStep);
        skipTourBtn.addEventListener('click', endTour);
        tourOverlay.addEventListener('click', endTour);

        // Iniciar tour automáticamente si es la primera visita
        document.addEventListener('DOMContentLoaded', function() {
            const tourCompleted = localStorage.getItem('complaintTourCompleted');
            if (!tourCompleted) {
                setTimeout(startTour, 1000);
            }
        });

        // Marcar tour como completado
        skipTourBtn.addEventListener('click', function() {
            localStorage.setItem('complaintTourCompleted', 'true');
        });

        nextTourBtn.addEventListener('click', function() {
            if (currentTourStep === tourSteps.length - 1) {
                localStorage.setItem('complaintTourCompleted', 'true');
            }
        });

        // Actualizar tour al cambiar el tamaño de la ventana
        window.addEventListener('resize', function() {
            if (tourPopup.style.display === 'block') {
                showTourStep(currentTourStep);
            }
        });

        // Actualizar tour al hacer scroll
        window.addEventListener('scroll', function() {
            if (tourPopup.style.display === 'block') {
                showTourStep(currentTourStep);
            }
        });

        // Form and Map functionality
        const steps = document.querySelectorAll('.progress-circle');
        const stepContents = document.querySelectorAll('.step-content');
        const progressLine = document.getElementById('progress-line');
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        const submitBtn = document.getElementById('submit-btn');
        const form = document.getElementById('complaint-form');
        let currentStep = 1;
        let map, marker;

        // --- CATEGORÍAS Y SUBCATEGORÍAS DINÁMICAS ---
        const idCategoria = document.getElementById('idCategoria');
        const idSubcategoria = document.getElementById('idSubcategoria');

        // Cargar categorías al iniciar
        document.addEventListener('DOMContentLoaded', function() {
            fetch('/Integrador/controllers/CategoriasDenunciasController.php?action=listar')
                .then(res => {
                    if (!res.ok) {
                        throw new Error('Error en la respuesta del servidor');
                    }
                    return res.json();
                })
                .then(data => {
                    if (!Array.isArray(data)) {
                        throw new Error('Respuesta no válida del servidor');
                    }
                    let options = '<option value="">Seleccione una categoría</option>';
                    data.forEach(cat => {
                        options += `<option value="${cat.idCategoria}">${cat.nombreCategoria}</option>`;
                    });
                    idCategoria.innerHTML = options;
                })
                .catch(error => {
                    console.error('Error cargando categorías:', error);
                    idCategoria.innerHTML = '<option value="">Error cargando categorías</option>';
                });
        });

        // Subcategorías dinámicas
        idCategoria.addEventListener('change', function() {
            const catId = this.value;
            idSubcategoria.innerHTML = '<option value="">Cargando...</option>';
            if (!catId) {
                idSubcategoria.innerHTML = '<option value="">Seleccione una subcategoría</option>';
                return;
            }
            fetch(`/Integrador/controllers/SubcategoriasDenunciasController.php?catId=${catId}`)
                .then(res => res.json())
                .then(data => {
                    let options = '<option value="">Seleccione una subcategoría</option>';
                    data.forEach(sub => {
                        options += `<option value="${sub.idSubcategoria}">${sub.nombreSubcategoria}</option>`;
                    });
                    idSubcategoria.innerHTML = options;
                })
                .catch(() => {
                    idSubcategoria.innerHTML = '<option value="">Error al cargar</option>';
                });
        });

        // Asignar automáticamente la entidad encargada cuando se selecciona una categoría
        idCategoria.addEventListener('change', function() {
            const catId = this.value;
            if (!catId) {
                // Limpiar entidad encargada si no hay categoría seleccionada
                document.getElementById('idEntidadEncargada').value = '';
                return;
            }
            
            fetch(`/Integrador/ajax/entidad_encargada.php?catId=${catId}`)
                .then(response => response.text())
                .then(data => {
                    if (data && data !== 'No se encontró entidad encargada') {
                        // Los datos vienen en formato "idUsuario|institucion"
                        const [idUsuario, institucion] = data.split('|');
                        document.getElementById('idEntidadEncargada').value = idUsuario;
                        
                        // Opcional: Mostrar qué entidad fue asignada (para debug/info)
                        console.log(`Entidad encargada asignada automáticamente: ${institucion} (ID: ${idUsuario})`);
                    } else {
                        console.warn('No se encontró entidad encargada para esta categoría');
                        document.getElementById('idEntidadEncargada').value = '';
                    }
                })
                .catch(error => {
                    console.error('Error al obtener entidad encargada:', error);
                    document.getElementById('idEntidadEncargada').value = '';
                });
        });

        // Inicializar el mapa centrado en Ecuador
        function initMap() {
            map = L.map('map').setView([-1.831239, -78.183406], 7); // Ecuador
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            map.on('click', function(e) {
                if (marker) map.removeLayer(marker);
                marker = L.marker([e.latlng.lat, e.latlng.lng]).addTo(map);
                document.getElementById('latitud').value = e.latlng.lat.toFixed(6);
                document.getElementById('longitud').value = e.latlng.lng.toFixed(6);
                document.getElementById('map-error').classList.add('hidden');
            });

            const searchInput = document.getElementById('map-search');
            const searchBtn = document.getElementById('map-search-btn');
            function buscarUbicacion() {
                const query = searchInput.value;
                if (!query.trim()) return;
                fetch(`/Integrador/utils/nominatim_proxy.php?q=${encodeURIComponent(query + ', Ecuador')}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.length > 0) {
                            const { lat, lon } = data[0];
                            map.setView([lat, lon], 15);
                            if (marker) map.removeLayer(marker);
                            marker = L.marker([lat, lon]).addTo(map);
                            document.getElementById('latitud').value = lat;
                            document.getElementById('longitud').value = lon;
                            document.getElementById('map-error').classList.add('hidden');
                        } else {
                            alert('No se encontró la ubicación en Ecuador. Intente con otra búsqueda.');
                        }
                    })
                    .catch(error => {
                        alert('Error en la búsqueda. Puede que el servicio esté bloqueando la petición.');
                        console.error('Error en la búsqueda:', error);
                    });
            }
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    buscarUbicacion();
                }
            });
            searchBtn.addEventListener('click', buscarUbicacion);
        }

        // Validar campos
        function validateStep(step) {
            const inputs = stepContents[step - 1].querySelectorAll('input[required], select[required], textarea[required]');
            const errors = stepContents[step - 1].querySelectorAll('.error');
            let isValid = true;

            errors.forEach(error => error.classList.add('hidden'));

            if (step === 1) {
                const cedula = stepContents[0].querySelector('[name="cedula"]');
                const numeroCelular = stepContents[0].querySelector('[name="numeroCelular"]');
                const correo = stepContents[0].querySelector('[name="correo"]');
                if (cedula.value.length !== 10 || isNaN(cedula.value)) {
                    cedula.nextElementSibling.textContent = 'La cédula debe tener 10 dígitos numéricos';
                    cedula.nextElementSibling.classList.remove('hidden');
                    isValid = false;
                }
                if (numeroCelular.value.length !== 10 || !/^\d+$/.test(numeroCelular.value)) {
                    numeroCelular.nextElementSibling.textContent = 'El celular debe tener 10 dígitos numéricos';
                    numeroCelular.nextElementSibling.classList.remove('hidden');
                    isValid = false;
                }
                if (correo.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo.value)) {
                    correo.nextElementSibling.textContent = 'El correo no es válido';
                    correo.nextElementSibling.classList.remove('hidden');
                    isValid = false;
                }
            } else if (step === 3) {
                const latitud = document.getElementById('latitud').value;
                const longitud = document.getElementById('longitud').value;
                if (!latitud || !longitud) {
                    document.getElementById('map-error').textContent = 'Seleccione una ubicación en el mapa';
                    document.getElementById('map-error').classList.remove('hidden');
                    isValid = false;
                }
            }

            inputs.forEach(input => {
                if (!input.value) {
                    input.nextElementSibling.textContent = 'Este campo es obligatorio';
                    input.nextElementSibling.classList.remove('hidden');
                    isValid = false;
                }
            });

            return isValid;
        }

        // Actualizar la interfaz
        function updateUI() {
            steps.forEach((step, index) => {
                step.classList.toggle('active', index + 1 === currentStep);
                step.classList.toggle('completed', index + 1 < currentStep);
                step.classList.toggle('bg-gray-300', index + 1 > currentStep);
                step.classList.toggle('text-gray-600', index + 1 > currentStep);
            });

            stepContents.forEach((content, index) => {
                content.classList.toggle('hidden', index + 1 !== currentStep);
                content.classList.toggle('active', index + 1 === currentStep);
            });

            progressLine.classList.toggle('active', currentStep > 1);
            prevBtn.classList.toggle('hidden', currentStep === 1);
            nextBtn.classList.toggle('hidden', currentStep === 4);
            submitBtn.classList.toggle('hidden', currentStep !== 4);

            if (currentStep === 3 && !map) {
                initMap();
            }
        }

        // Manejar navegación
        nextBtn.addEventListener('click', () => {
            if (validateStep(currentStep)) {
                currentStep++;
                updateUI();
            }
        });

        prevBtn.addEventListener('click', () => {
            if (currentStep > 1) {
                currentStep--;
                updateUI();
            }
        });

        // Mostrar archivos seleccionados
        const imageInput = document.getElementById('imageInput');
        const videoInput = document.getElementById('videoInput');
        const imagePreviewContainer = document.getElementById('imagePreviewContainer');
        const videoPlayer = document.getElementById('videoPlayer');
        const imageBtn = document.getElementById('imageBtn');
        const videoBtn = document.getElementById('videoBtn');

        imageBtn.addEventListener('click', () => {
            imageInput.click();
        });

        videoBtn.addEventListener('click', () => {
            videoInput.click();
        });

        imageInput.addEventListener('change', () => {
            imagePreviewContainer.innerHTML = '';
            imagePreviewContainer.parentElement.style.display = 'block';
            let errorMsg = '';
            let valid = true;
            Array.from(imageInput.files).slice(0, 3).forEach(file => {
                if (file.size > 5 * 1024 * 1024) {
                    errorMsg += `La imagen ${file.name} supera el tamaño máximo permitido (5MB).<br>`;
                    valid = false;
                }
            });
            if (imageInput.files.length > 3) {
                errorMsg += 'Solo puedes subir hasta 3 imágenes.<br>';
                valid = false;
            }
            if (!valid) {
                document.getElementById('fileErrorMsg').innerHTML = errorMsg;
                submitBtn.disabled = true;
            } else {
                document.getElementById('fileErrorMsg').innerHTML = '';
                submitBtn.disabled = false;
                Array.from(imageInput.files).slice(0, 3).forEach(file => {
                    const div = document.createElement('div');
                    div.className = 'image-preview-item';
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    div.appendChild(img);
                    imagePreviewContainer.appendChild(div);
                });
            }
        });

        videoInput.addEventListener('change', () => {
            const file = videoInput.files[0];
            let errorMsg = '';
            let valid = true;
            if (file && file.size > 20 * 1024 * 1024) {
                errorMsg += `El video supera el tamaño máximo permitido (20MB).<br>`;
                valid = false;
            }
            if (!valid) {
                document.getElementById('fileErrorMsg').innerHTML = errorMsg;
                submitBtn.disabled = true;
            } else {
                document.getElementById('fileErrorMsg').innerHTML = '';
                submitBtn.disabled = false;
                if (file) {
                    videoPlayer.src = URL.createObjectURL(file);
                    videoPlayer.parentElement.parentElement.style.display = 'block';
                }
            }
        });

        // Generar código de seguimiento único
        function generateTrackingCode() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            let code = '';
            for (let i = 0; i < 12; i++) {
                code += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            return code;
        }

        // Enviar formulario: solo validación, sin modal ni trackingCode JS
        form.addEventListener('submit', (e) => {
            if (!validateStep(currentStep)) {
                e.preventDefault();
            }
            // Si es válido, deja que el PHP procese y redirija
        });

        // Inicializar UI
        updateUI();
    </script>

</div>

<!-- Footer similar al de Main.php -->
<footer class="bg-color5 text-white py-12">
    <div class="container mx-auto px-4">
        <div class="text-center">
            <div class="flex items-center justify-center space-x-2 mb-6">
                <img src="/Integrador/public/IMG/logosinfondo.png" alt="SIGMAEC Logo" class="h-8 w-8 object-contain" />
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
</script>

</body>
</html>