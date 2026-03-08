<?php
// Vista CRUD de Permisos
// Requiere controlador y modelo PermisosRolMenu
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}
// Vista CRUD de PermisosRolMenu
// Requiere controlador y modelo PermisosRolMenu

define('BASE_PATH', dirname(__DIR__) . '/');
$pageTitle = 'Permisos por Rol y Menú';
require_once BASE_PATH . 'controllers/PermisosRolMenuController.php';
require_once BASE_PATH . 'controllers/RolesController.php';
require_once BASE_PATH . 'controllers/MenuController.php';
$controller = new PermisosRolMenuController();
$rolesController = new RolesController();
$menuController = new MenuController();
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
if (!$usuario) {
    header('Location: login.php');
    exit;
}

// Procesar creación/edición de permisos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_permisos'])) {
    $idRol = intval($_POST['id_rol']);
    $permisos = $_POST['permisos'] ?? [];
    $resultado = $controller->guardarPermisos($idRol, $permisos);
    if ($resultado) {
        echo "<script>window.location.href='permisos.php?success=1&message=" . urlencode('Permisos guardados correctamente') . "';</script>";
        exit;
    } else {
        echo "<script>showToast('Error al guardar los permisos', 'error');</script>";
    }
}

$roles = $rolesController->index();
$menus = $menuController->index();
$permisosActuales = [];
if (isset($_GET['idRol'])) {
    $idRol = intval($_GET['idRol']);
    $permisosActuales = $controller->getPermisosPorRol($idRol);
}
ob_start();
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<div class="container-fluid py-4">
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-key"></i> Permisos por Rol y Menú</h1>
        </div>
        <div class="col-sm-6">
            <form method="GET" class="float-end">
                <select name="idRol" class="form-select" onchange="this.form.submit()" required>
                    <option value="">Seleccione Rol</option>
                    <?php foreach ($roles as $rol): ?>
                        <option value="<?php echo $rol['idRol']; ?>" <?php if (isset($idRol) && $idRol == $rol['idRol']) echo 'selected'; ?>><?php echo htmlspecialchars($rol['nombreRol']); ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
    </div>
    <?php if (isset($idRol)): ?>
    <form method="POST">
        <input type="hidden" name="id_rol" value="<?php echo $idRol; ?>">
        <div class="card">
            <div class="card-body">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Menú</th>
                            <th>Crear</th>
                            <th>Leer</th>
                            <th>Actualizar</th>
                            <th>Eliminar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menus as $menu): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($menu['nombreMenu']); ?></td>
                            <?php
                            $perm = $permisosActuales[$menu['idMenu']] ?? ['crear' => 0, 'leer' => 0, 'actualizar' => 0, 'eliminar' => 0];
                            ?>
                            <td><input type="checkbox" name="permisos[<?php echo $menu['idMenu']; ?>][crear]" value="1" <?php if ($perm['crear']) echo 'checked'; ?>></td>
                            <td><input type="checkbox" name="permisos[<?php echo $menu['idMenu']; ?>][leer]" value="1" <?php if ($perm['leer']) echo 'checked'; ?>></td>
                            <td><input type="checkbox" name="permisos[<?php echo $menu['idMenu']; ?>][actualizar]" value="1" <?php if ($perm['actualizar']) echo 'checked'; ?>></td>
                            <td><input type="checkbox" name="permisos[<?php echo $menu['idMenu']; ?>][eliminar]" value="1" <?php if ($perm['eliminar']) echo 'checked'; ?>></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="text-end">
                    <button type="submit" name="guardar_permisos" class="btn btn-success">Guardar Permisos</button>
                </div>
            </div>
        </div>
    </form>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>

