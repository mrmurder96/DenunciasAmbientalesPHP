<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}

$pageTitle = 'Editar Rol y Permisos';
require_once BASE_PATH . 'controllers/RolesController.php';
require_once BASE_PATH . 'controllers/MenuController.php';
require_once BASE_PATH . 'controllers/PermisosRolMenuController.php';

$controller = new RolesController();
$menuController = new MenuController();
$permisosController = new PermisosRolMenuController();

$rol = null;
$mensaje = '';
$tipoMensaje = '';
$permisosActuales = [];
$menus = $menuController->index();

// Obtener rol a editar
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $rol = $controller->show($id);
    if (!$rol) {
        $mensaje = 'Rol no encontrado.';
        $tipoMensaje = 'error';
    } else {
        // Obtener permisos actuales
        $permisosActuales = [];
        $permisos = $permisosController->getByRol($id);
        foreach ($permisos as $permiso) {
            $permisosActuales[$permiso['idMenu']] = [
                'crear' => !empty($permiso['puedeCrear']) ? 1 : 0,
                'leer' => !empty($permiso['puedeLeer']) ? 1 : 0,
                'actualizar' => !empty($permiso['puedeActualizar']) ? 1 : 0,
                'eliminar' => !empty($permiso['puedeEliminar']) ? 1 : 0
            ];
        }
    }
}

// Procesar edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $data = [
        'nombreRol' => trim($_POST['nombreRol']),
        'estado' => $_POST['estado'] ?? $rol['estado']
    ];
    $resultado = $controller->update($id, $data);
    // Guardar permisos
    $permisos = $_POST['permisos'] ?? [];
    $permisosController->deleteByRol($id);
    foreach ($permisos as $idMenu => $acciones) {
        $permData = [
            'idRol' => $id,
            'idMenu' => $idMenu,
            'puedeCrear' => !empty($acciones['crear']) ? 1 : 0,
            'puedeLeer' => !empty($acciones['leer']) ? 1 : 0,
            'puedeActualizar' => !empty($acciones['actualizar']) ? 1 : 0,
            'puedeEliminar' => !empty($acciones['eliminar']) ? 1 : 0,
            'estado' => 'A'
        ];
        $permisosController->store($permData);
    }
    if (isset($resultado['success']) && $resultado['success']) {
        $mensaje = 'Rol y permisos editados correctamente';
        $tipoMensaje = 'success';
        $rol = $controller->show($id);
        // Recargar permisos
        $permisosActuales = [];
        $permisos = $permisosController->getByRol($id);
        foreach ($permisos as $permiso) {
            $permisosActuales[$permiso['idMenu']] = [
                'crear' => !empty($permiso['puedeCrear']) ? 1 : 0,
                'leer' => !empty($permiso['puedeLeer']) ? 1 : 0,
                'actualizar' => !empty($permiso['puedeActualizar']) ? 1 : 0,
                'eliminar' => !empty($permiso['puedeEliminar']) ? 1 : 0
            ];
        }
    } else {
        $mensaje = isset($resultado['error']) ? $resultado['error'] : 'Error al editar el rol';
        $tipoMensaje = 'error';
    }
}

if (!$rol && !$mensaje) {
    $mensaje = 'ID de rol no proporcionado';
    $tipoMensaje = 'error';
}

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
</style>
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-3xl mx-auto px-4">
        <?php if ($mensaje): ?>
            <div class="<?php echo $tipoMensaje == 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> border px-4 py-3 rounded mb-6">
                <strong><?php echo $tipoMensaje == 'success' ? '¡Éxito!' : 'Error:'; ?></strong> <?php echo htmlspecialchars($mensaje); ?>
            </div>
            <?php if ($tipoMensaje == 'success'): ?>
                <script>
                    setTimeout(function() { 
                        window.location.href = 'roles.php'; 
                    }, 2000);
                </script>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($rol): ?>
        <div class="bg-white rounded-2xl shadow-xl p-8 card-shadow">
            <div class="mb-6">
                <h2 class="text-3xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-edit mr-3 text-blue-600"></i>Editar Rol
                </h2>
                <p class="text-gray-600">Modifica la información y permisos del rol: <?php echo htmlspecialchars($rol['nombreRol']); ?></p>
            </div>
            <form method="POST" class="space-y-6">
                <!-- Nombre del Rol -->
                <div class="space-y-2">
                    <label for="nombreRol" class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-tag mr-2 text-blue-500"></i>
                        Nombre del Rol <span class="text-red-500 ml-1">*</span>
                    </label>
                    <input type="text" id="nombreRol" name="nombreRol" value="<?php echo htmlspecialchars($rol['nombreRol']); ?>" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                           placeholder="Ingrese el nombre del rol">
                </div>
                <!-- Estado -->
                <div class="space-y-2">
                    <label for="estado" class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-toggle-on mr-2 text-green-500"></i>
                        Estado
                    </label>
                    <select id="estado" name="estado" class="w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm">
                        <option value="A" <?php if ($rol['estado'] == 'A') echo 'selected'; ?>>Activo</option>
                        <option value="I" <?php if ($rol['estado'] == 'I') echo 'selected'; ?>>Inactivo</option>
                    </select>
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
                                        <?php
                                        $perm = $permisosActuales[$menu['idMenu']] ?? ['crear' => 0, 'leer' => 0, 'actualizar' => 0, 'eliminar' => 0];
                                        ?>
                                        <!-- Permiso Crear -->
                                        <div class="flex items-center p-2 bg-white rounded border hover:border-green-300 transition-colors">
                                            <input type="checkbox" 
                                                   name="permisos[<?= $menu['idMenu'] ?>][crear]" 
                                                   value="1"
                                                   id="crear_<?= $menu['idMenu'] ?>"
                                                   class="form-checkbox h-4 w-4 text-green-600 rounded mr-2" <?php if ($perm['crear']) echo 'checked'; ?>>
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
                                                   class="form-checkbox h-4 w-4 text-blue-600 rounded mr-2" <?php if ($perm['leer']) echo 'checked'; ?>>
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
                                                   class="form-checkbox h-4 w-4 text-yellow-600 rounded mr-2" <?php if ($perm['actualizar']) echo 'checked'; ?>>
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
                                                   class="form-checkbox h-4 w-4 text-red-600 rounded mr-2" <?php if ($perm['eliminar']) echo 'checked'; ?>>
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
                <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                    <a href="roles.php" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-6 rounded-lg transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Volver a la Lista
                    </a>
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white font-bold py-3 px-6 rounded-lg transition-all duration-200 transform hover:scale-105 shadow-md">
                        <i class="fas fa-save mr-2"></i>Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>
    function seleccionarTodos() {
        const checkboxes = document.querySelectorAll('input[type="checkbox"][name*="permisos"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = true;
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
            checkbox.closest('div').style.background = '#fef2f2';
            setTimeout(() => {
                checkbox.closest('div').style.background = '';
            }, 300);
        });
    }
</script>
<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>
