<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}

$pageTitle = 'Gestión de Roles';

require_once BASE_PATH . 'utils/db.php';
require_once BASE_PATH . 'controllers/RolesController.php';

// Paginación
require_once BASE_PATH . 'utils/PaginationHelper.php';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$itemsPerPage = 10;

$controller = new RolesController();
$totalItems = $controller->getTotalCount($search);
$pagination = PaginationHelper::paginate($totalItems, $page, $itemsPerPage);

$roles = $controller->getPaginated($itemsPerPage, $pagination['offset'], $search);

$db = getDB();

// Obtener todos los menús para el modal de permisos
$menus = $db->select('menu', ['idMenu', 'nombreMenu'], ['ORDER' => 'nombreMenu']);

ob_start();
?>

<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    .modal-container {
        max-height: 90vh;
        overflow-y: auto;
    }
    .permissions-grid {
        max-height: 60vh;
        overflow-y: auto;
    }
    .checkbox-item {
        background: #f8f9fa;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px;
        margin: 4px 0;
        transition: all 0.3s ease;
    }
    .checkbox-item:hover {
        background: #e2e8f0;
        transform: translateY(-1px);
    }
    .checkbox-item input[type="checkbox"]:checked + label {
        color: #059669;
        font-weight: 600;
    }
    .bg-gradient-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    .card-shadow {
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    }
    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
    }
    .table-header {
        background: linear-gradient(90deg, #f8fafc 0%, #e2e8f0 100%);
    }
</style>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header Section -->
        <div class="bg-gradient-header rounded-2xl p-8 mb-8 text-white card-shadow">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-4xl font-bold mb-2">
                        <i class="fas fa-users-cog mr-3"></i>
                        Gestión de Roles
                    </h1>
                    <p class="text-blue-100 text-lg">Administra roles y permisos del sistema</p>
                </div>
                <button onclick="abrirModalCrear()" 
                        class="btn-primary text-white font-bold py-3 px-6 rounded-xl transition duration-300 ease-in-out transform hover:scale-105 shadow-lg">
                    <i class="fas fa-plus mr-2"></i>Crear Rol
                </button>
            </div>
        </div>

        <!-- Main Content -->
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            <!-- Table Header -->
            <div class="table-header px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-semibold text-gray-800">Lista de Roles</h2>
                <p class="text-gray-600 mt-1">Administra los roles y sus permisos asociados</p>
            </div>

            <!-- Search Form -->
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <form method="GET" action="roles" class="search-form">
                    <div class="flex flex-col sm:flex-row gap-4 items-center">
                        <div class="flex-1">
                            <input 
                                type="text" 
                                name="search" 
                                value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                                placeholder="Buscar por nombre o descripción del rol..." 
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
                                    href="roles" 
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

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <i class="fas fa-hashtag mr-2"></i>ID
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <i class="fas fa-user-tag mr-2"></i>Nombre del Rol
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <i class="fas fa-toggle-on mr-2"></i>Estado
                            </th>
                            <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <i class="fas fa-cogs mr-2"></i>Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($roles as $index => $rol): ?>
                        <tr class="hover:bg-blue-50 transition-all duration-200 <?= $index % 2 == 0 ? 'bg-white' : 'bg-gray-50' ?>">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-8 w-8 bg-blue-100 rounded-full flex items-center justify-center">
                                        <span class="text-blue-600 font-medium"><?= htmlspecialchars($rol['idRol']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="ml-0">
                                        <div class="text-sm font-medium text-gray-900 flex items-center">
                                            <i class="fas fa-user-shield mr-2 text-blue-500"></i>
                                            <?= htmlspecialchars($rol['nombreRol']) ?>
                                        </div>
                                        <div class="text-sm text-gray-500">Rol del sistema</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($rol['estado'] == 'A'): ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 shadow-sm">
                                        <i class="fas fa-check-circle mr-1"></i>Activo
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 shadow-sm">
                                        <i class="fas fa-times-circle mr-1"></i>Inactivo
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex justify-center space-x-2">
                                    <!-- Botón Editar (redirige a la nueva vista con permisos) -->
                                    <a href="editar_rol_permisos.php?id=<?= $rol['idRol'] ?>" 
                                       class="bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-500 hover:to-yellow-600 text-white font-bold py-2 px-3 rounded-lg text-sm transition-all duration-300 transform hover:scale-105 shadow-md hover:shadow-lg flex items-center justify-center"
                                       title="Editar rol y permisos">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    
                                    <!-- Botón Activar/Desactivar -->
                                    <?php if ($rol['estado'] == 'A'): ?>
                                        <button onclick="desactivarRol(<?= $rol['idRol'] ?>)" 
                                                class="bg-gradient-to-r from-orange-400 to-orange-500 hover:from-orange-500 hover:to-orange-600 text-white font-bold py-2 px-3 rounded-lg text-sm transition-all duration-300 transform hover:scale-105 shadow-md hover:shadow-lg"
                                                title="Desactivar rol">
                                            <i class="fas fa-pause"></i>
                                        </button>
                                    <?php else: ?>
                                        <button onclick="activarRol(<?= $rol['idRol'] ?>)" 
                                                class="bg-gradient-to-r from-green-400 to-green-500 hover:from-green-500 hover:to-green-600 text-white font-bold py-2 px-3 rounded-lg text-sm transition-all duration-300 transform hover:scale-105 shadow-md hover:shadow-lg"
                                                title="Activar rol">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <!-- Botón Eliminar (solo si no es Administrador) -->
                                    <?php if (strtolower($rol['nombreRol']) !== 'administrador'): ?>
                                        <button onclick="eliminarRol(<?= $rol['idRol'] ?>)" 
                                                class="bg-gradient-to-r from-red-400 to-red-500 hover:from-red-500 hover:to-red-600 text-white font-bold py-2 px-3 rounded-lg text-sm transition-all duration-300 transform hover:scale-105 shadow-md hover:shadow-lg"
                                                title="Eliminar rol">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="bg-gray-300 text-gray-500 font-bold py-2 px-3 rounded-lg text-sm cursor-not-allowed"
                                              title="No se puede eliminar el rol administrador">
                                            <i class="fas fa-shield-alt"></i>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($roles)): ?>
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <i class="fas fa-users-slash text-6xl text-gray-300 mb-4"></i>
                                    <h3 class="text-lg font-medium text-gray-900 mb-2">No hay roles registrados</h3>
                                    <p class="text-gray-500 mb-4">Comienza creando tu primer rol del sistema</p>
                                    <button onclick="abrirModalCrear()" 
                                            class="btn-primary text-white font-bold py-2 px-4 rounded-lg transition duration-300">
                                        <i class="fas fa-plus mr-2"></i>Crear Primer Rol
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls -->
            <?php if ($totalItems > $itemsPerPage): ?>
                <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                    <?= PaginationHelper::renderPaginationControls($pagination, "roles", $_GET) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= PaginationHelper::getPaginationCSS() ?>

<!-- Modal para Crear/Editar Rol -->
<div id="modalRol" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50 backdrop-blur-sm">
    <div class="relative top-8 mx-auto p-0 border-0 w-11/12 md:w-4/5 lg:w-3/5 xl:w-1/2 shadow-2xl rounded-2xl bg-white modal-container">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-6 rounded-t-2xl">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <div class="bg-white bg-opacity-20 rounded-full p-2 mr-3">
                        <i class="fas fa-user-plus text-xl"></i>
                    </div>
                    <h3 id="modalTitle" class="text-2xl font-bold">Crear Rol</h3>
                </div>
                <button onclick="cerrarModal()" class="text-white hover:text-gray-200 transition-colors duration-200">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
        </div>
        
        <!-- Modal Body -->
        <div class="p-6">
            <form id="formRol" class="space-y-6">
                <input type="hidden" id="idRol" name="idRol">
                
                <!-- Nombre del Rol -->
                <div class="space-y-2">
                    <label for="nombreRol" class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-tag mr-2 text-blue-500"></i>
                        Nombre del Rol <span class="text-red-500 ml-1">*</span>
                    </label>
                    <input type="text" id="nombreRol" name="nombreRol" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                           placeholder="Ingrese el nombre del rol">
                </div>

                <!-- Permisos del Rol -->
                <div class="space-y-3">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-shield-alt mr-2 text-green-500"></i>
                        Permisos del Rol <span class="text-red-500 ml-1">*</span>
                    </label>
                    <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                        <div class="mb-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Selecciona los permisos para este rol</span>
                                <div class="space-x-2">
                                    <button type="button" onclick="seleccionarTodos()" 
                                            class="text-xs bg-blue-100 text-blue-700 px-3 py-1 rounded-full hover:bg-blue-200 transition-colors">
                                        <i class="fas fa-check-double mr-1"></i>Todos
                                    </button>
                                    <button type="button" onclick="deseleccionarTodos()" 
                                            class="text-xs bg-red-100 text-red-700 px-3 py-1 rounded-full hover:bg-red-200 transition-colors">
                                        <i class="fas fa-times mr-1"></i>Ninguno
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="permissions-grid border border-gray-200 rounded-lg p-4 bg-white max-h-64 overflow-y-auto">
                            <div class="space-y-3">
                                <?php foreach ($menus as $menu): ?>
                                <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                                    <div class="flex items-center justify-between mb-3">
                                        <h4 class="font-semibold text-gray-800 flex items-center">
                                            <i class="fas fa-cube mr-2 text-blue-500"></i>
                                            <?= htmlspecialchars($menu['nombreMenu']) ?>
                                        </h4>
                                        <div class="flex space-x-1">
                                            <button type="button" onclick="seleccionarTodosMenu(<?= $menu['idMenu'] ?>)" 
                                                    class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded hover:bg-green-200 transition-colors">
                                                <i class="fas fa-check-all mr-1"></i>Todos
                                            </button>
                                            <button type="button" onclick="deseleccionarTodosMenu(<?= $menu['idMenu'] ?>)" 
                                                    class="text-xs bg-red-100 text-red-700 px-2 py-1 rounded hover:bg-red-200 transition-colors">
                                                <i class="fas fa-times mr-1"></i>Ninguno
                                            </button>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                        <!-- Permiso Crear -->
                                        <div class="flex items-center p-2 bg-white rounded border hover:border-green-300 transition-colors">
                                            <input type="checkbox" 
                                                   name="permisos[<?= $menu['idMenu'] ?>][crear]" 
                                                   value="1"
                                                   id="crear_<?= $menu['idMenu'] ?>"
                                                   class="form-checkbox h-4 w-4 text-green-600 rounded mr-2">
                                            <label for="crear_<?= $menu['idMenu'] ?>" class="cursor-pointer flex items-center text-sm">
                                                <i class="fas fa-plus-circle text-green-500 mr-1"></i>
                                                <span class="font-medium text-gray-700">Crear</span>
                                            </label>
                                        </div>
                                        
                                        <!-- Permiso Leer -->
                                        <div class="flex items-center p-2 bg-white rounded border hover:border-blue-300 transition-colors">
                                            <input type="checkbox" 
                                                   name="permisos[<?= $menu['idMenu'] ?>][leer]" 
                                                   value="1"
                                                   id="leer_<?= $menu['idMenu'] ?>"
                                                   class="form-checkbox h-4 w-4 text-blue-600 rounded mr-2">
                                            <label for="leer_<?= $menu['idMenu'] ?>" class="cursor-pointer flex items-center text-sm">
                                                <i class="fas fa-eye text-blue-500 mr-1"></i>
                                                <span class="font-medium text-gray-700">Leer</span>
                                            </label>
                                        </div>
                                        
                                        <!-- Permiso Actualizar -->
                                        <div class="flex items-center p-2 bg-white rounded border hover:border-yellow-300 transition-colors">
                                            <input type="checkbox" 
                                                   name="permisos[<?= $menu['idMenu'] ?>][actualizar]" 
                                                   value="1"
                                                   id="actualizar_<?= $menu['idMenu'] ?>"
                                                   class="form-checkbox h-4 w-4 text-yellow-600 rounded mr-2">
                                            <label for="actualizar_<?= $menu['idMenu'] ?>" class="cursor-pointer flex items-center text-sm">
                                                <i class="fas fa-edit text-yellow-500 mr-1"></i>
                                                <span class="font-medium text-gray-700">Editar</span>
                                            </label>
                                        </div>
                                        
                                        <!-- Permiso Eliminar -->
                                        <div class="flex items-center p-2 bg-white rounded border hover:border-red-300 transition-colors">
                                            <input type="checkbox" 
                                                   name="permisos[<?= $menu['idMenu'] ?>][eliminar]" 
                                                   value="1"
                                                   id="eliminar_<?= $menu['idMenu'] ?>"
                                                   class="form-checkbox h-4 w-4 text-red-600 rounded mr-2">
                                            <label for="eliminar_<?= $menu['idMenu'] ?>" class="cursor-pointer flex items-center text-sm">
                                                <i class="fas fa-trash text-red-500 mr-1"></i>
                                                <span class="font-medium text-gray-700">Eliminar</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones de Acción -->
                <div class="flex justify-end space-x-3 pt-6 border-t border-gray-200">
                    <button type="button" onclick="cerrarModal()"
                            class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-6 rounded-lg transition-all duration-200 transform hover:scale-105 shadow-md">
                        <i class="fas fa-times mr-2"></i>Cancelar
                    </button>
                    <button type="submit"
                            class="bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white font-bold py-3 px-6 rounded-lg transition-all duration-200 transform hover:scale-105 shadow-md">
                        <i class="fas fa-save mr-2"></i>Guardar Rol
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de Confirmación -->
<div id="modalConfirmacion" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50 backdrop-blur-sm">
    <div class="relative top-1/4 mx-auto p-0 border-0 w-96 shadow-2xl rounded-2xl bg-white">
        <div class="p-6 text-center">
            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-6">
                <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-4">Confirmar Acción</h3>
            <div class="mb-6">
                <p id="mensajeConfirmacion" class="text-gray-600"></p>
            </div>
            <div class="flex justify-center space-x-3">
                <button onclick="cerrarModalConfirmacion()"
                        class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-6 rounded-lg transition-all duration-200 transform hover:scale-105">
                    <i class="fas fa-times mr-2"></i>Cancelar
                </button>
                <button id="btnConfirmar"
                        class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-6 rounded-lg transition-all duration-200 transform hover:scale-105">
                    <i class="fas fa-check mr-2"></i>Confirmar
                </button>
            </div>
        </div>
    </div>
</div>

    <script>
        let accionConfirmacion = null;
        let idRolAccion = null;

        function abrirModalCrear() {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus mr-2"></i>Crear Rol';
            document.getElementById('formRol').reset();
            document.getElementById('idRol').value = '';
            
            // Limpiar checkboxes
            const checkboxes = document.querySelectorAll('input[type="checkbox"][name*="permisos"]');
            checkboxes.forEach(checkbox => checkbox.checked = false);
            
            document.getElementById('modalRol').classList.remove('hidden');
        }

        function editarRol(idRol) {
            // Redirigir a la página de edición
            window.location.href = 'editar_rol.php?id=' + idRol;
        }
        function seleccionarTodos() {
            const checkboxes = document.querySelectorAll('input[type="checkbox"][name*="permisos"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = true;
                // Añadir efecto visual
                checkbox.closest('div').style.background = '#e0f2fe';
                setTimeout(() => {
                    checkbox.closest('div').style.background = '';
                }, 300);
            });
        }

        function deseleccionarTodos() {
            const checkboxes = document.querySelectorAll('input[type="checkbox"][name*="permisos"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
                // Añadir efecto visual
                checkbox.closest('div').style.background = '#fef2f2';
                setTimeout(() => {
                    checkbox.closest('div').style.background = '';
                }, 300);
            });
        }

        function seleccionarTodosMenu(idMenu) {
            const checkboxes = document.querySelectorAll(`input[name*="permisos[${idMenu}]"]`);
            checkboxes.forEach(checkbox => {
                checkbox.checked = true;
                // Añadir efecto visual
                checkbox.closest('div').style.background = '#e0f2fe';
                setTimeout(() => {
                    checkbox.closest('div').style.background = '';
                }, 300);
            });
        }

        function deseleccionarTodosMenu(idMenu) {
            const checkboxes = document.querySelectorAll(`input[name*="permisos[${idMenu}]"]`);
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
                // Añadir efecto visual
                checkbox.closest('div').style.background = '#fef2f2';
                setTimeout(() => {
                    checkbox.closest('div').style.background = '';
                }, 300);
            });
        }

        function eliminarRol(idRol) {
            accionConfirmacion = 'eliminar';
            idRolAccion = idRol;
            document.getElementById('mensajeConfirmacion').textContent = '¿Está seguro de que desea eliminar este rol? Esta acción no se puede deshacer.';
            document.getElementById('modalConfirmacion').classList.remove('hidden');
        }

        function activarRol(idRol) {
            accionConfirmacion = 'activar';
            idRolAccion = idRol;
            document.getElementById('mensajeConfirmacion').textContent = '¿Está seguro de que desea activar este rol?';
            document.getElementById('modalConfirmacion').classList.remove('hidden');
        }

        function desactivarRol(idRol) {
            accionConfirmacion = 'desactivar';
            idRolAccion = idRol;
            document.getElementById('mensajeConfirmacion').textContent = '¿Está seguro de que desea desactivar este rol?';
            document.getElementById('modalConfirmacion').classList.remove('hidden');
        }

        function cerrarModal() {
            document.getElementById('modalRol').classList.add('hidden');
            document.getElementById('formRol').reset();
        }

        function cerrarModalConfirmacion() {
            document.getElementById('modalConfirmacion').classList.add('hidden');
            accionConfirmacion = null;
            idRolAccion = null;
        }

        // Usar el sistema global de toasts
        function mostrarAlerta(tipo, mensaje) {
            showToast(mensaje, tipo);
        }

        // Manejar confirmación de acciones
        document.getElementById('btnConfirmar').addEventListener('click', function() {
            if (accionConfirmacion && idRolAccion) {
                const formData = new FormData();
                formData.append('accion', accionConfirmacion);
                formData.append('idRol', idRolAccion);
                
                fetch('roles_ajax_direct.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        mostrarAlerta('success', data.message);
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        mostrarAlerta('error', 'Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    mostrarAlerta('error', 'Error al procesar la solicitud');
                })
                .finally(() => {
                    cerrarModalConfirmacion();
                });
            }
        });

        // Manejar envío del formulario
        document.getElementById('formRol').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const idRol = document.getElementById('idRol').value;
            
            // Determinar acción
            if (idRol) {
                formData.append('accion', 'editar');
            } else {
                formData.append('accion', 'crear');
            }
            
            // Validar que se haya seleccionado al menos un permiso
            const permisosSeleccionados = document.querySelectorAll('input[type="checkbox"][name*="permisos"]:checked').length;
            
            console.log('Permisos seleccionados:', permisosSeleccionados);
            console.log('FormData entries:');
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }
            
            if (permisosSeleccionados === 0) {
                mostrarAlerta('warning', 'Debe seleccionar al menos un permiso para el rol');
                return;
            }
            
            // Deshabilitar botón de envío
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Guardando...';
            submitBtn.disabled = true;
            
            fetch('roles_ajax_direct.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    mostrarAlerta('success', data.message);
                    cerrarModal();
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    mostrarAlerta('error', 'Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                mostrarAlerta('error', 'Error al procesar la solicitud');
            })
            .finally(() => {
                // Restaurar botón
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });

        // Cerrar modales al hacer clic fuera de ellos
        window.onclick = function(event) {
            const modalRol = document.getElementById('modalRol');
            const modalConfirmacion = document.getElementById('modalConfirmacion');
            
            if (event.target === modalRol) {
                cerrarModal();
            }
            if (event.target === modalConfirmacion) {
                cerrarModalConfirmacion();
            }
        }
    </script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>