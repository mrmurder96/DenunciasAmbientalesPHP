<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
define('BASE_PATH', dirname(__DIR__) . '/');
$pageTitle = 'Editar Denuncia';

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

require_once BASE_PATH . 'controllers/DenunciasController.php';
require_once BASE_PATH . 'controllers/CategoriasDenunciasController.php';
require_once BASE_PATH . 'controllers/SubcategoriasDenunciasController.php';

$denunciasController = new DenunciasController();
$categoriasController = new CategoriasDenunciasController();
$subcategoriasController = new SubcategoriasDenunciasController();

$id = isset($_GET['id']) ? $_GET['id'] : null;
$denuncia = $id ? $denunciasController->show($id) : null;

if (!$denuncia) {
    echo '<div class="error">Denuncia no encontrada.</div>';
    exit;
}

// Permisos: solo admin o entidad encargada asignada
if ($_SESSION['usuario']['idRol'] != 1 && $denuncia['asignadoA'] != $_SESSION['usuario']['idUsuario']) {
    echo '<div class="error">No tienes permisos para editar esta denuncia.</div>';
    exit;
}

$mensaje = '';
$tipoMensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'titulo' => $_POST['titulo'],
        'descripcion' => $_POST['descripcion'],
        'estadoDenuncia' => $_POST['estadoDenuncia'],
        'lugarDescripcion' => $_POST['lugarDescripcion'],
        'latitud' => $_POST['latitud'],
        'longitud' => $_POST['longitud'],
        'idSubcategoria' => $_POST['idSubcategoria']
    ];
    
    $resultado = $denunciasController->update($id, $data);
    if ($resultado) {
        $mensaje = 'Denuncia actualizada exitosamente';
        $tipoMensaje = 'success';
        // Recargar datos actualizados
        $denuncia = $denunciasController->show($id);
    } else {
        $mensaje = 'Error al actualizar la denuncia';
        $tipoMensaje = 'error';
    }
}

// Obtener categorías y subcategorías
$categorias = $categoriasController->index();
$subcategorias = $subcategoriasController->index();

ob_start();
?>

<link rel="stylesheet" href="/Integrador/public/CSS/registrar_denuncia.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<div class="register-complaint max-w-4xl w-full mx-auto p-6 sm:p-8">
    <!-- Mensajes de estado -->
    <?php if ($mensaje): ?>
        <div class="<?php echo $tipoMensaje == 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> border px-4 py-3 rounded mb-6">
            <strong><?php echo $tipoMensaje == 'success' ? '¡Éxito!' : 'Error:'; ?></strong> <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <!-- Encabezado -->
    <header class="text-center mb-8">
        <h1 class="text-4xl sm:text-5xl font-extrabold text-[var(--color3)] mb-4">
            <i class="fas fa-edit mr-3"></i>Editar Denuncia
        </h1>
        <p class="text-gray-600 text-lg">Modifica los detalles de la denuncia ambiental</p>
        <div class="mt-4 p-4 bg-blue-50 rounded-lg">
            <p class="text-sm text-gray-700">
                <strong>Código de Seguimiento:</strong> 
                <span class="font-mono text-blue-600 text-lg"><?php echo htmlspecialchars($denuncia['codigoSeguimiento']); ?></span>
            </p>
        </div>
    </header>

    <!-- Información del Denunciante (Solo lectura) -->
    <div class="bg-gray-50 p-6 rounded-lg mb-8">
        <h2 class="text-xl font-semibold text-gray-700 mb-4">
            <i class="fas fa-user mr-2"></i>Información del Denunciante
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-gray-600 font-medium mb-1">Nombre Completo</label>
                <p class="text-gray-800 font-semibold"><?php echo htmlspecialchars($denuncia['nombreCompleto'] ?? 'N/A'); ?></p>
            </div>
            <div>
                <label class="block text-gray-600 font-medium mb-1">Correo Electrónico</label>
                <p class="text-gray-800"><?php echo htmlspecialchars($denuncia['correo'] ?? 'N/A'); ?></p>
            </div>
        </div>
    </div>

    <!-- Formulario de Edición -->
    <form method="POST" class="bg-white p-6 sm:p-8 rounded-2xl shadow-2xl">
        <!-- Detalles de la Denuncia -->
        <div class="mb-8">
            <h2 class="text-2xl font-semibold text-[var(--color3)] mb-6">
                <i class="fas fa-file-alt mr-2"></i>Detalles de la Denuncia
            </h2>
            
            <div class="grid grid-cols-1 gap-6">
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Título *</label>
                    <input type="text" name="titulo" value="<?php echo htmlspecialchars($denuncia['titulo']); ?>" 
                           class="w-full p-3 border rounded-lg input-focus" required>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Descripción *</label>
                    <textarea name="descripcion" class="w-full p-3 border rounded-lg input-focus" rows="5" required><?php echo htmlspecialchars($denuncia['descripcion']); ?></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Categoría *</label>
                        <select name="idCategoria" id="idCategoria" class="w-full p-3 border rounded-lg input-focus" required>
                            <option value="">Seleccione una categoría</option>
                            <?php foreach ($categorias as $cat): ?>
                                <?php if ($cat['estado'] === 'A'): ?>
                                    <option value="<?php echo htmlspecialchars($cat['idCategoria']); ?>" 
                                            <?php echo (isset($denuncia['idCategoria']) && $denuncia['idCategoria'] == $cat['idCategoria']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['nombreCategoria']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Subcategoría *</label>
                        <select name="idSubcategoria" id="idSubcategoria" class="w-full p-3 border rounded-lg input-focus" required>
                            <option value="">Seleccione una subcategoría</option>
                            <?php foreach ($subcategorias as $subcat): ?>
                                <?php if ($subcat['estado'] === 'A'): ?>
                                    <option value="<?php echo htmlspecialchars($subcat['idSubcategoria']); ?>" 
                                            data-categoria="<?php echo htmlspecialchars($subcat['idCategoria']); ?>"
                                            <?php echo ($denuncia['idSubcategoria'] == $subcat['idSubcategoria']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($subcat['nombreSubcategoria']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Estado de la Denuncia *</label>
                    <select name="estadoDenuncia" class="w-full p-3 border rounded-lg input-focus" required>
                        <option value="Pendiente" <?php echo ($denuncia['estadoDenuncia'] == 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="En Proceso" <?php echo ($denuncia['estadoDenuncia'] == 'En Proceso') ? 'selected' : ''; ?>>En Proceso</option>
                        <option value="Resuelto" <?php echo ($denuncia['estadoDenuncia'] == 'Resuelto') ? 'selected' : ''; ?>>Resuelto</option>
                        <option value="Cerrado" <?php echo ($denuncia['estadoDenuncia'] == 'Cerrado') ? 'selected' : ''; ?>>Cerrado</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Ubicación -->
        <div class="mb-8">
            <h2 class="text-2xl font-semibold text-[var(--color3)] mb-6">
                <i class="fas fa-map-marker-alt mr-2"></i>Ubicación
            </h2>
            
            <div class="grid grid-cols-1 gap-6">
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Descripción del Lugar *</label>
                    <input type="text" name="lugarDescripcion" value="<?php echo htmlspecialchars($denuncia['lugarDescripcion']); ?>" 
                           class="w-full p-3 border rounded-lg input-focus" required>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Ubicación en el Mapa</label>
                    <div class="search-bar flex gap-2 items-center mb-4">
                        <input type="text" id="map-search" class="w-full p-2 border rounded-lg" placeholder="Buscar nueva ubicación...">
                        <button type="button" id="map-search-btn" class="bg-[var(--color2)] text-white px-4 py-2 rounded-lg">
                            <i class="fas fa-search mr-1"></i>Buscar
                        </button>
                    </div>
                    <div id="map" style="height: 400px; border-radius: 8px;" class="border"></div>
                    <input type="hidden" name="latitud" id="latitud" value="<?php echo htmlspecialchars($denuncia['latitud']); ?>">
                    <input type="hidden" name="longitud" id="longitud" value="<?php echo htmlspecialchars($denuncia['longitud']); ?>">
                    <div class="mt-2 text-sm text-gray-600">
                        <p><strong>Coordenadas actuales:</strong></p>
                        <p>Latitud: <span id="current-lat"><?php echo htmlspecialchars($denuncia['latitud']); ?></span></p>
                        <p>Longitud: <span id="current-lng"><?php echo htmlspecialchars($denuncia['longitud']); ?></span></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botones de Acción -->
        <div class="flex flex-col sm:flex-row gap-4 justify-between">
            <a href="consultar_denuncias.php" class="btn-hover bg-gray-500 text-white px-6 py-3 rounded-lg text-center">
                <i class="fas fa-arrow-left mr-2"></i>Volver a Consultas
            </a>
            <div class="flex gap-4">
                <button type="button" onclick="resetForm()" class="btn-hover bg-yellow-500 text-white px-6 py-3 rounded-lg">
                    <i class="fas fa-undo mr-2"></i>Restaurar
                </button>
                <button type="submit" class="btn-hover bg-[var(--color1)] text-white px-6 py-3 rounded-lg">
                    <i class="fas fa-save mr-2"></i>Guardar Cambios
                </button>
            </div>
        </div>
    </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
// Inicializar mapa
let map;
let marker;

function initMap() {
    const lat = parseFloat(document.getElementById('latitud').value) || -0.1807;
    const lng = parseFloat(document.getElementById('longitud').value) || -78.4678;
    
    map = L.map('map').setView([lat, lng], 13);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    // Marcador existente
    marker = L.marker([lat, lng], {draggable: true}).addTo(map);
    
    // Evento para actualizar coordenadas cuando se arrastra el marcador
    marker.on('dragend', function(e) {
        const position = marker.getLatLng();
        updateCoordinates(position.lat, position.lng);
    });
    
    // Evento para agregar marcador al hacer clic en el mapa
    map.on('click', function(e) {
        const lat = e.latlng.lat;
        const lng = e.latlng.lng;
        
        marker.setLatLng([lat, lng]);
        updateCoordinates(lat, lng);
    });
}

function updateCoordinates(lat, lng) {
    document.getElementById('latitud').value = lat.toFixed(6);
    document.getElementById('longitud').value = lng.toFixed(6);
    document.getElementById('current-lat').textContent = lat.toFixed(6);
    document.getElementById('current-lng').textContent = lng.toFixed(6);
}

// Búsqueda en el mapa
document.getElementById('map-search-btn').addEventListener('click', function() {
    const query = document.getElementById('map-search').value;
    if (query.trim() === '') return;
    
    // Usar Nominatim para geocodificación
    fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=1`)
        .then(response => response.json())
        .then(data => {
            if (data.length > 0) {
                const lat = parseFloat(data[0].lat);
                const lng = parseFloat(data[0].lon);
                
                map.setView([lat, lng], 15);
                marker.setLatLng([lat, lng]);
                updateCoordinates(lat, lng);
            } else {
                alert('Ubicación no encontrada');
            }
        })
        .catch(error => {
            console.error('Error en la búsqueda:', error);
            alert('Error al buscar la ubicación');
        });
});

// Manejo de categorías y subcategorías
document.getElementById('idCategoria').addEventListener('change', function() {
    const categoryId = this.value;
    const subcategorySelect = document.getElementById('idSubcategoria');
    const options = subcategorySelect.querySelectorAll('option');
    
    // Ocultar todas las subcategorías
    options.forEach(option => {
        if (option.value === '') {
            option.style.display = 'block';
            return;
        }
        
        const optionCategory = option.getAttribute('data-categoria');
        option.style.display = (optionCategory === categoryId) ? 'block' : 'none';
    });
    
    // Limpiar selección si no coincide
    const currentValue = subcategorySelect.value;
    const currentOptionCategory = subcategorySelect.querySelector(`option[value="${currentValue}"]`)?.getAttribute('data-categoria');
    if (currentValue && currentOptionCategory !== categoryId) {
        subcategorySelect.value = '';
    }
});

// Función para restaurar el formulario
function resetForm() {
    if (confirm('¿Está seguro de que desea restaurar todos los campos a sus valores originales?')) {
        location.reload();
    }
}

// Inicializar cuando se carga la página
document.addEventListener('DOMContentLoaded', function() {
    initMap();
    
    // Trigger change event para mostrar subcategorías correctas
    document.getElementById('idCategoria').dispatchEvent(new Event('change'));
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>