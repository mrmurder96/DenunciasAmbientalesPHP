<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
define('BASE_PATH', dirname(__DIR__) . '/');
$pageTitle = 'Denuncias';

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

require_once BASE_PATH . 'controllers/DenunciasConsultaController.php';
require_once BASE_PATH . 'controllers/DenunciasController.php';
require_once BASE_PATH . 'controllers/CategoriasDenunciasController.php';
require_once BASE_PATH . 'models/Evidencias.php';
require_once BASE_PATH . 'utils/permissions.php';

// Paginación
require_once BASE_PATH . 'utils/PaginationHelper.php';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$itemsPerPage = 10;

$controller = new DenunciasConsultaController();
$denunciasController = new DenunciasController();
$categoriasController = new CategoriasDenunciasController();
$evidenciasModel = new Evidencias();

$usuario = $_SESSION['usuario'];

// Manejo de AJAX para obtener evidencias
if (isset($_GET['action']) && $_GET['action'] === 'get_evidencias' && isset($_GET['id_denuncia'])) {
    $idDenuncia = intval($_GET['id_denuncia']);
    $evidencias = $evidenciasModel->getByDenunciaId($idDenuncia);
    
    header('Content-Type: application/json');
    echo json_encode($evidencias);
    exit;
}

// Obtener categorías para filtros
$categorias = $categoriasController->index();
$estados = ['Pendiente', 'En Proceso', 'Resuelto', 'Cerrado'];

// Procesar eliminación (solo si tiene permisos)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id']) && PermissionsHelper::checkPermission('Consultar Denuncias', 'eliminar')) {
    $id = intval($_POST['delete_id']);
    $resultado = $denunciasController->eliminar($id);
    if ($resultado) {
        echo "<script>window.location.href='consultar_denuncias.php?success=1&message=" . urlencode('Denuncia eliminada correctamente') . "';</script>";
        exit;
    } else {
        echo "<script>showToast('Error al eliminar la denuncia', 'error');</script>";
    }
}

if ($usuario['idRol'] == 2) {
    // Entidad Encargada: solo sus denuncias
    $totalItems = $controller->getTotalCount($search, $usuario['idUsuario']);
    $pagination = PaginationHelper::paginate($totalItems, $page, $itemsPerPage);
    $denuncias = $controller->getPaginated($itemsPerPage, $pagination['offset'], $search, $usuario['idUsuario']);
} else {
    // Administrador: todas las denuncias
    $totalItems = $denunciasController->getTotalCount($search);
    $pagination = PaginationHelper::paginate($totalItems, $page, $itemsPerPage);
    $denuncias = $denunciasController->getPaginated($itemsPerPage, $pagination['offset'], $search);
}
ob_start();
?>

<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    @media (max-width: 768px) {
        .actions-column {
            min-width: 200px;
        }
        .btn-action {
            font-size: 0.75rem;
            padding: 0.375rem 0.5rem;
        }
        .btn-icon {
            font-size: 0.875rem;
        }
    }
    
    .table-container {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .btn-hover-effect:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        transition: all 0.2s ease-in-out;
    }
</style>

<div class="container mx-auto p-6 bg-white rounded-lg shadow-lg mt-6">
    <header class="text-center mb-6 bg-blue-900 rounded-3xl p-8">
        <h1 class="text-3xl text-yellow-100 font-bold">
            <i class="fas fa-file-alt mr-2"></i>Gestión de Denuncias
        </h1>
        <p class="text-white text-base">Visualiza y gestiona las denuncias registradas en el sistema</p>
    </header>

    <!-- Controles superiores -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-6 space-y-4 md:space-y-0">
        <div class="flex space-x-4">
            <a href="registrar_denuncias.php" class="bg-blue-500 text-white px-6 py-3 rounded-lg hover:bg-blue-600 transition-colors font-medium">
                <i class="fas fa-plus mr-2"></i>Nueva Denuncia
            </a>
        </div>
        
        <!-- Filtros y Exportar -->
        <div class="flex flex-col md:flex-row space-y-2 md:space-y-0 md:space-x-4">
            <select id="filterEstado" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="">Todos los Estados</option>
                <?php foreach ($estados as $estado): ?>
                    <option value="<?php echo htmlspecialchars($estado); ?>"><?php echo htmlspecialchars($estado); ?></option>
                <?php endforeach; ?>
            </select>
            
            <select id="filterCategoria" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="">Todas las Categorías</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?php echo htmlspecialchars($categoria['nombreCategoria']); ?>"><?php echo htmlspecialchars($categoria['nombreCategoria']); ?></option>
                <?php endforeach; ?>
            </select>
            
            <input type="text" id="searchInput" placeholder="Buscar denuncias..." 
                   class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            
            <!-- Botón Exportar PDF -->
            <button onclick="exportarDenunciasPDF()" 
                    class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 focus:ring-2 focus:ring-red-500 focus:ring-offset-2 flex items-center">
                <i class="fas fa-file-pdf mr-2"></i>Exportar PDF
            </button>
        </div>
    </div>

    <!-- Estadísticas -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-green-100 p-4 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-2xl text-green-600 mr-3"></i>
                <div>
                    <p class="text-sm text-green-600">Resueltas</p>
                    <p class="text-xl font-bold text-green-800" id="countResueltas">0</p>
                </div>
            </div>
        </div>
        <div class="bg-yellow-100 p-4 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-clock text-2xl text-yellow-600 mr-3"></i>
                <div>
                    <p class="text-sm text-yellow-600">Pendientes</p>
                    <p class="text-xl font-bold text-yellow-800" id="countPendientes">0</p>
                </div>
            </div>
        </div>
        <div class="bg-blue-100 p-4 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-cog text-2xl text-blue-600 mr-3"></i>
                <div>
                    <p class="text-sm text-blue-600">En Proceso</p>
                    <p class="text-xl font-bold text-blue-800" id="countProceso">0</p>
                </div>
            </div>
        </div>
        <div class="bg-purple-100 p-4 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-list text-2xl text-purple-600 mr-3"></i>
                <div>
                    <p class="text-sm text-purple-600">Total</p>
                    <p class="text-xl font-bold text-purple-800" id="countTotal"><?php echo $totalItems; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Search Form -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <form method="GET" action="consultar_denuncias" class="search-form">
            <div class="flex flex-col sm:flex-row gap-4 items-center">
                <div class="flex-1">
                    <input 
                        type="text" 
                        name="search" 
                        value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                        placeholder="Buscar por título, código, denunciante, categoría..." 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                    >
                </div>
                <div class="flex gap-2">
                    <button 
                        type="submit" 
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2"
                    >
                        <i class="fas fa-search"></i>
                        Buscar
                    </button>
                    <?php if (!empty($_GET['search'])): ?>
                        <a 
                            href="consultar_denuncias" 
                            class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors flex items-center gap-2"
                        >
                            <i class="fas fa-times"></i>
                            Limpiar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Tabla de denuncias -->
    <div class="table-container bg-white rounded-lg shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200" id="denunciasTable">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Código</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Título</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Categoría</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Denunciante</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider actions-column">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200" id="tableBody">
                    <?php foreach ($denuncias as $denuncia): ?>
                        <tr class="hover:bg-gray-50" data-estado="<?php echo htmlspecialchars($denuncia['estadoDenuncia'] ?? ''); ?>" data-categoria="<?php echo htmlspecialchars($denuncia['nombreCategoria'] ?? ''); ?>">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm font-mono text-blue-600"><?php echo htmlspecialchars($denuncia['codigoSeguimiento'] ?? ''); ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900 max-w-xs truncate" title="<?php echo htmlspecialchars($denuncia['titulo'] ?? ''); ?>">
                                    <?php echo htmlspecialchars($denuncia['titulo'] ?? ''); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php 
                                $estadoDenuncia = $denuncia['estadoDenuncia'] ?? '';
                                $estadoClass = [
                                    'Pendiente' => 'bg-yellow-100 text-yellow-800',
                                    'En Proceso' => 'bg-blue-100 text-blue-800',
                                    'Resuelto' => 'bg-green-100 text-green-800',
                                    'Cerrado' => 'bg-gray-100 text-gray-800'
                                ];
                                ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $estadoClass[$estadoDenuncia] ?? 'bg-gray-100 text-gray-800'; ?>">
                                    <?php echo htmlspecialchars($estadoDenuncia); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <?php echo date('d/m/Y', strtotime($denuncia['fechaPresentacion'] ?? '')); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <?php echo htmlspecialchars($denuncia['nombreCategoria'] ?? ''); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <?php echo htmlspecialchars($denuncia['denunciante'] ?? ''); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-3">
                                    <!-- Botón Ver Detalles -->
                                    <button onclick="verDetalles(<?php echo htmlspecialchars(json_encode($denuncia)); ?>)" 
                                            class="btn-action btn-hover-effect inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200" 
                                            title="Ver Detalles">
                                        <i class="fas fa-eye mr-1 btn-icon"></i>
                                        Detalles
                                    </button>
                                    
                                    <?php if (PermissionsHelper::checkPermission('Consultar Denuncias', 'actualizar')): ?>
                                        <!-- Botón Editar -->
                                        <a href="editar_denuncia.php?id=<?php echo $denuncia['idDenuncia']; ?>" 
                                           class="btn-action btn-hover-effect inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors duration-200" 
                                           title="Editar Denuncia">
                                            <i class="fas fa-edit mr-1 btn-icon"></i>
                                            Editar
                                        </a>
                                        
                                        <!-- Botón Seguimiento -->
                                        <a href="seguimiento_denuncia.php?id=<?php echo $denuncia['idDenuncia']; ?>" 
                                           class="btn-action btn-hover-effect inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-colors duration-200" 
                                           title="Seguimiento">
                                            <i class="fas fa-tasks mr-1 btn-icon"></i>
                                            Seguimiento
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if (PermissionsHelper::checkPermission('Consultar Denuncias', 'eliminar')): ?>
                                        <!-- Botón Eliminar -->
                                        <form method="POST" class="inline-block" onsubmit="return confirm('¿Está seguro de eliminar esta denuncia? Esta acción no se puede deshacer.');">
                                            <input type="hidden" name="delete_id" value="<?php echo $denuncia['idDenuncia']; ?>">
                                            <button type="submit" 
                                                    class="btn-action btn-hover-effect inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors duration-200" 
                                                    title="Eliminar Denuncia">
                                                <i class="fas fa-trash mr-1 btn-icon"></i>
                                                Eliminar
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($totalItems > $itemsPerPage): ?>
            <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                <?= PaginationHelper::renderPaginationControls($pagination, "consultar_denuncias", $_GET) ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= PaginationHelper::getPaginationCSS() ?>

<!-- Modal para detalles -->
<div id="detallesModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-screen overflow-y-auto">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-gray-800">Detalles de la Denuncia</h3>
                    <button onclick="cerrarModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="px-6 py-4">
                <div id="detallesContenido" class="space-y-4">
                    <!-- Contenido dinámico -->
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Filtros y búsqueda
document.getElementById('filterEstado').addEventListener('change', filtrarDenuncias);
document.getElementById('filterCategoria').addEventListener('change', filtrarDenuncias);
document.getElementById('searchInput').addEventListener('input', filtrarDenuncias);

function filtrarDenuncias() {
    const estadoFiltro = document.getElementById('filterEstado').value;
    const categoriaFiltro = document.getElementById('filterCategoria').value;
    const busqueda = document.getElementById('searchInput').value.toLowerCase();
    
    const filas = document.querySelectorAll('#tableBody tr');
    let counts = { Pendiente: 0, 'En Proceso': 0, Resuelto: 0, visible: 0 };
    
    filas.forEach(fila => {
        const estado = fila.dataset.estado || '';
        const categoria = fila.dataset.categoria || '';
        const texto = fila.textContent.toLowerCase();
        
        const cumpleEstado = !estadoFiltro || estado === estadoFiltro;
        const cumpleCategoria = !categoriaFiltro || categoria === categoriaFiltro;
        const cumpleBusqueda = !busqueda || texto.includes(busqueda);
        
        if (cumpleEstado && cumpleCategoria && cumpleBusqueda) {
            fila.style.display = '';
            counts.visible++;
            if (counts[estado] !== undefined) counts[estado]++;
        } else {
            fila.style.display = 'none';
        }
    });
    
    // Actualizar contadores
    document.getElementById('countPendientes').textContent = counts.Pendiente;
    document.getElementById('countProceso').textContent = counts['En Proceso'];
    document.getElementById('countResueltas').textContent = counts.Resuelto;
}

function verDetalles(denuncia) {
    const contenido = document.getElementById('detallesContenido');
    
    contenido.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="font-semibold text-gray-800 mb-3">Información General</h4>
                <div class="space-y-2">
                    <div><span class="font-medium">Código:</span> ${denuncia.codigoSeguimiento || 'N/A'}</div>
                    <div><span class="font-medium">Título:</span> ${denuncia.titulo || 'N/A'}</div>
                    <div><span class="font-medium">Estado:</span> ${denuncia.estado || 'N/A'}</div>
                    <div><span class="font-medium">Fecha:</span> ${denuncia.fechaPresentacion || 'N/A'}</div>
                    <div><span class="font-medium">Denunciante:</span> ${denuncia.denunciante || 'N/A'}</div>
                </div>
            </div>
            
            <div>
                <h4 class="font-semibold text-gray-800 mb-3">Clasificación</h4>
                <div class="space-y-2">
                    <div><span class="font-medium">Categoría:</span> ${denuncia.nombreCategoria || 'N/A'}</div>
                    <div><span class="font-medium">Subcategoría:</span> ${denuncia.nombreSubcategoria || 'N/A'}</div>
                    <div><span class="font-medium">Entidad Encargada:</span> ${denuncia.entidadEncargada || 'N/A'}</div>
                </div>
            </div>
        </div>
        
        <div class="mt-6">
            <h4 class="font-semibold text-gray-800 mb-3">Descripción</h4>
            <p class="text-gray-700 bg-gray-50 p-3 rounded">${denuncia.descripcion || 'Sin descripción'}</p>
        </div>
        
        <div class="mt-6">
            <h4 class="font-semibold text-gray-800 mb-3">Ubicación</h4>
            <div class="space-y-2">
                <div><span class="font-medium">Lugar:</span> ${denuncia.lugarDescripcion || 'N/A'}</div>
                ${denuncia.latitud && denuncia.longitud ? 
                    `<div>
                        <span class="font-medium">Coordenadas:</span> ${denuncia.latitud}, ${denuncia.longitud}
                        <div class="mt-2 space-x-2">
                            <a href="https://www.google.com/maps/search/?api=1&query=${denuncia.latitud},${denuncia.longitud}" 
                               target="_blank" 
                               class="inline-flex items-center px-3 py-1 bg-blue-500 text-white text-sm rounded-lg hover:bg-blue-600 transition-colors">
                                <i class="fas fa-external-link-alt mr-2"></i>Ver en Google Maps
                            </a>
                            <button onclick="abrirMapaDenuncia(${denuncia.idDenuncia || denuncia.id}, ${denuncia.latitud}, ${denuncia.longitud})" 
                                    class="inline-flex items-center px-3 py-1 bg-green-500 text-white text-sm rounded-lg hover:bg-green-600 transition-colors">
                                <i class="fas fa-map-marked-alt mr-2"></i>Ver en Mapa del Sistema
                            </button>
                        </div>
                     </div>` : 
                    '<div><span class="font-medium">Coordenadas:</span> No disponibles</div>'
                }
            </div>
        </div>
        
        <div class="mt-6">
            <h4 class="font-semibold text-gray-800 mb-3">
                <i class="fas fa-images mr-2"></i>Evidencias
            </h4>
            <div id="evidenciasContainer">
                <div class="flex justify-center items-center py-4">
                    <i class="fas fa-spinner fa-spin text-blue-500 mr-2"></i>
                    <span class="text-gray-600">Cargando evidencias...</span>
                </div>
            </div>
        </div>
    `;
    
    // Cargar evidencias
    cargarEvidencias(denuncia.idDenuncia);
    
    document.getElementById('detallesModal').classList.remove('hidden');
}

function cargarEvidencias(idDenuncia) {
    fetch(`consultar_denuncias.php?action=get_evidencias&id_denuncia=${idDenuncia}`)
        .then(response => response.json())
        .then(evidencias => {
            const container = document.getElementById('evidenciasContainer');
            
            if (!evidencias || evidencias.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-image text-4xl mb-3"></i>
                        <p>No hay evidencias adjuntas para esta denuncia</p>
                    </div>
                `;
                return;
            }
            
            let html = '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">';
            
            evidencias.forEach(evidencia => {
                const esVideo = evidencia.tipoArchivo && evidencia.tipoArchivo.startsWith('video/');
                const rutaArchivo = evidencia.rutaArchivo; // Usar ruta completa de la BD
                
                if (esVideo) {
                    html += `
                        <div class="bg-white rounded-lg shadow-md overflow-hidden">
                            <video controls class="w-full h-48 object-cover">
                                <source src="${rutaArchivo}" type="${evidencia.tipoArchivo}">
                                Tu navegador no soporta el elemento video.
                            </video>
                            <div class="p-3">
                                <p class="text-sm text-gray-600">
                                    <i class="fas fa-video mr-1"></i>
                                    Video - ${evidencia.fechaSubida || 'Sin fecha'}
                                </p>
                            </div>
                        </div>
                    `;
                } else {
                    html += `
                        <div class="bg-white rounded-lg shadow-md overflow-hidden">
                            <img src="${rutaArchivo}" 
                                 alt="Evidencia" 
                                 class="w-full h-48 object-cover cursor-pointer hover:opacity-75 transition-opacity"
                                 onclick="mostrarImagenCompleta('${rutaArchivo}')">
                            <div class="p-3">
                                <p class="text-sm text-gray-600">
                                    <i class="fas fa-image mr-1"></i>
                                    Imagen - ${evidencia.fechaSubida || 'Sin fecha'}
                                </p>
                            </div>
                        </div>
                    `;
                }
            });
            
            html += '</div>';
            container.innerHTML = html;
        })
        .catch(error => {
            console.error('Error al cargar evidencias:', error);
            document.getElementById('evidenciasContainer').innerHTML = `
                <div class="text-center py-8 text-red-500">
                    <i class="fas fa-exclamation-triangle text-4xl mb-3"></i>
                    <p>Error al cargar las evidencias</p>
                </div>
            `;
        });
}

function mostrarImagenCompleta(src) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50';
    modal.innerHTML = `
        <div class="relative max-w-4xl max-h-full p-4">
            <img src="${src}" class="max-w-full max-h-full object-contain">
            <button onclick="this.parentElement.parentElement.remove()" 
                    class="absolute top-4 right-4 text-white bg-red-600 rounded-full w-8 h-8 flex items-center justify-center hover:bg-red-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    document.body.appendChild(modal);
}

function abrirMapaDenuncia(idDenuncia, latitud, longitud) {
    // Crear URL para el mapa con parámetros de la denuncia específica
    const mapaUrl = `mapa_registro.php?modo=vista&denuncia=${idDenuncia}&lat=${latitud}&lng=${longitud}`;
    
    // Abrir en nueva ventana
    window.open(mapaUrl, '_blank', 'width=1000,height=700,scrollbars=yes,resizable=yes');
}

function cerrarModal() {
    document.getElementById('detallesModal').classList.add('hidden');
}

// Cerrar modal al hacer clic fuera
document.getElementById('detallesModal').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarModal();
    }
});

// Inicializar contadores
document.addEventListener('DOMContentLoaded', function() {
    filtrarDenuncias();
});

// Función para exportar denuncias a PDF
function exportarDenunciasPDF() {
    // Obtener valores de filtros
    const estado = document.getElementById('filterEstado').value;
    const categoria = document.getElementById('filterCategoria').value;
    
    // Construir URL con filtros
    let url = 'export_pdf.php?type=denuncias';
    
    if (estado) {
        url += `&estado=${encodeURIComponent(estado)}`;
    }
    if (categoria) {
        // Obtener ID de categoría basado en el nombre
        const selectCategoria = document.getElementById('filterCategoria');
        const categoriaOption = Array.from(selectCategoria.options).find(opt => opt.value === categoria);
        if (categoriaOption) {
            url += `&categoria=${encodeURIComponent(categoria)}`;
        }
    }
    
    // Abrir PDF en nueva ventana
    window.open(url, '_blank');
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>
