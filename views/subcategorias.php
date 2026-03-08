<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}
$pageTitle = 'Subcategorías de Denuncias';

// Verificar autorización
if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

require_once BASE_PATH . 'controllers/SubcategoriasDenunciasController.php';
require_once BASE_PATH . 'controllers/CategoriasDenunciasController.php';

// Paginación
require_once BASE_PATH . 'utils/PaginationHelper.php';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$itemsPerPage = 10;

$controller = new SubcategoriasDenunciasController();
$totalItems = $controller->getTotalCount($search);
$pagination = PaginationHelper::paginate($totalItems, $page, $itemsPerPage);

$subcategorias = $controller->getPaginated($itemsPerPage, $pagination['offset'], $search);
$categoriasController = new CategoriasDenunciasController();
$categoriasController = new CategoriasDenunciasController();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['crear'])) {
        $data = [
            'idCategoria' => intval($_POST['idCategoria']),
            'nombreSubcategoria' => trim($_POST['nombre']),
            'estado' => 'A'
        ];
        $resultado = $controller->crear($data);
        if ($resultado) {
            echo "<script>window.location.href='subcategorias.php?success=1&message=" . urlencode('Subcategoría creada correctamente') . "';</script>";
            exit;
        } else {
            echo "<script>showToast('Error al crear la subcategoría', 'error');</script>";
        }
    } elseif (isset($_POST['editar'])) {
        $id = intval($_POST['id']);
        $data = [
            'idCategoria' => intval($_POST['idCategoria']),
            'nombreSubcategoria' => trim($_POST['nombre'])
        ];
        $resultado = $controller->actualizar($id, $data);
        if ($resultado) {
            echo "<script>window.location.href='subcategorias.php?success=1&message=" . urlencode('Subcategoría actualizada correctamente') . "';</script>";
            exit;
        } else {
            echo "<script>showToast('Error al actualizar la subcategoría', 'error');</script>";
        }
    } elseif (isset($_POST['eliminar'])) {
        $id = intval($_POST['id']);
        $resultado = $controller->eliminar($id);
        if ($resultado) {
            echo "<script>window.location.href='subcategorias.php?success=1&message=" . urlencode('Subcategoría eliminada correctamente') . "';</script>";
            exit;
        } else {
            echo "<script>showToast('Error al eliminar la subcategoría', 'error');</script>";
        }
    }
}

$categorias = $categoriasController->index();
ob_start();
?>

<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container mx-auto p-6 bg-white rounded-lg shadow-lg mt-6">
    <header class="text-center mb-6 bg-blue-900 rounded-3xl p-8">
        <h1 class="text-3xl text-yellow-100 font-bold"><i class="fas fa-list mr-2"></i> Subcategorías de Denuncias</h1>
        <p class="text-white text-base">Gestiona las subcategorías para clasificar específicamente las denuncias</p>
    </header>

    <!-- Formulario para crear nueva subcategoría -->
    <div class="bg-gray-50 p-6 rounded-lg mb-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-4">
            <i class="fas fa-plus-circle text-blue-600 mr-2"></i>Nueva Subcategoría
        </h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-gray-700 font-medium mb-2">Categoría *</label>
                <select name="idCategoria" required 
                        class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Seleccionar categoría</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?php echo $categoria['idCategoria']; ?>">
                            <?php echo htmlspecialchars($categoria['nombreCategoria']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-gray-700 font-medium mb-2">Nombre de la Subcategoría *</label>
                <input type="text" name="nombre" required 
                       class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                       placeholder="Ej: Contaminación del Agua">
            </div>
            <div>
                <button type="submit" name="crear" 
                        class="w-full bg-blue-500 text-white px-6 py-3 rounded-lg hover:bg-blue-600 transition-colors font-medium">
                    <i class="fas fa-save mr-2"></i>Crear Subcategoría
                </button>
            </div>
        </form>
    </div>

    <!-- Search Form -->
    <div class="bg-gray-50 p-4 rounded-lg mb-6">
        <form method="GET" action="subcategorias" class="search-form">
            <div class="flex flex-col sm:flex-row gap-4 items-center">
                <div class="flex-1">
                    <input 
                        type="text" 
                        name="search" 
                        value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                        placeholder="Buscar por nombre de subcategoría o categoría..." 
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
                            href="subcategorias" 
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

    <!-- Tabla de subcategorías -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Categoría</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subcategoría</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($subcategorias as $subcategoria): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($subcategoria['idSubcategoria']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($subcategoria['nombreCategoria'] ?? 'Sin categoría'); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <?php echo htmlspecialchars($subcategoria['nombreSubcategoria']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?php echo $subcategoria['estado'] === 'A' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo $subcategoria['estado'] === 'A' ? 'Activo' : 'Inactivo'; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="editarSubcategoria(<?php echo $subcategoria['idSubcategoria']; ?>, <?php echo $subcategoria['idCategoria']; ?>, '<?php echo htmlspecialchars($subcategoria['nombreSubcategoria']); ?>')"
                                        class="text-blue-600 hover:text-blue-900 mr-3">
                                    <i class="fas fa-edit"></i> Editar
                                </button>
                                <form method="POST" class="inline" onsubmit="return confirm('¿Está seguro de eliminar esta subcategoría?');">
                                    <input type="hidden" name="id" value="<?php echo $subcategoria['idSubcategoria']; ?>">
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

        <!-- Pagination Controls -->
        <?php if ($totalItems > $itemsPerPage): ?>
            <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                <?= PaginationHelper::renderPaginationControls($pagination, "subcategorias", $_GET) ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= PaginationHelper::getPaginationCSS() ?>

<!-- Modal para editar subcategoría -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white p-6 rounded-lg w-full max-w-md">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">
                <i class="fas fa-edit text-blue-600 mr-2"></i>Editar Subcategoría
            </h2>
            <button onclick="cerrarModal()" class="text-gray-500 hover:text-gray-700 text-2xl">×</button>
        </div>
        <form method="POST" id="editForm">
            <input type="hidden" name="id" id="editId">
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Categoría *</label>
                <select name="idCategoria" id="editCategoria" required 
                        class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Seleccionar categoría</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?php echo $categoria['idCategoria']; ?>">
                            <?php echo htmlspecialchars($categoria['nombreCategoria']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 font-medium mb-2">Nombre de la Subcategoría *</label>
                <input type="text" name="nombre" id="editNombre" required 
                       class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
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
function editarSubcategoria(id, idCategoria, nombre) {
    document.getElementById('editId').value = id;
    document.getElementById('editCategoria').value = idCategoria;
    document.getElementById('editNombre').value = nombre;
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
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>

