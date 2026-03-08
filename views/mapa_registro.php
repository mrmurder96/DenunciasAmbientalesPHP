<?php
// Iniciar sesión antes de cualquier cosa
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Mapa integrado con Master - evitar sistema de permisos automático
$skipPermissionCheck = true; // Variable para evitar el chequeo automático

// Verificar si es modo vista de denuncia específica
$modoVista = isset($_GET['modo']) && $_GET['modo'] === 'vista';
$denunciaEspecifica = isset($_GET['denuncia']) ? intval($_GET['denuncia']) : null;
$latEspecifica = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
$lngEspecifica = isset($_GET['lng']) ? floatval($_GET['lng']) : null;

// Datos para el mapa
define('BASE_PATH', dirname(__DIR__) . '/');
$pageTitle = $modoVista ? 'Ubicación de la Denuncia' : 'Mapa de Denuncias Ambientales';

require_once BASE_PATH . 'utils/db.php';
require_once BASE_PATH . 'controllers/CategoriasDenunciasController.php';
require_once BASE_PATH . 'controllers/DenunciasConsultaController.php';

$categoriasController = new CategoriasDenunciasController();
$denunciasController = new DenunciasConsultaController();

$categorias = $categoriasController->index();
$estados = ['Resueltas', 'Pendientes', 'En Proceso', 'En Revisión', 'Rechazadas', 'Suspendidas'];

// Obtener denuncias con ubicación
if ($modoVista && $denunciaEspecifica) {
    // Modo vista: obtener solo la denuncia específica
    $denuncias = $denunciasController->listar();
    $denunciasConUbicacion = array_filter($denuncias, function($denuncia) use ($denunciaEspecifica) {
        return $denuncia['idDenuncia'] == $denunciaEspecifica && 
               !empty($denuncia['latitud']) && !empty($denuncia['longitud']);
    });
} else {
    // Modo normal: obtener todas las denuncias
    $denuncias = $denunciasController->listar();
    $denunciasConUbicacion = array_filter($denuncias, function($denuncia) {
        return !empty($denuncia['latitud']) && !empty($denuncia['longitud']);
    });
}

// Obtener entidades únicas
$entidades = array_unique(array_filter(array_column($denunciasConUbicacion, 'entidadEncargada')));
sort($entidades);

// Obtener años únicos
$años = array_unique(array_map(function($d) {
    return date('Y', strtotime($d['fechaPresentacion'] ?? 'now'));
}, $denunciasConUbicacion));
rsort($años);

// Estadísticas
$totalDenuncias = count($denunciasConUbicacion);
$denunciasPendientes = count(array_filter($denunciasConUbicacion, function($d) { 
    return in_array($d['estado'] ?? '', ['Pendiente', 'pendiente', 'Activo', 'activo']); 
}));
$denunciasResueltas = count(array_filter($denunciasConUbicacion, function($d) { 
    return in_array($d['estado'] ?? '', ['Resuelto', 'resuelto', 'Cerrado', 'cerrado']); 
}));

// Generar JSON para JavaScript de forma segura
$reportesJs = json_encode(array_values(array_map(function($denuncia) {
    return [
        'id' => $denuncia['codigoSeguimiento'] ?? 'N/A',
        'type' => strtolower($denuncia['nombreCategoria'] ?? 'general'),
        'status' => strtolower($denuncia['estado'] ?? 'pendiente'),
        'location' => $denuncia['lugarDescripcion'] ?? 'Ubicación no especificada',
        'lat' => floatval($denuncia['latitud']),
        'lng' => floatval($denuncia['longitud']),
        'date' => date('Y-m-d', strtotime($denuncia['fechaPresentacion'] ?? 'now')),
        'year' => date('Y', strtotime($denuncia['fechaPresentacion'] ?? 'now')),
        'titulo' => $denuncia['titulo'] ?? 'Sin título',
        'descripcion' => $denuncia['descripcion'] ?? 'Sin descripción',
        'entidad' => $denuncia['entidadEncargada'] ?? 'Sin asignar',
        'denunciante' => $denuncia['denenciante'] ?? 'Anónimo'
    ];
}, $denunciasConUbicacion)));

// Buffer del contenido del mapa
ob_start();
?>

<style>
    /* Estilos específicos para el mapa integrado */
    .mapa-main-container {
        background: rgba(255, 255, 255, 0.95);
        border-radius: 20px;
        padding: 30px;
        margin: 20px;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
        backdrop-filter: blur(10px);
    }
    
    .mapa-header-section {
        text-align: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid rgba(66, 122, 53, 0.1);
    }
    
    .mapa-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .mapa-stat-card {
        background: linear-gradient(135deg, #5cb85c 0%, #427a35 100%);
        color: white;
        padding: 25px;
        border-radius: 15px;
        text-align: center;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease;
    }
    
    .mapa-stat-card:hover {
        transform: translateY(-5px);
    }
    
    .mapa-stat-number {
        font-size: 2.5rem;
        font-weight: bold;
        margin-bottom: 10px;
    }
    
    .mapa-container {
        display: grid;
        grid-template-columns: 1fr 350px;
        gap: 30px;
        align-items: start;
    }
    
    .mapa-map-section {
        background: rgba(255, 255, 255, 0.9);
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }
    
    #mapaDenuncias {
        height: 600px;
        width: 100%;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    
    .mapa-filters-section {
        background: rgba(255, 255, 255, 0.9);
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        max-height: 600px;
        overflow-y: auto;
    }
    
    .mapa-filters-title {
        font-size: 1.5rem;
        font-weight: bold;
        color: #214e1b;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .mapa-filter-group {
        margin-bottom: 20px;
    }
    
    .mapa-filter-label {
        font-weight: 600;
        color: #214e1b;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
    }
    
    .mapa-filter-label i {
        color: #427a35;
        width: 16px;
    }
    
    .mapa-filter-select {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid rgba(66, 122, 53, 0.2);
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.9);
        color: #214e1b;
        font-size: 0.95rem;
        transition: all 0.3s ease;
        font-family: inherit;
    }
    
    .mapa-filter-select:focus {
        outline: none;
        border-color: #427a35;
        box-shadow: 0 0 0 3px rgba(66, 122, 53, 0.1);
    }
    
    .mapa-filter-select:hover {
        border-color: #427a35;
    }
    
    .mapa-filter-count {
        background: #427a35;
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: bold;
        text-align: center;
        margin-top: 5px;
        display: inline-block;
    }
    
    .mapa-filter-reset-btn {
        background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        justify-content: center;
        margin-top: 10px;
    }
    
    .mapa-filter-reset-btn:hover {
        background: linear-gradient(135deg, #b91c1c 0%, #991b1b 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);
    }
    
    .mapa-reports-list {
        max-height: 300px;
        overflow-y: auto;
        margin-top: 20px;
        border-top: 2px solid rgba(66, 122, 53, 0.1);
        padding-top: 20px;
    }
    
    .mapa-report-item {
        background: rgba(255, 255, 255, 0.8);
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 15px;
        border-left: 4px solid #427a35;
        transition: transform 0.2s ease;
        cursor: pointer;
    }
    
    .mapa-report-item:hover {
        transform: translateX(5px);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    
    .mapa-report-title {
        font-weight: bold;
        color: #214e1b;
        margin-bottom: 8px;
    }
    
    .mapa-report-meta {
        font-size: 0.85rem;
        color: #666;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .mapa-status-badge {
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: bold;
        text-transform: uppercase;
    }
    
    .mapa-status-pendiente, .mapa-status-activo { background-color: #fef2f2; color: #dc2626; }
    .mapa-status-proceso { background-color: #fefbf2; color: #d97706; }
    .mapa-status-resuelto, .mapa-status-cerrado { background-color: #f0fdf4; color: #16a34a; }
    
    @media (max-width: 1024px) {
        .mapa-container {
            grid-template-columns: 1fr;
            gap: 20px;
        }
        
        .mapa-filters-section {
            max-height: none;
        }
        
        #mapaDenuncias {
            height: 400px;
        }
    }
    
    @media (max-width: 768px) {
        .mapa-main-container {
            margin: 10px;
            padding: 20px;
        }
        
        .mapa-stats-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="mapa-main-container">
    <!-- Header -->
    <div class="mapa-header-section">
        <h1 class="text-4xl font-bold text-gray-800 mb-4">
            <i class="fas fa-map-marked-alt text-green-600 mr-3"></i>
            <?php if ($modoVista): ?>
                📍 Ubicación de la Denuncia
            <?php else: ?>
                Mapa de Denuncias Ambientales
            <?php endif; ?>
        </h1>
        <p class="text-gray-600 text-lg">Sistema integrado de visualización y filtrado de reportes ambientales</p>
    </div>

    <!-- Estadísticas -->
    <div class="mapa-stats-grid">
        <div class="mapa-stat-card">
            <div class="mapa-stat-number" id="mapaTotal"><?php echo $totalDenuncias; ?></div>
            <div class="text-lg">Total Denuncias</div>
        </div>
        <div class="mapa-stat-card">
            <div class="mapa-stat-number" id="mapaPendientes"><?php echo $denunciasPendientes; ?></div>
            <div class="text-lg">Pendientes</div>
        </div>
        <div class="mapa-stat-card">
            <div class="mapa-stat-number" id="mapaResueltos"><?php echo $denunciasResueltas; ?></div>
            <div class="text-lg">Resueltas</div>
        </div>
    </div>

    <!-- Contenedor principal -->
    <div class="mapa-container">
        <!-- Mapa -->
        <div class="mapa-map-section">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">
                <i class="fas fa-map mr-2"></i>
                Visualización Geográfica
            </h2>
            <div id="mapaDenuncias"></div>
        </div>

        <!-- Filtros y Lista -->
        <div class="mapa-filters-section">
            <div class="mapa-filters-title">
                <i class="fas fa-filter"></i>
                Filtros Avanzados
            </div>
            
            <!-- Filtro por Categoría -->
            <div class="mapa-filter-group">
                <label for="mapaTypeFilter" class="mapa-filter-label">
                    <i class="fas fa-layer-group"></i> Categoría
                </label>
                <select class="mapa-filter-select" id="mapaTypeFilter">
                    <option value="all">Todas las Categorías</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?php echo htmlspecialchars(strtolower($categoria['nombreCategoria'])); ?>">
                            <?php echo htmlspecialchars($categoria['nombreCategoria']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="mapa-filter-count" id="mapaTypeCount">0</span>
            </div>
            
            <!-- Filtro por Estado -->
            <div class="mapa-filter-group">
                <label for="mapaStatusFilter" class="mapa-filter-label">
                    <i class="fas fa-flag"></i> Estado
                </label>
                <select class="mapa-filter-select" id="mapaStatusFilter">
                    <option value="all">Todos los Estados</option>
                    <?php foreach ($estados as $estado): ?>
                        <option value="<?php echo htmlspecialchars(strtolower($estado)); ?>">
                            <?php echo htmlspecialchars($estado); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="mapa-filter-count" id="mapaStatusCount">0</span>
            </div>
            
            <!-- Filtro por Entidad -->
            <div class="mapa-filter-group">
                <label for="mapaEntityFilter" class="mapa-filter-label">
                    <i class="fas fa-building"></i> Entidad
                </label>
                <select class="mapa-filter-select" id="mapaEntityFilter">
                    <option value="all">Todas las Entidades</option>
                    <?php foreach ($entidades as $entidad): ?>
                        <?php if (!empty($entidad)): ?>
                        <option value="<?php echo htmlspecialchars($entidad); ?>">
                            <?php echo htmlspecialchars($entidad); ?>
                        </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <span class="mapa-filter-count" id="mapaEntityCount">0</span>
            </div>
            
            <!-- Filtro por Año -->
            <div class="mapa-filter-group">
                <label for="mapaYearFilter" class="mapa-filter-label">
                    <i class="fas fa-calendar-alt"></i> Año
                </label>
                <select class="mapa-filter-select" id="mapaYearFilter">
                    <option value="all">Todos los Años</option>
                    <?php foreach ($años as $año): ?>
                        <option value="<?php echo $año; ?>">
                            <?php echo $año; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="mapa-filter-count" id="mapaYearCount">0</span>
            </div>
            
            <!-- Filtros de Fecha -->
            <div class="mapa-filter-group">
                <label for="mapaDateFromFilter" class="mapa-filter-label">
                    <i class="fas fa-calendar"></i> Desde
                </label>
                <input type="date" class="mapa-filter-select" id="mapaDateFromFilter">
            </div>
            
            <div class="mapa-filter-group">
                <label for="mapaDateToFilter" class="mapa-filter-label">
                    <i class="fas fa-calendar"></i> Hasta
                </label>
                <input type="date" class="mapa-filter-select" id="mapaDateToFilter">
            </div>
            
            <!-- Botón Reset -->
            <button class="mapa-filter-reset-btn" id="mapaResetFilters">
                <i class="fas fa-times"></i> Limpiar Filtros
            </button>
            
            <!-- Lista de reportes -->
            <div class="mapa-reports-list" id="mapaReportsList">
                <!-- Los reportes se cargarán aquí dinámicamente -->
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // Esperar a que el DOM esté cargado
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Iniciando mapa de denuncias integrado...');
        
        // Datos desde PHP
        const mapaReports = <?php echo $reportesJs; ?>;
        
        console.log('Datos cargados:', mapaReports);
        console.log('Total reportes:', mapaReports.length);

        // Inicializar mapa
        <?php if ($modoVista && $latEspecifica && $lngEspecifica): ?>
            // Modo vista: centrar en denuncia específica
            const mapaMap = L.map('mapaDenuncias').setView([<?php echo $latEspecifica; ?>, <?php echo $lngEspecifica; ?>], 16);
        <?php else: ?>
            // Modo normal: vista general de Ecuador
            const mapaMap = L.map('mapaDenuncias').setView([-1.2, -78.5], 12);
        <?php endif; ?>
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxZoom: 19
        }).addTo(mapaMap);

        // Grupo de marcadores
        const mapaMarkers = L.layerGroup().addTo(mapaMap);

        // Colores para categorías
        const mapaCategoryColors = {
            'ambiental': '#059669',
            'contaminación del agua': '#0284c7',
            'contaminación del aire': '#6b7280', 
            'residuos sólidos': '#dc2626',
            'ruido': '#ea580c',
            'deforestación': '#65a30d',
            'fauna': '#c2410c',
            'general': '#16a34a'
        };

        function getMapaMarkerColor(report) {
            return mapaCategoryColors[report.type] || '#16a34a';
        }

        // Función para actualizar marcadores
        function updateMapaMarkers(filteredReports) {
            mapaMarkers.clearLayers();
            
            let bounds = [];
            
            filteredReports.forEach(function(report) {
                if (report.lat && report.lng) {
                    bounds.push([report.lat, report.lng]);
                    
                    // Verificar si es la denuncia específica en modo vista
                    <?php if ($modoVista && $denunciaEspecifica): ?>
                        const esdenunciaDestacada = report.idDenuncia == <?php echo $denunciaEspecifica; ?>;
                    <?php else: ?>
                        const esdenunciaDestacada = false;
                    <?php endif; ?>
                    
                    const markerIcon = L.divIcon({
                        className: 'custom-marker',
                        html: `<div style="
                            background-color: ${esdenunciaDestacada ? '#ff6b35' : getMapaMarkerColor(report)};
                            border: 3px solid ${esdenunciaDestacada ? '#ff6b35' : 'white'};
                            border-radius: 50%;
                            width: ${esdenunciaDestacada ? '35px' : '25px'};
                            height: ${esdenunciaDestacada ? '35px' : '25px'};
                            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
                            animation: ${esdenunciaDestacada ? 'destacar 2s infinite' : 'pulse 2s infinite'};
                        "></div>
                        <style>
                            @keyframes pulse {
                                0% { transform: scale(1); }
                                50% { transform: scale(1.1); }
                                100% { transform: scale(1); }
                            }
                            @keyframes destacar {
                                0% { transform: scale(1); box-shadow: 0 2px 8px rgba(255,107,53,0.5); }
                                50% { transform: scale(1.2); box-shadow: 0 4px 16px rgba(255,107,53,0.8); }
                                100% { transform: scale(1); box-shadow: 0 2px 8px rgba(255,107,53,0.5); }
                            }
                        </style>`,
                        iconSize: esdenunciaDestacada ? [35, 35] : [25, 25],
                        iconAnchor: esdenunciaDestacada ? [17.5, 17.5] : [12.5, 12.5],
                        popupAnchor: esdenunciaDestacada ? [0, -17.5] : [0, -12.5]
                    });

                    const marker = L.marker([report.lat, report.lng], { icon: markerIcon })
                        .bindPopup(`
                            <div style="max-width: 320px; font-family: Arial, sans-serif;">
                                <h4 style="margin: 0 0 12px 0; color: #1f2937; font-size: 16px; font-weight: bold; border-bottom: 2px solid ${esdenunciaDestacada ? '#ff6b35' : getMapaMarkerColor(report)}; padding-bottom: 8px;">
                                    ${esdenunciaDestacada ? '📍 ' : ''}${report.titulo}
                                </h4>
                                ${esdenunciaDestacada ? '<div style="background-color: #fff7ed; border-left: 4px solid #ff6b35; padding: 8px; margin-bottom: 12px; border-radius: 4px;"><strong>📌 Denuncia Seleccionada</strong></div>' : ''}
                                <div style="margin-bottom: 8px; display: flex; justify-content: space-between;">
                                    <strong>Código:</strong> 
                                    <span style="color: #4b5563;">${report.id}</span>
                                </div>
                                <div style="margin-bottom: 8px; display: flex; justify-content: space-between;">
                                    <strong>Categoría:</strong> 
                                    <span style="color: ${esdenunciaDestacada ? '#ff6b35' : getMapaMarkerColor(report)}; font-weight: bold;">
                                        ${report.type.charAt(0).toUpperCase() + report.type.slice(1)}
                                    </span>
                                </div>
                                <div style="margin-bottom: 8px; display: flex; justify-content: space-between;">
                                    <strong>Estado:</strong> 
                                    <span style="
                                        padding: 3px 8px; 
                                        border-radius: 12px; 
                                        background-color: ${report.status === 'pendiente' || report.status === 'activo' ? '#fef2f2' : '#f0fdf4'}; 
                                        color: ${report.status === 'pendiente' || report.status === 'activo' ? '#dc2626' : '#16a34a'};
                                        font-size: 11px;
                                        font-weight: bold;
                                        text-transform: uppercase;
                                    ">
                                        ${report.status}
                                    </span>
                                </div>
                                <div style="margin-bottom: 8px;">
                                    <strong>Entidad:</strong> ${report.entidad}
                                </div>
                                <div style="margin-bottom: 8px;">
                                    <strong>Ubicación:</strong> ${report.location}
                                </div>
                                <div style="margin-bottom: 12px;">
                                    <strong>Fecha:</strong> ${report.date}
                                </div>
                                <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid #e5e7eb; background-color: #f9fafb; padding: 12px; border-radius: 8px;">
                                    <strong>Descripción:</strong><br>
                                    <span style="color: #6b7280; font-size: 14px; line-height: 1.4;">
                                        ${report.descripcion.length > 150 ? report.descripcion.substring(0, 150) + '...' : report.descripcion}
                                    </span>
                                </div>
                                <div style="margin-top: 8px; font-size: 11px; color: #9ca3af; text-align: center;">
                                    📍 ${report.lat.toFixed(6)}, ${report.lng.toFixed(6)}
                                </div>
                            </div>
                        `)
                        .addTo(mapaMarkers);
                        
                    // Si es modo vista y es la denuncia específica, abrir popup automáticamente
                    <?php if ($modoVista && $denunciaEspecifica): ?>
                        if (esdenunciaDestacada) {
                            setTimeout(() => {
                                marker.openPopup();
                            }, 500);
                        }
                    <?php endif; ?>
                }
            });

            // Ajustar vista si hay marcadores
            if (bounds.length > 0) {
                const group = new L.featureGroup();
                bounds.forEach(coord => {
                    L.marker(coord).addTo(group);
                });
                mapaMap.fitBounds(group.getBounds().pad(0.1));
            }
        }

        // Función para renderizar lista de reportes
        function renderMapaReportsList(filteredReports) {
            const reportsList = document.getElementById('mapaReportsList');
            
            if (filteredReports.length === 0) {
                reportsList.innerHTML = '<div style="text-align: center; color: #6b7280; padding: 20px;">No se encontraron denuncias con los filtros seleccionados.</div>';
                return;
            }
            
            reportsList.innerHTML = filteredReports.map(report => `
                <div class="mapa-report-item" onclick="focusOnMapaMarker(${report.lat}, ${report.lng})">
                    <div class="mapa-report-title">${report.titulo}</div>
                    <div class="mapa-report-meta">
                        <span class="mapa-status-badge mapa-status-${report.status}">${report.status}</span>
                        <span><i class="fas fa-map-marker-alt"></i> ${report.location}</span>
                        <span><i class="fas fa-calendar"></i> ${report.date}</span>
                    </div>
                </div>
            `).join('');
        }

        // Función para enfocar en un marcador
        function focusOnMapaMarker(lat, lng) {
            mapaMap.setView([lat, lng], 15);
        }
        
        // Hacer disponible globalmente
        window.focusOnMapaMarker = focusOnMapaMarker;

        // Función de filtrado
        function filterMapaReports() {
            const typeFilter = document.getElementById('mapaTypeFilter').value;
            const statusFilter = document.getElementById('mapaStatusFilter').value;
            const entityFilter = document.getElementById('mapaEntityFilter').value;
            const yearFilter = document.getElementById('mapaYearFilter').value;
            const dateFromFilter = document.getElementById('mapaDateFromFilter').value;
            const dateToFilter = document.getElementById('mapaDateToFilter').value;

            const filteredReports = mapaReports.filter(report => {
                const matchesType = typeFilter === 'all' || report.type === typeFilter;
                const matchesStatus = statusFilter === 'all' || report.status === statusFilter;
                const matchesEntity = entityFilter === 'all' || report.entidad === entityFilter;
                const matchesYear = yearFilter === 'all' || report.year === yearFilter;
                
                let matchesDateRange = true;
                if (dateFromFilter || dateToFilter) {
                    const reportDate = new Date(report.date);
                    if (dateFromFilter) {
                        const fromDate = new Date(dateFromFilter);
                        matchesDateRange = matchesDateRange && reportDate >= fromDate;
                    }
                    if (dateToFilter) {
                        const toDate = new Date(dateToFilter);
                        matchesDateRange = matchesDateRange && reportDate <= toDate;
                    }
                }
                
                return matchesType && matchesStatus && matchesEntity && matchesYear && matchesDateRange;
            });

            updateMapaMarkers(filteredReports);
            renderMapaReportsList(filteredReports);
            updateMapaFilterCounts(filteredReports);
            updateMapaStats(filteredReports);
        }

        // Función para actualizar contadores
        function updateMapaFilterCounts(filteredReports) {
            document.getElementById('mapaTypeCount').textContent = filteredReports.length;
            document.getElementById('mapaStatusCount').textContent = filteredReports.length;
            document.getElementById('mapaEntityCount').textContent = filteredReports.length;
            document.getElementById('mapaYearCount').textContent = filteredReports.length;
        }

        // Función para actualizar estadísticas
        function updateMapaStats(filteredReports) {
            const total = filteredReports.length;
            const pendientes = filteredReports.filter(r => r.status === 'pendiente' || r.status === 'activo').length;
            const resueltos = filteredReports.filter(r => r.status === 'resuelto' || r.status === 'cerrado').length;
            
            document.getElementById('mapaTotal').textContent = total;
            document.getElementById('mapaPendientes').textContent = pendientes;
            document.getElementById('mapaResueltos').textContent = resueltos;
        }

        // Función para resetear filtros
        function resetMapaFilters() {
            document.getElementById('mapaTypeFilter').value = 'all';
            document.getElementById('mapaStatusFilter').value = 'all';
            document.getElementById('mapaEntityFilter').value = 'all';
            document.getElementById('mapaYearFilter').value = 'all';
            document.getElementById('mapaDateFromFilter').value = '';
            document.getElementById('mapaDateToFilter').value = '';
            
            filterMapaReports();
        }

        // Event listeners
        document.getElementById('mapaTypeFilter').addEventListener('change', filterMapaReports);
        document.getElementById('mapaStatusFilter').addEventListener('change', filterMapaReports);
        document.getElementById('mapaEntityFilter').addEventListener('change', filterMapaReports);
        document.getElementById('mapaYearFilter').addEventListener('change', filterMapaReports);
        document.getElementById('mapaDateFromFilter').addEventListener('change', filterMapaReports);
        document.getElementById('mapaDateToFilter').addEventListener('change', filterMapaReports);
        document.getElementById('mapaResetFilters').addEventListener('click', resetMapaFilters);

        // Inicializar
        updateMapaMarkers(mapaReports);
        renderMapaReportsList(mapaReports);
        updateMapaFilterCounts(mapaReports);
        updateMapaStats(mapaReports);

        console.log('Mapa integrado inicializado correctamente');
    });
</script>

<?php
$content = ob_get_clean();
include 'Master.php';
?>
