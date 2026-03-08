<?php
// Vista CRUD de Evidencias
// Requiere controlador y modelo Evidencias
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}
$pageTitle = 'Evidencias de Denuncias';
require_once BASE_PATH . 'controllers/EvidenciasController.php';
$controller = new EvidenciasController();
$usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
if (!$usuario) {
    header('Location: login.php');
    exit;
}

// Procesar creación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nueva_evidencia'])) {
    $idDenuncia = intval($_POST['id_denuncia']);
    $tipo = trim($_POST['tipo_evidencia']);
    $archivo = trim($_POST['archivo_evidencia']);
    $descripcion = trim($_POST['descripcion_evidencia']);
    $resultado = $controller->crear([
        'idDenuncia' => $idDenuncia,
        'tipoEvidencia' => $tipo,
        'archivoEvidencia' => $archivo,
        'descripcionEvidencia' => $descripcion
    ]);
    if ($resultado) {
        echo "<script>window.location.href='evidencias.php?success=1&message=" . urlencode('Evidencia creada correctamente') . "';</script>";
        exit;
    } else {
        echo "<script>showToast('Error al crear la evidencia', 'error');</script>";
    }
}
// Procesar edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_id'])) {
    $id = intval($_POST['editar_id']);
    $tipo = trim($_POST['editar_tipo']);
    $archivo = trim($_POST['editar_archivo']);
    $descripcion = trim($_POST['editar_descripcion']);
    $resultado = $controller->editar($id, [
        'tipoEvidencia' => $tipo,
        'archivoEvidencia' => $archivo,
        'descripcionEvidencia' => $descripcion
    ]);
    if ($resultado) {
        echo "<script>window.location.href='evidencias.php?success=1&message=" . urlencode('Evidencia editada correctamente') . "';</script>";
        exit;
    } else {
        echo "<script>showToast('Error al editar la evidencia', 'error');</script>";
    }
}
// Procesar borrado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_id'])) {
    $id = intval($_POST['eliminar_id']);
    $resultado = $controller->eliminar($id);
    if ($resultado) {
        echo "<script>window.location.href='evidencias.php?success=1&message=" . urlencode('Evidencia eliminada correctamente') . "';</script>";
        exit;
    } else {
        echo "<script>showToast('Error al eliminar la evidencia', 'error');</script>";
    }
}

$evidencias = $controller->index();
ob_start();
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<div class="container-fluid py-4">
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-image"></i> Evidencias de Denuncias</h1>
        </div>
        <div class="col-sm-6">
            <button class="btn btn-primary float-end" data-bs-toggle="modal" data-bs-target="#crearEvidenciaModal">Crear Evidencia</button>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ID Denuncia</th>
                        <th>Tipo</th>
                        <th>Archivo</th>
                        <th>Descripción</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($evidencias as $ev): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ev['idEvidencia']); ?></td>
                        <td><?php echo htmlspecialchars($ev['idDenuncia']); ?></td>
                        <td><?php echo htmlspecialchars($ev['tipoEvidencia']); ?></td>
                        <td><?php echo htmlspecialchars($ev['archivoEvidencia']); ?></td>
                        <td><?php echo htmlspecialchars($ev['descripcionEvidencia']); ?></td>
                        <td>
                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editarEvidenciaModal" data-id="<?php echo $ev['idEvidencia']; ?>" data-tipo="<?php echo htmlspecialchars($ev['tipoEvidencia']); ?>" data-archivo="<?php echo htmlspecialchars($ev['archivoEvidencia']); ?>" data-descripcion="<?php echo htmlspecialchars($ev['descripcionEvidencia']); ?>">Editar</button>
                            <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#eliminarEvidenciaModal" data-id="<?php echo $ev['idEvidencia']; ?>">Eliminar</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Crear Evidencia -->
<div class="modal fade" id="crearEvidenciaModal" tabindex="-1" aria-labelledby="crearEvidenciaModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="crearEvidenciaModalLabel">Crear Evidencia</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="number" class="form-control mb-2" name="id_denuncia" placeholder="ID Denuncia" required>
          <input type="text" class="form-control mb-2" name="tipo_evidencia" placeholder="Tipo" required>
          <input type="text" class="form-control mb-2" name="archivo_evidencia" placeholder="Archivo" required>
          <textarea class="form-control mb-2" name="descripcion_evidencia" placeholder="Descripción" required></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" name="nueva_evidencia" class="btn btn-primary">Crear</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Editar Evidencia -->
<div class="modal fade" id="editarEvidenciaModal" tabindex="-1" aria-labelledby="editarEvidenciaModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="editarEvidenciaModalLabel">Editar Evidencia</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="editar_id" id="editar_id">
          <input type="text" class="form-control mb-2" name="editar_tipo" id="editar_tipo" required>
          <input type="text" class="form-control mb-2" name="editar_archivo" id="editar_archivo" required>
          <textarea class="form-control mb-2" name="editar_descripcion" id="editar_descripcion" required></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">Actualizar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Eliminar Evidencia -->
<div class="modal fade" id="eliminarEvidenciaModal" tabindex="-1" aria-labelledby="eliminarEvidenciaModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="eliminarEvidenciaModalLabel">Eliminar Evidencia</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="eliminar_id" id="eliminar_id">
          <p>¿Está seguro que desea eliminar esta evidencia?</p>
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
// Modal editar evidencia
var editarEvidenciaModal = document.getElementById('editarEvidenciaModal');
editarEvidenciaModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    var id = button.getAttribute('data-id');
    var tipo = button.getAttribute('data-tipo');
    var archivo = button.getAttribute('data-archivo');
    var descripcion = button.getAttribute('data-descripcion');
    document.getElementById('editar_id').value = id;
    document.getElementById('editar_tipo').value = tipo;
    document.getElementById('editar_archivo').value = archivo;
    document.getElementById('editar_descripcion').value = descripcion;
});
// Modal eliminar evidencia
var eliminarEvidenciaModal = document.getElementById('eliminarEvidenciaModal');
eliminarEvidenciaModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    var id = button.getAttribute('data-id');
    document.getElementById('eliminar_id').value = id;
});
</script>
<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>

