<?php
session_start();
include_once '../utils/db.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Log de Evidencias';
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

<?php include 'Master.php'; ?>

<div class="content-wrapper ml-64 p-8">
    <!-- Header -->
    <div class="mb-8">
        <div class="flex flex-col md:flex-row md:justify-between md:items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-file-alt text-color3 mr-3"></i>Log de Evidencias
                </h1>
                <p class="text-gray-600">Registro de actividades y cambios en evidencias</p>
            </div>
            <div class="mt-4 md:mt-0">
                <button onclick="clearLog()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-trash mr-2"></i>Limpiar Log
                </button>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Filtros</h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Fecha Desde</label>
                <input type="date" id="fechaDesde" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-color3 focus:border-color3">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Fecha Hasta</label>
                <input type="date" id="fechaHasta" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-color3 focus:border-color3">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Acción</label>
                <select id="tipoAccion" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-color3 focus:border-color3">
                    <option value="">Todas</option>
                    <option value="UPLOAD">Carga</option>
                    <option value="DELETE">Eliminación</option>
                    <option value="VIEW">Visualización</option>
                    <option value="ERROR">Error</option>
                </select>
            </div>
            <div class="flex items-end">
                <button onclick="filtrarLog()" class="w-full bg-color3 hover:bg-color2 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-filter mr-2"></i>Filtrar
                </button>
            </div>
        </div>
    </div>

    <!-- Tabla de Log -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-list mr-2"></i>Entradas del Log
            </h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Fecha y Hora
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Acción
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Usuario
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Denuncia
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Archivo
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Detalles
                        </th>
                    </tr>
                </thead>
                <tbody id="logTableBody" class="bg-white divide-y divide-gray-200">
                    <!-- Loading -->
                    <tr id="loadingRow">
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-spinner fa-spin text-3xl text-color3 mb-4"></i>
                                <p class="text-gray-500">Cargando entradas del log...</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
            <div class="flex-1 flex justify-between sm:hidden">
                <button onclick="previousPage()" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                    Anterior
                </button>
                <button onclick="nextPage()" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                    Siguiente
                </button>
            </div>
            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm text-gray-700">
                        Mostrando
                        <span class="font-medium" id="showingFrom">1</span>
                        a
                        <span class="font-medium" id="showingTo">10</span>
                        de
                        <span class="font-medium" id="totalRecords">0</span>
                        entradas
                    </p>
                </div>
                <div>
                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                        <button onclick="previousPage()" class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                            <span class="sr-only">Anterior</span>
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <div id="paginationNumbers"></div>
                        <button onclick="nextPage()" class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                            <span class="sr-only">Siguiente</span>
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Detalles -->
<div id="detallesModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-96 overflow-y-auto">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-gray-800">Detalles del Log</h3>
                    <button onclick="cerrarDetalles()" class="text-gray-400 hover:text-gray-600">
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
let currentPage = 1;
let totalPages = 1;
let filtros = {};

// Cargar log al inicio
document.addEventListener('DOMContentLoaded', function() {
    cargarLog();
});

function cargarLog(page = 1) {
    currentPage = page;
    
    const params = new URLSearchParams({
        page: page,
        ...filtros
    });
    
    fetch(`../controllers/EvidenciasController.php?action=getLog&${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderizarLog(data.entries);
                actualizarPaginacion(data.pagination);
            } else {
                mostrarError('Error al cargar el log');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            mostrarError('Error de conexión');
        });
}

function renderizarLog(entries) {
    const tbody = document.getElementById('logTableBody');
    
    if (entries.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="px-6 py-12 text-center">
                    <div class="flex flex-col items-center">
                        <i class="fas fa-inbox text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">No hay entradas en el log</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = entries.map(entry => {
        const tipoClass = {
            'UPLOAD': 'bg-green-100 text-green-800',
            'DELETE': 'bg-red-100 text-red-800',
            'VIEW': 'bg-blue-100 text-blue-800',
            'ERROR': 'bg-red-100 text-red-800'
        };
        
        const tipoIcon = {
            'UPLOAD': 'fas fa-upload',
            'DELETE': 'fas fa-trash',
            'VIEW': 'fas fa-eye',
            'ERROR': 'fas fa-exclamation-triangle'
        };
        
        return `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${new Date(entry.fecha).toLocaleString()}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${tipoClass[entry.accion] || 'bg-gray-100 text-gray-800'}">
                        <i class="${tipoIcon[entry.accion] || 'fas fa-info'} mr-1"></i>
                        ${entry.accion}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${entry.usuario || 'Sistema'}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${entry.denunciaId ? `#${entry.denunciaId}` : '-'}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    ${entry.archivo ? entry.archivo.substring(0, 30) + (entry.archivo.length > 30 ? '...' : '') : '-'}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    ${entry.detalles ? 
                        `<button onclick="mostrarDetalles('${entry.id}')" class="text-color3 hover:text-color2">
                            <i class="fas fa-eye mr-1"></i>Ver
                        </button>` : '-'
                    }
                </td>
            </tr>
        `;
    }).join('');
}

function filtrarLog() {
    filtros = {
        fechaDesde: document.getElementById('fechaDesde').value,
        fechaHasta: document.getElementById('fechaHasta').value,
        tipoAccion: document.getElementById('tipoAccion').value
    };
    
    // Remover filtros vacíos
    Object.keys(filtros).forEach(key => {
        if (!filtros[key]) {
            delete filtros[key];
        }
    });
    
    cargarLog(1);
}

function clearLog() {
    if (confirm('¿Estás seguro de que deseas limpiar todo el log? Esta acción no se puede deshacer.')) {
        fetch('../controllers/EvidenciasController.php?action=clearLog', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cargarLog();
                alert('Log limpiado exitosamente');
            } else {
                alert('Error al limpiar el log');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error de conexión');
        });
    }
}

function mostrarDetalles(entryId) {
    fetch(`../controllers/EvidenciasController.php?action=getLogDetails&id=${entryId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const detalles = data.details;
                document.getElementById('detallesContenido').innerHTML = `
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Fecha y Hora</label>
                            <p class="text-sm text-gray-900">${new Date(detalles.fecha).toLocaleString()}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Acción</label>
                            <p class="text-sm text-gray-900">${detalles.accion}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Usuario</label>
                            <p class="text-sm text-gray-900">${detalles.usuario || 'Sistema'}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">IP</label>
                            <p class="text-sm text-gray-900">${detalles.ip || 'N/A'}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Detalles</label>
                            <pre class="text-sm text-gray-900 bg-gray-50 p-3 rounded border whitespace-pre-wrap">${detalles.detalles}</pre>
                        </div>
                    </div>
                `;
                document.getElementById('detallesModal').classList.remove('hidden');
            } else {
                alert('Error al cargar los detalles');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error de conexión');
        });
}

function cerrarDetalles() {
    document.getElementById('detallesModal').classList.add('hidden');
}

function actualizarPaginacion(pagination) {
    totalPages = pagination.totalPages;
    
    document.getElementById('showingFrom').textContent = pagination.from;
    document.getElementById('showingTo').textContent = pagination.to;
    document.getElementById('totalRecords').textContent = pagination.total;
    
    // Generar números de página
    const paginationNumbers = document.getElementById('paginationNumbers');
    let html = '';
    
    for (let i = 1; i <= totalPages; i++) {
        if (i === currentPage) {
            html += `<span class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-color3 text-sm font-medium text-white">${i}</span>`;
        } else {
            html += `<button onclick="cargarLog(${i})" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">${i}</button>`;
        }
    }
    
    paginationNumbers.innerHTML = html;
}

function previousPage() {
    if (currentPage > 1) {
        cargarLog(currentPage - 1);
    }
}

function nextPage() {
    if (currentPage < totalPages) {
        cargarLog(currentPage + 1);
    }
}

function mostrarError(mensaje) {
    const tbody = document.getElementById('logTableBody');
    tbody.innerHTML = `
        <tr>
            <td colspan="6" class="px-6 py-12 text-center">
                <div class="flex flex-col items-center">
                    <i class="fas fa-exclamation-triangle text-4xl text-red-300 mb-4"></i>
                    <p class="text-red-500">${mensaje}</p>
                </div>
            </td>
        </tr>
    `;
}

// Cerrar modal al hacer clic fuera
document.getElementById('detallesModal').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarDetalles();
    }
});
</script>

</body>
</html>