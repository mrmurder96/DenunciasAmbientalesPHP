<?php
// Vista CRUD de Menús
// Requiere controlador y modelo Menu
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}
$pageTitle = 'Menús del Sistema';
require_once BASE_PATH . 'controllers/MenuController.php';

// Paginación
require_once BASE_PATH . 'utils/PaginationHelper.php';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$itemsPerPage = 10;

$controller = new MenuController();
$usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
if (!$usuario) {
    header('Location: login.php');
    exit;
}

// Procesar creación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nuevo_menu'])) {
    $nombre = trim($_POST['nombre_menu']);
    $idPadre = $_POST['id_menu_padre'] !== '' ? intval($_POST['id_menu_padre']) : null;
    $orden = intval($_POST['orden_visualizacion']);
    $resultado = $controller->crear([
        'nombreMenu' => $nombre,
        'idMenuPadre' => $idPadre,
        'ordenVisualizacion' => $orden
    ]);
    if ($resultado) {
        // Actualizar el menú lateral dinámicamente
        echo "<script>
            // Actualizar el menú lateral
            if (typeof refreshSidebarMenu === 'function') {
                refreshSidebarMenu();
            }
            window.location.href='menus.php?success=1&message=" . urlencode('Menú creado correctamente') . "';
        </script>";
        exit;
    } else {
        echo "<script>showToast('Error al crear el menú', 'error');</script>";
    }
}
// Procesar edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_id'])) {
    $id = intval($_POST['editar_id']);
    $nombre = trim($_POST['editar_nombre']);
    $idPadre = $_POST['editar_id_menu_padre'] !== '' ? intval($_POST['editar_id_menu_padre']) : null;
    $orden = intval($_POST['editar_orden_visualizacion']);
    $resultado = $controller->editar($id, [
        'nombreMenu' => $nombre,
        'idMenuPadre' => $idPadre,
        'ordenVisualizacion' => $orden
    ]);
    if ($resultado) {
        echo "<script>
            // Actualizar el menú lateral
            if (typeof refreshSidebarMenu === 'function') {
                refreshSidebarMenu();
            }
            window.location.href='menus.php?success=1&message=" . urlencode('Menú editado correctamente') . "';
        </script>";
        exit;
    } else {
        echo "<script>showToast('Error al editar el menú', 'error');</script>";
    }
}
// Procesar borrado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_id'])) {
    $id = intval($_POST['eliminar_id']);
    $resultado = $controller->eliminar($id);
    if ($resultado) {
        echo "<script>
            // Actualizar el menú lateral
            if (typeof refreshSidebarMenu === 'function') {
                refreshSidebarMenu();
            }
            window.location.href='menus.php?success=1&message=" . urlencode('Menú eliminado correctamente') . "';
        </script>";
        exit;
    } else {
        echo "<script>showToast('Error al eliminar el menú', 'error');</script>";
    }
}

$totalItems = $controller->getTotalCount($search);
$pagination = PaginationHelper::paginate($totalItems, $page, $itemsPerPage);

$menus = $controller->getPaginated($itemsPerPage, $pagination['offset'], $search);
ob_start();
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<style>
    /* Arreglar problema de navbar que desaparece al hacer scroll */
    .navbar {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        width: 100% !important;
        z-index: 1030 !important;
        background-color: var(--color3) !important;
        height: 60px !important;
    }
    
    /* Asegurar que el contenido principal tenga el margen correcto */
    .main-content {
        margin-top: 60px !important;
        padding-top: 20px !important;
    }
</style>
<div class="container-fluid py-4">
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-bars"></i> Menús del Sistema</h1>
        </div>
        <div class="col-sm-6">
            <button class="btn btn-primary float-end" data-bs-toggle="modal" data-bs-target="#crearMenuModal">Crear Menú</button>
        </div>
    </div>
    
    <!-- Search Form -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="menus" class="search-form">
                <div class="row g-3 align-items-center">
                    <div class="col-md-8">
                        <input 
                            type="text" 
                            name="search" 
                            value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                            placeholder="Buscar por nombre del menú..." 
                            class="form-control"
                        >
                    </div>
                    <div class="col-md-4">
                        <div class="btn-group w-100">
                            <button 
                                type="submit" 
                                class="btn btn-primary"
                            >
                                <i class="fas fa-search"></i> Buscar
                            </button>
                            <?php if (!empty($_GET['search'])): ?>
                                <a 
                                    href="menus" 
                                    class="btn btn-secondary"
                                >
                                    <i class="fas fa-times"></i> Limpiar
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Padre</th>
                        <th>Orden</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($menus as $menu): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($menu['idMenu']); ?></td>
                        <td><?php echo htmlspecialchars($menu['nombreMenu']); ?></td>
                        <td><?php echo $menu['idMenuPadre'] ? htmlspecialchars($menu['idMenuPadre']) : 'Principal'; ?></td>
                        <td><?php echo htmlspecialchars($menu['ordenVisualizacion']); ?></td>
                        <td>
                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editarMenuModal" data-id="<?php echo $menu['idMenu']; ?>" data-nombre="<?php echo htmlspecialchars($menu['nombreMenu']); ?>" data-padre="<?php echo $menu['idMenuPadre']; ?>" data-orden="<?php echo $menu['ordenVisualizacion']; ?>">Editar</button>
                            <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#eliminarMenuModal" data-id="<?php echo $menu['idMenu']; ?>">Eliminar</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <!-- Pagination Controls -->
            <?php if ($totalItems > $itemsPerPage): ?>
                <div class="d-flex justify-content-center mt-3">
                    <?= PaginationHelper::renderPaginationControls($pagination, "menus", $_GET) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= PaginationHelper::getPaginationCSS() ?>

<!-- Modal Crear Menú -->
<div class="modal fade" id="crearMenuModal" tabindex="-1" aria-labelledby="crearMenuModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="crearMenuModalLabel">Crear Menú</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="text" class="form-control mb-2" name="nombre_menu" placeholder="Nombre del menú" required>
          <select class="form-control mb-2" name="id_menu_padre">
            <option value="">Principal</option>
            <?php foreach ($menus as $m): ?>
                <option value="<?php echo $m['idMenu']; ?>"><?php echo htmlspecialchars($m['nombreMenu']); ?></option>
            <?php endforeach; ?>
          </select>
          <input type="number" class="form-control mb-2" name="orden_visualizacion" placeholder="Orden visualización" required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" name="nuevo_menu" class="btn btn-primary">Crear</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Editar Menú -->
<div class="modal fade" id="editarMenuModal" tabindex="-1" aria-labelledby="editarMenuModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="editarMenuModalLabel">Editar Menú</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="editar_id" id="editar_id">
          <input type="text" class="form-control mb-2" name="editar_nombre" id="editar_nombre" required>
          <select class="form-control mb-2" name="editar_id_menu_padre" id="editar_id_menu_padre">
            <option value="">Principal</option>
            <?php foreach ($menus as $m): ?>
                <option value="<?php echo $m['idMenu']; ?>"><?php echo htmlspecialchars($m['nombreMenu']); ?></option>
            <?php endforeach; ?>
          </select>
          <input type="number" class="form-control mb-2" name="editar_orden_visualizacion" id="editar_orden_visualizacion" required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">Actualizar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Eliminar Menú -->
<div class="modal fade" id="eliminarMenuModal" tabindex="-1" aria-labelledby="eliminarMenuModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="eliminarMenuModalLabel">Eliminar Menú</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="eliminar_id" id="eliminar_id">
          <p>¿Está seguro que desea eliminar este menú?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-danger">Eliminar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Modal editar menú
var editarMenuModal = document.getElementById('editarMenuModal');
editarMenuModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    var id = button.getAttribute('data-id');
    var nombre = button.getAttribute('data-nombre');
    var padre = button.getAttribute('data-padre');
    var orden = button.getAttribute('data-orden');
    document.getElementById('editar_id').value = id;
    document.getElementById('editar_nombre').value = nombre;
    document.getElementById('editar_id_menu_padre').value = padre;
    document.getElementById('editar_orden_visualizacion').value = orden;
});
// Modal eliminar menú
var eliminarMenuModal = document.getElementById('eliminarMenuModal');
eliminarMenuModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    var id = button.getAttribute('data-id');
    document.getElementById('eliminar_id').value = id;
});
</script>
<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>

