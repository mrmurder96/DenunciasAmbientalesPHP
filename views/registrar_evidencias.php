<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}

require_once BASE_PATH . 'utils/db.php';

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Registrar Evidencias';

// Obtener ID de denuncia desde parámetros
$denunciaId = isset($_GET['denuncia_id']) ? (int)$_GET['denuncia_id'] : 0;

// Verificar que la denuncia existe
if ($denunciaId > 0) {
    try {
        $denuncia = $db->get('denuncias', [
            '[>]categorias_denuncias' => ['categoria_id' => 'id'],
            '[>]subcategorias_denuncias' => ['subcategoria_id' => 'id']
        ], [
            'denuncias.id',
            'denuncias.titulo',
            'denuncias.descripcion',
            'denuncias.codigoSeguimiento',
            'categorias_denuncias.nombre(nombreCategoria)',
            'subcategorias_denuncias.nombre(nombreSubcategoria)'
        ], [
            'denuncias.id' => $denunciaId
        ]);
        
        if (!$denuncia) {
            header('Location: evidencias.php');
            exit();
        }
    } catch (Exception $e) {
        header('Location: evidencias.php');
        exit();
    }
}

ob_start();
?>

<div class="content-wrapper ml-64 p-8">
    <!-- Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-camera text-color3 mr-3"></i>Gestión de Evidencias
                </h1>
                <p class="text-gray-600">Sube nuevos archivos o asigna evidencias existentes a la denuncia</p>
            </div>
            <div class="flex space-x-2">
                <button onclick="mostrarModalAsignar()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-link mr-2"></i>Asignar Existentes
                </button>
                <a href="evidencias.php" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>Volver a Evidencias
                </a>
            </div>
        </div>
    </div>

    <?php if ($denunciaId > 0): ?>
    <!-- Información de la Denuncia -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">
            <i class="fas fa-file-alt text-color3 mr-2"></i>Información de la Denuncia
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Código de Seguimiento</label>
                <p class="text-lg font-mono font-semibold text-color3"><?php echo htmlspecialchars($denuncia['codigoSeguimiento']); ?></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Título</label>
                <p class="text-gray-900"><?php echo htmlspecialchars($denuncia['titulo']); ?></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Categoría</label>
                <p class="text-gray-900"><?php echo htmlspecialchars($denuncia['nombreCategoria']); ?></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Subcategoría</label>
                <p class="text-gray-900"><?php echo htmlspecialchars($denuncia['nombreSubcategoria']); ?></p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Formulario de Carga -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-6">
            <i class="fas fa-upload text-color3 mr-2"></i>Subir Evidencias
        </h3>
        
        <form id="evidenciasForm" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="denuncia_id" value="<?php echo $denunciaId; ?>">
            
            <!-- Área de drag and drop -->
            <div id="dropZone" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-color3 transition-colors cursor-pointer">
                <div class="space-y-4">
                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-400"></i>
                    <div>
                        <p class="text-lg text-gray-600">Arrastra y suelta tus archivos aquí</p>
                        <p class="text-sm text-gray-500">o haz clic para seleccionar archivos</p>
                    </div>
                    <div class="text-xs text-gray-400">
                        <p>Formatos permitidos: JPG, PNG, PDF, DOC, DOCX, MP4, AVI</p>
                        <p>Tamaño máximo por archivo: 10MB</p>
                    </div>
                </div>
                <input type="file" id="fileInput" name="evidencias[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.mp4,.avi" class="hidden">
            </div>

            <!-- Lista de archivos seleccionados -->
            <div id="fileList" class="hidden">
                <h4 class="text-md font-semibold text-gray-800 mb-4">Archivos Seleccionados</h4>
                <div id="selectedFiles" class="space-y-3">
                    <!-- Los archivos se agregarán dinámicamente -->
                </div>
            </div>

            <!-- Descripción general -->
            <div>
                <label for="descripcion" class="block text-sm font-medium text-gray-700 mb-2">
                    Descripción General (Opcional)
                </label>
                <textarea id="descripcion" 
                         name="descripcion" 
                         rows="3" 
                         class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-color3 focus:border-color3 resize-none"
                         placeholder="Describe brevemente las evidencias que estás subiendo..."></textarea>
            </div>

            <!-- Botones -->
            <div class="flex justify-end space-x-4">
                <button type="button" onclick="limpiarFormulario()" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                    <i class="fas fa-times mr-2"></i>Limpiar
                </button>
                <button type="submit" class="bg-color3 hover:bg-color2 text-white px-6 py-3 rounded-lg transition-colors">
                    <i class="fas fa-upload mr-2"></i>Subir Evidencias
                </button>
            </div>
        </form>
    </div>

    <!-- Evidencias Existentes -->
    <div class="bg-white rounded-lg shadow-md">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-folder-open text-color3 mr-2"></i>Evidencias Existentes
            </h3>
        </div>
        
        <div id="evidenciasExistentes" class="p-6">
            <!-- Loading -->
            <div id="loadingEvidencias" class="text-center py-8">
                <i class="fas fa-spinner fa-spin text-3xl text-color3 mb-4"></i>
                <p class="text-gray-500">Cargando evidencias...</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Progreso -->
<div id="progressModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800">Subiendo Evidencias</h3>
            </div>
            <div class="px-6 py-4">
                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between text-sm text-gray-600 mb-1">
                            <span>Progreso</span>
                            <span id="progressPercent">0%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div id="progressBar" class="bg-color3 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>
                    <div id="currentFile" class="text-sm text-gray-600">
                        Preparando archivos...
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let selectedFiles = [];
let denunciaId = <?php echo $denunciaId; ?>;

// Configurar drag and drop
const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('fileInput');

dropZone.addEventListener('click', () => fileInput.click());

dropZone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropZone.classList.add('border-color3', 'bg-blue-50');
});

dropZone.addEventListener('dragleave', (e) => {
    e.preventDefault();
    dropZone.classList.remove('border-color3', 'bg-blue-50');
});

dropZone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropZone.classList.remove('border-color3', 'bg-blue-50');
    handleFiles(e.dataTransfer.files);
});

fileInput.addEventListener('change', (e) => {
    handleFiles(e.target.files);
});

function handleFiles(files) {
    const allowedTypes = ['image/jpeg', 'image/png', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'video/mp4', 'video/avi'];
    const maxSize = 10 * 1024 * 1024; // 10MB

    Array.from(files).forEach(file => {
        if (!allowedTypes.includes(file.type)) {
            showToast(`El archivo ${file.name} no es un tipo permitido.`, 'error');
            return;
        }

        if (file.size > maxSize) {
            showToast(`El archivo ${file.name} excede el tamaño máximo de 10MB.`, 'error');
            return;
        }

        // Verificar si el archivo ya está en la lista
        if (selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
            alert(`El archivo ${file.name} ya está seleccionado.`);
            return;
        }

        selectedFiles.push(file);
    });

    renderFileList();
}

function renderFileList() {
    const fileList = document.getElementById('fileList');
    const selectedFilesDiv = document.getElementById('selectedFiles');

    if (selectedFiles.length === 0) {
        fileList.classList.add('hidden');
        return;
    }

    fileList.classList.remove('hidden');
    
    selectedFilesDiv.innerHTML = selectedFiles.map((file, index) => {
        const fileIcon = getFileIcon(file.type);
        const fileSize = formatFileSize(file.size);
        
        return `
            <div class="flex items-center justify-between p-3 border border-gray-200 rounded-lg bg-gray-50">
                <div class="flex items-center space-x-3">
                    <i class="${fileIcon} text-2xl text-color3"></i>
                    <div>
                        <p class="font-medium text-gray-900">${file.name}</p>
                        <p class="text-sm text-gray-500">${fileSize}</p>
                    </div>
                </div>
                <button type="button" onclick="removeFile(${index})" class="text-red-500 hover:text-red-700">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
    }).join('');
}

function removeFile(index) {
    selectedFiles.splice(index, 1);
    renderFileList();
}

function getFileIcon(type) {
    const icons = {
        'image/jpeg': 'fas fa-image',
        'image/png': 'fas fa-image',
        'application/pdf': 'fas fa-file-pdf',
        'application/msword': 'fas fa-file-word',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document': 'fas fa-file-word',
        'video/mp4': 'fas fa-file-video',
        'video/avi': 'fas fa-file-video'
    };
    return icons[type] || 'fas fa-file';
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function limpiarFormulario() {
    selectedFiles = [];
    document.getElementById('descripcion').value = '';
    fileInput.value = '';
    renderFileList();
}

// Manejar envío del formulario
document.getElementById('evidenciasForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (selectedFiles.length === 0) {
        alert('Por favor selecciona al menos un archivo.');
        return;
    }
    
    subirEvidencias();
});

function subirEvidencias() {
    const formData = new FormData();
    formData.append('denuncia_id', denunciaId);
    formData.append('descripcion', document.getElementById('descripcion').value);
    
    selectedFiles.forEach(file => {
        formData.append('evidencias[]', file);
    });
    
    // Mostrar modal de progreso
    document.getElementById('progressModal').classList.remove('hidden');
    
    const xhr = new XMLHttpRequest();
    
    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable) {
            const percentComplete = (e.loaded / e.total) * 100;
            document.getElementById('progressBar').style.width = percentComplete + '%';
            document.getElementById('progressPercent').textContent = Math.round(percentComplete) + '%';
        }
    });
    
    xhr.addEventListener('load', function() {
        document.getElementById('progressModal').classList.add('hidden');
        
        try {
            const response = JSON.parse(xhr.responseText);
            if (response.success) {
                showToast('Evidencias subidas exitosamente', 'success');
                limpiarFormulario();
                cargarEvidenciasExistentes();
            } else {
                showToast('Error: ' + (response.message || 'Error desconocido'), 'error');
            }
        } catch (e) {
            showToast('Error al procesar la respuesta del servidor', 'error');
        }
    });
    
    xhr.addEventListener('error', function() {
        document.getElementById('progressModal').classList.add('hidden');
        showToast('Error de conexión al subir los archivos', 'error');
    });
    
    // Usar la API corregida en lugar del controlador directo
    xhr.open('POST', '/Integrador/api/v1/denuncias/evidencias');
    xhr.send(formData);
}

function cargarEvidenciasExistentes() {
    if (denunciaId === 0) {
        document.getElementById('loadingEvidencias').innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-info-circle text-3xl text-gray-300 mb-4"></i>
                <p class="text-gray-500">Selecciona una denuncia para ver sus evidencias</p>
            </div>
        `;
        return;
    }
    
    // Usar la API para obtener evidencias
    fetch(`/Integrador/api/v1/denuncias/${denunciaId}/evidencias`, {
        headers: {
            'Authorization': `Bearer ${getAuthToken()}`
        }
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderEvidenciasExistentes(data.data);
            } else {
                document.getElementById('evidenciasExistentes').innerHTML = `
                    <div class="text-center py-8">
                        <i class="fas fa-exclamation-triangle text-3xl text-red-300 mb-4"></i>
                        <p class="text-red-500">Error al cargar las evidencias</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('evidenciasExistentes').innerHTML = `
                <div class="text-center py-8">
                    <i class="fas fa-exclamation-triangle text-3xl text-red-300 mb-4"></i>
                    <p class="text-red-500">Error de conexión</p>
                </div>
            `;
        });
}

function renderEvidenciasExistentes(evidencias) {
    const container = document.getElementById('evidenciasExistentes');
    
    if (evidencias.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-folder-open text-4xl text-gray-300 mb-4"></i>
                <p class="text-gray-500">No hay evidencias registradas para esta denuncia</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            ${evidencias.map(evidencia => {
                const fileIcon = getFileIcon(evidencia.tipoEvidencia || evidencia.tipoArchivo);
                const fileSize = evidencia.tamanoArchivo ? formatFileSize(evidencia.tamanoArchivo) : 'N/A';
                return `
                    <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                        <div class="text-center">
                            <i class="${fileIcon} text-3xl text-color3 mb-3"></i>
                            <h4 class="font-medium text-gray-900 mb-2">${evidencia.nombreArchivo || evidencia.nombre}</h4>
                            <p class="text-sm text-gray-500 mb-3">${fileSize}</p>
                            <p class="text-xs text-gray-400 mb-3">${evidencia.fechaSubida || evidencia.fecha}</p>
                            <div class="flex justify-center space-x-2">
                                <a href="/Integrador${evidencia.rutaArchivo || evidencia.url}" 
                                   target="_blank"
                                   class="bg-color3 hover:bg-color2 text-white px-3 py-1 rounded text-sm">
                                    <i class="fas fa-eye mr-1"></i>Ver
                                </a>
                                <button onclick="eliminarEvidencia(${evidencia.idEvidencia || evidencia.id})" 
                                        class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm">
                                    <i class="fas fa-trash mr-1"></i>Eliminar
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('')}
        </div>
    `;
}

function eliminarEvidencia(id) {
    if (confirm('¿Estás seguro de que deseas eliminar esta evidencia?')) {
        fetch(`/Integrador/api/v1/denuncias/${denunciaId}/evidencias/${id}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${getAuthToken()}`
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                cargarEvidenciasExistentes();
                showToast('Evidencia eliminada exitosamente', 'success');
            } else {
                showToast('Error al eliminar la evidencia: ' + (data.message || 'Error desconocido'), 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Error de conexión', 'error');
        });
    }
}

function getAuthToken() {
    // Obtener token de la sesión PHP o localStorage
    return localStorage.getItem('authToken') || '<?php echo isset($_SESSION["token"]) ? $_SESSION["token"] : ""; ?>';
}

function showToast(message, type = 'info') {
    // Crear toast notification
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 transition-all duration-300 ${
        type === 'success' ? 'bg-green-500' : 
        type === 'error' ? 'bg-red-500' : 'bg-blue-500'
    }`;
    toast.innerHTML = `
        <div class="flex items-center">
            <i class="fas ${
                type === 'success' ? 'fa-check-circle' : 
                type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'
            } mr-2"></i>
            ${message}
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Auto-remover después de 3 segundos
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => document.body.removeChild(toast), 300);
    }, 3000);
}

// Cargar evidencias existentes al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    cargarEvidenciasExistentes();
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>