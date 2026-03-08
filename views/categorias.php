<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}

$pageTitle = 'Categorías de Denuncias';

require_once BASE_PATH . 'controllers/CategoriasDenunciasController.php';
$controller = new CategoriasDenunciasController();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['crear'])) {
        $data = [
            'nombreCategoria' => trim($_POST['nombre']),
            'descripcion' => trim($_POST['descripcion']),
            'estado' => 'A'
        ];
        $resultado = $controller->crear($data);
        if ($resultado) {
            echo "<script>
                window.location.href='categorias.php?success=1&message=" . urlencode('Categoría creada correctamente') . "';
            </script>";
            exit;
        } else {
            echo "<script>showToast('Error al crear la categoría', 'error');</script>";
        }
    } elseif (isset($_POST['editar'])) {
        $id = intval($_POST['id']);
        $data = [
            'nombreCategoria' => trim($_POST['nombre']),
            'descripcion' => trim($_POST['descripcion'])
        ];
        $resultado = $controller->actualizar($id, $data);
        if ($resultado) {
            echo "<script>
                window.location.href='categorias.php?success=1&message=" . urlencode('Categoría actualizada correctamente') . "';
            </script>";
            exit;
        } else {
            echo "<script>showToast('Error al actualizar la categoría', 'error');</script>";
        }
    } elseif (isset($_POST['eliminar'])) {
        $id = intval($_POST['id']);
        $resultado = $controller->eliminar($id);
        if ($resultado) {
            echo "<script>
                // Actualizar el menú lateral
                if (typeof refreshSidebarMenu === 'function') {
                    refreshSidebarMenu();
                }
                window.location.href='categorias.php?success=1&message=" . urlencode('Categoría eliminada correctamente') . "';
            </script>";
            exit;
        } else {
            echo "<script>showToast('Error al eliminar la categoría', 'error');</script>";
        }
    }
}

$categorias = $controller->index();
ob_start();
?>

<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container mx-auto p-6 bg-white rounded-lg shadow-lg mt-6">
    <header class="text-center mb-6 bg-green-900 rounded-3xl p-8">
        <h1 class="text-3xl text-yellow-100 font-bold"><i class="fas fa-tags mr-2"></i> Categorías de Denuncias</h1>
        <p class="text-white text-base">Gestiona las categorías para clasificar las denuncias ambientales</p>
    </header>

    <!-- Formulario para crear nueva categoría -->
    <div class="bg-gray-50 p-6 rounded-lg mb-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-4">
            <i class="fas fa-plus-circle text-green-600 mr-2"></i>Nueva Categoría
        </h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-gray-700 font-medium mb-2">Nombre de la Categoría *</label>
                <input type="text" name="nombre" required 
                       class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500"
                       placeholder="Ej: Contaminación Ambiental">
            </div>
            <div>
                <label class="block text-gray-700 font-medium mb-2">Descripción</label>
                <textarea name="descripcion" rows="1"
                          class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500"
                          placeholder="Descripción opcional"></textarea>
            </div>
            <div>
                <button type="submit" name="crear" 
                        class="w-full bg-green-500 text-white px-6 py-3 rounded-lg hover:bg-green-600 transition-colors font-medium">
                    <i class="fas fa-save mr-2"></i>Crear Categoría
                </button>
            </div>
        </form>
    </div>

    <!-- Header de tabla con botón exportar -->
    <div class="bg-white rounded-lg shadow mb-4 p-4">
        <div class="flex justify-between items-center">
            <h2 class="text-xl font-semibold text-gray-800">
                <i class="fas fa-list text-green-600 mr-2"></i>Listado de Categorías
            </h2>
            <?php if(isset($_SESSION['usuario']) && $_SESSION['usuario']['idRol'] == 1): ?>
                <button onclick="exportarCategoriasPDF()" 
                        class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors font-medium">
                    <i class="fas fa-file-pdf mr-2"></i>Exportar PDF
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tabla de categorías -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Descripción</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($categorias as $categoria): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($categoria['idCategoria']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($categoria['nombreCategoria']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?php echo htmlspecialchars($categoria['descripcion'] ?? '-'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?php echo $categoria['estado'] === 'A' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo $categoria['estado'] === 'A' ? 'Activo' : 'Inactivo'; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="editarCategoria(<?php echo $categoria['idCategoria']; ?>, '<?php echo htmlspecialchars($categoria['nombreCategoria']); ?>', '<?php echo htmlspecialchars($categoria['descripcion'] ?? ''); ?>')"
                                        class="text-blue-600 hover:text-blue-900 mr-3">
                                    <i class="fas fa-edit"></i> Editar
                                </button>
                                <form method="POST" class="inline" onsubmit="return confirm('¿Está seguro de eliminar esta categoría?');">
                                    <input type="hidden" name="id" value="<?php echo $categoria['idCategoria']; ?>">
                                    <button type="submit" name="eliminar" class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal para editar categoría -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white p-6 rounded-lg w-full max-w-md">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">
                <i class="fas fa-edit text-blue-600 mr-2"></i>Editar Categoría
            </h2>
            <button onclick="cerrarModal()" class="text-gray-500 hover:text-gray-700 text-2xl">×</button>
        </div>
        <form method="POST" id="editForm">
            <input type="hidden" name="id" id="editId">
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Nombre de la Categoría *</label>
                <input type="text" name="nombre" id="editNombre" required 
                       class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Descripción</label>
                <textarea name="descripcion" id="editDescripcion" rows="3"
                          class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="cerrarModal()" 
                        class="px-4 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-100">
                    Cancelar
                </button>
                <button type="submit" name="editar" 
                        class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                    <i class="fas fa-save mr-2"></i>Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editarCategoria(id, nombre, descripcion) {
    document.getElementById('editId').value = id;
    document.getElementById('editNombre').value = nombre;
    document.getElementById('editDescripcion').value = descripcion;
    document.getElementById('editModal').classList.remove('hidden');
}

function cerrarModal() {
    document.getElementById('editModal').classList.add('hidden');
}

// Cerrar modal al hacer clic fuera del contenido
document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarModal();
    }
});

// Cerrar modal con ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModal();
    }
});

// Función para exportar categorías a PDF
function exportarCategoriasPDF() {
    window.open('export_pdf.php?type=categorias', '_blank');
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>

