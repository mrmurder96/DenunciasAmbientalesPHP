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
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<div class="container mx-auto px-4 py-8">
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
    <div class="bg-white rounded-lg shadow-lg p-6">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-edit mr-2 text-blue-600"></i>Editar Rol y Permisos
            </h2>
            <p class="text-gray-600">Modifica la información y permisos del rol: <?php echo htmlspecialchars($rol['nombreRol']); ?></p>
        </div>
        <form method="POST" class="space-y-6">
            <div>
                <label for="nombreRol" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-tag mr-2"></i>Nombre del Rol *
                </label>
                <input type="text" id="nombreRol" name="nombreRol" value="<?php echo htmlspecialchars($rol['nombreRol']); ?>" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
            </div>
            <div>
                <label for="estado" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-toggle-on mr-2"></i>Estado
                </label>
                <select id="estado" name="estado" class="w-full p-3 border border-gray-300 rounded-lg">
                    <option value="A" <?php if ($rol['estado'] == 'A') echo 'selected'; ?>>Activo</option>
                    <option value="I" <?php if ($rol['estado'] == 'I') echo 'selected'; ?>>Inactivo</option>
                </select>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="text-sm font-medium text-gray-700 mb-2">Permisos del Rol</h3>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left">Menú</th>
                            <th class="px-4 py-2 text-center">Crear</th>
                            <th class="px-4 py-2 text-center">Leer</th>
                            <th class="px-4 py-2 text-center">Actualizar</th>
                            <th class="px-4 py-2 text-center">Eliminar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menus as $menu): ?>
                        <tr>
                            <td class="px-4 py-2 text-gray-800 font-semibold"><?php echo htmlspecialchars($menu['nombreMenu']); ?></td>
                            <?php
                            $perm = $permisosActuales[$menu['idMenu']] ?? ['crear' => 0, 'leer' => 0, 'actualizar' => 0, 'eliminar' => 0];
                            ?>
                            <td class="px-4 py-2 text-center">
                                <input type="checkbox" name="permisos[<?php echo $menu['idMenu']; ?>][crear]" value="1" <?php if ($perm['crear']) echo 'checked'; ?>>
                            </td>
                            <td class="px-4 py-2 text-center">
                                <input type="checkbox" name="permisos[<?php echo $menu['idMenu']; ?>][leer]" value="1" <?php if ($perm['leer']) echo 'checked'; ?>>
                            </td>
                            <td class="px-4 py-2 text-center">
                                <input type="checkbox" name="permisos[<?php echo $menu['idMenu']; ?>][actualizar]" value="1" <?php if ($perm['actualizar']) echo 'checked'; ?>>
                            </td>
                            <td class="px-4 py-2 text-center">
                                <input type="checkbox" name="permisos[<?php echo $menu['idMenu']; ?>][eliminar]" value="1" <?php if ($perm['eliminar']) echo 'checked'; ?>>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="flex justify-between space-x-4 pt-6">
                <a href="roles.php" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-6 rounded-lg transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>Volver a la Lista
                </a>
                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-6 rounded-lg transition-colors">
                    <i class="fas fa-save mr-2"></i>Guardar Cambios
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>
